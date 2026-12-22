<?php
declare(strict_types=1);
// Resolve scopes using active institutional units only. Never trust client unit IDs.
function s89scope(array $units,array $grants):array {
 $valid=[];foreach($units as $r){if((int)$r['activo']===1&&str_starts_with($r['codigo'],'INST_'))$valid[(int)$r['id']]=$r;}
 $out=[];foreach($grants as $g){$scope=$g['alcance'];$root=(int)($g['unidad_id']??0);
 if($scope==='institucional'&&$g['unidad_id']===null){foreach($valid as $id=>$r)$out[$id]=true;continue;}
 if(!isset($valid[$root])||!in_array($scope,['unidad','subarbol'],true))continue;
 $seen=[$root=>true];if($scope==='subarbol'){do{$changed=false;foreach($valid as $id=>$r){if(!isset($seen[$id])&&isset($seen[(int)$r['padre_id']])){$seen[$id]=true;$changed=true;}}}while($changed);}
 $out+=$seen;
 }return $out;
}
function s89identity(PDO $db,array $identity):?array{
 if(!is_string($identity['oid']??null)||!is_int($identity['until']??null)||$identity['until']<=time())return null;
 $u=q($db,'SELECT id,nombre FROM pme_usuarios WHERE entra_tenant_id=? AND entra_object_id=? AND activo=1 AND password_hash IS NULL',[TENANT70,$identity['oid']])->fetchAll(PDO::FETCH_ASSOC);if(count($u)!==1)return null;$u=$u[0];
 $grants=q($db,"SELECT a.alcance,a.unidad_id FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE a.usuario_id=? AND a.activo=1 AND r.activo=1 AND r.codigo NOT LIKE 'qa%' AND p.modulo='dashboard' AND p.accion='read'",[$u['id']])->fetchAll();if(!$grants)return null;
 $u['scope']=s89scope(q($db,'SELECT id,padre_id,codigo,activo FROM pme_unidades')->fetchAll(),$grants);$u['r18']=r18scopes($db,(int)$u['id']);$u['write']=$u['r18']['poa:write']??[];return $u;
}
// Write is granted only by an explicit active assignment to the exact unit.
function s91write(PDO $db,int $actor):array {
 $rows=q($db,"SELECT DISTINCT n.id FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id JOIN pme_unidades n ON n.id=a.unidad_id JOIN pme_usuarios u ON u.id=a.usuario_id WHERE a.usuario_id=? AND u.activo=1 AND u.entra_tenant_id=? AND u.entra_object_id IS NOT NULL AND u.password_hash IS NULL AND a.activo=1 AND a.alcance='unidad' AND r.activo=1 AND LEFT(r.codigo,14)='institucional_' AND p.modulo='poa' AND p.accion='write' AND n.activo=1 AND n.modalidad='propio' AND LEFT(n.codigo,5)='INST_' AND EXISTS (SELECT 1 FROM pme_permisos_rol d WHERE d.rol_id=r.id AND d.modulo='dashboard' AND d.accion='read')",[$actor,TENANT70])->fetchAll();
 return array_fill_keys(array_map('intval',array_column($rows,'id')),true);
}
function s91canWrite(array $scope,int $unit):bool{return isset($scope[$unit]);}
function s89can(array $scope,int $uid):bool{return isset($scope[$uid]);}
function s89url(string $suffix=''):string{return '/auth/index.php?ambiente=produccion'.$suffix;}
function s89page(string $title,string $body):never{
 header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
 echo '<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).'</title><style> *{box-sizing:border-box}body{background:#0b1220;color:#edf3fa;font:15px/1.5 Segoe UI,Arial,sans-serif;margin:0}header,main{max-width:1200px;margin:auto;padding:24px}header{border-bottom:1px solid #34465f}section{background:#111c2e;border:1px solid #34465f;border-radius:12px;padding:20px;margin:16px 0;overflow:auto}a{color:#9bcaff}small,p{color:#bdc9da}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #34465f}button,input,select{background:#17243a;color:#edf3fa;border:1px solid #43566d;border-radius:6px;padding:9px;margin:4px}button{cursor:pointer}label{display:inline-block}h1,h2{margin:0 0 12px}</style><header>Cooperativa Kato-Ki R.L. · PME Gerencial</header><main><h1>'.h($title).'</h1>'.$body.'</main></html>';exit;
}
function s89portal(PDO $db,array $u,string $csrf):never{
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(403);exit('Consulta únicamente');}
 if(in_array($_GET['mod']??'',['','dashboard'],true)&&!isset($_GET['plan'])&&($_GET['vista22']??'')!=='operativa'&&r22eligible($db,$u))render90($u,$csrf,r22render($db,$u,false),'dashboard',false);
 $ids=array_keys($u['r18']['poa:read']??[]);$plans=[];
 if($ids){$marks=implode(',',array_fill(0,count($ids),'?'));$plans=q($db,"SELECT p.id,p.unidad_id,p.anio,p.objetivo_general,u.nombre,u.modalidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE u.activo=1 AND LEFT(u.codigo,5)='INST_' AND p.unidad_id IN ($marks) ORDER BY p.anio DESC,u.nombre",$ids)->fetchAll();}
 $raw=$_GET['plan']??null;$selected=null;if($raw!==null){$id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);foreach($plans as $p)if((int)$p['id']===$id)$selected=$p;if(!$selected){http_response_code(403);exit('POA no autorizado');}}
 $month=filter_var($_GET['mes']??date('n'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]])?:1;
 ob_start();if(!empty($u['r18']['notificaciones:read']))echo alerts118($db,r18routeUser($u,'notificaciones:read'),false);?><p><?=h($u['nombre'])?> · Consulta autorizada. La edición requiere permiso explícito sobre una unidad propia.</p><section><h2>POA autorizados</h2><table><tr><th>Ejercicio</th><th>Unidad</th><th>Acción</th></tr><?php foreach($plans as $p):?><tr><td><?=h($p['anio'])?></td><td><?=h($p['nombre'])?></td><td><a href="<?=h(s89url('&plan='.(int)$p['id']))?>">Consultar</a></td></tr><?php endforeach;?></table><?php if(!$plans):?><p>Sin POA registrados dentro de su permiso de consulta de planificación.</p><?php endif;?></section><?php if($selected):?><section><h2><?=h($selected['nombre'])?> · <?=h($selected['anio'])?></h2><p><?=h($selected['objetivo_general'])?></p><?php if($selected['modalidad']==='propio'):$d=p84rows($db,(int)$selected['id']);$note=pme53tree($d,$month)['nota'];?><form method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="plan" value="<?=(int)$selected['id']?>"><label>Mes <select name="mes"><?php for($m=1;$m<=12;$m++):?><option value="<?=$m?>" <?=$m===$month?'selected':''?>><?=$m?></option><?php endfor;?></select></label><button>Consultar</button></form><p>Nota mensual: <?= $note===null?'Sin datos completos':h(number_format($note,2)).'%' ?></p><?php foreach(['objetivos'=>'Objetivos específicos','resultados'=>'Resultados','actividades'=>'Actividades','hitos'=>'Hitos'] as $k=>$label):?><h3><?=h($label)?></h3><ul><?php foreach($d[$k] as $r):?><li><?=h($r['nombre'])?></li><?php endforeach;?></ul><?php endforeach;?><?php else:?><p>Detalle consolidado restringido hasta validar visibilidad de sus componentes.</p><?php endif;?></section><?php endif; render90($u,$csrf,'<header class="pme-heading"><h1>'.h(r23brand($db)['consulta_titulo']).'</h1></header>'.ob_get_clean(),'dashboard',false);
}
function s89admin(PDO $db,array $u,string $csrf):never{
 if(!m74allowed($u,'manage')){http_response_code(403);exit;}
 if($_SERVER['REQUEST_METHOD']==='POST'){
  try{$db->beginTransaction();
  q($db,"SELECT id FROM pme_roles WHERE codigo='institucional_admin' FOR UPDATE");
  if(!q($db,"SELECT 1 FROM pme_usuarios u JOIN pme_asignaciones a ON a.usuario_id=u.id JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE u.id=? AND u.activo=1 AND a.activo=1 AND a.alcance='institucional' AND a.unidad_id IS NULL AND r.activo=1 AND r.codigo='institucional_admin' AND p.modulo='seguridad' AND p.accion='manage'",[$u['id']])->fetchColumn())throw new DomainException('Autorización no vigente.');
  $op=$_POST['op']??'';
  if($op==='assign'){$uid=m75id('usuario');$rid=m75id('rol');$unit=m75id('unidad');$scope=$_POST['alcance']??'';if(!in_array($scope,['unidad','subarbol'],true))throw new DomainException('Alcance inválido.');m75user($db,$uid,$u['id']);$r=m75role($db,$rid);if(!(int)$r['activo']||!r18roleAllowed($db,$rid))throw new DomainException('Seleccione un rol activo de consulta o edición POA.');if(!q($db,"SELECT id FROM pme_unidades WHERE id=? AND activo=1 AND LEFT(codigo,5)='INST_' FOR UPDATE",[$unit])->fetchColumn())throw new DomainException('Unidad inválida.');q($db,'INSERT INTO pme_asignaciones(usuario_id,rol_id,unidad_id,alcance,activo) VALUES (?,?,?,?,1)',[$uid,$rid,$unit,$scope]);$id=$db->lastInsertId();$detail=['usuario'=>$uid,'rol'=>$rid,'unidad'=>$unit,'alcance'=>$scope];}
  elseif($op==='revoke'){$id=m75id('id');$r=q($db,"SELECT usuario_id FROM pme_asignaciones WHERE id=? AND alcance IN ('unidad','subarbol') FOR UPDATE",[$id])->fetch();if(!$r)throw new DomainException('Asignación inválida.');m75user($db,(int)$r['usuario_id'],$u['id']);q($db,'UPDATE pme_asignaciones SET activo=0 WHERE id=?',[$id]);$detail=['activo'=>0];}
  else throw new DomainException('Operación inválida.');
  q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$u['id'],'alcance89_'.$op,'pme_asignaciones',(string)$id,json_encode($detail,JSON_THROW_ON_ERROR)]);$db->commit();$_SESSION['qa118_s89flash']='Cambios guardados.';
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['qa118_s89flash']=$e instanceof DomainException?$e->getMessage():'No se guardaron los cambios.';}
  header('Location: '.s89url('&mod=alcances'),true,303);exit;
 }
 $users=q($db,"SELECT id,nombre FROM pme_usuarios WHERE entra_tenant_id=? AND password_hash IS NULL AND entra_object_id IS NOT NULL AND id<>? ORDER BY nombre",[TENANT70,$u['id']])->fetchAll();$roles=q($db,"SELECT r.id,r.nombre FROM pme_roles r WHERE r.activo=1 AND r.codigo LIKE 'institucional_%' AND r.codigo<>'institucional_admin' AND EXISTS (SELECT 1 FROM pme_permisos_rol p WHERE p.rol_id=r.id AND p.modulo='dashboard' AND p.accion='read')")->fetchAll();$roles=array_values(array_filter($roles,fn($r)=>r18roleAllowed($db,(int)$r['id'])));$units=q($db,"SELECT id,nombre FROM pme_unidades WHERE activo=1 AND LEFT(codigo,5)='INST_' ORDER BY nombre")->fetchAll();$rows=q($db,"SELECT a.id,a.activo,a.alcance,u.nombre usuario,r.nombre rol,n.nombre unidad FROM pme_asignaciones a JOIN pme_usuarios u ON u.id=a.usuario_id JOIN pme_roles r ON r.id=a.rol_id JOIN pme_unidades n ON n.id=a.unidad_id WHERE a.alcance IN ('unidad','subarbol') ORDER BY u.nombre")->fetchAll();
 $flash=$_SESSION['qa118_s89flash']??'';unset($_SESSION['qa118_s89flash']);ob_start();?><p><a href="<?=h(s89url('&mod=mantenimiento'))?>">Volver a mantenimiento</a></p><p><?=h($flash)?></p><section><h2>Asignar permisos por unidad</h2><p>Seleccione un perfil de consulta o edición. Los responsables del POA pueden modificar únicamente la información de su unidad propia. Los gerentes y supervisores pueden consultar y, si su perfil lo autoriza, evaluar las unidades subordinadas. La evaluación requiere el alcance de unidad y subordinadas.</p><form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="s89"><input type="hidden" name="op" value="assign"><?php foreach(['usuario'=>['Colaborador',$users],'rol'=>['Rol',$roles],'unidad'=>['Unidad',$units]] as $key=>$data):?><label><?=h($data[0])?><select name="<?=$key?>" required><option value="">Seleccione</option><?php foreach($data[1] as $r):?><option value="<?=(int)$r['id']?>"><?=h($r['nombre'])?></option><?php endforeach;?></select></label><?php endforeach;?><label>Alcance <select name="alcance"><option value="unidad">Solo unidad</option><option value="subarbol">Unidad y subordinadas</option></select></label><button>Asignar</button></form></section><section><h2>Asignaciones por unidad</h2><table><tr><th>Colaborador</th><th>Rol</th><th>Unidad</th><th>Alcance</th><th>Estado</th></tr><?php foreach($rows as $r):?><tr><td><?=h($r['usuario'])?></td><td><?=h($r['rol'])?></td><td><?=h($r['unidad'])?></td><td><?=h($r['alcance'])?></td><td><?php if($r['activo']):?><form method="post"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="s89"><input type="hidden" name="op" value="revoke"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button>Revocar</button></form><?php else:?>Inactivo<?php endif;?></td></tr><?php endforeach;?></table></section><?php render90($u,$csrf,'<header class="pme-heading"><div class="pme-eyebrow">Centro de gestión institucional</div><h1>Permisos por unidad y subárbol</h1></header>'.ob_get_clean(),'alcances',true);
}

