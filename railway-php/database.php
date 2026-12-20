<?php
declare(strict_types=1);
function setting(string $key): string {
    return (string)(getenv($key) ?: '');
}
function publicConfig(): array { return bunPublicPaymentConfig(); }
require_once __DIR__.'/payment-settings.php';
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $host=setting('DB_HOST'); $port=setting('DB_PORT') ?: '3306'; $name=setting('DB_NAME');
    if (!preg_match('/^[a-zA-Z0-9.:-]+$/D',$host) || !ctype_digit($port) || !preg_match('/^[a-zA-Z0-9_]+$/D',$name)) throw new RuntimeException('Database settings unavailable');
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",setting('DB_USER'),setting('DB_PASSWORD'),[
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 3,
    ]);
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}
function query(string $sql,array $params=[]): PDOStatement {
    $p=db()->prepare($sql); $p->execute($params); return $p;
}
function checkDatabase(): void { query('SELECT id,email,whatsapp FROM bun_donations LIMIT 0'); }
