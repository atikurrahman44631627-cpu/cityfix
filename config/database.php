<?php

function local_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $localConfigPath = __DIR__ . '/local.php';
    $config = is_file($localConfigPath) ? require $localConfigPath : [];
    if (!is_array($config)) {
        throw new RuntimeException('Local settings must be returned as an array.');
    }

    return $config;
}

function admin_setup_token(): string
{
    $environmentToken = getenv('CITYFIX_ADMIN_SETUP_TOKEN');
    if ($environmentToken !== false && $environmentToken !== '') {
        return $environmentToken;
    }

    $token = local_config()['admin_setup_token'] ?? '';
    return is_string($token) ? $token : '';
}

function database(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $localConfig = local_config();
    $host = getenv('DB_HOST') ?: ($localConfig['host'] ?? '127.0.0.1');
    $name = getenv('DB_NAME') ?: ($localConfig['name'] ?? 'cityfix');
    $user = getenv('DB_USER') ?: ($localConfig['user'] ?? 'root');
    $password = getenv('DB_PASSWORD') ?: ($localConfig['password'] ?? '');
    $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

    $connection = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $connection;
}