// R18: explicit per-assignment permissions. Legacy roles keep their established behavior until saved.
function r18catalog():array{return [
 'dashboard:read'=>'Consultar dashboard', 'poa:read'=>'Consultar planificación, fechas y presupuesto',
 'poa:write'=>'Crear y editar estructura, programación y presupuesto previsto',
 'monitoreo:write'=>'Registrar calificaciones mensuales', 'fechas:write'=>'Registrar fechas reales',
 'presupuesto:write'=>'Registrar gasto mensual', 'metas:write'=>'Programar y registrar avance de metas',
 'evaluacion:read'=>'Consultar evaluación y evidencias', 'poa:review'=>'Evaluar unidades subordinadas',
 'evidencias:write'=>'Adjuntar evidencias de unidad propia', 'evidencias:review'=>'Revisar evidencias subordinadas',
 'consolidacion:read'=>'Consultar consolidación gerencial', 'informes:poa'=>'Generar POA PDF',
 'informes:pdf'=>'Generar informes PDF personalizados', 'notificaciones:read'=>'Consultar notificaciones',
 'perfil:write'=>'Consultar y actualizar perfil y firma', 'seguridad:read'=>'Consultar roles y asignaciones (institucional)', 'auditoria:read'=>'Consultar auditoría (institucional)', 'versiones:read'=>'Consultar versiones del POA (institucional)'];}
