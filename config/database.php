
<?php
/**
 * Konfigurasi Database SIPOSITIVE
 * MySQL XAMPP + PDO OOP
 */

class Database
{
    private string $host = '127.0.0.1';
    private string $port = '3306';
    private string $dbName = 'db_sipositive';
    private string $username = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';

    private static ?PDO $instance = null;

    public function getConnection(): PDO
    {
        if (self::$instance === null) {

            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbName};charset={$this->charset}";

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$instance = new PDO(
                    $dsn,
                    $this->username,
                    $this->password,
                    $options
                );

            } catch (PDOException $e) {
                error_log($e->getMessage());
                http_response_code(500);
                exit('Koneksi database db_sipositive gagal. Periksa MySQL XAMPP.');
            }
        }

        return self::$instance;
    }
}
