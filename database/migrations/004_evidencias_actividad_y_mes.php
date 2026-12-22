<?php
declare(strict_types=1);

return static function (PDO $db, string $dbName): void {
    $hasCol = $db->prepare(
        'SELECT 1 FROM information_schema.columns
         WHERE table_schema = ? AND table_name = ? AND column_name = ?'
    );

    $hasCol->execute([$dbName, 'pme_evidencias', 'actividad_id']);
    if (!$hasCol->fetchColumn()) {
        $db->exec(
            'ALTER TABLE pme_evidencias
             ADD COLUMN actividad_id BIGINT UNSIGNED NULL AFTER resultado_id,
             ADD INDEX ix_evidencia_actividad118 (actividad_id),
             ADD CONSTRAINT fk_evidencia_actividad118 FOREIGN KEY (actividad_id) REFERENCES pme_actividades(id)'
        );
    }

    $hasCol->execute([$dbName, 'pme_evidencias', 'mes']);
    if (!$hasCol->fetchColumn()) {
        $db->exec(
            'ALTER TABLE pme_evidencias
             ADD COLUMN mes TINYINT UNSIGNED NULL CHECK (mes IS NULL OR mes BETWEEN 1 AND 12)'
        );
    }
};
