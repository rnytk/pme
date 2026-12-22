<?php
declare(strict_types=1);
// QA82: QA118 - acceso institucional, institutional scope only.
function autorizacion82QA(array $identity): ?array {
    if (isset($identity['tid']) && $identity['tid'] !== TENANT70) return null;
    if (!is_string($identity['oid'] ?? null) || trim($identity['oid']) === '' || !is_int($identity['until'] ?? null) || $identity['until'] <= time()) return null;
    require_once dirname(__DIR__) . '/pme_qa_db.php';
    $db = pmeDb();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== PME_DB_NAME) throw new RuntimeException('Base inesperada');
    $s = $db->prepare('SELECT id,nombre FROM pme_usuarios WHERE entra_tenant_id=? AND entra_object_id=? AND activo=1 AND password_hash IS NULL');
    $s->execute([TENANT70,$identity['oid']]);
    $users=$s->fetchAll(PDO::FETCH_ASSOC);
    if(count($users)!==1) return null;
    $u=$users[0];
    $s=$db->prepare("SELECT DISTINCT p.modulo,p.accion FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE a.usuario_id=? AND a.activo=1 AND r.activo=1 AND a.alcance='institucional' AND a.unidad_id IS NULL AND r.codigo NOT LIKE 'qa%' AND ((p.modulo='dashboard' AND p.accion='read') OR (p.modulo='seguridad' AND p.accion IN ('read','manage'))) ORDER BY p.modulo,p.accion");
    $s->execute([$u['id']]);
    $u['permisos']=array_map(static fn(array $p):string=>$p['modulo'].':'.$p['accion'],$s->fetchAll(PDO::FETCH_ASSOC));
    return in_array('dashboard:read',$u['permisos'],true)?$u:null;
}
