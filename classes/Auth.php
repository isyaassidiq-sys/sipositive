<?php
/**
 * Class Auth
 * Mengelola session, autentikasi, pembatasan role, dan perlindungan CSRF.
 */

class Auth
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->startSession();
    }

    public function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.use_only_cookies', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public function verifyCsrf(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public function attemptLogin(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['success' => false, 'message' => 'Username dan password wajib diisi.'];
        }

        $stmt = $this->db->prepare('SELECT id_akun, username, password, role FROM akun WHERE username = :username LIMIT 1');
        $stmt->execute([':username' => $username]);
        $akun = $stmt->fetch();

        if (!$akun || !password_verify($password, $akun['password'])) {
            return ['success' => false, 'message' => 'Username atau password tidak sesuai.'];
        }

        $role = strtolower(trim($akun['role']));
        if (!in_array($role, ['admin', 'tentor'], true)) {
            return ['success' => false, 'message' => 'Role akun tidak valid untuk mengakses sistem.'];
        }

        $idTentor = null;
        $namaDisplay = ucfirst($role);

        if ($role === 'tentor') {
            $stmtTentor = $this->db->prepare('SELECT id_tentor, nama_tentor FROM tentor WHERE id_akun = :id_akun LIMIT 1');
            $stmtTentor->execute([':id_akun' => $akun['id_akun']]);
            $tentor = $stmtTentor->fetch();
            if (!$tentor) {
                return ['success' => false, 'message' => 'Akun tentor belum terhubung ke profil tentor. Hubungi Admin.'];
            }
            $idTentor = (int) $tentor['id_tentor'];
            $namaDisplay = $tentor['nama_tentor'];
        } else {
            $namaDisplay = 'Admin';
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_akun'      => (int) $akun['id_akun'],
            'username'     => $akun['username'],
            'role'         => $role,
            'id_tentor'    => $idTentor,
            'nama_display' => $namaDisplay,
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        return ['success' => true, 'role' => $role];
    }

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['user']['id_akun']);
    }

    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function requireLogin(string $redirectPath = '../login.php'): void
    {
        if (!$this->isLoggedIn()) {
            $this->setFlash('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
            header('Location: ' . $redirectPath);
            exit;
        }
    }

    public function requireRole(string $requiredRole, string $loginRedirect = '../login.php'): void
    {
        $this->requireLogin($loginRedirect);
        $currentRole = $_SESSION['user']['role'] ?? '';
        if ($currentRole !== strtolower($requiredRole)) {
            $this->setFlash('error', 'Anda tidak memiliki izin untuk mengakses halaman tersebut.');
            $target = ($currentRole === 'admin') ? '../admin/dashboard.php' : '../tentor/dashboard.php';
            header('Location: ' . $target);
            exit;
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public function getFlash(): ?array
    {
        if (!empty($_SESSION['flash'])) {
            $flash = $_SESSION['flash'];
            unset($_SESSION['flash']);
            return $flash;
        }
        return null;
    }
}
