<?php
declare(strict_types=1);
require_once __DIR__.'/motor84.php';
require_once __DIR__.'/tiempo118.php';
require_once __DIR__.'/metas117.php';
require_once __DIR__.'/gerencial121.php';
function p84url(int $id=0,int $month=1):string{return '/auth/index.php?ambiente=produccion&mod=poa&plan='.$id.'&mes='.$month;}
function p84int($x,int $min=1,int $max=PHP_INT_MAX):int{$n=filter_var($x,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);if($n===false)throw new DomainException('Identificador o período inválido.');return $n;}
function p84text($v,int $max=2000,bool $empty=false):string{if(!is_string($v)||strlen($v)>$max||(!$empty&&trim($v)===''))throw new DomainException('Texto inválido.');return trim($v);}
function p84plan(PDO $db,int $id,bool $lock=false):array{$r=q($db,"SELECT p.*,u.nombre unidad,u.activo,u.modalidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE p.id=? AND u.modalidad='propio' AND LEFT(u.codigo,5)='INST_'".($lock?' FOR UPDATE':''),[$id])->fetch();if(!$r)throw new DomainException('POA no encontrado.');return $r;}
function p84rows(PDO $db,int $id):array{return [
 'objetivos'=>q($db,'SELECT id,nombre FROM pme_objetivos WHERE plan_id=? ORDER BY orden,id',[$id])->fetchAll(),
 'resultados'=>q($db,'SELECT r.id,r.nombre,r.objetivo_id FROM pme_resultados r JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? ORDER BY r.orden,r.id',[$id])->fetchAll(),
 'actividades'=>q($db,'SELECT a.id,a.nombre,a.resultado_id,a.metodo FROM pme_actividades a JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? ORDER BY a.orden,a.id',[$id])->fetchAll(),
 'hitos'=>q($db,'SELECT h.id,h.nombre,h.actividad_id,h.peso FROM pme_hitos h JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? ORDER BY h.orden,h.id',[$id])->fetchAll(),
 'notas'=>q($db,'SELECT v.hito_id,v.mes,v.nota,v.observacion FROM pme_avances_hito v JOIN pme_hitos h ON h.id=v.hito_id JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=?',[$id])->fetchAll()];}
