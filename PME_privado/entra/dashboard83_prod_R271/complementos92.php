<?php
declare(strict_types=1);
function x92url():string{return '/auth/index.php?ambiente=produccion&mod=complementos';}
function x92logo(PDO $db):string{return r23brand($db)['logo'];}
function x92upload(array $f,int $max,array $allowed):array{
 if(($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))throw new DomainException('Seleccione un archivo válido y compruebe el límite de carga del servidor.');
 $path=$f['tmp_name'];$size=filesize($path);if(!$size||$size>$max)throw new DomainException('El archivo supera el tamaño permitido o está vacío.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);if(!in_array($mime,$allowed,true))throw new DomainException('Formato de archivo no permitido.');
 return [$path,$size,$mime];
}
function x92post(PDO $db,array $u):never{
 try{$db->beginTransaction();q($db,"SELECT id FROM pme_roles WHERE codigo='institucional_admin' FOR UPDATE");
 if(!q($db,"SELECT 1 FROM pme_usuarios u JOIN pme_asignaciones a ON a.usuario_id=u.id JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE u.id=? AND u.activo=1 AND u.entra_tenant_id=? AND u.password_hash IS NULL AND a.activo=1 AND a.alcance='institucional' AND a.unidad_id IS NULL AND r.activo=1 AND r.codigo='institucional_admin' AND p.modulo='seguridad' AND p.accion='manage'",[$u['id'],TENANT70])->fetchColumn())throw new DomainException('No tiene autorización vigente.');
 $op=$_POST['op']??'';
 if($op==='logo') {[$path,$size,$mime]=x92upload($_FILES['logo']??[],1048576,['image/png','image/jpeg']);$dim=@getimagesize($path);if(!$dim||$dim[0]>2000||$dim[1]>2000||$dim['mime']!==$mime)throw new DomainException('Seleccione una imagen válida de hasta 2000 × 2000 píxeles.');$data=file_get_contents($path);if($data===false)throw new DomainException('No se pudo leer la imagen.');$json=json_encode(['mime'=>$mime,'data'=>base64_encode($data)],JSON_THROW_ON_ERROR);q($db,"INSERT INTO pme_configuracion(clave,valor) VALUES ('institucional_logo92',?) ON DUPLICATE KEY UPDATE valor=?",[$json,$json]);}
 elseif(in_array($op,['identidad23','identidad23_reset'],true)){$old=r23brand($db);unset($old['logo']);$new=$op==='identidad23'?r23validate($_POST['texto23']??null):r23defaults();$json=json_encode($new,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);q($db,"INSERT INTO pme_configuracion(clave,valor) VALUES ('qa118_r23_identidad',?) ON DUPLICATE KEY UPDATE valor=?",[$json,$json]);}
 elseif($op==='remove_logo'){q($db,"DELETE FROM pme_configuracion WHERE clave='institucional_logo92'");}else throw new DomainException('Operación no disponible.');
 q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$u['id'],'qa92_'.$op,'pme_configuracion',isset($new)?'qa118_r23_identidad':'institucional_logo92',isset($new)?json_encode(['anterior'=>$old,'nuevo'=>$new],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE):'{}']);$db->commit();$_SESSION['qa118_x92flash']='Cambios guardados correctamente.';
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['qa118_x92flash']=$e instanceof DomainException?$e->getMessage():'No se pudieron guardar los cambios.';}
 header('Location: '.x92url(),true,303);exit;
}
function x92render(PDO $db,string $csrf):string{
 $years=m77read($db);$year=filter_var($_GET['anio']??0,FILTER_VALIDATE_INT)?:0;if(!isset($years[$year]))$year=$years?max(array_keys($years)):0;
 $flash=$_SESSION['qa118_x92flash']??'';unset($_SESSION['qa118_x92flash']);$logo=x92logo($db);$months=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];$cuts=[3=>'Primer trimestre',6=>'Semestral',9=>'Tercer trimestre',12=>'Anual'];
 ob_start();?><header class="pme-heading"><div class="pme-eyebrow">Centro de gestión institucional</div><h1>Identidad y presentación institucional</h1><p>Logo compartido, textos de acceso, dashboard y calendario.</p></header><div class="m74"><?php if($flash):?><p class="m74flash" role="status"><?=h($flash)?></p><?php endif;?><section><h2>Logo institucional</h2><p>Una sola imagen para el menú y el inicio de sesión Producción. Se recomienda PNG transparente, sin recuadro blanco. No se altera el arte original ni el membrete PDF.</p><style>.pme-logo-row{display:flex;align-items:center;gap:20px;flex-wrap:wrap}.pme-logo-row img{object-fit:contain}.pme-logo-actions{display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end}.m74form.pme-logo-form label{flex:0 1 330px;max-width:100%}.pme-logo-actions form{margin:0;padding:0}.pme-logo-actions button{width:auto}.pme-logo-remove{border-color:#99636b!important;color:#ffc2c7!important}</style><div class="pme-logo-row"><?php if($logo):?><img src="<?=h($logo)?>" alt="Logo institucional" style="max-width:160px;max-height:100px"><?php endif;?><div class="pme-logo-actions"><form method="post" enctype="multipart/form-data" action="<?=h(x92url())?>" class="m74form pme-logo-form"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="x92"><input type="hidden" name="op" value="logo"><label>Imagen PNG o JPEG (máximo 1 MB)<input type="file" name="logo" accept="image/png,image/jpeg" required></label><button><?=$logo?'Cambiar logo':'Guardar logo'?></button></form><?php if($logo):?><form method="post" action="<?=h(x92url())?>"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="x92"><details><summary>Retirar logo</summary><p>¿Desea retirar la imagen institucional?</p><button class="pme-logo-remove" name="op" value="remove_logo">Confirmar retiro</button></details></form><?php endif;?></div></div></section><?=r23editor($db,$csrf)?><section><h2>Calendario de evaluación</h2><p>Períodos de referencia del ejercicio. No se han establecido fechas límite ni recordatorios automáticos.</p><?php if(!$years):?><div class="pme-empty"><h3>No hay ejercicios configurados</h3><p>Registre un ejercicio anual para consultar sus períodos y ponderaciones.</p><a class="pme-action" href="<?=h(m93url('ejercicios'))?>">Configurar ejercicio anual</a></div><?php else:?><form method="get" action="/auth/index.php" class="filters"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="complementos"><label>Ejercicio<select name="anio"><?php foreach($years as $y=>$r):?><option value="<?=h($y)?>" <?=$y===$year?'selected':''?>><?=h($y)?></option><?php endforeach;?></select></label><button>Consultar</button></form><p><?=h(m77states()[$years[$year]['estado']])?> · Ponderaciones del ejercicio</p><div class="pme-calendar"><?php foreach($months as $i=>$m):$cut=$cuts[$i+1]??null;?><article class="pme-month <?=$cut?'pme-cut':''?>"><h3><?=h($m)?></h3><small>Monitoreo mensual</small><?php if($cut):?><p><?=h($cut)?> · <?=h(m77fmt($years[$year]['parametros']['pesos'][intdiv($i+1,3)-1]))?>%</p><?php endif;?></article><?php endforeach;?></div><?php endif;?></section><section><h2>Informe de planificación</h2><p>Inventario de POA y estructura registrada. No sustituye el informe de cumplimiento del tablero gerencial.</p><?php if($year):$rows=q($db,"SELECT p.id,p.objetivo_general,u.nombre,u.modalidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE p.anio=? AND LEFT(u.codigo,5)='INST_' ORDER BY u.nombre",[$year])->fetchAll();?><table><tr><th>Unidad</th><th>Objetivo general</th><th>Objetivos específicos</th><th>Resultados</th><th>Actividades</th><th>Hitos</th></tr><?php foreach($rows as $r):$d=p84rows($db,(int)$r['id']);?><tr><td><?=h($r['nombre'])?></td><td><?=h($r['objetivo_general'])?></td><?php foreach(['objetivos','resultados','actividades','hitos'] as $k):?><td><?=count($d[$k])?></td><?php endforeach;?></tr><?php endforeach;?></table><?php if(!$rows):?><p>Sin POA registrados para el ejercicio.</p><?php endif;else:?><p>No hay ejercicios registrados.</p><?php endif;?></section></div><?php return ob_get_clean();
}

