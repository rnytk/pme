<?php
declare(strict_types=1);
$heartbeat=($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='r14heartbeat');if($heartbeat)ob_start();
require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once PME_PRIVADO_DIR . '/entra/web70.php';
require_once PME_PRIVADO_DIR . '/entra/autorizacion82_qa.php';
$id=$_SESSION['identity']??null;
$qaClock=$_SESSION['pme_r27_session']??null;
function r16heartbeatReply(int $status,array $data):never{if(ob_get_level()>0)ob_clean();$data['protocol']='PME-R18';http_response_code($status);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($data,JSON_THROW_ON_ERROR);exit;}
$qaUntil=is_array($qaClock)?min((int)($qaClock['until']??0),(int)($qaClock['absolute']??0)):0;
if(($_GET['ambiente']??'')!=='produccion'){http_response_code(404);exit;}
if(!is_array($id)||!is_string($id['oid']??null)||trim($id['oid'])===''||!is_int($qaUntil)||$qaUntil<=time()||(isset($id['tid'])&&$id['tid']!==TENANT70)){if($heartbeat)r16heartbeatReply(401,['error'=>'sesion_vencida']);header('Location: /auth/index.php?ambiente=produccion',true,303);exit;}
try{
 // Solo para las comprobaciones de identidad de QA; no ampliar identity.until de produccion.
 $id['until']=$qaUntil;
 $u=autorizacion82QA($id);
 $admin=$u&&in_array('seguridad:manage',$u['permisos'],true);
 require_once __DIR__.'/alcance89.php';
 require __DIR__.'/vista83.php';
 require_once PME_PRIVADO_DIR . '/pme_qa_db.php';
 $db=pmeDb();
 if($db->query('SELECT DATABASE()')->fetchColumn()!==PME_DB_NAME)throw new RuntimeException('Base inesperada');
 if($admin){$admin=(bool)q($db,"SELECT 1 FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id WHERE a.usuario_id=? AND a.activo=1 AND a.alcance='institucional' AND a.unidad_id IS NULL AND r.activo=1 AND r.codigo='institucional_admin'",[$u['id']])->fetchColumn();}
 if(!$admin){$u=s89identity($db,$id);if(!$u){if($heartbeat)r16heartbeatReply(403,['error'=>'acceso_denegado']);http_response_code(403);exit('Acceso denegado');}}
 $sessionPolicy=r18sessionPolicy($db);$GLOBALS['r18_session_policy']=$sessionPolicy;
 if(!$heartbeat)$GLOBALS['r8_alert_days']=(int)r8policy($db)['dias'];
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $token=$_SESSION['pme_r27_csrf83']??null;
  if(!is_string($token)||!is_string($_POST['csrf']??null)||!hash_equals($token,$_POST['csrf'])){if($heartbeat)r16heartbeatReply(403,['error'=>'formulario_desactualizado']);http_response_code(403);exit('Solicitud no válida');}
  if($heartbeat){if(!is_array($qaClock))r16heartbeatReply(409,['error'=>'reautenticacion_necesaria']);$now=time();$until=r18until($now,(int)$qaClock['absolute'],$sessionPolicy['inactividad']);if($until<=$now)r16heartbeatReply(401,['error'=>'sesion_vencida']);$_SESSION['pme_r27_session']['until']=$until;$absolute=(int)$qaClock['absolute'];session_write_close();r16heartbeatReply(200,['until'=>$until,'absolute'=>$absolute,'now'=>$now]);}
  if(($_POST['action']??'')==='logout'){$_SESSION=[];session_regenerate_id(true);header('Location: /auth/index.php?ambiente=produccion',true,303);exit;}
  if(is_array($qaClock))$_SESSION['pme_r27_session']['until']=r18until(time(),(int)$qaClock['absolute'],$sessionPolicy['inactividad']);
  if(($_POST['action']??'')==='r20_reminder'&&($_GET['mod']??'')==='notificaciones'){r20post($db,$admin?$u:r18routeUser($u,'notificaciones:read'),$admin);}
  if(($_POST['action']??'')==='e94'&&($_GET['mod']??'')==='evaluacion'){e94post($db,$admin?$u:r18routeUser($u,'evaluacion:read'),$admin);}
  if(($_POST['action']??'')==='pdf118'&&($_GET['mod']??'')==='pdf'){if(!$admin&&($_POST['op']??'')==='perfil')r18routeUser($u,'perfil:write');postPdf118($db,$u,$admin);}
  if(!$admin){if(($_POST['action']??'')==='poa84'&&($_GET['mod']??'')==='poa'){p84post($u,false);}http_response_code(403);exit('Operación no autorizada');}
  if(($_POST['action']??'')==='x92'&&($_GET['mod']??'')==='complementos'){x92post($db,$u);}
  if(($_POST['action']??'')==='s89'&&($_GET['mod']??'')==='alcances'){s89admin($db,$u,$token);}
  if(($_POST['action']??'')==='m74'&&($_GET['mod']??'')==='mantenimiento'){m74post($u);}
  if(($_POST['action']??'')==='poa84'&&($_GET['mod']??'')==='poa'){p84post($u);}
  if(($_POST['action']??'')==='c86'&&($_GET['mod']??'')==='poa'){c86post($u);}
  if(($_POST['action']??'')==='i87'&&($_GET['mod']??'')==='indicadores'){i87post($u);}
  http_response_code(400);exit('Operación no disponible');
 }
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit;}
 if(($_GET['mod']??'')==='notificaciones'&&($_GET['feed20']??'')==='1'){r20feed($db,$admin?$u:r18routeUser($u,'notificaciones:read'));}
 if(($_GET['mod']??'')==='evaluacion'&&isset($_GET['archivo']))e94download($db,$admin?$u:r18routeUser($u,'evaluacion:read'),$admin);
 if(is_array($qaClock))$_SESSION['pme_r27_session']['until']=r18until(time(),(int)$qaClock['absolute'],$sessionPolicy['inactividad']);
 // Token estable durante la sesion; callback y logout lo eliminan.
 if(!is_string($_SESSION['pme_r27_csrf83']??null)||strlen($_SESSION['pme_r27_csrf83'])<32)$_SESSION['pme_r27_csrf83']=b70(random_bytes(32));
 if(($_GET['mod']??'')==='notificaciones'){$view=$admin?$u:r18routeUser($u,'notificaciones:read');render90($u,$_SESSION['pme_r27_csrf83'],r20notificationUI($db,$view,$admin,$_SESSION['pme_r27_csrf83']),'notificaciones',$admin);}
 if(($_GET['mod']??'')==='consolidacion'){$view=$admin?$u:r18routeUser($u,r18menuPerm('consolidacion',($_GET['consejo']??'')==='1'));render90($u,$_SESSION['pme_r27_csrf83'],r11render($db,$view,$admin),'consolidacion',$admin);}
 if(($_GET['mod']??'')==='perfil'){if(!$admin)r18routeUser($u,'perfil:write');render90($u,$_SESSION['pme_r27_csrf83'],r10profile($db,$u,$_SESSION['pme_r27_csrf83']),'perfil',$admin);}
 if($admin&&($_GET['mod']??'')==='mantenimiento'&&($_GET['tab']??'')==='pdf')render90($u,$_SESSION['pme_r27_csrf83'],center118($db,$u,true,$_SESSION['pme_r27_csrf83'],'admin'),'mantenimiento',true);
 if(($_GET['mod']??'')==='pdf')render90($u,$_SESSION['pme_r27_csrf83'],center118($db,$admin?$u:r18routeUser($u,'informes:pdf'),$admin,$_SESSION['pme_r27_csrf83']),'pdf',$admin);
 if(($_GET['mod']??'')==='evaluacion')render90($u,$_SESSION['pme_r27_csrf83'],e94render($db,$admin?$u:r18routeUser($u,'evaluacion:read'),$admin,$_SESSION['pme_r27_csrf83']),'evaluacion',$admin);
 if(!$admin&&($_GET['mod']??'')==='poa')render90($u,$_SESSION['pme_r27_csrf83'],p84render($db,$_SESSION['pme_r27_csrf83'],r18routeUser($u,'poa:read')),'poa',false);
 if(!$admin&&($_GET['mod']??'')==='seguridad')render90($u,$_SESSION['pme_r27_csrf83'],r18securityView($db,$u),'seguridad',false);
 if(!$admin&&in_array($_GET['mod']??'',['auditoria','versiones'],true)){ $module=$_GET['mod'];if(!r18institutional($u,$module.':read')){http_response_code(403);exit('Consulta institucional no autorizada.');}render90($u,$_SESSION['pme_r27_csrf83'],p113render($db,$u,$module),$module,false);}
 if(!$admin)s89portal($db,$u,$_SESSION['pme_r27_csrf83']);
 if(($_GET['mod']??'')==='complementos')render90($u,$_SESSION['pme_r27_csrf83'],x92render($db,$_SESSION['pme_r27_csrf83']),'complementos',true);
 if(($_GET['mod']??'')==='alcances')s89admin($db,$u,$_SESSION['pme_r27_csrf83']);
 dashboard83($u,$_SESSION['pme_r27_csrf83']);
}catch(Throwable $e){error_log('PME QA83: Producción request failed');if($heartbeat){error_log('PME R18 heartbeat: '.get_class($e));r16heartbeatReply(503,['error'=>'servicio_no_disponible']);}http_response_code(503);page70('<h2>Servicio no disponible</h2><p>Consulta al administrador.</p>');}