function p84editable(array $p,array $years):bool{return (int)$p['activo']===1&&$p['modalidad']==='propio'&&($years[(int)$p['anio']]['estado']??'')==='planificacion';}
// QA115: immutable-in-application structure snapshots, within the existing write transaction.
function p115snapshot(PDO $db,int $id,int $actor):void {
 $p=p84plan($db,$id,true);$d=p84rows($db,$id);unset($d['notas']);
 $rev=(int)$p['revision'];
 if(q($db,"SELECT 1 FROM pme_auditoria WHERE accion='poa_version115' AND entidad='pme_planes' AND entidad_id=? AND JSON_UNQUOTE(JSON_EXTRACT(detalle,'$.revision'))=? LIMIT 1",[(string)$id,(string)$rev])->fetchColumn())return;
 $payload=['revision'=>$rev,'anio'=>(int)$p['anio'],'unidad'=>$p['unidad'],'objetivo_general'=>$p['objetivo_general'],'estructura'=>$d,'presupuesto_actividades'=>array_map(static fn($v)=>array_intersect_key($v,['previsto'=>true]),b9read($db,$id)),'programacion'=>array_map(static fn($v)=>array_intersect_key($v,array_flip(['responsable','inicio','fin'])),read118($db,'inst_tiempo118_'.$id)['items']??[]),'cortes'=>q($db,'SELECT corte,peso FROM pme_cortes WHERE plan_id=?',[$id])->fetchAll()];
 q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$actor,'poa_version115','pme_planes',(string)$id,json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function p84post(array $u,bool $admin=true):never{
 $db=pmeDb();$id=0;$month=1;$saved=false;
 try{
 if($db->query('SELECT DATABASE()')->fetchColumn()!==PME_DB_NAME)throw new RuntimeException('Base inesperada');
 $db->beginTransaction();
 if(!q($db,"SELECT id FROM pme_roles WHERE codigo='institucional_admin' FOR UPDATE")->fetchColumn())throw new DomainException('Rol de arranque no disponible.');
 $actor=q($db,'SELECT id FROM pme_usuarios WHERE id=? AND activo=1 AND entra_tenant_id=? AND password_hash IS NULL FOR UPDATE',[$u['id'],TENANT70])->fetchColumn();
 if(!$actor||($admin&&!q($db,"SELECT 1 FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id JOIN pme_permisos_rol p ON p.rol_id=r.id WHERE a.usuario_id=? AND a.activo=1 AND r.activo=1 AND r.codigo NOT LIKE 'qa%' AND a.alcance='institucional' AND a.unidad_id IS NULL AND p.modulo='seguridad' AND p.accion='manage' LIMIT 1",[$actor])->fetchColumn()))throw new DomainException('Autorización no vigente.');
 $writeScope=$admin?[]:r18scope($db,(int)$actor,r18op($_POST['op']??''));
 $control21=r21control($db,true);$rules21=$admin?[]:r21actorRules($db,(int)$actor,$control21);$grant21=null;$reason21='';$years=m77read($db,true);$op=$_POST['op']??'';$month=p84int($_POST['mes']??1,1,12);
 if($op==='crear'){
  $year=p84int($_POST['anio']??null,2026,2100);$uid=p84int($_POST['unidad']??null);$name=p84text($_POST['nombre']??null);$unit=q($db,"SELECT id FROM pme_unidades WHERE id=? AND activo=1 AND modalidad='propio' AND LEFT(codigo,5)='INST_' FOR UPDATE",[$uid])->fetchColumn();
  if((!$admin&&!s91canWrite($writeScope,$uid))||!$unit||($years[$year]['estado']??'')!=='planificacion')throw new DomainException('Seleccione unidad propia activa y ejercicio habilitado.');
  r24creationGuard($db,$year);
  r21require($control21,$rules21[$uid]??[],$admin,(int)$actor,0,$uid,'plan:create');
  q($db,'INSERT INTO pme_planes(unidad_id,anio,objetivo_general) VALUES (?,?,?)',[$uid,$year,$name]);$id=(int)$db->lastInsertId();
  foreach(['q1','semester','q3','annual'] as $i=>$cut)q($db,'INSERT INTO pme_cortes(plan_id,corte,peso) VALUES (?,?,?)',[$id,$cut,m77fmt($years[$year]['parametros']['pesos'][$i])]);
  $detail=['unidad'=>$uid,'anio'=>$year,'objetivo_general'=>$name];
 }else{
  $id=p84int($_POST['plan']??null);$p=p84plan($db,$id,true);if((!$admin&&!s91canWrite($writeScope,(int)$p['unidad_id']))||!p84editable($p,$years))throw new DomainException('Ejercicio o unidad no habilitados para escritura.');
  if(p84int($_POST['revision']??null,0)!==(int)$p['revision'])throw new DomainException('El POA cambió. Recargue antes de guardar.');
  $d=p84rows($db,$id);$detail=[];
  $state=read118($db,'inst_tiempo118_'.$id,true);
  if($op==='programacion'){
   if(!$admin||!empty($state['closed']))throw new DomainException('Solo administración puede completar o corregir programación sin meses cerrados.');
   $key=p84text($_POST['clave']??'',50);if(!isset(nodes118($d)[$key]))throw new DomainException('Elemento ajeno al POA.');
   p115snapshot($db,$id,(int)$actor);
   $detail=r5program($db,$p,$d,$state,$_POST,$key,true,(int)$actor,$month,true);
   if(str_starts_with($key,'actividades-'))$detail['presupuesto']=b9planSave($db,$p,$d,$state,$_POST,(int)substr($key,12),$admin,true);
  }elseif($op==='presupuesto_real'){
   $detail=b9realSave($db,$p,$d,$state,$_POST,$admin,$month);
  }elseif($op==='fecha_real'){
   $detail=r5actual($db,$p,$d,$state,$_POST,$admin,(int)$actor,$month);
  }elseif(in_array($op,['cerrar','reabrir'],true)){
   if($op==='reabrir'&&$admin)r24legacyReopenGuard($db,$p,$month);
   $detail=timeSave118($db,$p,$d,$state,$_POST,$admin,(int)$actor,$month);
  }elseif(in_array($op,['ind19_programa','ind19_retirar','ind20_pesos','ind19_aprobar','ind19_reabrir','ind19_real'],true)){
   if(in_array($op,['ind19_programa','ind19_retirar','ind20_pesos'],true)){
    $key21=match($op){'ind19_programa'=>(($_POST['indicador']??'')===''?'indicador:create':'indicador:edit'),'ind19_retirar'=>'indicador:retire',default=>'indicador:weights'};
    r21require($control21,$rules21[(int)$p['unidad_id']]??[],$admin,(int)$actor,$id,(int)$p['unidad_id'],$key21);
   }
   $detail=i19save($db,$p,$d,$state,$_POST,$admin,(int)$actor);
  }elseif(in_array($op,['meta_programa','meta_aprobar','meta_real'],true)){
   if($op==='meta_real'){
    $end=3*(1+p84int($_POST['corte']??null,0,3));open118($state,$end);
    if(sprintf('%04d-%02d',$p['anio'],$end)>substr(today118(),0,7))throw new DomainException('El corte aún no está disponible.');
   }elseif(!empty($state['closed']))throw new DomainException('Hay cierres mensuales.');
   $detail=p117save($db,$p,$d,(int)$actor,$admin,$_POST);
  }elseif($op==='nota'){
   open118($state,$month);
   if(sprintf('%04d-%02d',$p['anio'],$month)>substr(today118(),0,7))throw new DomainException('Mes futuro.');
   $hid=p84int($_POST['elemento']??null);if(!isset(array_column($d['hitos'],null,'id')[$hid]))throw new DomainException('Hito ajeno al POA.');
   // Reject incomplete structure or invalid weights before the first measurement.
   $check=pme53tree($d,$month);if($check['avisos'])throw new DomainException('Complete la estructura y las ponderaciones antes de registrar avances.');
   $note=m77fmt(m77percent($_POST['nota']??null));$obs=p84text($_POST['obs']??'',2000,true);$old=q($db,'SELECT nota,observacion FROM pme_avances_hito WHERE hito_id=? AND mes=?',[$hid,$month])->fetch();
   if($old&&$old['nota']!==null&&!$admin)throw new DomainException('Avance guardado. Solo administración puede corregirlo.');
   $correction='';if($old&&$old['nota']!==null){$correction=r11correction($_POST['motivo_nota']??'');}
   q($db,'INSERT INTO pme_avances_hito(hito_id,mes,nota,completado,observacion,usuario_id) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE nota=?,completado=?,observacion=?,usuario_id=?',[$hid,$month,$note,(int)((float)$note===100.0),$obs,$actor,$note,(int)((float)$note===100.0),$obs,$actor]);$detail=['hito'=>$hid,'mes'=>$month,'anterior'=>$old,'nota'=>$note,'observacion'=>$obs,'motivo_correccion'=>$correction];
  }else{
   if($d['notas']||!empty($state['closed']))throw new DomainException('Estructura protegida: existen avances o cierres.');
   p115snapshot($db,$id,(int)$actor);
   $name=p84text($_POST['nombre']??null);
   if($op==='general'){$grant21=r21require($control21,$rules21[(int)$p['unidad_id']]??[],$admin,(int)$actor,$id,(int)$p['unidad_id'],'general:edit',$id);$reason21=r21reason($_POST['motivo21']??null);if($name===$p['objetivo_general'])throw new DomainException('No hay cambios en la descripción.');q($db,'UPDATE pme_planes SET objetivo_general=? WHERE id=?',[$name,$id]);$detail=['anterior'=>$p['objetivo_general'],'nuevo'=>$name];}
   elseif($op==='elemento'){
    $level=$_POST['nivel']??'';$map=['objetivos'=>['pme_objetivos','plan_id',null],'resultados'=>['pme_resultados','objetivo_id','objetivos'],'actividades'=>['pme_actividades','resultado_id','resultados'],'hitos'=>['pme_hitos','actividad_id','actividades']];if(!is_string($level)||!isset($map[$level]))throw new DomainException('Nivel inválido.');[$table,$fk,$parentLevel]=$map[$level];
    $eid=p84int($_POST['elemento']??0,0);
    $grant21=r21require($control21,$rules21[(int)$p['unidad_id']]??[],$admin,(int)$actor,$id,(int)$p['unidad_id'],$level.($eid?':edit':':create'),$eid);
    if($eid)$reason21=r21reason($_POST['motivo21']??null);
    $extra=[];if($grant21!==null){$old=array_column($d[$level],null,'id')[$eid]??null;if(!$old)throw new DomainException('Elemento ajeno al POA.');if($name===$old['nombre'])throw new DomainException('No hay cambios en la descripción.');}
    else {if($level==='actividades'){if(!in_array($_POST['metodo']??null,['average','weighted'],true))throw new DomainException('Método inválido.');$extra=['metodo'=>$_POST['metodo']];}if($level==='hitos'){ $existing=$eid?(array_column($d['hitos'],null,'id')[$eid]??null):null; if($eid&&!$existing)throw new DomainException('Elemento ajeno al POA.'); $activityId=$eid?(int)$existing['actividad_id']:p84int($_POST['padre']??null); $activity=array_column($d['actividades'],null,'id')[$activityId]??null; if(!$activity)throw new DomainException('Actividad ajena al POA.'); $extra=['peso'=>$activity['metodo']==='weighted'?m77fmt(m77percent($_POST['peso']??null)):'0.0000']; }}
    if($eid){$old=array_column($d[$level],null,'id')[$eid]??null;if(!$old)throw new DomainException('Elemento ajeno al POA.');$fields=['nombre'=>$name]+$extra;q($db,'UPDATE '.$table.' SET '.implode(',',array_map(fn($k)=>$k.'=?',array_keys($fields))).' WHERE id=?',[...array_values($fields),$eid]);$detail=['nivel'=>$level,'elemento'=>$eid,'anterior'=>$old,'nuevo'=>$fields];}
    else{$parent=$parentLevel?p84int($_POST['padre']??null):$id;if($parentLevel&&!isset(array_column($d[$parentLevel],null,'id')[$parent]))throw new DomainException('Superior ajeno al POA.');$fields=[$fk=>$parent,'nombre'=>$name]+$extra;q($db,'INSERT INTO '.$table.'('.implode(',',array_keys($fields)).') VALUES ('.implode(',',array_fill(0,count($fields),'?')).')',array_values($fields));$detail=['nivel'=>$level,'elemento'=>$db->lastInsertId(),'nuevo'=>$fields];}
    if($grant21===null&&$level!=='objetivos')$detail['programacion']=r5program($db,$p,p84rows($db,$id),$state,$_POST,$level.'-'.(int)$detail['elemento'],$admin,(int)$actor,$month);
    if($grant21===null&&$level==='actividades')$detail['presupuesto']=b9planSave($db,$p,p84rows($db,$id),$state,$_POST,(int)$detail['elemento'],$admin);
    if($grant21===null&&$level==='hitos'&&$activity['metodo']==='average')$detail['redistribucion']=p102redistribute($db,$activityId);
    if($grant21===null&&$level==='actividades'&&$extra['metodo']==='average'&&(!$eid||$old['metodo']!==$extra['metodo']))$detail['redistribucion']=p102redistribute($db,(int)$detail['elemento']);
   }else throw new DomainException('Operación inválida.');
  }
  if($reason21!=='')$detail['motivo_edicion21']=$reason21;
  if($grant21!==null)$detail['autorizacion21']=r21consume($db,$control21,$grant21,time());
  q($db,'UPDATE pme_planes SET revision=revision+1 WHERE id=?',[$id]);
 }
 if(in_array($op,['crear','general','elemento','programacion'],true))p115snapshot($db,$id,(int)$actor);
 q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$actor,'poa84_'.$op,'pme_planes',(string)$id,json_encode($detail,JSON_THROW_ON_ERROR)]);$db->commit();$saved=true;$_SESSION['qa118_p84flash']=['ok'=>true,'text'=>($op==='nota'?'Avance guardado correctamente: '.$note.'%.':($op==='fecha_real'?'Fechas reales guardadas correctamente.':($op==='presupuesto_real'?'Gasto mensual guardado correctamente.':'Cambios guardados correctamente.')))];
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['qa118_p84flash']=['ok'=>false,'text'=>$e instanceof DomainException?$e->getMessage():'No se guardaron cambios. Consulte al administrador.'];if(!$e instanceof DomainException)error_log('PME QA84: transaction failed');}
 $destination=p100url($id,$month,($op??'')==='nota'?'monitoreo':((($op??'')==='general'||($op??'')==='crear')?'general':'estructura'));
 if(in_array($op??'',['fecha_real','presupuesto_real'],true))$destination=p100url($id,$month,'monitoreo').'#r5ejecucion';
 if(in_array($op??'',['cerrar','reabrir'],true))$destination=p100url($id,$month,'tiempo');
 if(in_array($op??'',['ind19_programa','ind19_retirar','ind20_pesos','ind19_aprobar','ind19_reabrir','ind19_real'],true))$destination=p100url($id,$month,'indicadores_poa').'&nodo_ind='.rawurlencode(is_string($_POST['nodo_ind']??null)?$_POST['nodo_ind']:'');
 if(in_array($op??'',['meta_programa','meta_aprobar','meta_real'],true))$destination=p100url($id,$month,'metas').'&resultado='.(int)($_POST['resultado']??0);
 if(!$saved&&($op??'')==='programacion'&&$id>0&&is_string($_POST['clave']??null)&&preg_match('/^(resultados|actividades|hitos)-([1-9][0-9]*)$/D',$_POST['clave'],$match)){$destination=p100url($id,$month,'estructura').'&'.http_build_query(['nivel101'=>$match[1],'id101'=>$match[2],'accion101'=>'programar']).'#p101editor';}
 elseif(!$saved&&($op??'')==='elemento'&&$id>0){
  $lv=$_POST['nivel']??'';$levels=['objetivos','resultados','actividades','hitos'];$idx=is_string($lv)?array_search($lv,$levels,true):false;
  if($idx!==false){$eid=filter_var($_POST['elemento']??0,FILTER_VALIDATE_INT)?:0;$pid=filter_var($_POST['padre']??0,FILTER_VALIDATE_INT)?:0;
   $destination=p100url($id,$month,'estructura').'&'.http_build_query(['nivel101'=>$eid?$lv:($idx?$levels[$idx-1]:'objetivos'),'id101'=>$eid?:($idx?$pid:0),'accion101'=>$eid?'editar':($idx?'agregar':'nuevo')]).'#p101editor';}
 }elseif(($op??'')==='elemento'&&isset($detail['nivel'],$detail['elemento'])&&in_array($detail['nivel'],['objetivos','resultados','actividades','hitos'],true)){$destination.='&nivel101='.$detail['nivel'].'&id101='.(int)$detail['elemento'].'#p101-'.$detail['nivel'].'-'.(int)$detail['elemento'];}
 header('Location: '.$destination,true,303);exit;
}
function p84fields(string $csrf,string $op,int $id=0,int $revision=0,int $month=1):string{return '<input type="hidden" name="csrf" value="'.h($csrf).'"><input type="hidden" name="action" value="poa84"><input type="hidden" name="op" value="'.h($op).'"><input type="hidden" name="plan" value="'.$id.'"><input type="hidden" name="revision" value="'.$revision.'"><input type="hidden" name="mes" value="'.$month.'">';}
function p100icon(string $kind):string{
 $paths=['add'=>'<path d="M12 5v14M5 12h14"/>','edit'=>'<path d="m15 5 4 4M4 20l4-1 12-12-4-4L4 15z"/>','tree'=>'<path d="M5 4v16M5 8h10M5 16h10"/><rect x="15" y="5" width="5" height="6" rx="1"/><rect x="15" y="13" width="5" height="6" rx="1"/>','calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 11h18"/>','file'=>'<path d="M6 3h8l4 4v14H6zM9 12h6M9 16h6"/>'];return '<svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.($paths[$kind]??$paths['file']).'</svg>';
}
function p100url(int $id,int $month,string $tab):string{return p84url($id,$month).'&vista='.$tab;}
function p100type(string $level):string{return ['objetivos'=>'objetivo específico','resultados'=>'resultado','actividades'=>'actividad','hitos'=>'hito'][$level];}
function p84form(string $csrf,array $p,int $month,string $level,int $parent,array $row=[],bool $weighted=false):string{$temporary=r21uiDecision($p,$level,'edit',(int)($row['id']??0))['grant']!==null;ob_start();?><form class="p100form" method="post" action="<?=h(p100url((int)$p['id'],$month,'estructura'))?>"><?=p84fields($csrf,'elemento',(int)$p['id'],(int)$p['revision'],$month)?><input type="hidden" name="nivel" value="<?=h($level)?>"><input type="hidden" name="padre" value="<?=$parent?>"><input type="hidden" name="elemento" value="<?=h($row['id']??0)?>"><label>Descripción: <?=h(p100type($level))?><textarea name="nombre" required maxlength="2000" rows="3"><?=h($row['nombre']??'')?></textarea></label><?=r21editingReason($p,$level,(int)($row['id']??0))?><?php if(!$temporary):?><?php if($level==='actividades'):?><label class="p100short">Modalidad de valoración<select name="metodo"><option value="average">Promedio de hitos</option><option value="weighted" <?=($row['metodo']??'')==='weighted'?'selected':''?>>Promedio ponderado</option></select></label><?php elseif($level==='hitos'&&$weighted):?><label class="p100short">Ponderación (%)<input name="peso" type="number" min="0" max="100" step="0.01" required value="<?=h(isset($row['peso'])?number_format((float)$row['peso'],2,'.',''):'100')?>"></label><?php elseif($level==='hitos'):?><p class="p101context">El sistema distribuye automáticamente el 100% entre los hitos de esta actividad. La calificación de cumplimiento se registra en Monitoreo.</p><?php endif;?><?=r5planFields($p,$level,$parent,$row)?><?=b9fields($p,$level,$row)?><?php endif;?><div class="p100actions"><button class="p100primary"><?=p100icon($row?'edit':'add')?> <?=h(($row?'Guardar ':'Registrar ').p100type($level))?></button></div></form><?php return ob_get_clean();}
function p101path(array $d,string $level,int $id):array{
 $levels=['objetivos','resultados','actividades','hitos'];$i=array_search($level,$levels,true);$path=[];
 if($i===false)return [];
 for(;$i>=0;$i--){$l=$levels[$i];$r=array_column($d[$l],null,'id')[$id]??null;if(!$r)return [];$path[$l]=$id;if($i>0)$id=(int)$r[[null,'objetivo_id','resultado_id','actividad_id'][$i]];}
 return $path;
}
function p101link(array $p,int $month,string $level,int $id,string $mode):string{
 return p100url((int)$p['id'],$month,'estructura').'&nivel101='.$level.'&id101='.$id.'&accion101='.$mode.'#p101editor';
}
function p100tree(array $d,string $level,int $parent,string $prefix,string $csrf,array $p,int $month,bool $edit,array $path=[],bool $admin=false):string{
 $levels=['objetivos','resultados','actividades','hitos'];$idx=array_search($level,$levels,true);$fk=[null,'objetivo_id','resultado_id','actividad_id'][$idx];$children=array_values(array_filter($d[$level],fn($r)=>$fk===null||(int)$r[$fk]===$parent));$out='';
 foreach($children as $i=>$r){$id=(int)$r['id'];$code=$prefix.($i+1);$type=p100type($level);$next=$levels[$idx+1]??null;$count=$next?count(array_filter($d[$next],fn($x)=>(int)$x[['objetivo_id','resultado_id','actividad_id'][$idx]]===$id)):0;
 $open=($path[$level]??null)===$id||($_GET['expansion']??'todo')!=='cerrado';
 $out.='<details id="p101-'.$level.'-'.$id.'" class="p100node p101node p100level'.$idx.'"'.($open?' open':'').'><summary><span class="p100tag">'.h(['OE','R','A','H'][$idx].'-'.$code).'</span><span class="p100nodetext"><small>'.h(ucfirst($type)).'</small><span>'.h($r['nombre']).'</span>'.r5summary($p,$level,$id).'</span><span class="p100count">'.($next?h($count.' '.p100type($next).($count===1?'':'s')):h('Peso: '.p102weight($d,$r))).'</span></summary><div class="p100body p101body">';
 if($edit||(!empty($p['_r5historical'])&&$level!=='objetivos')||in_array($level,['objetivos','resultados','actividades'],true)){$out.='<div class="p101tools">';if($level==='actividades')$out.='<span class="p101method">'.($r['metodo']==='weighted'?'Promedio ponderado':'Promedio de hitos').'</span>';
 if($edit){if(r21uiCan($p,$level,'edit',$id))$out.='<a class="p101edit" href="'.h(p101link($p,$month,$level,$id,'editar')).'">'.p100icon('edit').' Editar '.h($type).'</a>';if($next&&r21uiCan($p,$next,'create'))$out.='<a class="p101add" href="'.h(p101link($p,$month,$level,$id,'agregar')).'">'.p100icon('add').' Agregar '.h(p100type($next)).'</a>';}elseif(!empty($p['_r5historical'])&&$level!=='objetivos'){$out.='<a class="p101edit" href="'.h(p101link($p,$month,$level,$id,'programar')).'">'.p100icon('calendar').' Programación autorizada</a>';}$out.=p103actions($p,$level,$id,$admin,$month);$out.='</div>';}
 if($next)$out.=p100tree($d,$next,$id,$code.'.',$csrf,$p,$month,$edit,$path,$admin);$out.='</div></details>';}
 return $out;
}
function p101editor(array $d,array $p,int $month,string $csrf,bool $edit):array{
 $level=$_GET['nivel101']??'';$mode=$_GET['accion101']??'';$id=filter_var($_GET['id101']??0,FILTER_VALIDATE_INT)?:0;$levels=['objetivos','resultados','actividades','hitos'];$path=is_string($level)?p101path($d,$level,$id):[];
 if($mode==='programar'&&!empty($p['_r5historical'])&&$path&&in_array($level,['resultados','actividades','hitos'],true)){
  $row=array_column($d[$level],null,'id')[$id];$parent=(int)($row[['actividades'=>'resultado_id','hitos'=>'actividad_id'][$level]??'objetivo_id']);
  $back=p100url((int)$p['id'],$month,'estructura').'&nivel101='.$level.'&id101='.$id.'#p101-'.$level.'-'.$id;
  return ['<aside id="p101editor" class="p101editor"><div class="p101editorhead"><h3>Programación autorizada</h3><a class="p101edit" href="'.h($back).'">Cancelar</a></div><p class="p101context">'.h($row['nombre']).'</p><p>La estructura y las notas registradas no se modifican.</p><form class="p100form" method="post" action="'.h(p100url((int)$p['id'],$month,'estructura')).'">'.p84fields($csrf,'programacion',(int)$p['id'],(int)$p['revision'],$month).'<input type="hidden" name="clave" value="'.h($level.'-'.$id).'">'.r5planFields($p,$level,$parent,$row).b9fields($p,$level,$row).'<div class="p100actions"><button class="p100primary">Guardar programación</button></div></form></aside>', $path];
 }
 if(!$edit||!is_string($mode))return ['', $path];
 $row=[];$parent=(int)$p['id'];$context='';$target=$level;
 if($mode==='nuevo'&&$level==='objetivos'&&$id===0){$title='Nuevo objetivo específico';}
 elseif($path&&in_array($mode,['editar','agregar'],true)){$r=array_column($d[$level],null,'id')[$id];$idx=array_search($level,$levels,true);if($mode==='editar'){$row=$r;$parent=$idx?(int)$r[[null,'objetivo_id','resultado_id','actividad_id'][$idx]]:(int)$p['id'];$title='Editar '.p100type($level);}else{if($idx===3)return ['', $path];$target=$levels[$idx+1];$parent=$id;$context=$r['nombre'];$title='Agregar '.p100type($target);}}
 else return ['', $path];
 if(!r21uiCan($p,$target,$row?'edit':'create',(int)($row['id']??0)))return ['', $path];
 $back=p100url((int)$p['id'],$month,'estructura').($path?'&nivel101='.$level.'&id101='.$id.'#p101-'.$level.'-'.$id:'#p101tree');
 return ['<aside id="p101editor" class="p101editor"><div class="p101editorhead"><h3>'.h($title).'</h3><a class="p101edit" href="'.h($back).'">Cancelar</a></div>'.($context!==''?'<p class="p101context">Vinculado a: '.h($context).'</p>':'').p84form($csrf,$p,$month,$target,$parent,$row,$target==='hitos'&&((array_column($d['actividades'],null,'id')[$parent]['metodo']??'')==='weighted')).'</aside>', $path];
}
function guia119(array $d,array $p,int $month,bool $edit,array $years,bool $authorized):string{
 $id=(int)$p['id'];$target='';$action='';$issues=[];$levelNames=['objetivos'=>'Objetivos','resultados'=>'Resultados','actividades'=>'Actividades','hitos'=>'Hitos'];
 if(!$d['objetivos']){
  $issues[]='Comienza con el primer objetivo específico. Después podrás vincular resultados, actividades e hitos.';
  $target=p101link($p,$month,'objetivos',0,'nuevo');$action='Crear primer objetivo';
 }
 foreach(r5ordered($d) as [$key,$level,$name,$parent]){if(empty($p['_r5time']['items'][$key]['inicio'])||empty($p['_r5time']['items'][$key]['fin'])){$issues[]='Sin programación prevista · '.$name;if(!$target){$rid=(int)substr($key,strrpos($key,'-')+1);$target=p101link($p,$month,$level,$rid,'editar');$action='Programar '.p100type($level);}}}
 foreach([['objetivos','resultados','objetivo_id'],['resultados','actividades','resultado_id'],['actividades','hitos','actividad_id']] as [$level,$next,$fk]){
  $by=[];foreach($d[$next] as $row)$by[(int)$row[$fk]][]=$row;
  foreach($d[$level] as $r){
   $rid=(int)$r['id'];$rows=$by[$rid]??[];
   if(!$rows){$issues[]=ucfirst(p100type($level)).' sin '.p100type($next).' · '.$r['nombre'];
    if(!$target){$target=p101link($p,$month,$level,$rid,'agregar');$action='Agregar '.p100type($next);}
   }elseif($level==='actividades'&&$r['metodo']==='weighted'){
    $weights=array_column($rows,'peso');$total=array_sum($weights);
    if(abs($total-100)>0.00001||min($weights)<0||max($weights)>100){
     $issues[]='Revisa los pesos de los hitos de «'.$r['nombre'].'». Suman '.number_format($total,2).'% y deben sumar 100%.';
     if(!$target){$target=p100url($id,$month,'estructura').'&nivel101=actividades&id101='.$rid.'#p101-actividades-'.$rid;$action='Revisar hitos';}
    }
   }
  }
 }
 $status=$years[(int)$p['anio']]['estado']??'';
 $why=!$authorized?'Tu perfil permite consultar esta unidad.':(!(int)$p['activo']?'La unidad está inactiva.':($status!=='planificacion'?(m77states()[$status]??'Ejercicio sin habilitar').'.':'Ya existen avances registrados. Se conserva la estructura.'));
 ob_start();?>
 <div class="g119"><div><strong><?=!$edit?'Estructura de solo lectura':(!$issues?'Estructura vinculada':(count($issues)>1?count($issues).' pendientes de estructura':'Siguiente paso'))?></strong>
 <?php if(!$edit):?><p><?=h($why)?></p><?php endif;?>
 <?php if($issues):?><p><?=h(!$edit&&!$d['objetivos']?'Sin objetivos específicos registrados.':$issues[0])?></p>
 <?php if(count($issues)>1):?><details><summary>Ver otros pendientes (<?=count($issues)-1?>)</summary><ul><?php foreach(array_slice($issues,1) as $message):?><li><?=h($message)?></li><?php endforeach;?></ul></details><?php endif;?>
 <?php else:?><p>Cada objetivo tiene resultados, actividades e hitos. Los informes reflejan los datos guardados.</p><?php endif;?></div>
 <?php if($edit&&$target&&r21guide($p,$target)):?><a class="g119cta" href="<?=h($target)?>"><?=h($action)?></a><?php endif;?></div>
 <?php return ob_get_clean();
}
function enlace119(PDO $db,int $id,bool $admin):string{
 $args=['mod'=>'pdf','plan'=>$id,'periodo'=>'annual'];
 try{
 $all=read118($db,'inst_pdf118');
 if(!$all&&$admin)$args['plantilla']='base';
 else{
  $allowed=array_filter($all,fn($t)=>!empty($t['activa'])&&($admin||!empty($t['compartir'])));
  if(!$allowed)return '';
  $args['plantilla']=(string)array_key_first($allowed);
 }
 }catch(Throwable $e){return '';}
 return '<a class="g119pdf" href="'.h(p114url($args)).'">Informe anual PDF ↗</a>';
}

