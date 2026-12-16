<?php
// Keep environment-specific credentials outside version control.
$localConfig = __DIR__ . '/db.local.php';
$config = is_file($localConfig) ? require $localConfig : [];
if (!is_array($config)) {
    error_log('KlubHub: invalid local database configuration.');
    http_response_code(500);
    exit('Pogreška pri konfiguraciji baze podataka.');
}

$setting = static function (string $name, $default = null) use ($config) {
    $value = getenv($name);
    return $value !== false ? $value : ($config[$name] ?? $default);
};

$dbHost = $setting('DB_HOST', 'localhost');
$dbPort = $setting('DB_PORT', '3307');
$dbName = $setting('DB_NAME', 'logiranje2');
$dbUser = $setting('DB_USER');
$dbPass = $setting('DB_PASSWORD');

if ($dbUser === null || $dbUser === '' || $dbPass === null) {
    error_log('KlubHub: database credentials are not configured.');
    http_response_code(500);
    exit('Baza podataka nije konfigurirana.');
}

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;port=$dbPort;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('KlubHub: database connection failed.');
    http_response_code(500);
    exit('Pogreška pri spajanju na bazu podataka.');
}
