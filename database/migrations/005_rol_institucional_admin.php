<?php
declare(strict_types=1);

return static function (PDO $db, string $dbName): void {
    $stmt = $db->prepare('SELECT id FROM pme_roles WHERE codigo = ?');
    $stmt->execute(['institucional_admin']);
    $roleId = $stmt->fetchColumn();

    if (!$roleId) {
        $ins = $db->prepare('INSERT INTO pme_roles (codigo, nombre, activo) VALUES (?, ?, 1)');
        $ins->execute(['institucional_admin', 'Administrador Institucional']);
        $roleId = (int) $db->lastInsertId();
    } else {
        $roleId = (int) $roleId;
    }

    $perm = $db->prepare(
        'INSERT IGNORE INTO pme_permisos_rol (rol_id, modulo, accion) VALUES (?, ?, ?)'
    );
    foreach ([['dashboard', 'read'], ['seguridad', 'read'], ['seguridad', 'manage']] as [$mod, $acc]) {
        $perm->execute([$roleId, $mod, $acc]);
    }
};