function r18legacy(array $permissions):array{
 if(isset($permissions['acceso:personalizado']))return $permissions;
 if(!isset($permissions['dashboard:read']))return $permissions;
 foreach(['poa:read','evaluacion:read','consolidacion:read','informes:poa','informes:pdf','notificaciones:read','perfil:write'] as $key)$permissions[$key]=true;
 if(isset($permissions['poa:write']))foreach(['monitoreo:write','fechas:write','presupuesto:write','metas:write','evidencias:write'] as $key)$permissions[$key]=true;
 if(isset($permissions['poa:review']))$permissions['evidencias:review']=true;
 return $permissions;
}
function r18normalize($input):array{
 if(!is_array($input))throw new DomainException('Permisos inválidos.');
 $out=[];foreach($input as $key){if(!is_string($key)||!isset(r18catalog()[$key]))throw new DomainException('Permiso no admitido.');$out[$key]=true;}
 foreach(['poa:write','monitoreo:write','fechas:write','presupuesto:write','metas:write'] as $key)if(isset($out[$key])&&!isset($out['poa:read']))throw new DomainException('Los permisos de edición requieren consultar planificación.');
 foreach(['poa:review','evidencias:write','evidencias:review'] as $key)if(isset($out[$key])&&!isset($out['evaluacion:read']))throw new DomainException('Las operaciones de revisión y evidencias requieren consultar evaluación y evidencias.');
 return array_keys($out+['acceso:personalizado'=>true]);
}
function r18grantScopes(array $units,array $rows):array{
 $groups=[];foreach($rows as $r){$id=(int)$r['asignacion'];$groups[$id]['grant']=['alcance'=>$r['alcance'],'unidad_id'=>$r['unidad_id']];$groups[$id]['perm'][$r['modulo'].':'.$r['accion']]=true;}
 $out=[];foreach($groups as $g){$perms=r18legacy($g['perm']);if(!isset($perms['dashboard:read']))continue;$grant=$g['grant'];$scope=s89scope($units,[$grant]);foreach(r18catalog() as $key=>$label){if(!isset($perms[$key]))continue;
  if(in_array($key,['seguridad:read','auditoria:read','versiones:read'],true)){if($grant['alcance']==='institucional'&&$grant['unidad_id']===null)$out[$key]=['institutional'=>true];continue;}
  if(in_array($key,['poa:write','monitoreo:write','fechas:write','presupuesto:write','metas:write'],true)&&!isset($perms['poa:read']))continue;
  if(in_array($key,['poa:review','evidencias:write','evidencias:review'],true)&&!isset($perms['evaluacion:read']))continue;
  if(in_array($key,['poa:write','monitoreo:write','fechas:write','presupuesto:write','metas:write','evidencias:write'],true)){
   if($grant['alcance']!=='unidad')continue;$scope2=[];foreach($units as $unit)if(isset($scope[(int)$unit['id']])&&($unit['modalidad']??'')==='propio')$scope2[(int)$unit['id']]=true;
  }elseif(in_array($key,['poa:review','evidencias:review'],true)){if($grant['alcance']!=='subarbol')continue;$scope2=$scope;unset($scope2[(int)$grant['unidad_id']]);}
  else $scope2=$scope;
  if($key==='perfil:write'||$key==='notificaciones:read')$out[$key]=($out[$key]??[])+$scope2+['self'=>true];else $out[$key]=($out[$key]??[])+$scope2;
 }}return $out;
}
function r18scopes(PDO $db,int $actor):array{
 $rows=q($db,"SELECT a.id asignacion,a.alcance,a.unidad_id,p.modulo,p.accion FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id JOIN pme_usuarios u ON u.id=a.usuario_id WHERE a.usuario_id=? AND u.activo=1 AND u.entra_tenant_id=? AND u.entra_object_id IS NOT NULL AND u.password_hash IS NULL AND a.activo=1 AND r.activo=1 AND LEFT(r.codigo,14)='institucional_'",[$actor,TENANT70])->fetchAll();
 return r18grantScopes(q($db,'SELECT id,padre_id,codigo,activo,modalidad FROM pme_unidades')->fetchAll(),$rows);
}
function r18scope(PDO $db,int $actor,string $key):array{return r18scopes($db,$actor)[$key]??[];}
function r18op($op):string{return match($op){'nota'=>'monitoreo:write','fecha_real'=>'fechas:write','presupuesto_real'=>'presupuesto:write','meta_programa','meta_real','ind19_programa','ind19_retirar','ind20_pesos','ind19_real'=>'metas:write','crear','general','elemento'=>'poa:write',default=>'reservado'};}
function r18menuPerm(string $mod,bool $consejo=false):?string{return match($mod){'poa'=>'poa:read','evaluacion'=>'evaluacion:read','consolidacion'=>$consejo?'informes:poa':'consolidacion:read','pdf'=>'informes:pdf','perfil'=>'perfil:write','notificaciones'=>'notificaciones:read',default=>null};}
function r18routeUser(array $u,string $key):array{
 $scope=$u['r18'][$key]??[];if(!$scope){http_response_code(403);exit('Su rol no permite acceder a esta función.');}
 unset($scope['self']);$u['scope']=$scope;$u['write']=array_intersect_key($u['write']??[],$scope);return $u;
}
function r18roleAllowed(PDO $db,int $role):bool{
 $ps=q($db,'SELECT modulo,accion FROM pme_permisos_rol WHERE rol_id=?',[$role])->fetchAll();$keys=array_map(fn($p)=>$p['modulo'].':'.$p['accion'],$ps);
 return in_array('dashboard:read',$keys,true)&&!array_diff($keys,[...array_keys(r18catalog()),'acceso:personalizado'])&&!array_intersect($keys,['seguridad:read','auditoria:read','versiones:read']);
}

