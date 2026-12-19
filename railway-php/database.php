<?php
declare(strict_types=1);
function setting(string $key): string {
    return (string)(getenv($key) ?: '');
}
function publicConfig(): array {
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $allowed = array_map('trim', explode(',', strtolower(setting('DONASI_HOSTS'))));
    if (setting('DONASI_LIVE') !== '1' || !in_array($host, $allowed, true)
        || strlen(setting('DONASI_ADMIN_KEY')) < 32 || setting('DB_HOST') === '') {
        return ['mode'=>'unavailable'];
    }
    $banks = [];
    $raw = json_decode(setting('DONASI_BANKS_JSON'), true);
    foreach (array_slice(is_array($raw) ? $raw : [], 0, 5) as $row) {
        if (!is_array($row)) continue;
        $bank = trim((string)($row['bank'] ?? ''));
        $account = trim((string)($row['account'] ?? ''));
        $holder = trim((string)($row['holder'] ?? ''));
        if ($bank !== '' && $holder !== '' && preg_match('/^\d{6,30}$/D', $account)) $banks[] = compact('bank','account','holder');
    }
    if (!$banks) return ['mode'=>'unavailable'];
    $qris = setting('DONASI_QRIS_URL');
    $result = ['mode'=>'live','banks'=>$banks];
    $parsed = parse_url($qris);
    if (filter_var($qris,FILTER_VALIDATE_URL) && ($parsed['scheme'] ?? '') === 'https' && !isset($parsed['user']) && !isset($parsed['pass'])) $result['qris'] = $qris;
    return $result;
}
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
