<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/PME_privado/bootstrap.php';
require_once PME_PRIVADO_DIR . '/entra/web70.php';

function pmeLocalBootstrapAdmin(array $id): void
{
    if (PME_ENV !== 'local' || !pmeEnvBool('PME_LOCAL_AUTO_ADMIN', true)) {
        return;
    }
    if (($id['tid'] ?? null) !== TENANT70 || !is_string($id['oid'] ?? null) || $id['oid'] === '') {
        return;
    }
    require_once PME_PRIVADO_DIR . '/pme_qa_db.php';
    $db = pmeDb();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== PME_DB_NAME) {
        return;
    }
    $db->beginTransaction();
    try {
        $roleStmt = $db->prepare('SELECT id FROM pme_roles WHERE codigo = ? AND activo = 1 FOR UPDATE');
        $roleStmt->execute(['institucional_admin']);
        $roleId = $roleStmt->fetchColumn();
        if (!$roleId) {
            $db->rollBack();
            return;
        }
        $count = (int) $db->query('SELECT COUNT(*) FROM pme_usuarios FOR UPDATE')->fetchColumn();
        if ($count > 0) {
            $db->rollBack();
            return;
        }
        $email = '';
        foreach ([$id['email'] ?? null, $id['preferred_username'] ?? null, $id['upn'] ?? null] as $cand) {
            if (is_string($cand) && filter_var(trim($cand), FILTER_VALIDATE_EMAIL)) {
                $email = trim($cand);
                break;
            }
        }
        if ($email === '') {
            $email = 'local_admin@katoki.local';
        }
        $name = is_string($id['name'] ?? null) && trim($id['name']) !== '' ? trim($id['name']) : $email;
        $insUser = $db->prepare(
            'INSERT INTO pme_usuarios (correo, nombre, password_hash, entra_tenant_id, entra_object_id, activo)
             VALUES (?, ?, NULL, ?, ?, 1)'
        );
        $insUser->execute([$email, $name, TENANT70, $id['oid']]);
        $userId = (int) $db->lastInsertId();

        $insAsig = $db->prepare(
            "INSERT INTO pme_asignaciones (usuario_id, rol_id, unidad_id, alcance, activo)
             VALUES (?, ?, NULL, 'institucional', 1)"
        );
        $insAsig->execute([$userId, (int) $roleId]);
        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}

$f=$_SESSION['flow']??null;unset($_SESSION['flow']);
$ambiente='produccion';
try{
 if($_SERVER['REQUEST_METHOD']!=='GET'||!is_array($f)||!is_int($f['time']??null)||time()-$f['time']>600||!is_string($f['state']??null)||!is_string($_GET['state']??null)||!hash_equals($f['state'],$_GET['state']))throw new RuntimeException('authorization response');
 $ambiente=in_array($f['ambiente']??null,['produccion','qa118'],true)?$f['ambiente']:'produccion';
 if(isset($_GET['error'])||!is_string($_GET['code']??null)||strlen($_GET['code'])>16000||$_GET['code']==='')throw new RuntimeException('authorization response');
 $r=request70(TOKEN70,['client_id'=>CLIENT70,'grant_type'=>'authorization_code','code'=>$_GET['code'],'redirect_uri'=>REDIRECT70,'code_verifier'=>$f['verifier'],'scope'=>'openid profile','client_assertion_type'=>'urn:ietf:params:oauth:client-assertion-type:jwt-bearer','client_assertion'=>assertion70()]);
 if(!is_string($r['id_token']??null))throw new RuntimeException('missing ID token');
 $id=validate70($r['id_token'],$f['nonce']);
 pmeLocalBootstrapAdmin($id);
 session_regenerate_id(true);
 $_SESSION=['identity'=>['oid'=>$id['oid'],'until'=>min(time()+600,$id['exp'])]];
 if($ambiente==='qa118'){ $now=time();$cap=min($now+28800,(int)$id['exp']);$_SESSION['qa118_session']=['absolute'=>$cap,'until'=>min($now+1800,$cap)]; }
 if($ambiente==='produccion'&&($f['release']??null)==='r27'){ $now=time();$cap=min($now+28800,(int)$id['exp']);$_SESSION['pme_r27_session']=['absolute'=>$cap,'until'=>min($now+1800,$cap)]; }
 header('Location: /auth/index.php?ambiente='.$ambiente,true,303);exit;
}catch(Throwable $e){
 error_log('PME QA70 authentication failed: '.(($e instanceof RuntimeException || PME_ENV === 'local')?$e->getMessage():'internal error'));
 unset($_SESSION['flow'],$_SESSION['identity']);$_SESSION['failure']=true;
 header('Location: /auth/index.php?ambiente='.$ambiente,true,303);exit;
}