function r18ownScope(PDO $db,int $actor):array{$s=r18scopes($db,$actor);$out=s91write($db,$actor);foreach(['poa:write','monitoreo:write','fechas:write','presupuesto:write','metas:write','evidencias:write'] as $k)$out+=$s[$k]??[];return $out;}
function r18sessionInput(array $in):array{
 $idle=filter_var($in['inactividad']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>5,'max_range'=>120]]);
 $warn=filter_var($in['aviso']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5]]);
 if($idle===false||$warn===false||$warn>=$idle)throw new DomainException('Indique inactividad de 5 a 120 minutos y aviso de 1 a 5 minutos, inferior a la inactividad.');
 return ['inactividad'=>$idle,'aviso'=>$warn];
}
function r18sessionPolicy(PDO $db):array{
 $default=['inactividad'=>30,'aviso'=>2];
 try{$v=read118($db,'inst_sesion118');return $v?r18sessionInput($v):$default;}catch(Throwable $e){error_log('PME R18: politica de sesion no disponible');return ['inactividad'=>5,'aviso'=>1];}
}
function r18until(int $now,int $absolute,int $idle):int{return min($now+$idle*60,$absolute);}
function r18sessionUI(PDO $db,string $csrf):string{
 $v=r18sessionPolicy($db);return '<section class="panel"><h2>Sesión y seguridad</h2><p>Política de inactividad en Producción. El límite absoluto de autenticación y el vencimiento de Microsoft Entra ID permanecen protegidos. La nueva política se aplica al renovar o iniciar una navegación válida.</p><form method="post" class="m74form">'.m75fields($csrf,'sesion_guardar').'<label>Inactividad máxima (min)<input name="inactividad" type="number" min="5" max="120" required value="'.h($v['inactividad']).'"></label><label>Aviso previo (min)<input name="aviso" type="number" min="1" max="5" required value="'.h($v['aviso']).'"></label><button>Guardar política</button></form><p>El servidor PHP o Microsoft pueden imponer un vencimiento anterior. La renovación no modifica el vencimiento del token.</p><div class="p116tools" style="justify-content:flex-start;gap:12px;align-items:center;flex-wrap:wrap"><button type="button" id="r18sessionTest">Probar renovación ahora</button><output id="r18sessionResult" role="status" aria-live="polite">Sin comprobación en esta pantalla.</output></div></section>';
}

