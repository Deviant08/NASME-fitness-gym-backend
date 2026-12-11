<?php
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    // .env is supported for local development only. Production secrets should
    // be injected by the hosting platform's environment/secret manager.
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \\t\\\"'");
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

function envFirst(array $keys, string $fallback = ''): string {
    foreach ($keys as $key) {
        $value = getenv($key);
        if ($value !== false && $value !== '') return $value;
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') return (string)$_ENV[$key];
    }
    return $fallback;
}

function parseMysqlUrl(string $url): ?array {
    $parts = parse_url($url);
    if (!$parts || empty($parts['host']) || empty($parts['user']) || !isset($parts['pass']) || empty($parts['path'])) return null;
    return [
        'host' => $parts['host'],
        'port' => (string)($parts['port'] ?? '3306'),
        'user' => urldecode($parts['user']),
        'pass' => urldecode($parts['pass']),
        'name' => ltrim($parts['path'], '/'),
    ];
}

function dbConfig(): array {
    $url = envFirst(['MYSQL_URL', 'DATABASE_URL', 'MYSQL_PRIVATE_URL', 'MYSQL_PUBLIC_URL']);
    $fromUrl = $url !== '' ? parseMysqlUrl($url) : null;
    $cfg = [
        'host' => envFirst(['MYSQLHOST', 'DB_HOST', 'MYSQL_HOST'], $fromUrl['host'] ?? ''),
        'port' => envFirst(['MYSQLPORT', 'DB_PORT', 'MYSQL_PORT'], $fromUrl['port'] ?? '3306'),
        'user' => envFirst(['MYSQLUSER', 'DB_USER', 'MYSQL_USER'], $fromUrl['user'] ?? ''),
        'pass' => envFirst(['MYSQLPASSWORD', 'DB_PASS', 'MYSQL_PASSWORD'], $fromUrl['pass'] ?? ''),
        'name' => envFirst(['MYSQLDATABASE', 'DB_NAME', 'MYSQL_DATABASE'], $fromUrl['name'] ?? ''),
    ];

    // Fail closed: never silently connect as MySQL root or to a guessed database.
    foreach ((['host', 'user', 'pass', 'name']) as $key) {
        if ($cfg[$key] === '') {
            throw new RuntimeException('Database configuration is incomplete. Set the database environment variables.');
        }
    }
    return $cfg;
}

function dbEnvReport(): array {
    $keys = ['MYSQLHOST','MYSQLPORT','MYSQLUSER','MYSQLPASSWORD','MYSQLDATABASE','MYSQL_URL','DATABASE_URL','MYSQL_PRIVATE_URL','DB_HOST','DB_USER','DB_NAME'];
    $present = [];
    foreach ($keys as $key) $present[$key] = envFirst([$key]) !== '';
    return ['vars_present' => $present];
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $cfg = dbConfig();
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']);
        $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    }
    return $pdo;
}
