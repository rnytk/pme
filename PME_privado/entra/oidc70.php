<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

define('TENANT70', pmeEnv('ENTRA_TENANT_ID', ''));
define('CLIENT70', pmeEnv('ENTRA_CLIENT_ID', ''));
define('REDIRECT70', pmeEnv('ENTRA_REDIRECT_URI', PME_APP_ORIGIN !== '' ? PME_APP_ORIGIN . '/auth/callback.php' : ''));
define('BASE70', 'https://login.microsoftonline.com/' . TENANT70);
define('TOKEN70', BASE70 . '/oauth2/v2.0/token');

function b70(string $s): string {return rtrim(strtr(base64_encode($s),'+/','-_'),'=');}
function d70(string $s): string {if(!preg_match('/^[A-Za-z0-9_-]+$/D',$s)) throw new RuntimeException('encoding'); $r=base64_decode(strtr($s,'-_','+/'),true); if($r===false||b70($r)!==$s)throw new RuntimeException('encoding');return $r;}
function j70(string $s): array {$v=json_decode($s,true,32,JSON_THROW_ON_ERROR);if(!is_array($v))throw new RuntimeException('json');return $v;}
function request70(string $url,?array $post=null): array {
 $ch=curl_init($url); $opts=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>25,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS];
 if($post!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=http_build_query($post,'','&',PHP_QUERY_RFC3986);$opts[CURLOPT_HTTPHEADER]=['Content-Type: application/x-www-form-urlencoded'];}curl_setopt_array($ch,$opts);$r=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);curl_close($ch);if(!is_string($r)||$status!==200||strlen($r)>2000000)throw new RuntimeException('Microsoft HTTP '.$status);return j70($r);
}
function assertion70(): string {
 require_once __DIR__.'/vendor/autoload.php';
 $certPath = pmeResolvePath(pmeEnv('ENTRA_CERT_PATH', 'entra/pme-entra-public.cer'));
 $keyPath = pmeResolvePath(pmeEnv('ENTRA_KEY_PATH', 'entra/pme-entra-key.pem'));
 $cert=@file_get_contents($certPath);$pem=@file_get_contents($keyPath);if(!is_string($cert)||!is_string($pem))throw new RuntimeException('credential');
 if(str_contains($cert,'BEGIN CERTIFICATE')){$der=base64_decode(preg_replace('/\s+|-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----/','',$cert),true);}else{$der=$cert;$cert="-----BEGIN CERTIFICATE-----\n".chunk_split(base64_encode($der),64,"\n")."-----END CERTIFICATE-----\n";}
 if(!is_string($der)||!openssl_x509_check_private_key($cert,$pem))throw new RuntimeException('credential mismatch');
 $k=\phpseclib3\Crypt\PublicKeyLoader::loadPrivateKey($pem)->withPadding(\phpseclib3\Crypt\RSA::SIGNATURE_PSS)->withHash('sha256')->withMGFHash('sha256')->withSaltLength(32);
 $now=time();$head=['alg'=>'PS256','typ'=>'JWT','x5t#S256'=>b70(hash('sha256',$der,true))];$claims=['aud'=>TOKEN70,'iss'=>CLIENT70,'sub'=>CLIENT70,'jti'=>b70(random_bytes(32)),'iat'=>$now,'nbf'=>$now-10,'exp'=>$now+300];$msg=b70(json_encode($head,JSON_THROW_ON_ERROR)).'.'.b70(json_encode($claims,JSON_THROW_ON_ERROR));return $msg.'.'.b70($k->sign($msg));
}
function validate70(string $jwt,string $nonce): array {
 if(strlen($jwt)>32000)throw new RuntimeException('token length');$p=explode('.',$jwt);if(count($p)!==3)throw new RuntimeException('token format');$h=j70(d70($p[0]));$c=j70(d70($p[1]));$sig=d70($p[2]);
 if(($h['alg']??null)!=='RS256'||!is_string($h['kid']??null)||isset($h['crit']))throw new RuntimeException('algorithm');
 $issuer=BASE70.'/v2.0';$keys=request70(BASE70.'/discovery/v2.0/keys');$valid=false;
 foreach($keys['keys']??[] as $key){if(($key['kid']??null)!==$h['kid']||($key['kty']??null)!=='RSA'||($key['use']??null)!=='sig')continue;$ki=$key['issuer']??null;if($ki!==null&&str_replace('{tenantid}',TENANT70,$ki)!==$issuer)continue;$x=$key['x5c'][0]??null;if(!is_string($x)||base64_decode($x,true)===false)continue;$pub=openssl_pkey_get_public("-----BEGIN CERTIFICATE-----\n".chunk_split($x,64,"\n")."-----END CERTIFICATE-----\n");if($pub&&openssl_verify($p[0].'.'.$p[1],$sig,$pub,OPENSSL_ALGO_SHA256)===1){$valid=true;break;}}
 if(!$valid)throw new RuntimeException('token signature');$now=time();
 if(($c['iss']??null)!==$issuer||($c['aud']??null)!==CLIENT70||($c['tid']??null)!==TENANT70||($c['ver']??null)!=='2.0'||!is_string($c['nonce']??null)||!hash_equals($nonce,$c['nonce']))throw new RuntimeException('token claims');
 foreach(['exp','nbf','iat'] as $f)if(!is_int($c[$f]??null))throw new RuntimeException('token time');if($c['exp']<=$now||$c['nbf']>$now+60||$c['iat']>$now+60||$c['iat']<$now-900)throw new RuntimeException('token time');
 if(!is_string($c['oid']??null)||!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/iD',$c['oid'])||!is_string($c['sub']??null)||$c['sub']==='')throw new RuntimeException('identity');return $c;
}
