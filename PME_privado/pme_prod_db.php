<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function pmeDb(): PDO
{
    $fileCfg = [];
    $file = PME_PRIVADO_DIR . '/database_prod.php';
    if (is_file($file)) {
        $loaded = require $file;
        if (is_array($loaded)) {
            $fileCfg = $loaded;
        }
    }

    $host = pmeEnv('DB_PROD_HOST', (string) ($fileCfg['host'] ?? '127.0.0.1'));
    $port = pmeEnv('DB_PROD_PORT', (string) ($fileCfg['port'] ?? '3306'));
    $database = pmeEnv('DB_PROD_DATABASE', (string) ($fileCfg['database'] ?? 'pme_katoki_prod'));
    $username = pmeEnv('DB_PROD_USERNAME', (string) ($fileCfg['username'] ?? ''));
    $password = pmeEnvOrEmpty('DB_PROD_PASSWORD', (string) ($fileCfg['password'] ?? ''));
    $charset = pmeEnv('DB_PROD_CHARSET', (string) ($fileCfg['charset'] ?? 'utf8mb4'));

    if ($database === '' || $host === '' || $username === '') {
        throw new RuntimeException('Configuracion de base de datos incompleta.');
    }

    return new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset={$charset}",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}
