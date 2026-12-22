<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo ejecucion por CLI.');
}

require_once dirname(__DIR__) . '/PME_privado/pme_qa_db.php';

$statusOnly = in_array('--status', $argv ?? [], true);

try {
    $db = pmeDb();
    $dbName = (string) $db->query('SELECT DATABASE()')->fetchColumn();
    if ($dbName === '') {
        throw new RuntimeException('No hay una base de datos seleccionada.');
    }

    $db->exec(
        'CREATE TABLE IF NOT EXISTS pme_migraciones (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            nombre VARCHAR(190) NOT NULL,
            ejecutado_en TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
            PRIMARY KEY (id),
            UNIQUE KEY uq_migracion_nombre (nombre)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci'
    );

    $executed = array_flip(
        $db->query('SELECT nombre FROM pme_migraciones ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)
    );

    $files = glob(__DIR__ . '/migrations/*.php') ?: [];
    sort($files, SORT_STRING);

    if ($files === []) {
        echo "No se encontraron archivos de migracion en database/migrations/.\n";
        exit(0);
    }

    if ($statusOnly) {
        echo "Base de datos: {$dbName}\n";
        foreach ($files as $file) {
            $name = basename($file);
            $state = isset($executed[$name]) ? '[EJECUTADA]' : '[PENDIENTE]';
            echo "  {$state} {$name}\n";
        }
        exit(0);
    }

    $applied = 0;
    foreach ($files as $file) {
        $name = basename($file);
        if (isset($executed[$name])) {
            continue;
        }
        $migration = require $file;
        if (!is_callable($migration)) {
            throw new RuntimeException("La migracion {$name} debe retornar un callable.");
        }
        echo "Ejecutando {$name}...\n";
        $migration($db, $dbName);
        $stmt = $db->prepare('INSERT INTO pme_migraciones (nombre) VALUES (?)');
        $stmt->execute([$name]);
        $applied++;
    }

    if ($applied === 0) {
        echo "Sin migraciones pendientes en {$dbName}.\n";
    } else {
        echo "Listo: {$applied} migracion(es) aplicada(s) en {$dbName}.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error en migracion: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
