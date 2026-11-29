
<?php
/**
 * Konfigurasi & Koneksi Database PDO (OOP)
 * Database: db_sipositive
 * Server: XAMPP
 */

class Database
{
    private string $host = 'localhost';
    private string $port = '3306';
    private string $dbName = 'db_sipositive';
    private string $username = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';

    private static ?PDO $instance = null;

    public function getConnection(): PDO
    {
        if (self::$instance === null) {

            $dsn = "mysql:host={$this->host};"
                 . "port={$this->port};"
                 . "dbname={$this->dbName};"
                 . "charset={$this->charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO(
                    $dsn,
                    $this->username,
                    $this->password,
                    $options
                );

            } catch (PDOException $e) {

                http_response_code(500);

                die(
                    '<div style="
                        font-family: sans-serif;
                        max-width: 560px;
                        margin: 60px auto;
                        padding: 24px;
                        border: 1px solid #f5c2c7;
                        background: #fff5f5;
                        border-radius: 12px;
                        color: #842029;
                    ">
                        <h3 style="margin-top:0;">
                            Koneksi Database Gagal
                        </h3>

                        <p>
                            Pastikan Apache dan MySQL XAMPP aktif
                            serta database <strong>db_sipositive</strong>
                            tersedia di phpMyAdmin.
                        </p>

                        <small style="color:#6c757d;">
                            Detail: '
                            . htmlspecialchars(
                                $e->getMessage(),
                                ENT_QUOTES,
                                'UTF-8'
                            ) .
                        '</small>
                    </div>'
                );
            }
        }

        return self::$instance;
    }
}
