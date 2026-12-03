
<?php
/**
 * Class Auth
 * Autentikasi Admin dan Tentor SIPOSITIVE.
 */

class Auth
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;

        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public function getCsrfToken(): string
    {
        return $_SESSION['csrf_token'];
    }

    public function verifyCsrf(string $token): bool
    {
        return isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['user'])
            && is_array($_SESSION['user'])
            && !empty($_SESSION['user']['id_akun']);
    }

    public function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public function attemptLogin(
        string $username,
        string $password
    ): array {

        $username = trim($username);

        if ($username === '' || $password === '') {
            return [
                'success' => false,
                'message' => 'Username dan password wajib diisi.'
            ];
        }

        try {
            $stmt = $this->db->prepare(
                "SELECT id_akun, username, password, role
                 FROM akun
                 WHERE username = :username
                 LIMIT 1"
            );

            $stmt->execute([
                ':username' => $username
            ]);

            $akun = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$akun) {
                return [
                    'success' => false,
                    'message' => 'Username atau password tidak sesuai.'
                ];
            }

            if (!password_verify($password, $akun['password'])) {
                return [
                    'success' => false,
                    'message' => 'Username atau password tidak sesuai.'
                ];
            }

            $role = strtolower(trim($akun['role']));

            if (!in_array($role, ['admin', 'tentor'], true)) {
                return [
                    'success' => false,
                    'message' => 'Role akun tidak valid.'
                ];
            }

            // Pastikan akun tentor memiliki profil tentor.
            if ($role === 'tentor') {
                $check = $this->db->prepare(
                    "SELECT id_tentor
                     FROM tentor
                     WHERE id_akun = :id_akun
                     LIMIT 1"
                );

                $check->execute([
                    ':id_akun' => $akun['id_akun']
                ]);

                if (!$check->fetch(PDO::FETCH_ASSOC)) {
                    return [
                        'success' => false,
                        'message' => 'Akun tentor belum terhubung dengan data tentor.'
                    ];
                }
            }

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id_akun' => (int) $akun['id_akun'],
                'username' => $akun['username'],
                'role' => $role
            ];

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            return [
                'success' => true,
                'role' => $role,
                'message' => 'Login berhasil.'
            ];

        } catch (PDOException $e) {
            error_log('Login SIPOSITIVE: ' . $e->getMessage());

            return [
                'success' => false,
                'message' => 'Terjadi kesalahan database saat login.'
            ];
        }
    }

    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            header('Location: ../login.php');
            exit;
        }
    }

    public function requireRole(string $role): void
    {
        $this->requireLogin();

        $userRole = strtolower($this->user()['role'] ?? '');

        if ($userRole !== strtolower($role)) {
            http_response_code(403);
            exit('Anda tidak memiliki akses ke halaman ini.');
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

    public function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $flash;
    }

    public function setFlash(
        string $message,
        string $type = 'success'
    ): void {
        $_SESSION['flash'] = [
            'message' => $message,
            'type' => $type
        ];
    }
}
