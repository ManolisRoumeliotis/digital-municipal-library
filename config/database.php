<?php

declare(strict_types=1);

/**
 * Project: Digital Municipal Library
 * Module: CN5006
 * Purpose: Secure, portable PDO database connection.
 */

function getDatabaseConnection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $configFile = __DIR__ . '/database.local.json';
    $raw = @file_get_contents($configFile);

    if ($raw === false) {
        throw new RuntimeException('Local database configuration is unavailable.');
    }

    try {
        $config = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException('Local database configuration is invalid.', 0, $e);
    }

    if (!is_array($config)) {
        throw new RuntimeException('Local database configuration is invalid.');
    }

    $host = $config['host'] ?? null;
    $port = $config['port'] ?? null;
    $database = $config['database'] ?? null;
    $username = $config['username'] ?? null;
    $passwordFile = getenv('LIBRARY_DB_PASSWORD_FILE') ?: ($config['password_file'] ?? null);

    if (!is_string($host) || !preg_match('/\A[A-Za-z0-9._:-]+\z/', $host)
        || !is_int($port) || $port < 1 || $port > 65535
        || !is_string($database) || !preg_match('/\A[A-Za-z0-9_]+\z/', $database)
        || !is_string($username) || trim($username) === ''
        || !is_string($passwordFile) || trim($passwordFile) === ''
        || str_contains($passwordFile, "\0") || str_contains($passwordFile, '://')) {
        throw new RuntimeException('Local database configuration is invalid.');
    }

    $password = @file_get_contents($passwordFile);

    if ($password === false || trim($password) === '') {
        throw new RuntimeException('Database credentials are unavailable.');
    }

    $password = trim($password);
    $charset = 'utf8mb4';
    $dsn = "mysql:host={$host};port={$port};"
        . "dbname={$database};charset={$charset}";

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_PERSISTENT => false
    ];

    $pdo = new PDO($dsn, $username, $password, $options);

    return $pdo;
}