// R23: identidad institucional común. Solo texto, sin HTML ni URLs configurables.
function r23fields():array{return [
 'institucion'=>['Nombre de la institución','Cooperativa Kato-Ki R.L.',100,'general'],
 'aplicacion'=>['Nombre de la plataforma','PME Gerencial',70,'general'],
 'login_titulo'=>['Título de inicio de sesión','Bienvenido',90,'login'],
 'login_subtitulo'=>['Descripción de inicio de sesión','Ingresa con tu cuenta institucional.',180,'login'],
 'login_pie'=>['Texto al pie de inicio de sesión','Acceso institucional controlado.',160,'login'],
 'ejecutivo_titulo'=>['Título del dashboard ejecutivo','Dirección institucional',90,'ejecutivo'],
 'ejecutivo_subtitulo'=>['Subtítulo del dashboard ejecutivo','Panorama ejecutivo de planificación, cumplimiento y ejecución.',180,'ejecutivo'],
 'operativo_titulo'=>['Título del dashboard administrativo','Dashboard de seguimiento',90,'operativo'],
 'operativo_subtitulo'=>['Subtítulo del dashboard administrativo','Seguimiento de planificación y monitoreo',180,'operativo'],
 'consulta_titulo'=>['Título de consulta por unidad','Consulta de planificación',90,'operativo'],
 'cumplimiento'=>['Tarjeta cumplimiento','Cumplimiento institucional',70,'paneles'],
 'poas'=>['Tarjeta registro POA','POA registrados',70,'paneles'],
 'medicion'=>['Tarjeta medición','Unidades con nota',70,'paneles'],
 'riesgo'=>['Tarjeta riesgo','Unidades en riesgo',70,'paneles'],
 'ejecucion'=>['Tarjeta ejecución','Ejecución presupuestaria',70,'paneles'],
 'vencidas'=>['Tarjeta actividades','Actividades vencidas',70,'paneles'],
 'prioridades'=>['Sección prioridades','Prioridades de seguimiento',90,'paneles'],
 'evolucion'=>['Sección evolución','Evolución institucional',90,'paneles'],
 'estado'=>['Sección estado de unidades','Estado de las unidades',90,'paneles'],
 'presupuesto'=>['Sección presupuesto','Control presupuestario',90,'paneles'],
 'indicadores'=>['Sección indicadores','Indicadores de los POA',90,'paneles'],
 'puntualidad'=>['Sección puntualidad','Puntualidad de actividades',90,'paneles'],
 'contribucion'=>['Sección contribución','Contribución institucional',90,'paneles'],
 'consolidados'=>['Sección consolidados','Unidades consolidadas y sus notas',90,'paneles']
];}
function r23defaults():array{return array_map(fn($r)=>$r[1],r23fields());}
function r23textValid($value,int $max):bool{
 return is_string($value)&&trim($value)!==''&&strlen($value)<=$max*4&&preg_match('//u',$value)===1&&preg_match('/[\x00-\x1f\x7f]/',$value)!==1&&preg_match('/^.{1,'.$max.'}$/usD',trim($value))===1;
}
function r23validate($in):array{
 if(!is_array($in))throw new DomainException('Configuración de textos inválida.');$out=[];
 foreach(r23fields() as $k=>[$label,$default,$max,$group]){if(!r23textValid($in[$k]??null,$max))throw new DomainException('Revise el campo «'.$label.'» (máximo '.$max.' caracteres, sin saltos de línea).');$out[$k]=trim($in[$k]);}
 return $out;
}
function r23decode($raw):array{
 $out=r23defaults();if(!is_string($raw)||$raw==='')return $out;$v=json_decode($raw,true);
 if(!is_array($v))return $out;foreach(r23fields() as $k=>[$label,$default,$max])if(r23textValid($v[$k]??null,$max))$out[$k]=trim($v[$k]);return $out;
}
function r23logoValue($raw):string{
 if(!is_string($raw)||$raw==='')return '';$v=json_decode($raw,true);
 if(!is_array($v)||!in_array($v['mime']??'', ['image/png','image/jpeg'],true)||!is_string($v['data']??null)||strlen($v['data'])>1398104||!preg_match('/^[A-Za-z0-9+\/=]+$/D',$v['data']))return '';
 $content=base64_decode($v['data'],true);if($content===false||strlen($content)>1048576)return '';
 $dim=@getimagesizefromstring($content);if(!$dim||$dim['mime']!==$v['mime']||$dim[0]>2000||$dim[1]>2000)return '';
 return 'data:'.$v['mime'].';base64,'.base64_encode($content);
}
// Este lector funciona tanto en el router público QA como en la aplicación autenticada.
// No incluye usuarios, roles, credenciales, configuración de informes ni datos del POA.
function r23brand(PDO $db):array{
 $defaults=r23defaults()+['logo'=>''];
 try{
  if($db->query('SELECT DATABASE()')->fetchColumn()!==PME_DB_NAME)return $defaults;
  $s=$db->prepare("SELECT clave,valor FROM pme_configuracion WHERE clave IN ('institucional_logo92','qa118_r23_identidad')");$s->execute();$rows=$s->fetchAll(PDO::FETCH_ASSOC);$values=array_column($rows,'valor','clave');
  return r23decode($values['qa118_r23_identidad']??null)+['logo'=>r23logoValue($values['institucional_logo92']??null)];
 }catch(Throwable $e){error_log('PME R23: identidad no disponible');return $defaults;}
}
function r23escape(string $v):string{return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function r23loginHTML(array $brand,string $csrf,bool $failure):string{
 $e=fn(string $v)=>r23escape($v);$name=$e($brand['institucion']);$app=$e($brand['aplicacion']);$logo=$brand['logo']??'';
 // El origen es r23brand, que valida la imagen almacenada. La ruta y el proveedor son fijos.
 if(!preg_match('/^data:image\/(png|jpeg);base64,[A-Za-z0-9+\/=]+$/D',$logo))$logo='';
 ob_start();?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=$app?> | Producción</title><style>
 *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:26px;background:radial-gradient(ellipse at 12% 12%,#164d43 0%,transparent 39%),radial-gradient(ellipse at 92% 88%,#213b62 0%,transparent 40%),#0b1422;color:#edf6ff;font:16px/1.5 "Segoe UI",system-ui,sans-serif}main{width:min(100%,900px);display:grid;grid-template-columns:1fr 1fr;background:#142234;border:1px solid #436270;border-radius:28px;overflow:hidden;box-shadow:0 30px 85px #0008;animation:enter .45s ease-out}.brand{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:420px;text-align:center;padding:44px 36px;background:radial-gradient(circle at 50% 26%,#397d6d55,transparent 64%),linear-gradient(150deg,#19443e,#142f42);border-right:1px solid #3d6665}.logo{display:block;max-width:min(100%,230px);width:auto;max-height:155px;object-fit:contain;margin:0 auto 24px;border-radius:17px;filter:drop-shadow(0 8px 14px #071f2677)}.brand h1{font-size:27px;line-height:1.25;margin:0 0 10px;overflow-wrap:anywhere}.brand p{font-size:15px;color:#bfe2dc;margin:0}.access{display:flex;flex-direction:column;justify-content:center;padding:44px 38px;min-width:0}.environment{align-self:flex-start;display:inline-flex;align-items:center;gap:7px;font-size:12px;color:#9ce9d7;background:#19403f;border:1px solid #356c65;border-radius:20px;padding:5px 11px}.dot{display:inline-block;width:7px;height:7px;background:#60d9bd;border-radius:50%}h2{font-size:32px;line-height:1.2;margin:20px 0 8px;overflow-wrap:anywhere}p{color:#b7c8da;margin:8px 0 20px}button{width:100%;display:flex;align-items:center;justify-content:center;gap:10px;margin:13px 0 17px;min-height:52px;padding:12px;border:none;border-radius:12px;background:#62d7bc;color:#092a24;font:650 15px "Segoe UI",system-ui,sans-serif;cursor:pointer;box-shadow:0 8px 20px #0a171b60;transition:filter .2s,transform .2s}button:hover{filter:brightness(1.1);transform:translateY(-1px)}button:focus-visible{outline:3px solid #fff;outline-offset:3px}.ms{display:grid;grid-template-columns:repeat(2,9px);gap:2px}.ms i{height:9px;display:block}.ms i:nth-child(1){background:#f25022}.ms i:nth-child(2){background:#7fba00}.ms i:nth-child(3){background:#00a4ef}.ms i:nth-child(4){background:#ffb900}.foot{text-align:center;font-size:12px;color:#afc0d0;margin:12px 0 0}.error{border:1px solid #b87c7c;background:#412e39;color:#ffd1d1;padding:10px;border-radius:8px;font-size:13px}@media(max-width:680px){body{padding:14px}main{grid-template-columns:1fr;max-width:470px}.brand{min-height:0;padding:26px 22px;border-right:0;border-bottom:1px solid #3d6665}.logo{max-height:95px;margin-bottom:14px}.brand h1{font-size:22px}.access{padding:27px 23px}h2{font-size:27px}}@keyframes enter{from{opacity:.3;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}@media(prefers-reduced-motion:reduce){main{animation:none}button{transition:none}}
 </style></head><body><main><div class="brand"><?php if($logo!==''):?><img class="logo" src="<?=$e($logo)?>" alt="<?=$name?>"><?php endif;?><h1><?=$name?></h1><p><?=$app?></p></div><div class="access"><span class="environment"><span class="dot"></span> Producción</span><h2><?=$e($brand['login_titulo'])?></h2><p><?=$e($brand['login_subtitulo'])?></p><?php if($failure):?><p class="error" role="alert">No se completó la autenticación. Consulta al administrador.</p><?php endif;?><form method="post" action="/auth/index.php?ambiente=produccion"><input type="hidden" name="csrf" value="<?=$e($csrf)?>"><button name="action" value="login"><span class="ms" aria-hidden="true"><i></i><i></i><i></i><i></i></span>Iniciar sesión con Microsoft</button></form><p class="foot"><?=$e($brand['login_pie'])?></p></div></main></body></html><?php return ob_get_clean();
}
function r23showLogin(string $csrf,bool $failure):never{
 $brand=r23defaults()+['logo'=>''];
 try{require_once PME_PRIVADO_DIR . '/pme_qa_db.php';$brand=r23brand(pmeDb());}catch(Throwable $e){error_log('PME R23: identidad de acceso no disponible');}
 header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'self' https://login.microsoftonline.com; frame-ancestors 'none'; base-uri 'none'",true);
 echo r23loginHTML($brand,$csrf,$failure);exit;
}
function r23editor(PDO $db,string $csrf):string{
 $brand=r23brand($db);$groups=['general'=>'Identidad común','login'=>'Inicio de sesión','ejecutivo'=>'Dashboard ejecutivo','operativo'=>'Vista operativa y consulta','paneles'=>'Títulos de secciones y tarjetas ejecutivas'];ob_start();?>
 <section class="panel"><h2>Textos de la plataforma</h2><p>Los cambios se aplican en Producción al volver a cargar la pantalla. El nombre institucional y el nombre de la plataforma se usan también en el menú y la ventana de acceso. El ambiente y el proveedor Microsoft son fijos.</p><form method="post" class="m74form" action="<?=h(x92url())?>"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="x92"><input type="hidden" name="op" value="identidad23"><style>.r23editgroup{border:1px solid #34465f;padding:15px;margin:7px 0;border-radius:12px;width:100%}.r23editgroup summary{font-weight:650;cursor:pointer}.r23editfields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr));gap:12px;margin-top:12px}.r23editfields label{display:grid!important;gap:6px}.r23editfields input{width:100%!important}.r23identitypreview{display:flex;gap:15px;align-items:center;padding:16px 18px;border:1px solid #385363;border-radius:12px;background:#1b2c40;margin:12px 0}.r23identitypreview img{max-width:145px;max-height:85px;object-fit:contain}</style><div class="r23identitypreview"><?php if($brand['logo']):?><img src="<?=h($brand['logo'])?>" alt="Logo institucional"><?php else:?><span style="color:#b5c1d0">Sin logo registrado</span><?php endif;?><div><strong><?=h($brand['institucion'])?></strong><br><?=h($brand['aplicacion'])?></div></div><?php foreach($groups as $g=>$label):?><details class="r23editgroup" <?=$g==='general'||$g==='login'?'open':''?>><summary><?=h($label)?></summary><div class="r23editfields"><?php foreach(r23fields() as $k=>[$field,$default,$max,$group]):if($group!==$g)continue;?><label><?=h($field)?><input name="texto23[<?=h($k)?>]" maxlength="<?=$max?>" required value="<?=h($brand[$k])?>"></label><?php endforeach;?></div></details><?php endforeach;?><button class="p100primary">Guardar textos</button></form><details><summary>Restablecer todos los textos predeterminados</summary><form method="post" action="<?=h(x92url())?>"><input type="hidden" name="csrf" value="<?=h($csrf)?>"><input type="hidden" name="action" value="x92"><p>Se conserva el logo y los datos de planificación.</p><button name="op" value="identidad23_reset">Confirmar restablecimiento</button></form></details></section>
 <?php return ob_get_clean();
}
