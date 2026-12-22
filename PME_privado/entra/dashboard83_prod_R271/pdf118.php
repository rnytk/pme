<?php
declare(strict_types=1);
function scripts118(string $nonce):string{
 $js='';
 foreach(['pdf-lib-1.17.1.js','informe118.js'] as $file)$js.='<script nonce="'.h($nonce).'">'.file_get_contents(__DIR__.'/'.$file)."\n</script>";
 return $js;
}
function columns118():array{return [
 'general'=>['Marco estratégico',['Objetivo general','Presupuesto anual (Q)']],
 'presupuesto'=>['Presupuesto y ejecución',['Compromiso','Previsto anual (Q)','Ejecutado en período (Q)','Ejecutado acumulado (Q)','Saldo anual registrado (Q)','% ejecución acumulada']],
 'objetivos'=>['Objetivos específicos',['Objetivo']],
 'resultados'=>['Resultados',['Resultado','Objetivo']],
 'actividades'=>['Actividades',['Actividad','Resultado','Método']],
 'hitos'=>['Hitos y ponderaciones',['Hito','Actividad','Peso']],
 'tiempo'=>['Cronograma',['Elemento','Responsable','Programa','Real','Estado','Atraso (d)']],
 'puntualidad'=>['Puntualidad · estado actual',['Elemento','Primera fecha límite documentada','Fecha límite vigente','Finalización real','Estado vigente','Diferencia original','Diferencia vigente']],
 'metas'=>['Metas y avance físico',['Resultado','Corte','Meta','Real','Avance anual','Cumplimiento']],
 'meses'=>['Evolución operativa',['Mes','Nota','Estado']],
 'detalle'=>['Monitoreo mensual',['Hito','Mes','Nota','Observación']],
 'cortes'=>['Evaluación acumulada',['Corte','Peso','Nota']],
 'superior'=>['Revisión superior',['Corte','Evaluador','Nota','Justificación']],
 'indicadores'=>['Contribución e indicadores',['Categoría','Indicador','Elemento','Período','Valor']],
 'evidencias'=>['Respaldo documental',['Resultado','Evidencia','Mes','Validación']],
 'consolidacion_operativa'=>['Consolidación · cumplimiento del período',['Unidad','Nota del período','Revisiones superiores registradas en el período','POA propios incluidos']],
 'consolidacion_financiera'=>['Consolidación · presupuesto (no sumar filas de superiores y subordinadas)',['Unidad','Previsto anual','Ejecutado período','Ejecutado acumulado','Saldo registrado','% ejecución','Cobertura']],
 'consolidacion_indicadores'=>['Consolidación · cobertura de vínculos en el período (no mide impacto)',['Unidad','Estratégicos medidos / vinculados','Impacto medidos / vinculados','Efectividad medidos / vinculados']],
 'consolidacion_plazos'=>['Consolidación · puntualidad al día de emisión',['Unidad','Sin programar','Próximos','Vencidos','Finalizados a tiempo','Finalizados tarde']],
 'firma'=>['Firma del responsable',[]]];
}
function base118():array{
 $cols=[];foreach(columns118() as $k=>[$name,$heads])$cols[$k]=array_keys($heads);
 return ['titulo'=>'Informe de gestión','subtitulo'=>'Plan operativo anual','cabecera'=>'PME','pie'=>'Uso institucional','horizontal'=>false,'activa'=>true,'compartir'=>false,'version'=>0,'cols'=>$cols,'default'=>array_keys($cols),'margen'=>90];
}
function template118(array $in,int $rev):array{
 $t=['version'=>$rev+1,'margen'=>p84int($in['margen']??0,60,165),'cols'=>[],'default'=>[]];
 foreach(['titulo','subtitulo','cabecera','pie'] as $k)$t[$k]=p84text($in[$k]??'',70,$k!=='titulo');
 foreach(['horizontal','activa','compartir'] as $k)$t[$k]=isset($in[$k]);
 foreach(columns118() as $k=>[$name,$heads]){
 if(!isset($in['allow'][$k]))continue;
 $cols=array_keys($heads);$t['cols'][$k]=array_values(array_filter($cols,fn($i)=>$i===0||isset($in['col'][$k][$i])));
 if(isset($in['def'][$k]))$t['default'][]=$k;
 }
 if(!$t['default'])throw new DomainException('Seleccione al menos una sección permitida y predeterminada.');
 return $t;
}
function postPdf118(PDO $db,array $u,bool $admin):never{
 $id=(int)$u['id'];$op=$_POST['op']??'';$go=$op==='perfil'?['mod'=>'perfil']:['mod'=>'mantenimiento','tab'=>'pdf'];
 try{
 if($op!=='perfil'){if(!$admin)throw new DomainException('Acceso restringido.');p113guard($db,$u);}
 $db->beginTransaction();
 if(!q($db,'SELECT id FROM pme_usuarios WHERE id=? AND activo=1 AND entra_tenant_id=? AND entra_object_id IS NOT NULL AND password_hash IS NULL FOR UPDATE',[$id,TENANT70])->fetchColumn())throw new DomainException('Acceso vencido.');
 $info=[];
 if($op==='plantilla'){
 q($db,"SELECT id FROM pme_roles WHERE codigo='institucional_admin' FOR UPDATE");
 $all=read118($db,'inst_pdf118',true);
 $key=p84text($_POST['key']??'',32,true);
 if($key!==''&&!isset($all[$key]))throw new DomainException('Plantilla no disponible.');
 $rev=$all[$key]['version']??0;
 if($rev!==p84int($_POST['version']??null,0))throw new DomainException('Versión desactualizada. Recargue la plantilla.');
 if($key===''||isset($_POST['duplicar'])){$key=bin2hex(random_bytes(8));$rev=0;}
 $t=template118($_POST,$rev);$all[$key]=$t;
 put118($db,'inst_pdf118',$all);$info=['clave'=>$key,'plantilla'=>$t];$go['editar']=$key;
 }elseif($op==='perfil'||$op==='papel'){
 $paper=$op==='papel';$key=$paper?'inst_papel118':'inst_firma118_'.$id;
 $v=read118($db,$key,true);
 if(!$paper)$v['cargo']=p84text($_POST['cargo']??'',90);
 if(isset($_POST['quitar']))unset($v['data']);
 elseif(($_FILES['archivo']['error']??4)!==4){
 [$path,$size,$mime]=x92upload($_FILES['archivo'],$paper?2097152:350000,$paper?['application/pdf']:['image/png','image/jpeg']);
 $bytes=file_get_contents($path);
 if($paper&&(!str_starts_with($bytes,'%PDF-')||!str_contains($bytes,'%%EOF')))throw new DomainException('PDF inválido.');
 if(!$paper){$im=@getimagesize($path);if(!$im||$im[0]>1800||$im[1]>900||$im['mime']!==$mime)throw new DomainException('Firma inválida o superior a 1800 × 900.');}
 $v['data']='data:'.$mime.';base64,'.base64_encode($bytes);
 }elseif($paper)throw new DomainException('Seleccione el membrete.');
 put118($db,$key,$v);$info=['sha256'=>hash('sha256',$v['data']??'')];
 }else throw new DomainException('Operación no válida.');
 q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$id,'pdf118_'.$op,'pme_configuracion',$key,json_encode($info,JSON_THROW_ON_ERROR)]);
 $db->commit();$_SESSION['qa118_pdf118']='Guardado con éxito.';
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['qa118_pdf118']=$e instanceof DomainException?$e->getMessage():'No se pudo guardar. Revise tamaño y permisos.';}
 header('Location: '.p114url($go),true,303);exit;
}
function data118(PDO $db,array $p,array $t,string $period):array{
 $id=(int)$p['id'];$d=p84rows($db,$id);$state=read118($db,'inst_tiempo118_'.$id);
 $cuts=['q1'=>3,'semester'=>6,'q3'=>9,'annual'=>12];$labels=array_combine(array_keys($cuts),p117cuts());
 $first=isset($cuts[$period])?1:(int)$period;$last=$cuts[$period]??$first;
 if($first<1||$last>12)throw new DomainException('Período inválido.');
 $sections=[];$series=[];$weights=array_column(q($db,'SELECT corte,peso FROM pme_cortes WHERE plan_id=?',[$id])->fetchAll(),'peso','corte');
 $add=function($key,$values)use(&$sections,$t){
 if(!isset($t['cols'][$key]))return;
 $sections[$key]['rows'][]=array_map(fn($i)=>$values[$i],$t['cols'][$key]);};
 foreach($t['cols'] as $key=>$indices){
 if(str_starts_with($key,'consolidacion_'))continue;
 [$name,$heads]=columns118()[$key];
 $sections[$key]=['title'=>$name,'head'=>array_map(fn($i)=>$heads[$i],$indices),'rows'=>[]];}
 $budget=b9read($db,$id);$bt=b9totals($d,$budget,1,$last);$bp=b9totals($d,$budget,$first,$last);
 $add('general',[$p['objetivo_general'],b9plannedText($bt['general'][0])]);
 if(isset($sections['presupuesto'])){ $addBudget=function($level,$id,$name)use($add,$bt,$bp){$s=$bt[$level][$id];$add('presupuesto',[$name,b9plannedText($s),b9realText($bp[$level][$id]),b9realText($s),b9balance($s),b9ratio($s)]);};$addBudget('general',0,'Objetivo general');foreach($d['objetivos'] as $o){$addBudget('objetivos',$o['id'],'OE · '.$o['nombre']);foreach($d['resultados'] as $r)if($r['objetivo_id']==$o['id']){$addBudget('resultados',$r['id'],'Resultado · '.$r['nombre']);foreach($d['actividades'] as $a)if($a['resultado_id']==$r['id'])$addBudget('actividades',$a['id'],'Actividad · '.$a['nombre']);}}}

 foreach(['objetivos','resultados','actividades','hitos'] as $k)$names[$k]=array_column($d[$k],'nombre','id');
 foreach($d['objetivos'] as $r)$add('objetivos',[$r['nombre']]);
 foreach($d['resultados'] as $r){
 $add('resultados',[$r['nombre'],$names['objetivos'][$r['objetivo_id']]]);
 if(!isset($sections['metas']))continue;
 $m=p117record($db,$id,(int)$p['anio'],(int)$r['id']);
 if(!$m){$add('metas',[$r['nombre'],'Sin meta','—','—','—','—']);continue;}
 $prog=$m['programa'];
 foreach(m63rows($prog,$m['real']) as $i=>$v)if(3*($i+1)<=$last)$add('metas',[$r['nombre'].' · '.p117methods()[$prog['tipo']].' ('.$prog['unidad'].')'.($m['aprobada']?'':' · Borrador'),p117cuts()[$i],p117fmt($v['meta']),p117fmt($v['real']),$v['avance_plan']===null?'N/A':p117fmt($v['avance_real'],true),p117fmt($v['cumplimiento'],true)]);
 }
 foreach($d['actividades'] as $r)$add('actividades',[$r['nombre'],$names['resultados'][$r['resultado_id']],$r['metodo']==='average'?'Promedio':'Ponderado']);
 $methods=array_column($d['actividades'],'metodo','id');
 foreach($d['hitos'] as $r)$add('hitos',[$r['nombre'],$names['actividades'][$r['actividad_id']],$methods[$r['actividad_id']]==='weighted'?$r['peso'].'%':'Equitativo']);
 $baseline=isset($sections['puntualidad'])?r7baseline($db,$id):[];
 foreach(nodes118($d) as $key=>[$level,$name]){
 $v=$state['items'][$key]??[];[$label,$delta]=due118($v,today118());
 $add('tiempo',[$level.' · '.$name,$v['responsable']??'—',$v?$v['inicio'].' / '.$v['fin']:'—',$v?($v['desde']?:'—').' / '.($v['hasta']?:'—'):'—',$label,$delta===null?'—':max(0,$delta)]);
 $b=$baseline[$key]??null;$add('puntualidad',[r5label($level).' · '.$name,$b?r5date($b['fin']):'Sin antecedente verificable',r5date($v['fin']??''),r5date($v['hasta']??''),$label,r7delayText(r7delay($v,$b)),!empty($v['hasta'])?r7delayText($delta):'Pendiente de finalizar']);
 }
 for($i=1;$i<=$last;$i++){
 $series[]=pme53tree($d,$i)['nota'];
 if($i>=$first)$add('meses',[$i,p114fmt($series[$i-1]),empty($state['closed'][$i])?'Sin cierre mensual':'Cerrado']);}
 foreach($d['notas'] as $n)if($n['mes']>=$first&&$n['mes']<=$last)$add('detalle',[$names['hitos'][$n['hito_id']],$n['mes'],$n['nota']===null?'Pendiente':p114fmt((float)$n['nota']),$n['observacion']]);
 foreach($cuts as $k=>$end)if($end<=$last)$add('cortes',[$labels[$k],isset($weights[$k])?$weights[$k].'%':'—',p114fmt(pme22avg(array_slice($series,0,$end)))]);
 if($last===12)$add('cortes',['Ponderada','—',p114fmt(p114weighted($series,$weights))]);
 if(isset($sections['superior']))foreach(q($db,'SELECT r.corte,r.nota,r.justificacion,u.nombre FROM pme_revisiones r JOIN pme_usuarios u ON u.id=r.evaluador_id WHERE r.plan_id=? ORDER BY r.id',[$id])->fetchAll() as $r)if($cuts[$r['corte']]<=$last)$add('superior',[$labels[$r['corte']],$r['nombre'],p114fmt((float)$r['nota']),$r['justificacion']]);
 if(isset($sections['indicadores']))foreach(q($db,'SELECT i.categoria,i.nombre,COALESCE(a.nombre,r.nombre) AS elemento,m.periodo,m.mes,m.valor_numerico,m.valor_cualitativo FROM pme_indicadores_vinculos v JOIN pme_indicadores i ON i.id=v.indicador_id LEFT JOIN pme_actividades a ON a.id=v.actividad_id JOIN pme_resultados r ON r.id=COALESCE(a.resultado_id,v.resultado_id) JOIN pme_objetivos o ON o.id=r.objetivo_id LEFT JOIN pme_mediciones m ON m.vinculo_id=v.id WHERE o.plan_id=? ORDER BY i.categoria,i.id,m.mes',[$id])->fetchAll() as $r){
 $month=$cuts[$r['periodo']]??$r['mes'];if($month&&($month>$last||$month<$first))continue;
 $add('indicadores',[$r['categoria'],$r['nombre'],$r['elemento'],$labels[$r['periodo']]??$r['mes']??'—',$r['valor_numerico']??$r['valor_cualitativo']??'—']);}
 if(isset($sections['evidencias'])){
  $files=q($db,'SELECT e.id,e.nombre,e.mes,r.nombre AS resultado FROM pme_evidencias e JOIN pme_resultados r ON r.id=e.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? ORDER BY e.id',[$id])->fetchAll(PDO::FETCH_ASSOC);
  $files=array_filter($files,fn($e)=>($e['mes']===null&&$period==='annual')||($e['mes']!==null&&$e['mes']>=$first&&$e['mes']<=$last));
  $reviews=[];
  foreach(array_chunk(array_map('strval',array_column($files,'id')),200) as $ids){
   $marks=implode(',',array_fill(0,count($ids),'?'));
   $sql="SELECT entidad_id,detalle FROM pme_auditoria WHERE accion='e94_evidence_review' AND entidad='pme_evidencias' AND entidad_id IN ($marks) ORDER BY id DESC";
   foreach(q($db,$sql,$ids) as $review){
    $eid=$review['entidad_id'];
    if(!isset($reviews[$eid]))$reviews[$eid]=json_decode($review['detalle']??'{}',true,512,JSON_THROW_ON_ERROR)['estado']??'Pendiente';
   }
  }
  foreach($files as $e)$add('evidencias',[$e['resultado'],$e['nombre'],$e['mes']??'—',$reviews[$e['id']]??'Pendiente']);
 }
 return $sections;
}
function refPdf118(Throwable $e):string{
 $lines=[];
 foreach(array_merge([['file'=>$e->getFile(),'line'=>$e->getLine()]],$e->getTrace()) as $f){
  $name=basename($f['file']??'','.php');
  if(in_array($name,['pdf118','poa84','metas117','calculo63','tiempo118','seguimiento113','motor84','calculo53'],true))$lines[]=$name.'-'.(int)$f['line'];
 }
 return 'R3-'.($lines[0]??'inicio').'-'.($e instanceof PDOException?'SQL'.(int)($e->errorInfo[1]??0):($e instanceof DomainException?'DATOS':($e instanceof TypeError?'TIPO':($e instanceof JsonException?'JSON':'PHP'))));
}
function center118(PDO $db,array $u,bool $admin,string $csrf,string $mode='generate'):string{
 if(!in_array($mode,['generate','admin'],true)||($mode==='admin'&&!$admin))throw new DomainException('Acceso restringido.');
 $all=read118($db,'inst_pdf118');$templates=array_filter($all,fn($t)=>$t['activa']&&($admin||$t['compartir']));
 if($admin&&!$all)$templates=['base'=>array_replace(base118(),['version'=>1])];
 $profile=read118($db,'inst_firma118_'.$u['id']);$paper=read118($db,'inst_papel118');
 $plans=$mode==='generate'?(array_column(e94plans($db,$u,$admin),null,'id')+r11pdfPlans($db,$u,$admin)):[];
 $pid=(int)p114get('plan');$tid=p114get('plantilla');$period=p114get('periodo');
 $periods=['annual'=>'Anual','q1'=>'Primer trimestre','semester'=>'Semestral','q3'=>'Tercer trimestre'];
 foreach(range(1,12) as $i)$periods[$i]='Mes '.$i;
 $form=fn($op)=>'<form action="'.h(p114url(['mod'=>'pdf'])).'" method="post" enctype="multipart/form-data" class="p100form"><input type="hidden" name="action" value="pdf118"><input type="hidden" name="csrf" value="'.h($csrf).'"><input type="hidden" name="op" value="'.$op.'">';
 $check=fn($n,$val,$title)=>'<label class="tick"><input type="checkbox" name="'.h($n).'" '.($val?'checked':'').'> '.h($title).'</label>';
 ob_start();?>
 <style>.r118{display:grid;gap:16px;min-width:0}.r118 details>summary{cursor:pointer;color:#7de5d2;padding:12px 0;font-weight:650}.r118 .tick{display:flex;flex-direction:row;align-items:center;gap:8px;color:#dce7f5;font-size:13px}.r118 .tick input{width:16px;height:16px;min-height:0;accent-color:#32c3aa}.r118 .choices{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(215px,100%),1fr));gap:12px;margin:16px 0}.r118 fieldset{border:1px solid #334963;border-radius:12px;padding:14px;min-width:0}.r118 legend{color:#b3c5df}.r118 .actions{display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:16px 0}.r118 a{color:#75e4d0}.r118 select{max-width:100%}.r118 input[type=file]{max-width:100%}.r118 .choices label.tick,.r118 label.tick{display:flex!important;flex-direction:row!important;align-items:center;gap:9px;margin:8px 0;line-height:1.35}.r118 label.tick input[type=checkbox]{display:inline-block!important;width:16px!important;min-width:16px;margin:0;flex:none}.r118 form[method=get]{display:grid;grid-template-columns:2fr 1fr 1fr;gap:14px;align-items:end}.r118 form[method=get] label{min-width:0;display:grid;gap:6px}.r118 form[method=get] button{width:fit-content;grid-column:1/-1}.r118 [role=alert]{border-left:3px solid #ffcc64;padding:14px;background:#252739}@media(max-width:900px){.r118 form[method=get]{grid-template-columns:1fr}}</style>
 <header class="pme-heading"><div class="pme-eyebrow">Gestión institucional · PME</div><h1><?=$mode==='admin'?'Plantillas y membrete PDF':'Centro de informes PDF'?></h1><p><?php if($mode==='admin'):?>Administre las plantillas institucionales y el fondo PDF. Las configuraciones existentes se conservan.<?php else:?>Elija el POA y el período. Las metas y los cortes se muestran hasta el mes seleccionado. El cronograma y la puntualidad reflejan el estado actual, no una reconstrucción histórica del período. Las plantillas existentes pueden habilitar la nueva sección Puntualidad.<?php endif;?></p></header>
 <div class="r118"><?php if(isset($_SESSION['qa118_pdf118'])): ?><strong role="status" <?=($_SESSION['qa118_pdf118']==='Guardado con éxito.')?'data-r10-success':''?>><?=h($_SESSION['qa118_pdf118'])?></strong><?php unset($_SESSION['qa118_pdf118']);endif;?>
 <?php if($mode==='generate'):?><section class="panel"><h2>Generar informe</h2>
 <?php if(!$templates||!$plans):?><p>Sin plantillas habilitadas o POA autorizados.</p><?php else:?>
 <form class="p100form" method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="pdf">
 <?php foreach(['plan'=>['Ejercicio · Unidad · POA',array_map(fn($r)=>$r['anio'].' · '.$r['nombre'].' · #'.$r['id'],$plans),$pid],'plantilla'=>['Plantilla',array_map(fn($r)=>$r['titulo'].' · v'.$r['version'],$templates),$tid],'periodo'=>['Período',$periods,$period]] as $key=>[$label,$options,$value]):?>
 <label><?=h($label)?><select name="<?=$key?>"><?php foreach($options as $k=>$v):?><option value="<?=h($k)?>" <?=(string)$k===(string)$value?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label><?php endforeach;?><button class="p100primary">Cargar contenido</button></form>
 <?php if(isset($plans[$pid],$templates[$tid],$periods[$period])):
 try{
 $t=$templates[$tid];if(!empty($plans[$pid]['consolidado'])){$p=['unidad'=>$plans[$pid]['nombre'],'anio'=>$plans[$pid]['anio'],'revision'=>(int)q($db,'SELECT revision FROM pme_planes WHERE id=?',[$pid])->fetchColumn()];$sections=r11pdfData($db,$plans[$pid],$u,$admin,$t,$period);}else{$p=p84plan($db,$pid);$sections=data118($db,$p,$t,$period);}
 $payload=['template'=>$t,'scope'=>$p['unidad'].' · '.$p['anio'].' · '.$periods[$period].' · POA #'.$pid.' / rev. '.$p['revision'],'date'=>today118(),'sections'=>$sections,'name'=>$u['nombre'],'profile'=>isset($sections['firma'])?$profile:[],'paper'=>$paper['data']??null];
 $encoded=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
 }catch(Throwable $err){
 $ref=refPdf118($err);error_log('Producción PDF '.$ref);
 } if(isset($ref)):?><p role="alert">No se pudo preparar el contenido completo. Para POA consolidados, habilite las secciones de consolidación en la plantilla. Código de revisión <strong><?=h($ref)?></strong>. No se generó el informe.</p><?php else:?>
 <h3><?=h($payload['scope'])?></h3><p><?=h($t['titulo'])?> · <?=empty($paper['data'])?'Sin membrete':'Membrete institucional'?></p>
 <div id="build118" data-report="<?=h($encoded)?>">
 <div class="choices"><?php foreach($sections as $key=>$s)echo $check($key,in_array($key,$t['default'],true),$s['title']);?></div>
 <label>Conclusiones opcionales<textarea maxlength="2400" rows="3" style="width:100%"></textarea></label>
 <div class="actions"><?=$check('landscape',$t['horizontal'],'Horizontal')?><button type="button" class="p100primary">Preparar PDF</button><span role="status"></span><a target="_blank" rel="noopener" hidden>Vista previa PDF</a><a download="PME-<?=$pid?>-<?=h($period)?>.pdf" hidden>Descargar PDF</a></div></div>
 <?php endif; elseif($pid):?><p>Selección no disponible.</p><?php endif;endif;?></section>
 <?php endif; if($mode==='admin'&&$admin):$edit=p114get('editar');$key=isset($all[$edit])?$edit:'';$t=$all[$key]??base118();?>
 <details class="panel" open><summary>Administrar plantillas · <?=count($all)?> guardadas</summary><nav class="m74tabs"><a href="<?=h(p114url(['mod'=>'mantenimiento','tab'=>'pdf','editar'=>'nueva']))?>">Nueva plantilla</a><?php foreach($all as $k=>$a):?><a href="<?=h(p114url(['mod'=>'mantenimiento','tab'=>'pdf','editar'=>$k]))?>"><?=h($a['titulo'].' · v'.$a['version'].($a['activa']?'':' · inactiva'))?></a><?php endforeach;?></nav>
 <?=$form('plantilla')?><input type="hidden" name="key" value="<?=h($key)?>"><input type="hidden" name="version" value="<?=$t['version']?>">
 <?php foreach(['titulo'=>'Título','subtitulo'=>'Subtítulo','cabecera'=>'Encabezado','pie'=>'Pie de página','margen'=>'Margen superior e inferior (60–165 pt)'] as $k=>$label):?><label><?=h($label)?><input name="<?=$k?>" maxlength="70" value="<?=h($t[$k])?>"></label><?php endforeach;?>
 <?=$check('activa',$t['activa'],'Activa').$check('horizontal',$t['horizontal'],'Horizontal').$check('compartir',$t['compartir'],'Habilitar para usuarios dentro de su alcance POA')?>
 <div class="p100wide choices"><?php foreach(columns118() as $k=>[$label,$heads]):?><fieldset><legend><?=h($label)?></legend><?=$check("allow[$k]",isset($t['cols'][$k]),'Permitir').$check("def[$k]",in_array($k,$t['default'],true),'Predeterminada')?><?php foreach($heads as $i=>$head)if($i)echo $check("col[$k][$i]",in_array($i,$t['cols'][$k]??[],true),$head);?></fieldset><?php endforeach;?></div>
 <button class="p100primary">Guardar plantilla</button><?php if($key):?><button name="duplicar" value="1">Guardar como copia</button><?php endif;?></form>
 <?php if($key):?><h3>Historial de la plantilla</h3><?php foreach(q($db,"SELECT a.creado_en,a.detalle,u.nombre FROM pme_auditoria a LEFT JOIN pme_usuarios u ON u.id=a.usuario_id WHERE a.accion='pdf118_plantilla' AND a.entidad_id=? ORDER BY a.id DESC",[$key])->fetchAll() as $entry):
 $previous=json_decode($entry['detalle'],true)['plantilla'];?>
 <details><summary><?=h('v'.$previous['version'].' · '.$previous['titulo'].' · '.$entry['creado_en'].' · '.$entry['nombre'])?></summary>
 <p><?=h($previous['subtitulo'].' · '.$previous['cabecera'].' · '.$previous['pie'])?></p>
 <?php foreach($previous['cols'] as $code=>$indices):[$title,$heads]=columns118()[$code];?><p><?=h($title.' · '.implode(', ',array_map(fn($i)=>$heads[$i],$indices)))?></p><?php endforeach;?></details>
 <?php endforeach;endif;?></details>
 <details class="panel"><summary>Papel membretado · <?=empty($paper['data'])?'Sin configurar':'Configurado'?></summary><p>Se usa la primera página en todas las hojas. Utilice un PDF sin contraseña con la orientación del informe y ajuste los márgenes en la plantilla.</p><?=$form('papel')?><label>Fondo PDF · hasta 2 MB<input type="file" name="archivo" accept="application/pdf"></label><?=$check('quitar',false,'Retirar membrete')?><button class="p100primary">Guardar membrete</button></form></details>
 <?php endif;?></div><?php return ob_get_clean();
}
