<?php
$envFile = dirname(__DIR__) . '/.env';
$legacyEnvFile = dirname(__DIR__) . '/env';

if (!file_exists($envFile) && file_exists($legacyEnvFile)) {
    $envFile = $legacyEnvFile;
}

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($trimmed === '' || $trimmed[0] === '#') {
            continue;
        }

        $separatorPos = strpos($line, '=');
        if ($separatorPos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $separatorPos));
        $value = trim(substr($line, $separatorPos + 1));

        if (strlen($value) >= 2) {
            $firstChar = $value[0];
            $lastChar = $value[strlen($value) - 1];

            if (($firstChar === '"' && $lastChar === '"') || ($firstChar === "'" && $lastChar === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if (!isset($_ENV[$key]) && getenv($key) === false) {
            $_ENV[$key] = $value;
        }
    }
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$hostWithoutPort = explode(':', $host)[0];
$localHosts = ['localhost', '127.0.0.1', '::1'];

$appEnv = strtolower($_ENV['APP_ENV'] ?? '');
$localEnvs = ['local', 'development', 'dev'];
$isLocalByEnv = in_array($appEnv, $localEnvs, true);
$isLocalByHost = in_array($hostWithoutPort, $localHosts, true);

define('IS_LOCAL', $isLocalByEnv || $isLocalByHost);

$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && stripos((string) $_SERVER['HTTP_X_FORWARDED_PROTO'], 'https') !== false)
);
$scheme = $isHttps ? 'https' : 'http';

$configuredBaseUrl = $_ENV['BASE_URL'] ?? '';
$configuredBasePath = '';
if ($configuredBaseUrl !== '') {
    $parsed = parse_url($configuredBaseUrl);
    $configuredBasePath = isset($parsed['path']) ? rtrim($parsed['path'], '/') : '';
}

$dynamicBaseUrl = $scheme . '://' . $host . $configuredBasePath;

if (IS_LOCAL) {
    // When app runs locally but is accessed through a public tunnel (e.g., ngrok),
    // keep local mode behavior while generating URLs for the current public host.
    if (!$isLocalByHost) {
        define('BASE_URL', $dynamicBaseUrl);
    } else {
        define('BASE_URL', $_ENV['BASE_URL'] ?? 'http://localhost/agl_dental');
    }
} else {
    define('BASE_URL', $_ENV['BASE_URL'] ?? 'https://' . $host);
}

define('APP_ENV', $_ENV['APP_ENV'] ?? (IS_LOCAL ? 'local' : 'production'));

if (IS_LOCAL) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(0);
}
