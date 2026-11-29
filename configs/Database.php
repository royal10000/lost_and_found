<?php
class Database
{
    protected PDO $conn;

    public function __construct()
    {
        $productionConfigPath = __DIR__ . '/Database.production.php';
        $productionConfig = is_file($productionConfigPath)
            ? require $productionConfigPath
            : [];

        $host = $productionConfig['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
        $port = $productionConfig['port'] ?? (getenv('DB_PORT') ?: '3306');
        $name = $productionConfig['dbname'] ?? (getenv('DB_NAME') ?: 'lost_and_found');
        $user = $productionConfig['username'] ?? (getenv('DB_USER') ?: 'root');
        $password = $productionConfig['password'] ?? (getenv('DB_PASSWORD') ?: '');

        $this->conn = new PDO(
            "mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",
            $user,
            $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
             PDO::ATTR_EMULATE_PREPARES => false]
        );
    }
}
