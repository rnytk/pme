<?php
declare(strict_types=1);

return static function (PDO $db, string $dbName): void {
    $stmt = $db->prepare(
        'SELECT 1 FROM information_schema.columns
         WHERE table_schema = ? AND table_name = ? AND column_name = ?'
    );
    $stmt->execute([$dbName, 'pme_asignaciones', 'activo']);
    if (!$stmt->fetchColumn()) {
        $db->exec('ALTER TABLE pme_asignaciones ADD COLUMN activo BOOLEAN NOT NULL DEFAULT TRUE');
    }
};