function p84render(PDO $db,string $csrf,?array $user=null):string{
 $control21=r21control($db);$rules21=$user===null?[]:r21actorRules($db,(int)$user['id'],$control21);$years=m77read($db);$units=q($db,"SELECT id,nombre FROM pme_unidades WHERE activo=1 AND modalidad='propio' AND LEFT(codigo,5)='INST_' ORDER BY nombre")->fetchAll();$plans=q($db,"SELECT p.id,p.unidad_id,p.anio,u.nombre unidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE u.modalidad='propio' AND LEFT(u.codigo,5)='INST_' ORDER BY p.anio DESC,u.nombre")->fetchAll();
 if($user!==null){$units=array_values(array_filter($units,fn($r)=>isset($user['r18']['poa:write'][(int)$r['id']],$rules21[(int)$r['id']]['plan:create'])));$plans=array_values(array_filter($plans,fn($r)=>isset($user['scope'][(int)$r['unidad_id']])));}
 $id=filter_var($_GET['plan']??0,FILTER_VALIDATE_INT)?:0;$month=filter_var($_GET['mes']??1,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]])?:1;$open=array_filter($years,fn($r)=>$r['estado']==='planificacion');
 if($user!==null&&$id>0&&!in_array($id,array_map('intval',array_column($plans,'id')),true)){http_response_code(403);exit('POA no autorizado');}
 ob_start();?><header class="pme-heading"><div class="pme-eyebrow">Centro de gestión institucional</div><h1>Planificación y monitoreo</h1><p>POA propio · Acceso según autorización</p></header><div class="m74"><?php if(isset($_SESSION['qa118_p84flash'])):?><?php $flash=$_SESSION['qa118_p84flash'];unset($_SESSION['qa118_p84flash']);$ok=is_array($flash)&&!empty($flash['ok']);?><div class="r6flash <?=$ok?'r6success':'r6error'?>" role="<?=$ok?'status':'alert'?>"><strong><?=$ok?'Guardado correctamente':'Atención: operación no confirmada'?></strong><span><?=h(is_array($flash)?($flash['text']??''): $flash)?></span><a href="<?=h(p100url($id,$month,in_array($_GET['vista']??'',['general','estructura','monitoreo','evaluacion','metas','indicadores_poa','tiempo'],true)?$_GET['vista']:'estructura'))?>">Cerrar aviso</a></div><?php endif;?><style>
