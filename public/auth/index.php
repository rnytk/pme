<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/PME_privado/bootstrap.php';
require_once PME_PRIVADO_DIR . '/entra/web70.php';
// R27: the previously validated data set is the sole active environment.
// Old QA bookmarks redirect for GET only. Old forms must never submit against the live route.
$ambiente=$_GET['ambiente']??'produccion';
if($ambiente==='qa118'){
 if($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(409);exit('La sesión de pruebas terminó. Vuelva a iniciar sesión en producción.');}
 header('Location: /auth/index.php?ambiente=produccion',true,303);exit;
}
if($ambiente!=='produccion'){http_response_code(403);exit('Ambiente no disponible');}
$_GET['ambiente']='produccion';
if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='login'){
 if(!is_string($_POST['csrf']??null)||!is_string($_SESSION['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit;}
 session_regenerate_id(true);unset($_SESSION['identity'],$_SESSION['qa118_session'],$_SESSION['pme_r27_session'],$_SESSION['pme_r27_csrf83']);
 $f=['state'=>b70(random_bytes(32)),'nonce'=>b70(random_bytes(32)),'verifier'=>b70(random_bytes(48)),'time'=>time(),'ambiente'=>'produccion','release'=>'r27'];$_SESSION['flow']=$f;session_write_close();
 header('Location: '.BASE70.'/oauth2/v2.0/authorize?'.http_build_query(['client_id'=>CLIENT70,'response_type'=>'code','redirect_uri'=>REDIRECT70,'response_mode'=>'query','scope'=>'openid profile','state'=>$f['state'],'nonce'=>$f['nonce'],'code_challenge'=>b70(hash('sha256',$f['verifier'],true)),'code_challenge_method'=>'S256','prompt'=>'select_account'],'','&',PHP_QUERY_RFC3986),true,303);exit;
}
$id=$_SESSION['identity']??null;$clock=$_SESSION['pme_r27_session']??null;
if(is_array($id)&&is_array($clock)&&is_int($clock['until']??null)&&is_int($clock['absolute']??null)&&min($clock['until'],$clock['absolute'])>time()){
 require PME_PRIVADO_DIR . '/entra/dashboard83_prod_R271/acceso83.php';exit;
}
if($_SERVER['REQUEST_METHOD']!=='GET'){
 if(($_POST['action']??'')==='r14heartbeat'){http_response_code(401);header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo '{"error":"sesion_vencida"}';exit;}
 http_response_code(403);exit('Sesión no vigente');
}
unset($_SESSION['identity'],$_SESSION['qa118_session'],$_SESSION['pme_r27_session'],$_SESSION['pme_r27_csrf83']);
$_SESSION['csrf']=b70(random_bytes(32));$failure=isset($_SESSION['failure']);unset($_SESSION['failure']);
require_once PME_PRIVADO_DIR . '/entra/dashboard83_prod_R271/complementos92.php';
r23showLogin($_SESSION['csrf'],$failure);
