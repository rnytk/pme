<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/pme_qa_db.php';
try {
 $db=pmeDb();$db->beginTransaction();
 $email='qa5_admin@katoki.local';
 $q=$db->prepare('SELECT id FROM pme_usuarios WHERE correo=?');$q->execute([$email]);if($q->fetch())throw new RuntimeException('La cuenta ya existe. No se cambio la clave.');
 foreach(['qa5_admin'=>['read','create'],'qa5_lector'=>['read']] as $code=>$actions){
 $db->prepare('INSERT INTO pme_roles(codigo,nombre) VALUES (?,?)')->execute([$code,$code]);$id=$db->lastInsertId();
 foreach($actions as $a)$db->prepare('INSERT INTO pme_permisos_rol(rol_id,modulo,accion) VALUES (?,?,?)')->execute([$id,'qa5_usuarios',$a]);
 if($code==='qa5_admin')$admin=$id;
 }
 $pw=bin2hex(random_bytes(16));$db->prepare('INSERT INTO pme_usuarios(correo,nombre,password_hash) VALUES (?,?,?)')->execute([$email,'Administrador temporal QA5',password_hash($pw,PASSWORD_DEFAULT)]);$uid=$db->lastInsertId();
 $db->prepare("INSERT INTO pme_asignaciones(usuario_id,rol_id,alcance,unidad_id) VALUES (?,?,'institucional',NULL)")->execute([$uid,$admin]);
 $db->prepare('INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id) VALUES (NULL,?,?,?)')->execute(['qa5_instalar','pme_usuarios',$uid]);$db->commit();echo "Correo: $email\nClave temporal: $pw\nNo comparta la clave.\n";
}catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();fwrite(STDERR, "No se completo la instalacion. No se modificaron cuentas existentes.\n");exit(1);}