.r6flash{position:fixed;z-index:1000;bottom:18px;right:18px;width:min(440px,calc(100vw - 36px));padding:16px;border:1px solid;border-radius:12px;box-shadow:0 8px 28px #0008;display:grid;gap:6px;color:#edf3fa}.r6success{background:#163a31;border-color:#65d6ac;animation:r7dismiss .22s ease 3s forwards}.r6success:hover,.r6success:focus-within{animation-play-state:paused}@keyframes r7dismiss{to{opacity:0;visibility:hidden;pointer-events:none}}@media(prefers-reduced-motion:reduce){.r6success{animation-duration:.01s}}.r6error{background:#3b2528;border-color:#f18c8c}.r6flash a{color:inherit;text-decoration:underline;font-size:13px;justify-self:end}.r6notice{padding:12px;border:1px solid #8e7848;background:#2d2921;color:#f2d79c;border-radius:9px;margin:12px 0}.g119,.g119top{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px}.g119{margin:14px 0;padding:17px 19px;background:#122b34;border:1px solid #24505a;border-radius:13px;overflow-wrap:anywhere}.g119>div{flex:1 1 280px;min-width:0}.g119 strong{color:#84e4d1}.g119 p{font-size:14px;color:#d4e3ee;margin:6px 0;line-height:1.5}.g119 summary,.g119switch>summary{cursor:pointer;color:#86e2cf;font-weight:600}.g119switch{margin-bottom:12px}.g119switch>summary{padding:9px 0}.g119 .g119cta,.g119top .g119pdf{display:inline-flex;align-items:center;padding:10px 15px;border-radius:9px;text-decoration:none;font-size:14px;font-weight:650;background:#65dabe;color:#09232a}.g119top .g119pdf{border:1px solid #40786f;background:#143336;color:#91efda}.g119 a:hover,.g119top a:hover{filter:brightness(1.14)}.g119top h2{overflow-wrap:anywhere}.p101node:target{outline:2px solid #63dabc;scroll-margin-top:75px}.m74 .p101editor{scroll-margin-top:20px}.m74 .p101editor textarea{min-height:105px}.g119switch .panel{margin-top:8px}@media(max-width:780px){.m74 .p101layout.p101hasform{display:flex;flex-direction:column}.m74 .p101hasform #p101editor{order:-1;position:static;width:100%}.m74 .p101hasform #p101tree{width:100%}}
</style><?php if($id>0):?><details class="g119switch"><summary>Cambiar de POA o consultar otros ejercicios</summary><?php endif;?><section class="panel"><h2>Planes operativos anuales</h2><?php if($open&&$units):?><details><summary>Registrar POA</summary><form class="m74form" method="post" action="<?=h(p84url())?>"><?=p84fields($csrf,'crear')?><label>Ejercicio<select name="anio"><?php foreach($open as $y=>$r):?><option><?=$y?></option><?php endforeach;?></select></label><label>Unidad<select name="unidad"><?php foreach($units as $r):?><option value="<?=h($r['id'])?>"><?=h($r['nombre'])?></option><?php endforeach;?></select></label><label class="p100wide">Objetivo general<textarea required name="nombre" maxlength="2000" rows="3"></textarea></label><button class="p100primary"><?=p100icon('add')?> Crear POA</button></form></details><?php else:?><p>Para registrar un POA, habilite un ejercicio y cree una unidad de modalidad propia en Mantenimiento.</p><?php endif;?><div class="d31scroll"><table><thead><tr><th>Ejercicio</th><th>Unidad</th><th>Acción</th></tr></thead><tbody><?php foreach($plans as $r):?><tr><td><?=h($r['anio'])?></td><td><?=h($r['unidad'])?></td><td><a href="<?=h(p84url((int)$r['id']))?>">Abrir POA</a></td></tr><?php endforeach;?></tbody></table></div><?php if(!$plans):?><p>Sin POA registrados.</p><?php endif;?></section>
 <?php if($id>0):?></details><?php endif;?><?php if($id>0):$p=p84plan($db,$id);$d=p84rows($db,$id);$write=p84editable($p,$years)&&($user===null||isset($user['write'][(int)$p['unidad_id']]));$p['_r18perms']=$user===null?null:array_map(fn($s)=>isset($s[(int)$p['unidad_id']]),$user['r18']??[]);$p['_r5time']=read118($db,'inst_tiempo118_'.$id);$p['_r5admin']=$user===null;$p['_r9budget']=b9read($db,$id);$p['_r9totals']=b9totals($d,$p['_r9budget']);$p['_r5historical']=$write&&$user===null&&empty($p['_r5time']['closed'])&&!empty($d['notas']);$p['_r21']=['control'=>$control21,'rules'=>$rules21[(int)$p['unidad_id']]??[],'admin'=>$user===null,'base'=>$user===null||!empty($p['_r18perms']['poa:write']),'actor'=>(int)($user['id']??0)];$structure=$write&&$p['_r21']['base']&&!$d['notas']&&empty($p['_r5time']['closed']);$rev=(int)$p['revision'];$notes=[];foreach($d['notas'] as $n)if((int)$n['mes']===$month)$notes[(int)$n['hito_id']]=$n;$series=[];for($m=1;$m<=12;$m++)$series[$m]=pme53tree($d,$m)['nota'];$fmt=fn($n)=>$n===null?'Sin datos':number_format($n,2).'%';?>
 <?php $tab=$_GET['vista']??'estructura';if(!is_string($tab)||!in_array($tab,['general','estructura','monitoreo','evaluacion','metas','indicadores_poa','tiempo'],true))$tab='estructura';$months=['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];?>
 <div class="p100workspace"><section class="panel p100hero"><div class="g119top"><div><div class="pme-eyebrow">Producción · POA #<?=$id?> · <?=h($p['anio'])?> · Rev. <?=$rev?></div><h2><?=h($p['unidad'])?></h2></div><?=(int)$p['activo']&&($user===null||!empty($p['_r18perms']['informes:pdf']))?enlace119($db,$id,$user===null):''?></div><div class="p100stats"><?php foreach(['Objetivos específicos'=>'objetivos','Resultados'=>'resultados','Actividades'=>'actividades','Hitos'=>'hitos'] as $label=>$key):?><a class="p102stat" href="<?=h(p100url($id,$month,'estructura').'&detalle='.$key.'#p101tree')?>"><small><?=h($label)?></small><strong><?=count($d[$key])?></strong><span>Ver detalle ↗</span></a><?php endforeach;?></div><nav class="p100tabs" aria-label="Secciones del POA"><?php foreach(['general'=>['Información general','file'],'estructura'=>['Estructura PME','tree'],'monitoreo'=>['Monitoreo','calendar'],'evaluacion'=>['Evaluación','file'],'indicadores_poa'=>['Indicadores del POA','file'],'metas'=>['Metas históricas','file'],'tiempo'=>['Cronograma','calendar']] as $k=>$v):?><a href="<?=h(p100url($id,$month,$k))?>" <?=$tab===$k?'aria-current="page"':''?>><?=p100icon($v[1])?><?=h($v[0])?></a><?php endforeach;?></nav></section><?=r21notice($p,$d,$month,$structure)?>
 <?php if($tab==='general'):?><section class="panel"><h2>Objetivo general</h2><p class="p100description"><?=h($p['objetivo_general'])?></p><?php if($structure&&r21uiCan($p,'general','edit',$id)):?><details class="p100action"><summary><?=p100icon('edit')?> Editar objetivo general</summary><form class="p100form" method="post" action="<?=h(p100url($id,$month,'general'))?>"><?=p84fields($csrf,'general',$id,$rev,$month)?><label>Descripción del objetivo general<textarea required name="nombre" maxlength="2000" rows="4"><?=h($p['objetivo_general'])?></textarea></label><?=r21editingReason($p,'general',$id)?><div class="p100actions"><button class="p100primary">Guardar objetivo general</button></div></form></details><?php endif;?></section>
 <?=b9panel($p,$d)?>
 <?php elseif($tab==='estructura'):[$editor101,$path101]=p101editor($d,$p,$month,$csrf,$structure);?><?=r5css()?><section class="panel p101structure"><div class="p101heading"><div><h2>Estructura de planificación</h2><p>Consulte la estructura completa o filtre por nivel de planificación. Los registros guardados solo se editan cuando su permiso o autorización individual lo permite.</p></div><?php if($structure&&r21uiCan($p,'objetivos','create')):?><a class="p101primary"  href="<?=h(p101link($p,$month,'objetivos',0,'nuevo'))?>"><?=p100icon('add')?> Nuevo objetivo</a><?php endif;?></div><?php if($editor101==='')echo guia119($d,$p,$month,$structure,$years,$user===null||isset($user['write'][(int)$p['unidad_id']]));?><?php $detailView=$_GET['detalle']??'';if(!is_string($detailView)||!in_array($detailView,['objetivos','resultados','actividades','hitos'],true))$detailView='';$search=$_GET['buscar']??'';if(!is_string($search))$search='';$search=substr(trim($search),0,200);$base=p100url($id,$month,'estructura');if($d['objetivos']):?><div class="p102bar"><a class="p101edit" href="<?=h($base.'#p101tree')?>">Estructura completa</a><a class="p101edit" href="<?=h($base.'&expansion=todo#p101tree')?>">Expandir todo</a><a class="p101edit" href="<?=h($base.'&expansion=cerrado#p101tree')?>">Contraer todo</a><form method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="poa"><input type="hidden" name="plan" value="<?=$id?>"><input type="hidden" name="mes" value="<?=$month?>"><input type="hidden" name="vista" value="estructura"><input type="hidden" name="detalle" value="<?=h($detailView)?>"><label>Buscar registro <input name="buscar" maxlength="200" value="<?=h($search)?>" placeholder="Descripción"></label><button>Buscar</button></form></div><?php endif;?><div class="p101layout<?=$editor101!==''?' p101hasform':''?>"><div id="p101tree" class="p101tree"><?=($detailView!==''||$search!=='')?p102list($d,$p,$month,$structure,$detailView,$search,$user===null):p100tree($d,'objetivos',$id,'',$csrf,$p,$month,$structure,$path101,$user===null)?><?php if(!$d['objetivos']):?><div class="pme-empty"><strong>Objetivo general</strong><p><?=h($p['objetivo_general'])?></p></div><?php endif;?></div><?=$editor101?></div><?=($user===null||!empty($p['_r18perms']['evaluacion:read']))?e105panel($db,$p,$d,$csrf,$user===null?$write:(p84editable($p,$years)&&!empty($p['_r18perms']['evidencias:write'])),$month):''?></section>
 <?php elseif($tab==='tiempo'||$tab==='monitoreo'): $state=read118($db,'inst_tiempo118_'.$id);if($tab==='monitoreo')$state['_r7baseline']=r7baseline($db,$id);if($tab==='tiempo'):echo timeUI118($p,$d,$state,$csrf,$month,$write,$user===null);else:?><?php $reason=r6monthReason($user===null?$write:(p84editable($p,$years)&&!empty($p['_r18perms']['monitoreo:write'])),$state,(int)$p['anio'],$month,today118());$canNote=$reason==='';?><section class="panel"><h2>Monitoreo mensual</h2><?php if(!$canNote):?><div class="r6notice" role="status"><strong>Modo consulta.</strong> <?=h($reason)?></div><?php endif;?><p><a class="p101edit" href="#r5ejecucion"><?=p100icon('calendar')?> Registrar ejecución real y presupuesto</a></p><?php if(!empty($state['closed'][$month])): ?><p>🔒 Mes cerrado</p><?php endif;?><form method="get" class="p100month" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="poa"><input type="hidden" name="plan" value="<?=$id?>"><input type="hidden" name="vista" value="monitoreo"><label>Mes de monitoreo<select name="mes"><?php foreach($months as $i=>$m):?><option value="<?=$i+1?>" <?=$i+1===$month?'selected':''?>><?=h($m)?></option><?php endforeach;?></select></label><button>Consultar</button></form><p>Nota mensual: <strong><?=h($fmt($series[$month]))?></strong></p><?php foreach(pme53tree($d,$month)['avisos'] as $warning):?><p><?=h($warning)?></p><?php endforeach;?><?php if(!$d['hitos']):?><div class="pme-empty">Registre hitos en Estructura PME antes de ingresar avances.</div><?php endif;?><?php $acts=array_column($d['actividades'],null,'id');foreach($d['hitos'] as $hit):$n=$notes[(int)$hit['id']]??[];?><details class="p100node p100level3"><summary><span class="p100nodetext"><small><?=h($acts[$hit['actividad_id']]['nombre']??'Actividad')?></small><span><?=h($hit['nombre'])?></span></span><span class="p100count"><?=h($fmt(isset($n['nota'])?(float)$n['nota']:null))?> · <?=h(due118($state['items']['hitos-'.$hit['id']]??[],today118())[0])?></span></summary><div class="p100body"><?php if($canNote&&(!isset($n['nota'])||$user===null)):?><form method="post" class="p100form" action="<?=h(p100url($id,$month,'monitoreo'))?>"><?=p84fields($csrf,'nota',$id,$rev,$month)?><input type="hidden" name="elemento" value="<?=h($hit['id'])?>"><label class="p100short">Calificación (%)<input required name="nota" type="number" min="0" max="100" step="0.01" value="<?=h(isset($n['nota'])?number_format((float)$n['nota'],2,'.',''):'')?>"></label><label>Observación<textarea name="obs" maxlength="2000" rows="3"><?=h($n['observacion']??'')?></textarea></label><?php if(isset($n['nota'])):?><label>Motivo de corrección administrativa<textarea name="motivo_nota" minlength="10" maxlength="500" rows="2" required placeholder="Explique el motivo de la corrección"></textarea></label><?php endif;?><div class="p100actions"><button class="p100primary"><?=isset($n['nota'])?'Guardar corrección':'Guardar avance'?></button></div></form><?php else:?><p><?=h($n['observacion']??'Sin observaciones.')?></p><?php if(isset($n['nota'])):?><p>Avance registrado: <strong><?=h($fmt((float)$n['nota']))?></strong></p><?php else:?><p>No existe una calificación guardada para este mes.</p><?php endif;?><?php endif;?></div></details><?php endforeach;?></section>
 <?=r5actualUI($p,$d,$state,$csrf,$month,$user===null?$write:(p84editable($p,$years)&&(!empty($p['_r18perms']['fechas:write'])||!empty($p['_r18perms']['presupuesto:write']))),$user===null)?><?php endif; elseif($tab==='indicadores_poa'):?><?=i19render($db,$p,$d,$csrf,$month,$user===null?$write:(p84editable($p,$years)&&!empty($p['_r18perms']['metas:write'])),$user===null)?><?php elseif($tab==='metas'):?><?=p117render($db,$p,$d,$csrf,$month,$user===null?$write:(p84editable($p,$years)&&!empty($p['_r18perms']['metas:write'])),$user===null)?><?php else:?><section class="panel"><h2>Evaluación por cortes</h2><div class="d31scroll"><table><thead><tr><th>Corte acumulado</th><th>Nota</th><th>Ponderación</th></tr></thead><tbody><?php $weighted=0.;$complete=true;$weights=array_column(q($db,'SELECT corte,peso FROM pme_cortes WHERE plan_id=?',[$id])->fetchAll(),'peso','corte');foreach(['q1'=>3,'semester'=>6,'q3'=>9,'annual'=>12] as $k=>$end):$n=pme22avg(array_slice($series,0,$end));$w=$weights[$k]??null;if($w===null||($n===null&&(float)$w>0))$complete=false;else $weighted+=($n??0)*(float)$w/100;?><tr><td><?=h(m77cuts()[array_search($end,[3,6,9,12],true)])?></td><td><?=h($fmt($n))?></td><td><?=h($w===null?'—':rtrim(rtrim(number_format((float)$w,2,'.',''),'0'),'.').'%')?></td></tr><?php endforeach;?></tbody></table></div><p>Evaluación ponderada: <strong><?=h($fmt($complete&&count($weights)===4&&abs(array_sum($weights)-100)<0.00001?$weighted:null))?></strong></p></section><?=i19overview($db,$p,$d,$month)?><?php endif;?></div><?php endif;?></div><?php return ob_get_clean();
}

// QA102: equal weights in units of 0.0001 percentage points, sum exactly 100.
function p102shares(int $n):array {if($n<1)return []; $base=intdiv(1000000,$n);$rest=1000000%$n;$out=[];for($i=0;$i<$n;$i++)$out[]=number_format(($base+($i<$rest?1:0))/10000,4,'.','');return $out;}
function p102redistribute(PDO $db,int $activity):array{$rows=q($db,'SELECT id,peso FROM pme_hitos WHERE actividad_id=? ORDER BY orden,id FOR UPDATE',[$activity])->fetchAll();$weights=p102shares(count($rows));$changes=[];foreach($rows as $i=>$row){q($db,'UPDATE pme_hitos SET peso=? WHERE id=?',[$weights[$i],$row['id']]);$changes[]=['hito'=>$row['id'],'anterior'=>$row['peso'],'nuevo'=>$weights[$i]];}return $changes;}
function p102weight(array $d,array $hit):string{$a=array_column($d['actividades'],null,'id')[$hit['actividad_id']]??[];$n=count(array_filter($d['hitos'],fn($x)=>(int)$x['actividad_id']===(int)$hit['actividad_id']));$w=($a['metodo']??'')==='average'&&$n?100/$n:(float)$hit['peso'];return rtrim(rtrim(number_format($w,2,'.',''),'0'),'.').'%'.(($a['metodo']??'')==='average'?' automático':'');}
function p102list(array $d,array $p,int $month,bool $edit,string $level,string $search,bool $admin=false):string{$levels=['objetivos','resultados','actividades','hitos'];$out='';$count=0;foreach($levels as $l){if($level!==''&&$level!==$l)continue;foreach($d[$l] as $r){if($search!==''&&stripos($r['nombre'],$search)===false)continue;$count++;$id=(int)$r['id'];$path=p101path($d,$l,$id);$context=[];foreach($levels as $ancestor){if($ancestor===$l)break;if(isset($path[$ancestor]))$context[]=array_column($d[$ancestor],null,'id')[$path[$ancestor]]['nombre'];}$out.='<article class="p102row"><small>'.h(ucfirst(p100type($l))).'</small><p>'.h($r['nombre']).'</p>'.($context?'<small>'.h(implode(' / ',$context)).'</small>':'').($l==='hitos'?'<small>'.h('Peso: '.p102weight($d,$r)).'</small>':'').'<div class="p101tools"><a class="p101edit" href="'.h(p100url((int)$p['id'],$month,'estructura').'&nivel101='.$l.'&id101='.$id.'#p101-'.$l.'-'.$id).'">Ver en estructura</a>';if($edit&&r21uiCan($p,$l,'edit',$id))$out.='<a class="p101edit" href="'.h(p101link($p,$month,$l,$id,'editar')).'">'.p100icon('edit').' Editar '.h(p100type($l)).'</a>';$out.=p103actions($p,$l,$id,$admin,$month);$out.='</div></article>';}}return '<p>'.h((string)$count).' registros encontrados</p>'.($out?:'<p>No hay registros que coincidan.</p>');}

// QA103: contextual navigation only; authorization remains in destination controllers.
function p103actions(array $p,string $level,int $id,bool $admin,int $month=1):string {
 $base='/auth/index.php?ambiente=produccion&plan='.(int)$p['id'];$out='';
 if(in_array($level,['objetivos','resultados'],true))$out.='<a class="p101edit" href="'.h(p100url((int)$p['id'],$month,'indicadores_poa').'&nodo_ind='.$level.'-'.$id).'">'.p100icon('file').' Indicadores propios</a>';
 if($admin&&in_array($level,['resultados','actividades'],true))$out.='<a class="p101edit" href="'.h($base.'&mod=indicadores&nivel='.$level.'&elemento='.$id.'#p103context').'">'.p100icon('file').($level==='resultados'?' Estrategia':' Impacto y efectividad').'</a>';
 if($level==='actividades')$out.='<a class="p101edit" href="'.h(p100url((int)$p['id'],$month,'estructura').'&evidencia105='.$id.'&nivel101=actividades&id101='.$id.'#e105panel').'">'.p100icon('file').' Gestionar evidencias</a>';
 if($level==='resultados')$out.='<a class="p101edit" href="'.h(p100url((int)$p['id'],$month,'estructura').'&resultado106='.$id.'&nivel101=resultados&id101='.$id.'#e105panel').'">'.p100icon('file').' Consultar evidencias</a>';
 return $out;
}
