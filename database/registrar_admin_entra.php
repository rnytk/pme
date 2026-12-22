<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo ejecucion por CLI.');
}

require_once dirname(__DIR__) . '/PME_privado/pme_qa_db.php';
require_once dirname(__DIR__) . '/PME_privado/entra/oidc70.php';

if (($argc ?? 0) < 4) {
    fwrite(STDERR, "Uso: php database/registrar_admin_entra.php <correo> <nombre> <entra_object_id_uuid>\n");
    exit(1);
}

$correo = trim((string) $argv[1]);
$nombre = trim((string) $argv[2]);
$oid = strtolower(trim((string) $argv[3]));

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Correo invalido.\n");
    exit(1);
}
if ($nombre === '') {
    fwrite(STDERR, "Nombre requerido.\n");
    exit(1);
}
if (!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D', $oid)) {
    fwrite(STDERR, "entra_object_id debe ser un UUID valido (Object ID en Entra ID).\n");
    exit(1);
}

try {
    $db = pmeDb();
    $db->beginTransaction();

    $roleStmt = $db->prepare('SELECT id FROM pme_roles WHERE codigo = ? AND activo = 1 FOR UPDATE');
    $roleStmt->execute(['institucional_admin']);
    $roleId = $roleStmt->fetchColumn();
    if (!$roleId) {
        throw new RuntimeException('Falta el rol institucional_admin. Ejecuta primero: php database/migrate.php');
    }

    $userStmt = $db->prepare('SELECT id FROM pme_usuarios WHERE correo = ? OR (entra_tenant_id = ? AND entra_object_id = ?) FOR UPDATE');
    $userStmt->execute([$correo, TENANT70, $oid]);
    $userId = $userStmt->fetchColumn();

    if ($userId) {
        $upd = $db->prepare('UPDATE pme_usuarios SET nombre = ?, password_hash = NULL, entra_tenant_id = ?, entra_object_id = ?, activo = 1 WHERE id = ?');
        $upd->execute([$nombre, TENANT70, $oid, (int) $userId]);
        $userId = (int) $userId;
    } else {
        $ins = $db->prepare('INSERT INTO pme_usuarios (correo, nombre, password_hash, entra_tenant_id, entra_object_id, activo) VALUES (?, ?, NULL, ?, ?, 1)');
        $ins->execute([$correo, $nombre, TENANT70, $oid]);
        $userId = (int) $db->lastInsertId();
    }

    $asig = $db->prepare(
        "INSERT INTO pme_asignaciones (usuario_id, rol_id, unidad_id, alcance, activo)
         VALUES (?, ?, NULL, 'institucional', 1)
         ON DUPLICATE KEY UPDATE activo = 1"
    );
    $asig->execute([$userId, (int) $roleId]);

    $db->commit();
    echo "Usuario administrador Entra registrado correctamente (ID {$userId}) para tenant " . TENANT70 . ".\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