function r18institutional(array $u,string $permission):bool{return !empty($u['r18'][$permission]['institutional']);}
function r18securityView(PDO $db,array $u):string{
 if(!r18institutional($u,'seguridad:read')){http_response_code(403);exit('Consulta institucional no autorizada.');}
 $roles=q($db,"SELECT r.id,r.nombre,r.codigo,r.activo,p.modulo,p.accion FROM pme_roles r LEFT JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE LEFT(r.codigo,14)='institucional_' ORDER BY r.nombre,p.modulo,p.accion")->fetchAll();
 $group=[];foreach($roles as $r){$id=(int)$r['id'];$group[$id]['row']=$r;if($r['modulo']!==null)$group[$id]['perms'][$r['modulo'].':'.$r['accion']]=true;}
 $assign=q($db,"SELECT u.nombre usuario,r.nombre rol,n.nombre unidad,a.alcance,a.activo FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_usuarios u ON u.id=a.usuario_id LEFT JOIN pme_unidades n ON n.id=a.unidad_id WHERE u.entra_tenant_id=? AND u.password_hash IS NULL AND LEFT(r.codigo,14)='institucional_' ORDER BY u.nombre,r.nombre",[TENANT70])->fetchAll();
 $out='<header class="pme-heading"><h1>Seguridad institucional</h1><p>Consulta autorizada. No permite modificar roles ni asignaciones.</p></header><section class="panel"><h2>Roles y permisos</h2><div class="d31scroll"><table><thead><tr><th>Rol</th><th>Permisos</th><th>Estado</th></tr></thead><tbody>';
 foreach($group as $g){$r=$g['row'];$labels=[];foreach(r18legacy($g['perms']??[]) as $k=>$v){if(isset(r18catalog()[$k]))$labels[]=r18catalog()[$k];elseif($k==='seguridad:manage')$labels[]='Administración institucional protegida';}$out.='<tr><td>'.h($r['nombre']).'</td><td>'.h(implode(' · ',$labels)).'</td><td>'.($r['activo']?'Activo':'Inactivo').'</td></tr>';}
 $out.='</tbody></table></div></section><section class="panel"><h2>Asignaciones institucionales</h2><div class="d31scroll"><table><thead><tr><th>Colaborador</th><th>Rol</th><th>Unidad</th><th>Alcance</th><th>Estado</th></tr></thead><tbody>';
 foreach($assign as $a)$out.='<tr><td>'.h($a['usuario']).'</td><td>'.h($a['rol']).'</td><td>'.h($a['unidad']??'Institucional').'</td><td>'.h($a['alcance']).'</td><td>'.($a['activo']?'Activa':'Inactiva').'</td></tr>';
 return $out.'</tbody></table></div></section>';
}

