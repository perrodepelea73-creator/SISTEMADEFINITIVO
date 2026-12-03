<?php
declare(strict_types=1);

/**
 * GreenTrack - PostgreSQL en Aiven.
 * En Render configura DB_HOST, DB_PORT, DB_NAME, DB_USER y DB_PASSWORD.
 * SSL se activa por defecto para Aiven (DB_SSL=require).
 */
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $host = getenv('DB_HOST') ?: '';
    $port = getenv('DB_PORT') ?: '11242';
    $name = getenv('DB_NAME') ?: 'defaultdb';
    $user = getenv('DB_USER') ?: 'avnadmin';
    $pass = getenv('DB_PASSWORD') ?: '';
    $sslmode = getenv('DB_SSL') ?: 'require';

    if ($host === '' || $pass === '') {
        throw new RuntimeException('Faltan DB_HOST o DB_PASSWORD en las variables de Render.');
    }
    $dsn = "pgsql:host={$host};port={$port};dbname={$name};sslmode={$sslmode}";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
