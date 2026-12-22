<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/pme_qa_db.php';
try {
    $db = pmeDb();
    $db->beginTransaction();
    $email = 'qa_pme@katoki.local';
    $q = $db->prepare('SELECT id FROM pme_usuarios WHERE correo=?'); $q->execute([$email]);
    if ($q->fetch()) { throw new RuntimeException('La cuenta QA ya existe. No se ha cambiado su clave.'); }
    $q = $db->prepare('SELECT id FROM pme_roles WHERE codigo=?'); $q->execute(['qa_lectura']);
    if ($q->fetch()) { throw new RuntimeException('El rol QA ya existe; revise antes de continuar.'); }
    $db->prepare('INSERT INTO pme_roles(codigo,nombre) VALUES (?,?)')->execute(['qa_lectura','QA - Lectura']);
    $role = $db->lastInsertId();
    $db->prepare('INSERT INTO pme_permisos_rol(rol_id,modulo,accion) VALUES (?,?,?)')->execute([$role,'dashboard','read']);
    $password = bin2hex(random_bytes(16));
    $db->prepare('INSERT INTO pme_usuarios(correo,nombre,password_hash) VALUES (?,?,?)')->execute([$email,'Usuario temporal QA',password_hash($password,PASSWORD_DEFAULT)]);
    $user = $db->lastInsertId();
    $db->prepare("INSERT INTO pme_asignaciones(usuario_id,rol_id,alcance,unidad_id) VALUES (?,?,'institucional',NULL)")->execute([$user,$role]);
    $db->prepare('INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id) VALUES (?,?,?,?)')->execute([null,'crear_usuario_qa','pme_usuarios',$user]);
    $db->commit();
    echo "Cuenta temporal creada.\nCorreo: $email\nClave temporal: $password\nGuarde la clave de forma privada. No envie capturas de esta pantalla.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, "No se pudo crear la cuenta. No se aplicaron cambios de esta operacion.\n");
    if ($e instanceof RuntimeException && !($e instanceof PDOException)) fwrite(STDERR,$e->getMessage()."\n");
    exit(1);
}