// R21: control complementario, subordinado a permisos y alcances R18.
function r21catalog():array{return [
 'plan:create'=>'Registrar POA y objetivo general','general:edit'=>'Editar objetivo general',
 'objetivos:create'=>'Registrar objetivos específicos','objetivos:edit'=>'Editar objetivos específicos',
 'resultados:create'=>'Registrar resultados','resultados:edit'=>'Editar resultados',
 'actividades:create'=>'Registrar actividades','actividades:edit'=>'Editar actividades',
 'hitos:create'=>'Registrar hitos','hitos:edit'=>'Editar hitos',
 'indicador:create'=>'Registrar indicadores propios','indicador:edit'=>'Editar indicadores en borrador',
 'indicador:retire'=>'Retirar indicadores en borrador','indicador:weights'=>'Redistribuir pesos de indicadores'
];}
function r21defaults():array{return array_fill_keys(['plan:create','objetivos:create','resultados:create','actividades:create','hitos:create','indicador:create','indicador:edit','indicador:retire','indicador:weights'],true);}
function r21control(PDO $db,bool $lock=false):array{return read118($db,'qa118_r21_control',$lock)+['bloqueo'=>true,'roles'=>[],'grants'=>[]];}
function r21roleRules(array $c,int $role):array{return $c['roles'][$role]??r21defaults();}
function r21rulesFromRows(array $rows,array $c):array{
 $groups=[];foreach($rows as $r){$a=(int)$r['asignacion'];$groups[$a]['role']=(int)$r['rol_id'];$groups[$a]['unit']=(int)$r['unidad_id'];$groups[$a]['perms'][$r['modulo'].':'.$r['accion']]=true;}
 $out=[];foreach($groups as $g){$p=r18legacy($g['perms']);if(!isset($p['dashboard:read'],$p['poa:read']))continue;$u=$g['unit'];foreach(r21roleRules($c,$g['role']) as $key=>$allow){if(!$allow||!isset(r21catalog()[$key]))continue;$base=str_starts_with($key,'indicador:')?'metas:write':'poa:write';if(isset($p[$base]))$out[$u][$key]=true;}}
 return $out;
}
function r21actorRules(PDO $db,int $actor,array $c):array{
 $rows=q($db,"SELECT a.id asignacion,a.rol_id,a.unidad_id,p.modulo,p.accion FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id JOIN pme_usuarios u ON u.id=a.usuario_id JOIN pme_unidades n ON n.id=a.unidad_id WHERE a.usuario_id=? AND u.activo=1 AND u.entra_tenant_id=? AND u.entra_object_id IS NOT NULL AND u.password_hash IS NULL AND a.activo=1 AND r.activo=1 AND LEFT(r.codigo,14)='institucional_' AND a.alcance='unidad' AND n.activo=1 AND n.modalidad='propio' AND LEFT(n.codigo,5)='INST_'",[$actor,TENANT70])->fetchAll();
 return r21rulesFromRows($rows,$c);
}
function r21grantStatus(array $g,int $now):string{
 if(($g['estado']??'')!=='activa')return $g['estado']??'invalida';
 return isset($g['vence'])&&$now>=(int)$g['vence']?'vencida':'activa';
}
function r21decision(array $c,array $rules,bool $admin,bool $base,int $actor,int $plan,int $unit,string $key,int $eid,int $now):array{
 if($admin)return ['ok'=>true,'grant'=>null];
 if(!$base||!isset(r21catalog()[$key]))return ['ok'=>false,'grant'=>null];
 $structEdit=str_ends_with($key,':edit')&&!str_starts_with($key,'indicador:');
 if(!empty($rules[$key])&&(!$structEdit||empty($c['bloqueo'])))return ['ok'=>true,'grant'=>null];
 if($structEdit&&$eid>0)foreach($c['grants'] as $id=>$g)if(r21grantStatus($g,$now)==='activa'&&(int)$g['usuario']===$actor&&(int)$g['plan']===$plan&&(int)$g['unidad']===$unit&&$g['permiso']===$key&&(int)$g['elemento']===$eid)return ['ok'=>true,'grant'=>$id];
 return ['ok'=>false,'grant'=>null];
}
function r21require(array $c,array $rules,bool $admin,int $actor,int $plan,int $unit,string $key,int $eid=0):?string{
 $v=r21decision($c,$rules,$admin,true,$actor,$plan,$unit,$key,$eid,time());
 if(!$v['ok'])throw new DomainException('Operación bloqueada por permisos o guardado definitivo. Solicite autorización a Administración.');
 return $v['grant'];
}
function r21reason($v):string{if(!is_string($v)||strlen(trim($v))<10||strlen($v)>500)throw new DomainException('Indique el motivo de la modificación (10 a 500 caracteres).');return trim($v);}
function r21consume(PDO $db,array &$c,?string $grant,int $now):array{
 if($grant===null)return [];
 $g=$c['grants'][$grant];if(r21grantStatus($g,$now)!=='activa')throw new DomainException('La autorización ya no está vigente.');
 if($g['modo']==='una'){$c['grants'][$grant]['estado']='usada';$c['grants'][$grant]['usada_en']=$now;put118($db,'qa118_r21_control',$c);}
 return ['id'=>$grant,'otorgada_por'=>$g['otorgada_por'],'modo'=>$g['modo'],'motivo'=>$g['motivo'],'fecha_uso'=>$now];
}
function r21uiDecision(array $p,string $level,string $action,int $eid=0):array{
 $v=$p['_r21']??null;if($v===null)return ['ok'=>false,'grant'=>null];
 return r21decision($v['control'],$v['rules'],$v['admin'],$v['base'],$v['actor'],(int)$p['id'],(int)$p['unidad_id'],$level.':'.$action,$eid,time());
}
function r21uiCan(array $p,string $level,string $action,int $eid=0):bool{return r21uiDecision($p,$level,$action,$eid)['ok'];}
function r21guide(array $p,string $url):bool{parse_str((string)parse_url($url,PHP_URL_QUERY),$v);$mode=$v['accion101']??'';$level=$v['nivel101']??'';$id=(int)($v['id101']??0);if($mode==='editar')return r21uiCan($p,$level,'edit',$id);if($mode==='nuevo')return r21uiCan($p,'objetivos','create');if($mode==='agregar')return r21uiCan($p,['objetivos'=>'resultados','resultados'=>'actividades','actividades'=>'hitos'][$level]??'','create');return true;}
function r21editingReason(array $p,string $level,int $id):string{
 if(!$id)return ''; $g=r21uiDecision($p,$level,'edit',$id)['grant'];
 return ($g!==null?'<p class="r6notice">Autorización individual vigente. Solo permite corregir la descripción; no modifica pesos, fechas ni presupuesto.</p>':'').'<label>Motivo de la modificación<textarea name="motivo21" required minlength="10" maxlength="500" rows="2"></textarea></label>';
}
function r21expiry(string $mode,int $now):?int{return match($mode){'una','manual'=>null,'hora'=>$now+3600,'dia'=>$now+86400,default=>throw new DomainException('Vigencia inválida.')};}
function r21adminSave(PDO $db,string $op,int $actor,array $in):array{
 $c=r21control($db,true);$now=time();$key='qa118_r21_control';
 if($op==='r21_policy'){$old=$c['bloqueo'];$c['bloqueo']=isset($in['bloqueo']);$detail=['anterior'=>$old,'nuevo'=>$c['bloqueo']];}
 elseif($op==='r21_role'){$rid=m75id('rol');m75role($db,$rid);$ps=$in['permisos21']??[];if(!is_array($ps))throw new DomainException('Permisos inválidos.');$new=[];foreach($ps as $p){if(!is_string($p)||!isset(r21catalog()[$p]))throw new DomainException('Permiso inválido.');$new[$p]=true;}$old=r21roleRules($c,$rid);$c['roles'][$rid]=$new;$detail=['rol'=>$rid,'anterior'=>$old,'nuevo'=>$new];}
 elseif($op==='r21_grant'){
  $uid=m75id('usuario');m75user($db,$uid,$actor);$pid=m75id('plan');$p=p84plan($db,$pid,true);$unit=(int)$p['unidad_id'];$d=p84rows($db,$pid);$state=read118($db,'inst_tiempo118_'.$pid,true);
  if(!p84editable($p,m77read($db,true))||$d['notas']||!empty($state['closed']))throw new DomainException('POA protegido por avances, cierres o ejercicio no editable.');
  if(!s91canWrite(r18scope($db,$uid,'poa:write'),$unit))throw new DomainException('El colaborador no tiene permiso base de escritura para esta unidad.');
  $target=$in['objetivo21']??'';if(!is_string($target)||!preg_match('/^(general|objetivos|resultados|actividades|hitos):([1-9][0-9]*)$/D',$target,$m))throw new DomainException('Seleccione un registro.');
  $level=$m[1];$eid=(int)$m[2];if($level==='general'?$eid!==$pid:!isset(array_column($d[$level],null,'id')[$eid]))throw new DomainException('Registro ajeno al POA.');
  $mode=$in['modo21']??'';if(!is_string($mode))throw new DomainException('Vigencia inválida.');$expires=r21expiry($mode,$now);
  foreach($c['grants'] as $g)if(r21grantStatus($g,$now)==='activa'&&(int)$g['usuario']===$uid&&(int)$g['plan']===$pid&&$g['permiso']===$level.':edit'&&(int)$g['elemento']===$eid)throw new DomainException('Ya existe una autorización activa para este registro y usuario.');
  $id=bin2hex(random_bytes(12));$g=['usuario'=>$uid,'plan'=>$pid,'unidad'=>$unit,'permiso'=>$level.':edit','elemento'=>$eid,'modo'=>$mode,'creada'=>$now,'vence'=>$expires,'estado'=>'activa','otorgada_por'=>$actor,'motivo'=>r21reason($in['motivo21']??null)];$c['grants'][$id]=$g;$detail=['id'=>$id,'nueva'=>$g];
 }elseif($op==='r21_revoke'){
  $id=$in['grant21']??'';if(!is_string($id)||!isset($c['grants'][$id])||r21grantStatus($c['grants'][$id],$now)!=='activa')throw new DomainException('Autorización no disponible.');
  $old=$c['grants'][$id];$c['grants'][$id]['estado']='revocada';$c['grants'][$id]['revocada_en']=$now;$c['grants'][$id]['revocada_por']=$actor;$detail=['id'=>$id,'anterior'=>$old,'nuevo'=>$c['grants'][$id],'motivo'=>r21reason($in['motivo21']??null)];
 }else throw new DomainException('Operación no válida.');
 put118($db,$key,$c);return [$key,$detail];
}
function r21adminUI(PDO $db,array $u,string $csrf,array $users,array $group):string{
 $c=r21control($db);$plans=q($db,"SELECT p.id,p.anio,p.unidad_id,u.nombre unidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE u.activo=1 AND u.modalidad='propio' AND LEFT(u.codigo,5)='INST_' ORDER BY p.anio DESC,u.nombre")->fetchAll();
 $pid=filter_var($_GET['plan21']??0,FILTER_VALIDATE_INT)?:0;$selected=array_column($plans,null,'id')[$pid]??null;$names=array_column($users,'nombre','id');$planNames=array_column($plans,'unidad','id');$modes=['una'=>'Una modificación','hora'=>'1 hora','dia'=>'24 horas','manual'=>'Hasta revocación'];$now=time();
 ob_start();?>
 <section class="panel"><h2>Control de edición del POA</h2><p>Permisos por rol, bloqueo de registros guardados y correcciones individuales. No amplía el alcance por unidad. Los avances y cierres siguen siendo protegidos.</p>
 <form method="post" class="m74form"><?=m75fields($csrf,'r21_policy')?><label class="r18permission"><input type="checkbox" name="bloqueo" value="1" <?=!empty($c['bloqueo'])?'checked':''?>> Bloquear estructura después del primer guardado</label><button>Guardar política</button></form>
 <p>Con bloqueo activo, incluso un rol con edición habilitada necesita autorización individual. Sin bloqueo, los permisos marcados permiten editar borradores. La administración conserva su acceso protegido.</p></section>
 <section class="panel"><h2>Permisos por operación y rol</h2><p>Se aplican además de Roles y permisos y Asignaciones. Si un usuario tiene varios roles válidos en la misma unidad, sus permisos se suman.</p>
 <?php foreach($group as $g):$r=$g['row'];if(!preg_match('/^institucional_[a-f0-9]{16}$/D',$r['codigo']))continue;$rules=r21roleRules($c,(int)$r['id']);?>
 <details><summary><?=h($r['nombre'])?> — <?=$r['activo']?'Activo':'Inactivo'?></summary><form method="post" class="m74form"><?=m75fields($csrf,'r21_role')?><input type="hidden" name="rol" value="<?=h($r['id'])?>"><fieldset style="width:100%"><legend>Operaciones autorizadas</legend><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px"><?php foreach(r21catalog() as $k=>$label):?><label style="display:flex;flex-direction:row;align-items:center;gap:8px"><input style="width:auto" type="checkbox" name="permisos21[]" value="<?=h($k)?>" <?=!empty($rules[$k])?'checked':''?>> <?=h($label)?></label><?php endforeach;?></div></fieldset><button>Guardar permisos del rol</button></form></details><?php endforeach;?></section>
 <section class="panel"><h2>Autorizar corrección individual</h2><p>Seleccione el POA, el colaborador y el registro exacto. La autorización es solo para la descripción, antes de avances o cierres.</p>
 <form method="get" class="m74form"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="mantenimiento"><input type="hidden" name="tab" value="control_edicion"><label>POA<select name="plan21" required><option value="">Seleccione</option><?php foreach($plans as $pl):?><option value="<?=h($pl['id'])?>" <?=(int)$pl['id']===$pid?'selected':''?>><?=h($pl['anio'].' · '.$pl['unidad'])?></option><?php endforeach;?></select></label><button>Seleccionar POA</button></form>
 <?php if($selected):$p=p84plan($db,$pid);$d=p84rows($db,$pid);$state=read118($db,'inst_tiempo118_'.$pid);if(p84editable($p,m77read($db))&&!$d['notas']&&empty($state['closed'])):?>
 <form method="post" class="m74form"><?=m75fields($csrf,'r21_grant')?><input type="hidden" name="plan" value="<?=$pid?>"><label>Colaborador<select name="usuario" required><option value="">Seleccione</option><?php foreach($users as $r):if(!$r['activo']||(int)$r['id']===(int)$u['id']||!s91canWrite(r18scope($db,(int)$r['id'],'poa:write'),(int)$selected['unidad_id']))continue;?><option value="<?=h($r['id'])?>"><?=h($r['nombre'])?></option><?php endforeach;?></select></label>
 <label>Registro<select name="objetivo21" required><option value="">Seleccione</option><option value="general:<?=$pid?>">OG · <?=h($p['objetivo_general'])?></option><?php foreach(['objetivos','resultados','actividades','hitos'] as $level):?><optgroup label="<?=h(ucfirst($level))?>"><?php foreach($d[$level] as $r):?><option value="<?=h($level.':'.$r['id'])?>"><?=h('#'.$r['id'].' · '.$r['nombre'])?></option><?php endforeach;?></optgroup><?php endforeach;?></select></label>
 <label>Vigencia<select name="modo21"><?php foreach($modes as $k=>$label):?><option value="<?=h($k)?>"><?=h($label)?></option><?php endforeach;?></select></label><label>Justificación<textarea name="motivo21" required minlength="10" maxlength="500"></textarea></label><button>Otorgar autorización</button></form>
 <?php else:?><p>Este POA tiene protección histórica o no está en planificación.</p><?php endif;endif;?></section>
 <section class="panel"><h2>Autorizaciones y trazabilidad</h2><div class="d31scroll"><table><thead><tr><th>Colaborador / POA</th><th>Registro</th><th>Vigencia</th><th>Estado</th><th>Motivo / otorgante</th><th>Acción</th></tr></thead><tbody>
 <?php foreach(array_reverse($c['grants'],true) as $id=>$g):$status=r21grantStatus($g,$now);?><tr><td><?=h($names[$g['usuario']]??('#'.$g['usuario']))?><br><?=h($planNames[$g['plan']]??'POA')?> #<?=h($g['plan'])?></td><td><?=h((r21catalog()[$g['permiso']]??$g['permiso']).' #'.$g['elemento'])?></td><td><?=h($modes[$g['modo']]??$g['modo'])?><?php if(isset($g['vence'])):?><br><?=h(gmdate('d/m/Y H:i',(int)$g['vence']-21600))?> GT<?php endif;?></td><td><?=h(ucfirst($status))?></td><td><?=h($g['motivo'])?><br><?=h($names[$g['otorgada_por']]??('#'.$g['otorgada_por']))?></td><td><?php if($status==='activa'):?><details><summary>Revocar</summary><form method="post"><?=m75fields($csrf,'r21_revoke')?><input type="hidden" name="grant21" value="<?=h($id)?>"><label>Motivo<textarea name="motivo21" required minlength="10" maxlength="500"></textarea></label><button>Confirmar revocación</button></form></details><?php else:?>—<?php endif;?></td></tr><?php endforeach;?>
 </tbody></table></div><?php if(!$c['grants']):?><p>Sin autorizaciones registradas.</p><?php endif;?></section><?php return ob_get_clean();
}
function r21notice(array $p,array $d,int $month,bool $editable):string{
 if(!$editable||!empty($p['_r21']['admin']))return '';
 $v=$p['_r21'];$out='';$now=time();
 foreach($v['control']['grants'] as $id=>$g){
  if((int)$g['usuario']!==$v['actor']||(int)$g['plan']!==(int)$p['id']||(int)$g['unidad']!==(int)$p['unidad_id']||r21grantStatus($g,$now)!=='activa')continue;
  $level=explode(':',$g['permiso'])[0];$eid=(int)$g['elemento'];$decision=r21uiDecision($p,$level,'edit',$eid);if($decision['grant']!==$id)continue;
  $name=$level==='general'?$p['objetivo_general']:(array_column($d[$level]??[],null,'id')[$eid]['nombre']??'');if($name==='')continue;
  $url=$level==='general'?p100url((int)$p['id'],$month,'general'):p101link($p,$month,$level,$eid,'editar');
  $out.='<li><a href="'.h($url).'">'.h($name).'</a> · '.h($g['modo']==='una'?'Una modificación':(isset($g['vence'])?'Hasta '.gmdate('d/m/Y H:i',(int)$g['vence']-21600).' GT':'Hasta revocación')).'</li>';
 }
 return $out?'<aside class="g119"><div><strong>Correcciones autorizadas</strong><p>Seleccione el registro para corregir su descripción.</p><ul>'.$out.'</ul></div></aside>':'';
}
