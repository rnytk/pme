<?php
declare(strict_types=1);
function read118(PDO $db,string $key,bool $lock=false):array{
 $v=q($db,'SELECT valor FROM pme_configuracion WHERE clave=?'.($lock?' FOR UPDATE':''),[$key])->fetchColumn();
 return $v===false?[]:json_decode($v,true,512,JSON_THROW_ON_ERROR);
}
function put118(PDO $db,string $key,array $v):void{
 q($db,'INSERT INTO pme_configuracion(clave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)',[$key,json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}
function today118():string{return (new DateTimeImmutable('now',new DateTimeZone('America/Guatemala')))->format('Y-m-d');}
function due118(array $v,string $today,?int $days=null):array{
 $days=$days??(int)($GLOBALS['r8_alert_days']??7);
 if(empty($v['fin']))return ['Pendiente de programación',null];
 $delta=(int)(new DateTimeImmutable($v['fin']))->diff(new DateTimeImmutable(($v['hasta']??'')?:$today))->format('%r%a');
 return [!empty($v['hasta'])?($delta>0?'Tardío':($delta<0?'Anticipado':'Oportuno')):($delta>0?'Vencido':(-$delta<=$days?'Próximo a vencer':(!empty($v['desde'])?'En curso':'Pendiente'))),$delta];
}
function nodes118(array $d):array{
 $nodes=[];
 foreach(['resultados'=>null,'actividades'=>'resultado','hitos'=>'actividad'] as $level=>$parent){
 foreach($d[$level] as $r)$nodes[$level.'-'.$r['id']]=[$level,$r['nombre'],$parent?(['resultado'=>'resultados','actividad'=>'actividades'][$parent]).'-'.$r[$parent.'_id']:null];
 }return $nodes;
}
function validate118(array $items,array $nodes,int $year,string $today):void{
 foreach($items as $key=>$v){
 if(!isset($nodes[$key]))throw new DomainException('Elemento fuera del POA.');
 foreach(['inicio','fin','desde','hasta'] as $k){
 $date=$v[$k];
 if($date===''&&in_array($k,['desde','hasta'],true))continue;
 if(!p114date($date)||(int)substr($date,0,4)!==$year||($date>$today&&in_array($k,['desde','hasta'],true)))throw new DomainException('Revise el ejercicio y las fechas reales futuras.');
 }
 if($v['inicio']>$v['fin']||($v['hasta']&&(!$v['desde']||$v['desde']>$v['hasta'])))throw new DomainException('Revise la secuencia de fechas.');
 $parent=$nodes[$key][2];
 if($parent&&(!isset($items[$parent])||$items[$parent]['inicio']>$v['inicio']||$items[$parent]['fin']<$v['fin']))throw new DomainException('Programe primero el nivel superior y respete su intervalo.');
 }
}
function open118(array $state,int $month):void{
 if(!empty($state['closed'][$month]))throw new DomainException('Mes cerrado. Consulte al administrador.');
}
function timeSave118(PDO $db,array $p,array $d,array $state,array $in,bool $admin,int $actor,int $month):array{
 $op=$in['op'];$year=(int)$p['anio'];$today=today118();
 $detail=['revision'=>(int)$p['revision'],'mes'=>$month,'motivo'=>p84text($in['motivo']??'',500),'fecha'=>date(DATE_ATOM),'autor'=>$actor];
 if(strlen($detail['motivo'])<10)throw new DomainException('Describa el motivo en al menos 10 caracteres.');
 if($op==='plazo'){
 $key=p84text($in['clave']??'',50);$old=$state['items'][$key]??[];
 $new=['responsable'=>p84text($in['responsable']??'',160)];
 foreach(['inicio','fin','desde','hasta'] as $k)$new[$k]=p84text($in[$k]??'',10,true);
 $change=false;
 foreach(['inicio','fin','responsable'] as $k)if(($old[$k]??'')!==$new[$k])$change=true;
 if($change&&($old||$d['notas'])&&!$admin)throw new DomainException('Solo administración puede reprogramar o completar programación histórica.');
 if(!empty($state['closed'])&&$change)throw new DomainException('La programación está protegida por cierres.');
 foreach(['desde','hasta'] as $k)if(($old[$k]??'')!==$new[$k])foreach([$old[$k]??'',$new[$k]] as $dt)if($dt!=='')open118($state,(int)substr($dt,5,2));
 if(!$admin&&(!empty($old['hasta'])||(!empty($old['desde'])&&$old['desde']!==$new['desde'])))throw new DomainException('Fechas reales protegidas.');
 $state['items'][$key]=$new;validate118($state['items'],nodes118($d),$year,$today);
 $detail+=['clave'=>$key,'anterior'=>$old,'nuevo'=>$new];
 }else{
 if(!$admin||($in['confirmar']??'')!=='1')throw new DomainException('Se requiere confirmación administrativa.');
 $close=$op==='cerrar';
 if($close===!empty($state['closed'][$month]))throw new DomainException('El estado cambió.');
 $score=pme53tree($d,$month)['nota'];
 if($close&&($score===null||sprintf('%04d-%02d',$year,$month)>=substr($today,0,7)))throw new DomainException('Solo se cierran meses terminados y con calificación completa.');
 if($close)$state['closed'][$month]=$detail+['nota'=>$score];else unset($state['closed'][$month]);
 $detail+=['cerrado'=>$close,'nota'=>$score];
 }
 put118($db,'inst_tiempo118_'.$p['id'],$state);return $detail;
}
function timeUI118(array $p,array $d,array $state,string $csrf,int $month,bool $write,bool $admin):string{
 $id=(int)$p['id'];$rev=(int)$p['revision'];$year=(int)$p['anio'];$today=today118();$jan=new DateTimeImmutable("$year-01-01");$days=365+(int)$jan->format('L');
 ob_start();?><?=r5css()?>
 <section class="panel"><div class="pme-eyebrow">Calendario de ejecución · <?=h($year)?></div><h2>Cronograma y plazos</h2>
 <p>Consulte la programación y la ejecución. Las fechas previstas se registran en Estructura PME y las reales en Monitoreo. El atraso no reduce la nota.</p>
 <nav class="m74tabs"><?php foreach(r5months() as $i=>$m):?><a href="<?=h(p100url($id,$i+1,'tiempo'))?>" <?=$month===$i+1?'aria-current="page"':''?>><?=h(substr($m,0,3))?> <?=empty($state['closed'][$i+1])?'':'🔒'?></a><?php endforeach;?></nav>
 <?php if(!empty($state['closed'])):?><p>Programación protegida por cierres.</p><?php endif;
 if($admin&&$write):$action=empty($state['closed'][$month])?'cerrar':'reabrir';?>
 <details><summary><?=ucfirst($action)?> mes <?=$month?></summary><form class="p100form" method="post"><?=p84fields($csrf,$action,$id,$rev,$month)?><label>Justificación<input required minlength="10" name="motivo"></label><label><input type="checkbox" name="confirmar" value="1" required> Confirmo el cambio</label><button class="p100primary"><?=ucfirst($action)?></button></form></details><?php endif;
 ?>
 <?=r7cards($d,$state,$today)?><div class="r5legend"><span><i class="r5planned"></i> Programado</span><span><i class="r5actual"></i> Real registrado</span><span>Vista anual · fechas en formato día/mes/año</span></div>
 <div class="r5scroll"><div class="r5gantt"><div class="r5ghead"><span>Compromiso / fechas</span><div class="r5months"><?php foreach(r5months() as $m):?><span><?=h(substr($m,0,3))?></span><?php endforeach;?></div><span>Estado</span></div>
 <?php foreach(r5ordered($d) as [$key,$level,$name,$parent]):$v=$state['items'][$key]??[];[$label,$delta]=due118($v,$today);?>
 <div class="r5grow"><div class="r5desc r5depth<?=array_search($level,['resultados','actividades','hitos'],true)?>"><small><?=h(r5label($level))?></small><strong><?=h($name)?></strong><small><?=h(r5range($v,'inicio','fin'))?></small><?php if(!empty($v['desde'])):?><small>Real: <?=h(r5range($v,'desde','hasta'))?></small><?php endif;?></div><div class="r5tracks"><div class="r5track"><?=r5bar($v['inicio']??'', $v['fin']??'', $year,'r5planned')?></div><div class="r5track"><?=r5bar($v['desde']??'', ($v['hasta']??'')?:($v['desde']??''), $year,'r5actual')?></div></div><div><span class="r5status <?=r5tone($label)?>"><?=h($label)?></span><?php if($delta!==null&&$delta>0):?><small><?=h($delta.($delta===1?' día de atraso':' días de atraso'))?></small><?php endif;?></div></div>
 <?php endforeach;if(!nodes118($d)):?><p>Registre resultados y actividades en Estructura PME.</p><?php endif;?></div></div></section>
 <?php return ob_get_clean();
}
function r8policy(PDO $db):array{return array_replace(['dias'=>7,'plazos'=>true,'monitoreo'=>true,'inicio'=>true],read118($db,'inst_alertas118'));}
function r8policyInput(array $in):array{
 $days=filter_var($in['dias']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>90]]);
 if($days===false)throw new DomainException('Indique entre 1 y 90 días de anticipación.');
 $out=['dias'=>$days,'plazos'=>isset($in['plazos']),'monitoreo'=>isset($in['monitoreo']),'inicio'=>isset($in['inicio'])];if(isset($in['r17']))$out+=r17policyInput($in);if(isset($in['r20']))$out+=r20policyInput($in);return $out;
}
function r8policyUI(PDO $db,string $csrf,bool $manage):string{
 $p=r8policy($db);ob_start();?> <section class="panel"><h2>Alertas de seguimiento</h2><p>Configure los avisos internos del dashboard para los POA autorizados. Los compromisos finalizados dejan de generar avisos de vencimiento.</p><form method="post" action="<?=h(m93url('alertas'))?>" class="p100form"><?=m75fields($csrf,'alertas_guardar')?><fieldset <?=$manage?'':'disabled'?>><legend>Política institucional</legend><label>Días de anticipación<input name="dias" type="number" min="1" max="90" required value="<?=h($p['dias'])?>"></label><label><input style="width:auto;display:inline-block" type="checkbox" name="plazos" <?=$p['plazos']?'checked':''?>> Avisar próximos vencimientos y vencidos</label><label><input style="width:auto;display:inline-block" type="checkbox" name="monitoreo" <?=$p['monitoreo']?'checked':''?>> Avisar hitos sin nota del mes actual</label><label><input style="width:auto;display:inline-block" type="checkbox" name="inicio" <?=$p['inicio']?'checked':''?>> Mostrar resumen al iniciar sesión</label><?=r17policyFields($p)?></fieldset><?php if($manage):?><button class="p100primary">Guardar política</button><?php endif;?></form><p>Los avisos son internos; no se envían mensajes fuera de la aplicación.</p></section><?php return ob_get_clean();
}
function alerts118(PDO $db,array $u,bool $admin,bool $only=false):string{
 $today=today118();$year=(int)substr($today,0,4);$month=(int)substr($today,5,2);$cfg=r8policy($db);$ex=m77read($db);$out='';$tot=array_fill(0,6,0);$financial=[];
 foreach(e94plans($db,$u,$admin) as $p){
 $pid=(int)$p['id'];$yr=(int)$p['anio'];if(($ex[$yr]['estado']??'')!=='planificacion')continue;
 $state=read118($db,'inst_tiempo118_'.$pid);$d=p84rows($db,$pid);$financial[$yr]=b9merge($financial[$yr]??b9zero(),b9totals($d,b9read($db,$pid))['general'][0]);$c=array_fill(0,6,0);
 foreach(nodes118($d) as $key=>$node){[$status]=due118($state['items'][$key]??[],$today,(int)$cfg['dias']);$i=match($status){'Pendiente de programación'=>0,'Próximo a vencer'=>2,'Vencido'=>3,'Oportuno','Anticipado'=>4,'Tardío'=>5,default=>1};$c[$i]++;$tot[$i]++;}
 $missing=0;if($cfg['monitoreo']&&$yr===$year&&empty($state['closed'][$month])){$missing=(int)q($db,'SELECT COUNT(*) FROM pme_hitos h JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id LEFT JOIN pme_avances_hito v ON v.hito_id=h.id AND v.mes=? WHERE o.plan_id=? AND v.nota IS NULL',[$month,$pid])->fetchColumn();}
 if(($cfg['plazos']&&($c[2]||$c[3]))||$missing)$out.='<tr><td>'.h($yr.' · '.$p['nombre']).'</td><td>'.($cfg['plazos']?'<a href="'.h(p100url($pid,$month,'tiempo')).'">'.h($c[3].' vencidos · '.$c[2].' próximos').'</a>':'Desactivado').'</td><td>'.($cfg['monitoreo']&&$yr===$year?'<a href="'.h(p100url($pid,$month,'monitoreo')).'">'.h($missing.' sin nota').'</a>':'—').'</td></tr>';
 }
 if($only)return $out;
 $labels=['Sin programar','En plazo','Próximos a vencer','Vencidos','Finalizados a tiempo','Finalizados tarde'];$cards='';foreach($labels as $i=>$label)$cards.='<div><small>'.h($label).'</small><strong>'.h($tot[$i]).'</strong></div>';
 return '<section class="panel">'.r5css().'<div class="pme-eyebrow">Seguimiento · '.h($today).'</div><h2>Puntualidad de compromisos</h2><div class="r7cards">'.$cards.'</div><p>Resultados, actividades e hitos de ejercicios en planificación y POA autorizados; no representa una calificación. Umbral de aviso: '.h($cfg['dias']).' días.</p><h3>Alertas internas</h3>'.($out?'<div class="d31scroll"><table><thead><tr><th>Unidad</th><th>Plazos</th><th>Hitos del mes</th></tr></thead><tbody>'.$out.'</tbody></table></div>':'<p>Sin alertas activas según la política vigente.</p>').'</section>'.b9dashboard($financial);
}
function history118(PDO $db,int $id):string{
 if(!$id)return '';
 $d=p84rows($db,$id);$options=[];
 foreach(['objetivos','resultados','actividades','hitos'] as $k)foreach($d[$k] as $r)$options[$k.'-'.$r['id']]=$k.' · '.$r['nombre'];
 $key=p114get('simular');$m=max(1,min(12,(int)p114get('desdeMes')));
 $rows=q($db,"SELECT a.creado_en,a.accion,a.detalle,u.nombre FROM pme_auditoria a LEFT JOIN pme_usuarios u ON u.id=a.usuario_id WHERE a.entidad='pme_planes' AND a.entidad_id=? AND (a.accion IN ('poa84_plazo','poa84_programacion','poa84_fecha_real','poa84_cerrar','poa84_reabrir','poa84_meta_aprobar','poa84_meta_programa','poa84_meta_real') OR (a.accion='poa84_elemento' AND JSON_CONTAINS_PATH(a.detalle,'one','$.programacion.clave'))) ORDER BY a.id DESC LIMIT 100",[(string)$id])->fetchAll();
 ob_start();?>
 <section class="panel"><h2>Historial de plazos, cierres y metas</h2><p>Últimos 100 movimientos registrados para el plan.</p>
 <?php foreach($rows as $r):$info=json_decode($r['detalle'],true);if($r['accion']==='poa84_elemento')$info=$info['programacion']??[];$after=$info['nuevo']??[];?>
 <details><summary><?=h($r['creado_en'].' · '.str_replace('_',' ',substr($r['accion'],6)).' · '.$r['nombre'])?></summary>
 <p><?=h($info['motivo']??$after['motivo']??'')?></p>
 <?php if(isset($info['clave'])): ?><p><?=h($info['clave'])?></p><?php foreach(['anterior','nuevo'] as $k):$v=$info[$k];?><p><?=h(ucfirst($k).' · '.($v?implode(' · ',[$v['responsable'],$v['inicio'],$v['fin'],$v['desde']?:'Sin inicio real',$v['hasta']?:'Sin fin real']):'Sin programación'))?></p><?php endforeach;
 elseif(isset($info['resultado'])): ?><p>Resultado #<?=h($info['resultado'])?></p><h3>Anterior</h3><?=p117table($info['anterior'])?><h3>Nuevo</h3><?=p117table($after)?>
 <?php else:?><p>Mes <?=h($info['mes'])?> · <?=h(p114fmt($info['nota']))?></p><?php endif;?></details>
 <?php endforeach;?></section>
 <section class="panel"><h2>Simular una inactivación</h2><p>Escenario de consulta. Se conserva el historial y no se redistribuyen los pesos automáticamente.</p>
 <form method="get" class="p100form" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="versiones"><input type="hidden" name="plan" value="<?=$id?>">
 <label>Elemento<select required name="simular"><?php foreach($options as $code=>$label):?><option value="<?=h($code)?>" <?=$key===$code?'selected':''?>><?=h($label)?></option><?php endforeach;?></select></label>
 <label>Desde el mes<input type="number" name="desdeMes" min="1" max="12" required value="<?=$m?>"></label><button class="p100primary">Simular</button></form>
 <?php if(isset($options[$key])):[$level,$element]=explode('-',$key);
 $preview=pme53preview($d,['nivel'=>$level,'mes'=>$m,'elemento'=>$element,'accion'=>'inactivar']);?>
 <div class="d31scroll"><table><thead><tr><th>Mes o corte</th><th>Actual</th><th>Simulado</th><th>Observaciones</th></tr></thead><tbody>
 <?php foreach($preview as $month=>$row):?><tr><td><?=$month?></td><td><?=h(p114fmt($row['base']['nota']))?></td><td><?=h(p114fmt($row['simulado']['nota']))?></td><td><?=h(implode(' ',$row['simulado']['avisos']))?></td></tr><?php endforeach;
 foreach(pme53cuts($preview) as $label=>$row):?><tr><td><?=h($label)?></td><td><?=h(p114fmt($row['base']))?></td><td><?=h(p114fmt($row['simulado']))?></td><td>Acumulado</td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
 <?php return ob_get_clean();
}

// R5: separate planning and execution; persist through the existing Producción state.
function r5label(string $level):string{return ['resultados'=>'Resultado','actividades'=>'Actividad','hitos'=>'Hito'][$level]??$level;}
function r5months():array{return ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];}
function r5ordered(array $d):array{
 $out=[];$nodes=nodes118($d);
 $walk=function($parent)use(&$walk,&$out,$nodes){foreach($nodes as $key=>[$level,$name,$p])if($p===$parent){$out[]=[$key,$level,$name,$p];$walk($key);}};
 $walk(null);return $out;
}
function r5date(string $v):string{return $v===''?'Pendiente':implode('/',array_reverse(explode('-',$v)));}
function r5range(array $v,string $start,string $end):string{return r5date($v[$start]??'').' — '.r5date($v[$end]??'');}
function r5tone(string $s):string{return match($s){'Vencido','Tardío'=>'r5bad','Próximo a vencer'=>'r5warn','Oportuno','Anticipado'=>'r5good',default=>'r5neutral'};}
function r5bar(string $start,string $end,int $year,string $class):string{
 if(!p114date($start)||!p114date($end)||$start>$end||(int)substr($start,0,4)!==$year||(int)substr($end,0,4)!==$year)return '';
 // Each month has equal width, with days positioned proportionally within that month.
 $pos=static function(string $date,bool $inclusive):float{$dt=new DateTimeImmutable($date);return (((int)$dt->format('n')-1)+((int)$dt->format('j')-($inclusive?0:1))/(int)$dt->format('t'))*100/12;};
 $left=$pos($start,false);$width=$pos($end,true)-$left;
 return '<span class="'.($class==='r5actual'?'r5actual':'r5planned').'" style="left:'.number_format($left,5,'.','').'%;width:'.number_format($width,5,'.','').'%"></span>';
}
function r5program(PDO $db,array $p,array $d,array $state,array $in,string $key,bool $admin,int $actor,int $month,bool $historical=false):array{
 $old=$state['items'][$key]??[];
 $new=['responsable'=>p84text($in['responsable']??'',160),'inicio'=>p84text($in['inicio']??'',10),'fin'=>p84text($in['fin']??'',10),'desde'=>$old['desde']??'','hasta'=>$old['hasta']??''];
 $change=false;foreach(['responsable','inicio','fin'] as $k)if(($old[$k]??'')!==$new[$k])$change=true;
 if(!$change){if($historical&&!isset($in['presupuesto_previsto']))throw new DomainException('No hay cambios en la programación.');return ['anterior'=>$old,'nuevo'=>$new];}
 if(!empty($state['closed'])||($d['notas']&&!($historical&&$admin))||($old&&!$admin))throw new DomainException('Programación protegida. Consulte al administrador.');
 // Never trust actual dates posted with the structural editor.
 $state['items'][$key]=$new;validate118($state['items'],nodes118($d),(int)$p['anio'],today118());
 $motivo=($old||$historical)?p84text($in['motivo_plan']??'',500,true):'Programación inicial en Estructura PME';
 if(($old||$historical)&&strlen($motivo)<10)throw new DomainException('Justifique la reprogramación (mínimo 10 caracteres).');
 put118($db,'inst_tiempo118_'.$p['id'],$state);
 return ['clave'=>$key,'anterior'=>$old,'nuevo'=>$new,'motivo'=>$motivo];
}
function r5actualValues(array $old,array $in,int $year,int $month,string $today,array $state,bool $admin):array{
 if(empty($old['inicio'])||empty($old['fin']))throw new DomainException('Programe las fechas previstas primero.');
 open118($state,$month);
 if(sprintf('%04d-%02d',$year,$month)>substr($today,0,7))throw new DomainException('No se registran fechas reales en meses futuros.');
 $new=$old;$changed=false;
 foreach(['desde','hasta'] as $k){$before=$old[$k]??'';$after=p84text($in[$k]??'',10,true);$new[$k]=$after;
 if($before===$after)continue;$changed=true;
 if($before!==''){if(!$admin)throw new DomainException('Fecha real ya registrada; solicite corrección administrativa.');open118($state,(int)substr($before,5,2));}
 if($after==='')throw new DomainException('No se permite borrar una fecha real registrada.');
 if(!p114date($after)||(int)substr($after,0,4)!==$year||(int)substr($after,5,2)!==$month||$after>$today)throw new DomainException('La nueva fecha real debe corresponder al mes consultado y no ser futura.');
 }
 if(!$changed)throw new DomainException('No hay fechas nuevas para guardar.');
 if(!empty($new['hasta'])&&(empty($new['desde'])||$new['desde']>$new['hasta']))throw new DomainException('Registre el inicio real antes de la finalización.');
 return $new;
}
function r5actual(PDO $db,array $p,array $d,array $state,array $in,bool $admin,int $actor,int $month):array{
 $key=p84text($in['clave']??'',50);if(!isset(nodes118($d)[$key]))throw new DomainException('Elemento ajeno al POA.');
 $old=$state['items'][$key]??[];$new=r5actualValues($old,$in,(int)$p['anio'],$month,today118(),$state,$admin);
 $correction=false;foreach(['desde','hasta'] as $k)if(!empty($old[$k])&&$old[$k]!==$new[$k])$correction=true;
 $reason=$correction?p84text($in['motivo']??'',500,true):'Registro de ejecución real en Monitoreo';
 if($correction&&strlen($reason)<10)throw new DomainException('Justifique la corrección (mínimo 10 caracteres).');
 $state['items'][$key]=$new;validate118($state['items'],nodes118($d),(int)$p['anio'],today118());put118($db,'inst_tiempo118_'.$p['id'],$state);
 return ['clave'=>$key,'anterior'=>$old,'nuevo'=>$new,'motivo'=>$reason,'mes'=>$month,'revision'=>(int)$p['revision'],'autor'=>$actor];
}
function r5planFields(array $p,string $level,int $parent,array $row):string{
 if($level==='objetivos')return '';
 $items=$p['_r5time']['items']??[];$v=$items[$level.'-'.($row['id']??0)]??[];$parentLevel=['actividades'=>'resultados','hitos'=>'actividades'][$level]??null;$pv=$parentLevel?($items[$parentLevel.'-'.$parent]??[]):[];
 $min=$pv['inicio']??($p['anio'].'-01-01');$max=$pv['fin']??($p['anio'].'-12-31');$readonly=$v&&empty($p['_r5admin']);
 ob_start();?><?=r5css()?><fieldset class="r5fields"><legend>Programación prevista</legend><p class="r5hint">Defina el compromiso ahora. Las fechas reales se registran después en Monitoreo.</p>
 <?php if($parentLevel&&!$pv):?><p class="r5status r5warn">Primero programe el <?=h(strtolower(r5label($parentLevel)))?> superior.</p><p><a class="p101edit" href="<?=h(p101link($p,(int)($_GET['mes']??1),$parentLevel,$parent,!empty($p['_r5historical'])?'programar':'editar'))?>">Programar nivel superior</a></p><?php elseif($pv):?><p class="r5hint">Intervalo superior: <?=h(r5range($pv,'inicio','fin'))?></p><?php endif;?>
 <label>Responsable<input name="responsable" maxlength="160" required value="<?=h($v['responsable']??'')?>" <?=$readonly?'readonly':''?> placeholder="Nombre o cargo responsable"></label>
 <div class="r5pair"><?php foreach(['inicio'=>'Inicio previsto','fin'=>'Fecha límite prevista'] as $k=>$label):?><label><?=h($label)?><input type="date" lang="es-GT" name="<?=$k?>" min="<?=h($min)?>" max="<?=h($max)?>" required <?=$readonly?'readonly':''?> value="<?=h($v[$k]??'')?>"></label><?php endforeach;?></div>
 <?php if($readonly):?><p class="r5hint">La reprogramación requiere autorización administrativa.</p><?php elseif($v||!empty($p['_r5historical'])):?><label>Motivo de <?=!empty($p['_r5historical'])?'programación autorizada':'reprogramación (solo si cambia la programación)'?><input name="motivo_plan" <?=!empty($p['_r5historical'])&&!$v?'required minlength="10"':''?> maxlength="500" placeholder="Justificación del cambio"></label><?php endif;?></fieldset><?php return ob_get_clean();
}
function r5summary(array $p,string $level,int $id):string{
 if($level==='objetivos')return b9summary($p,$level,$id); $v=$p['_r5time']['items'][$level.'-'.$id]??[];
 return '<small class="r5summary">'.h($v?'Previsto: '.r5range($v,'inicio','fin'):'Sin fechas previstas').'</small>'.b9summary($p,$level,$id);
}
function r6monthReason(bool $write,array $state,int $year,int $month,string $today):string{
 if(sprintf('%04d-%02d',$year,$month)>substr($today,0,7))return 'Este mes todavía no ha comenzado. No se permite registrar avances ni fechas reales de períodos futuros.';
 if(!empty($state['closed'][$month]))return 'El mes está cerrado. Solicite una reapertura autorizada si corresponde.';
 if(!$write)return 'El ejercicio, la unidad o su perfil no permiten registrar información.';
 return '';
}
function r7baselineRows(iterable $rows):array{
 $out=[];
 foreach($rows as $row){$info=json_decode((string)($row['detalle']??''),true);if(!is_array($info))continue;
 if(($row['accion']??'')==='poa84_elemento')$info=$info['programacion']??[];
 $key=$info['clave']??'';if(!is_string($key)||!preg_match('/^(resultados|actividades|hitos)-[1-9][0-9]*$/D',$key)||isset($out[$key]))continue;
 foreach(['anterior','nuevo'] as $field){$v=$info[$field]??[];if(!is_array($v))continue;$a=$v['inicio']??'';$b=$v['fin']??'';
 if(is_string($a)&&is_string($b)&&p114date($a)&&p114date($b)&&$a<=$b){$out[$key]=['inicio'=>$a,'fin'=>$b];break;}}
 }return $out;
}
function r7baseline(PDO $db,int $id):array{
 $rows=q($db,"SELECT accion,detalle FROM pme_auditoria WHERE entidad='pme_planes' AND entidad_id=? AND (accion IN ('poa84_plazo','poa84_programacion') OR (accion='poa84_elemento' AND JSON_CONTAINS_PATH(detalle,'one','$.programacion.clave'))) ORDER BY id ASC",[(string)$id]);
 return r7baselineRows($rows);
}
function r7delay(array $v,?array $base):?int{
 if(empty($v['hasta'])||empty($base['fin']))return null;
 return (int)(new DateTimeImmutable($base['fin']))->diff(new DateTimeImmutable($v['hasta']))->format('%r%a');
}
function r7delayText(?int $delta):string{return $delta===null?'Sin comparación':($delta===0?'A tiempo':(abs($delta).(abs($delta)===1?' día ':' días ').($delta>0?'de atraso':'de anticipación')));}
function r7compare(array $v,?array $base,string $today):string{
 [$label,$delta]=due118($v,$today);$actual=!empty($v['hasta']);
 ob_start();?><div class="r7compare"><div><small>Primera programación documentada</small><strong><?=h($base?r5range($base,'inicio','fin'):'Sin antecedente verificable')?></strong><small><?=h(r7delayText(r7delay($v,$base)))?></small></div><div><small>Programación vigente</small><strong><?=h(r5range($v,'inicio','fin'))?></strong><small><?=h($actual?r7delayText($delta):($label==='Vencido'&&$delta!==null?r7delayText($delta):$label))?></small></div><div><small>Ejecución real</small><strong><?=h(r5range($v,'desde','hasta'))?></strong><small class="r5status <?=r5tone($label)?>"><?=h($label)?></small></div></div><?php return ob_get_clean();
}
function r7counts(array $d,array $state,string $today):array{
 $out=['Sin programar'=>0,'En plazo / pendientes'=>0,'Próximos a vencer'=>0,'Vencidos'=>0,'Finalizados a tiempo'=>0,'Finalizados tarde'=>0];
 foreach(r5ordered($d) as [$key]){[$label]=due118($state['items'][$key]??[],$today);$group=match($label){'Pendiente de programación'=>'Sin programar','Próximo a vencer'=>'Próximos a vencer','Vencido'=>'Vencidos','Oportuno','Anticipado'=>'Finalizados a tiempo','Tardío'=>'Finalizados tarde',default=>'En plazo / pendientes'};$out[$group]++;}return $out;
}
function r7cards(array $d,array $state,string $today):string{
 ob_start();?><div class="r7cards" aria-label="Resumen de plazos de todos los niveles del POA"><?php foreach(r7counts($d,$state,$today) as $k=>$n):?><div><small><?=h($k)?></small><strong><?=h($n)?></strong></div><?php endforeach;?></div><p class="r5hint">Recuento anual de compromisos (resultados, actividades e hitos), no una calificación ni una suma de avances.</p><?php return ob_get_clean();
}
function r5actualUI(array $p,array $d,array $state,string $csrf,int $month,bool $write,bool $admin):string{
 $id=(int)$p['id'];$year=(int)$p['anio'];$today=today118();$min=sprintf('%04d-%02d-01',$year,$month);$max=min((new DateTimeImmutable($min))->format('Y-m-t'),$today);$can=$write&&empty($state['closed'][$month])&&$min<=$today;$datesCan=$can&&($admin||!empty($p['_r18perms']['fechas:write']));$budgetCan=$can&&($admin||!empty($p['_r18perms']['presupuesto:write']));
 ob_start();?><?=r5css()?><section class="panel" id="r5ejecucion"><div class="pme-eyebrow">Ejecución real · <?=h(r5months()[$month-1])?> <?=h($year)?></div><h2>Seguimiento de ejecución real</h2><p>Registre las fechas de ejecución de resultados, actividades e hitos en el mes en que ocurrieron. Si inicio y fin pertenecen a meses distintos, registre cada uno en su mes. Registre también el gasto mensual de cada actividad en su tarjeta. La calificación mensual permanece independiente. Las fechas previstas son de consulta.</p>
 <?=r7cards($d,$state,$today)?><?php $monthlyBudget=b9totals($d,$p['_r9budget']??[],$month,$month)['general'][0];?><div class="r7compare"><div><small>Gasto registrado en <?=h(r5months()[$month-1])?></small><strong><?=h(b9realText($monthlyBudget))?></strong></div><div><small>Actividades con gasto mensual informado</small><strong><?=h($monthlyBudget['reportadas'].' / '.$monthlyBudget['n'])?></strong></div></div><?php if(!$can):?><p class="r5status r5neutral"><?=h(r6monthReason($write,$state,$year,$month,$today))?></p><?php endif;?>
 <?php foreach(r5ordered($d) as [$key,$level,$name,$parent]):$v=$state['items'][$key]??[];[$label]=due118($v,$today);?>
 <details class="p100node r5realnode"><summary><span class="p100nodetext"><small><?=h(r5label($level))?></small><?=h($name)?><small>Previsto: <?=h(r5range($v,'inicio','fin'))?></small><?=b9summary($p,$level,(int)substr($key,strpos($key,'-')+1))?></span><span class="r5status <?=r5tone($label)?>"><?=h($label)?></span></summary><div class="p100body"><?=r7compare($v,$state['_r7baseline'][$key]??null,$today)?>
 <?php if($datesCan&&$v&&($admin||empty($v['hasta']))):?><form class="p100form" method="post" action="<?=h(p100url($id,$month,'monitoreo'))?>"><?=p84fields($csrf,'fecha_real',$id,(int)$p['revision'],$month)?><input type="hidden" name="clave" value="<?=h($key)?>"><div class="r5pair"><?php foreach(['desde'=>'Inicio real','hasta'=>'Finalización real'] as $k=>$title):$val=$v[$k]??'';$ro=$val!==''&&(!$admin||substr($val,0,7)!==substr($min,0,7));?><label><?=h($title)?><input type="date" lang="es-GT" name="<?=$k?>" value="<?=h($val)?>" <?=$ro?'readonly':'min="'.h($min).'" max="'.h($max).'"'?>></label><?php endforeach;?></div><?php if($admin&&(!empty($v['desde'])||!empty($v['hasta']))):?><label>Motivo (obligatorio si corrige una fecha)<input name="motivo" maxlength="500"></label><?php endif;?><div class="p100actions"><button class="p100primary">Guardar ejecución</button></div></form><?php elseif(!$v):?><p>Complete la programación desde Estructura PME.</p><?php endif;?><?=b9realUI($p,$d,$state,$key,$csrf,$month,$budgetCan,$admin)?></div></details><?php endforeach;if(!nodes118($d)):?><p>No hay compromisos registrados.</p><?php endif;?></section><?php return ob_get_clean();
}
function r5css():string{return <<<'HTML'
<style>
.r7cards,.r7compare{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(160px,100%),1fr));gap:10px;margin:12px 0}.r7cards>div,.r7compare>div{background:#192839;border:1px solid #34465a;padding:12px;border-radius:9px;display:grid;gap:6px;min-width:0;overflow-wrap:anywhere}.r7cards small,.r7compare small{color:#b5c7d8;font-size:12px}.r7cards strong{font-size:22px;color:#91e9d4}.r7compare strong{font-size:14px}.m74 .r5fields{margin:14px 0;padding:14px;border:1px solid #35505e;border-radius:10px;min-width:0;background:#11232d}.r5fields legend{color:#91e9d4;font-weight:700;padding:0 7px}.r5hint,.r5summary{color:#b5c7d8;font-size:12px;line-height:1.5}.m74 .r5pair{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%}.m74 .r5pair label,.m74 .r5pair input{min-width:0;width:100%;box-sizing:border-box}.m74 .r5fields input{width:100%;min-width:0}.r5legend{display:flex;gap:18px;flex-wrap:wrap;margin:16px 0;color:#b5c7d8;font-size:13px}.r5legend i{display:inline-block;width:15px;height:8px;border-radius:4px;margin-right:5px}.r5scroll{overflow-x:auto;max-width:100%;border:1px solid #34465a;border-radius:10px}.r5gantt{min-width:850px}.r5ghead,.r5grow{display:grid;grid-template-columns:minmax(230px,1.1fr) minmax(360px,1.6fr) 155px;gap:14px;align-items:center;padding:12px;border-bottom:1px solid #34465a}.r5ghead{background:#1a2a3b;font-size:12px;font-weight:700}.r5grow:hover{background:#182a3a}.r5grow:last-child{border-bottom:0}.r5desc{display:grid;gap:4px;overflow-wrap:anywhere}.r5desc small,.r5grow>div:last-child small{display:block;color:#a9bed1;font-size:11px}.r5depth1{padding-left:14px}.r5depth2{padding-left:28px}.r5months{display:grid;grid-template-columns:repeat(12,1fr);text-align:center;font-size:11px}.r5tracks{display:grid;gap:5px}.r5track{position:relative;height:11px;border-radius:3px;background:repeating-linear-gradient(to right,#26384a 0 calc(8.333333% - 1px),#53647a calc(8.333333% - 1px) 8.333333%)}.r5track>span{position:absolute;height:100%;border-radius:4px}.r5planned{background:#5799db}.r5actual{background:#59d3b3}.r5status{display:inline-block;padding:4px 8px;font-size:12px;font-weight:650;border-radius:6px;line-height:1.4}.r5bad{background:#472d38;color:#ffb3b7}.r5warn{background:#413721;color:#f4d38c}.r5good{background:#183d37;color:#91ead4}.r5neutral{background:#27374b;color:#cfdfef}.r5realnode{margin:8px 0}.r5realnode .p100body{padding:12px}.r5realnode .p100form{max-width:760px}.r5summary{display:block;margin-top:4px}.m74 input[type=date]{color-scheme:dark}@media(max-width:620px){.m74 .r5pair{grid-template-columns:1fr}.r5legend{gap:8px}}
</style>
HTML;}

// R9: money is stored in integer centavos; missing values are not zero.
function b9parse($v):int{
 if(!is_string($v)||!preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/D',$v,$m))throw new DomainException('Ingrese un monto en quetzales entre 0 y 9999999999.99, con hasta dos decimales.');
 return (int)$m[1]*100+(int)str_pad($m[2]??'',2,'0');
}
function b9input(?int $v):string{return $v===null?'':intdiv($v,100).'.'.str_pad((string)($v%100),2,'0',STR_PAD_LEFT);}
function b9money(?int $v):string{return $v===null?'Pendiente':'Q '.number_format(intdiv(abs($v),100),0,'.',',').'.'.str_pad((string)(abs($v)%100),2,'0',STR_PAD_LEFT).($v<0?' (negativo)':'');}
function b9read(PDO $db,int $id,bool $lock=false):array{return read118($db,'inst_presupuesto118_'.$id,$lock);}
function b9activity(array $d,int $aid):void{if(!isset(array_column($d['actividades'],null,'id')[$aid]))throw new DomainException('Actividad ajena al POA.');}
function b9plannedChange(array $old,array $in,bool $admin,array $state,bool $historical):?array{
 $amount=b9parse($in['presupuesto_previsto']??null);$before=$old['previsto']??null;
 if($before===$amount)return null;
 if(!empty($state['closed'])||(($before!==null||!empty($old['real'])||$historical)&&!$admin))throw new DomainException('Presupuesto protegido. Consulte al administrador.');
 $reason=($before!==null||$historical||!empty($old['real']))?p84text($in['motivo_presupuesto']??'',500,true):'Programación presupuestaria inicial';
 if(strlen($reason)<10)throw new DomainException('Justifique el cambio de presupuesto (mínimo 10 caracteres).');
 return ['anterior'=>$before,'nuevo'=>$amount,'motivo'=>$reason];
}
function b9planSave(PDO $db,array $p,array $d,array $state,array $in,int $aid,bool $admin,bool $historical=false):?array{
 b9activity($d,$aid);$all=b9read($db,(int)$p['id'],true);$old=$all[$aid]??[];$change=b9plannedChange($old,$in,$admin,$state,$historical);
 if($change===null)return null;
 $old['previsto']=$change['nuevo'];$all[$aid]=$old;put118($db,'inst_presupuesto118_'.$p['id'],$all);return $change+['actividad'=>$aid];
}
function b9executionChange(array $old,array $state,array $in,int $year,int $month,string $today,bool $admin):array{
 open118($state,$month);if(sprintf('%04d-%02d',$year,$month)>substr($today,0,7))throw new DomainException('No se registra ejecución presupuestaria en meses futuros.');
 if(!isset($old['previsto']))throw new DomainException('Registre primero el presupuesto previsto de la actividad.');
 $amount=b9parse($in['presupuesto_real']??null);$before=$old['real'][$month]??null;
 if($before!==null&&!$admin)throw new DomainException('Ejecución mensual guardada. Solicite una corrección administrativa.');
 if($before===$amount)throw new DomainException('No hay cambios de ejecución presupuestaria.');
 $reason=$before===null?'Registro mensual de ejecución':p84text($in['motivo_presupuesto']??'',500,true);
 if(strlen($reason)<10)throw new DomainException('Justifique la corrección del presupuesto real (mínimo 10 caracteres).');
 return ['anterior'=>$before,'nuevo'=>$amount,'motivo'=>$reason];
}
function b9realSave(PDO $db,array $p,array $d,array $state,array $in,bool $admin,int $month):array{
 $aid=p84int($in['actividad']??null);b9activity($d,$aid);$all=b9read($db,(int)$p['id'],true);$old=$all[$aid]??[];
 $change=b9executionChange($old,$state,$in,(int)$p['anio'],$month,today118(),$admin);
 $old['real'][$month]=$change['nuevo'];$all[$aid]=$old;put118($db,'inst_presupuesto118_'.$p['id'],$all);
 return $change+['actividad'=>$aid,'mes'=>$month];
}
function b9zero():array{return ['previsto'=>0,'real'=>0,'n'=>0,'programadas'=>0,'reportadas'=>0];}
function b9merge(array $a,array $b):array{foreach(b9zero() as $k=>$v)$a[$k]+=$b[$k];return $a;}
function b9totals(array $d,array $all,int $first=1,int $last=12):array{
 $t=['general'=>[0=>b9zero()],'objetivos'=>[],'resultados'=>[],'actividades'=>[]];
 foreach(['objetivos','resultados'] as $level)foreach($d[$level] as $r)$t[$level][$r['id']]=b9zero();
 $parents=array_column($d['resultados'],'objetivo_id','id');
 foreach($d['actividades'] as $a){$id=$a['id'];$r=$a['resultado_id'];$o=$parents[$r];$v=$all[$id]??[];$s=b9zero();$s['n']=1;
  if(isset($v['previsto'])){$s['previsto']=$v['previsto'];$s['programadas']=1;}
  for($m=$first;$m<=$last;$m++)if(isset($v['real'][$m])){$s['real']+=$v['real'][$m];$s['reportadas']=1;}
  $t['actividades'][$id]=$s;$t['resultados'][$r]=b9merge($t['resultados'][$r],$s);$t['objetivos'][$o]=b9merge($t['objetivos'][$o],$s);$t['general'][0]=b9merge($t['general'][0],$s);
 }return $t;
}
function b9plannedText(array $s):string{return !$s['programadas']?'Pendiente':b9money($s['previsto']).($s['programadas']<$s['n']?' (parcial)':'');}
function b9realText(array $s):string{return !$s['reportadas']?'Sin registros':b9money($s['real']);}
function b9balance(array $s):string{if(!$s['n']||$s['programadas']!==$s['n']||!$s['reportadas'])return '—';$delta=$s['previsto']-$s['real'];return $delta<0?'Exceso '.b9money(-$delta):b9money($delta);}
function b9ratio(array $s):string{return $s['n']&&$s['programadas']===$s['n']&&$s['previsto']>0&&$s['reportadas']?number_format(100*$s['real']/$s['previsto'],2).'%':'—';}
function b9fields(array $p,string $level,array $row):string{
 if($level!=='actividades')return '';$v=$p['_r9budget'][$row['id']??0]??[];$locked=isset($v['previsto'])&&empty($p['_r5admin']);ob_start();?>
 <fieldset class="r5fields"><legend>Presupuesto previsto · GTQ</legend><p class="r5hint">Monto total anual de esta actividad. Registre 0.00 si no requiere presupuesto. El gasto real se registra por mes en Monitoreo.</p><label>Monto previsto (Q)<input type="number" name="presupuesto_previsto" min="0" max="9999999999.99" step="0.01" required value="<?=h(b9input($v['previsto']??null))?>" <?=$locked?'readonly':''?>></label><?php if(!$locked&&(isset($v['previsto'])||!empty($p['_r5historical']))):?><label>Justificación (si cambia el monto)<input name="motivo_presupuesto" maxlength="500" placeholder="Motivo de la modificación presupuestaria"></label><?php endif;?></fieldset><?php return ob_get_clean();
}
function b9summary(array $p,string $level,int $id):string{
 $s=$p['_r9totals'][$level][$id]??null;if(!$s)return '';return '<small class="r5summary">'.h('Previsto: '.b9plannedText($s).' · Ejecutado registrado: '.b9realText($s)).'</small>';
}
function b9realUI(array $p,array $d,array $state,string $key,string $csrf,int $month,bool $can,bool $admin):string{
 if(!str_starts_with($key,'actividades-'))return '';$aid=(int)substr($key,12);$v=$p['_r9budget'][$aid]??[];$s=$p['_r9totals']['actividades'][$aid]??b9zero();$old=$v['real'][$month]??null;
 ob_start();?><div class="r5fields"><h3>Ejecución presupuestaria</h3><p>Previsto anual: <strong><?=h(b9plannedText($s))?></strong> · Ejecutado registrado anual: <strong><?=h(b9realText($s))?></strong> · Saldo sobre lo registrado: <strong><?=h(b9balance($s))?></strong></p><p>Ejecutado en <?=h(r5months()[$month-1])?>: <strong><?=h(b9money($old))?></strong></p><?php if(!isset($v['previsto'])):?><p>Primero establezca el presupuesto previsto en Estructura PME.</p><?php elseif($can&&($old===null||$admin)):?><form class="p100form" method="post" action="<?=h(p100url((int)$p['id'],$month,'monitoreo'))?>"><?=p84fields($csrf,'presupuesto_real',(int)$p['id'],(int)$p['revision'],$month)?><input type="hidden" name="actividad" value="<?=$aid?>"><label>Gasto real de este mes (Q)<input name="presupuesto_real" type="number" min="0" max="9999999999.99" step="0.01" required value="<?=h(b9input($old))?>"></label><p class="r5hint">Ingrese solamente el gasto de este mes, no el acumulado. Si no hubo gasto, registre 0.00.</p><?php if($old!==null):?><label>Motivo de corrección<input name="motivo_presupuesto" required minlength="10" maxlength="500"></label><?php endif;?><div class="p100actions"><button class="p100primary">Guardar gasto mensual</button></div></form><?php elseif($old!==null):?><p>Gasto mensual registrado. Las correcciones requieren autorización administrativa.</p><?php endif;?></div><?php return ob_get_clean();
}
function b9panel(array $p,array $d):string{
 $t=$p['_r9totals'];$s=$t['general'][0];ob_start();?><section class="panel" id="r9presupuesto"><?=r5css()?><div class="pme-eyebrow">Control financiero · <?=h($p['anio'])?></div><h2>Presupuesto del POA</h2><div class="r7cards"><?php foreach(['Previsto anual'=>b9plannedText($s),'Ejecutado registrado'=>b9realText($s),'Saldo sobre lo registrado'=>b9balance($s),'Ejecución sobre previsto'=>b9ratio($s),'Actividades presupuestadas'=>$s['programadas'].' / '.$s['n']] as $k=>$v):?><div><small><?=h($k)?></small><strong><?=h($v)?></strong></div><?php endforeach;?></div><?php if((float)($p['presupuesto']??0)!==0.0):?><p class="r5hint">Monto global anterior de referencia: <?=h(number_format((float)$p['presupuesto'],2))?> Q. No se suma al presupuesto por actividad para evitar duplicarlo.</p><?php endif;?><p>Los importes se consolidan desde las actividades. La ejecución muestra únicamente gastos registrados; no equivale a conciliación contable ni a calificación operativa.</p><div class="d31scroll"><table><thead><tr><th>Compromiso</th><th>Previsto anual</th><th>Ejecutado registrado</th><th>Saldo</th><th>% ejecución</th></tr></thead><tbody><?php foreach($d['objetivos'] as $o):$rows=[['Objetivo específico',$o,'objetivos']];foreach($d['resultados'] as $r)if($r['objetivo_id']==$o['id']){$rows[]=['Resultado',$r,'resultados'];foreach($d['actividades'] as $a)if($a['resultado_id']==$r['id'])$rows[]=['Actividad',$a,'actividades'];}foreach($rows as [$label,$row,$level]):$v=$t[$level][$row['id']];?><tr><td><small><?=h($label)?></small><br><?=h($row['nombre'])?></td><td><?=h(b9plannedText($v))?></td><td><?=h(b9realText($v))?></td><td><?=h(b9balance($v))?></td><td><?=h(b9ratio($v))?></td></tr><?php endforeach;endforeach;?></tbody></table></div></section><?php return ob_get_clean();
}

function b9dashboard(array $financial):string{
 if(!$financial)return '';krsort($financial);ob_start();?><section class="panel"><div class="pme-eyebrow">Gestión financiera</div><h2>Presupuesto y ejecución por ejercicio</h2><p>POA propios autorizados de ejercicios en planificación. No incluye doble conteo de unidades consolidadoras.</p><div class="d31scroll"><table><thead><tr><th>Ejercicio</th><th>Previsto anual</th><th>Ejecutado registrado</th><th>Saldo</th><th>% ejecución</th><th>Actividades presupuestadas</th></tr></thead><tbody><?php foreach($financial as $year=>$v):?><tr><td><?=h($year)?></td><td><?=h(b9plannedText($v))?></td><td><?=h(b9realText($v))?></td><td><?=h(b9balance($v))?></td><td><?=h(b9ratio($v))?></td><td><?=h($v['programadas'].' / '.$v['n'])?></td></tr><?php endforeach;?></tbody></table></div></section><?php return ob_get_clean();
}

// R17: avisos calculados en lectura; nunca se amplía el alcance del usuario.
function r17defaults():array{return ['programacion'=>true,'presupuesto'=>true,'metas'=>true,'revision'=>true,'evidencias'=>true,'umbral'=>90];}
function r17policyInput(array $in):array{
 $n=filter_var($in['umbral']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);if($n===false)throw new DomainException('Indique un umbral presupuestario de 1 a 100%.');
 $out=['umbral'=>$n];foreach(['programacion','presupuesto','metas','revision','evidencias'] as $k)$out[$k]=isset($in[$k]);return $out;
}
function r17policyFields(array $p):string{
 $p=array_replace(r17defaults(),$p);$out='<input type="hidden" name="r17" value="1"><h3>Alertas adicionales</h3>';
 foreach(['programacion'=>'Programación incompleta','presupuesto'=>'Presupuesto próximo al límite o excedido','metas'=>'Metas registradas pendientes de aprobación','revision'=>'Evaluación superior pendiente','evidencias'=>'Evidencias pendientes de revisión'] as $k=>$label)$out.='<label><input style="width:auto" type="checkbox" name="'.$k.'" '.($p[$k]?'checked':'').'> '.h($label).'</label>';
 return $out.'<label>Umbral de ejecución presupuestaria (%)<input name="umbral" type="number" min="1" max="100" required value="'.h($p['umbral']).'"></label>';
}
function r17budgetStatus(array $s,int $threshold):?string{
 if(!$s['programadas']||!$s['reportadas'])return null;if($s['real']>$s['previsto'])return 'Presupuesto excedido';if($s['previsto']>0&&$s['real']*100 >= $s['previsto']*$threshold)return 'Presupuesto próximo al límite';return null;
}
function r17notifications(PDO $db,array $u,bool $admin):array{
 if($admin)p113guard($db,$u);$cfg=array_replace(r17defaults(),r8policy($db));$today=today118();$year=(int)substr($today,0,4);$month=(int)substr($today,5,2);$ex=m77read($db);$items=[];$write=$admin?[]:($u['write']??[]);$review=r18scope($db,(int)$u['id'],'poa:review');$eReview=r18scope($db,(int)$u['id'],'evidencias:review');
 foreach(e94plans($db,$u,$admin) as $p){$pid=(int)$p['id'];$yr=(int)$p['anio'];$uid=(int)$p['unidad_id'];if((!$admin&&!isset($u['scope'][$uid]))||($ex[$yr]['estado']??'')!=='planificacion')continue;$d=p84rows($db,$pid);$state=read118($db,'inst_tiempo118_'.$pid);$budget=b9totals($d,b9read($db,$pid));$editable=$admin||isset($write[$uid]);$canReview=isset($review[$uid])&&!isset($write[$uid]);$prefix=$yr.' · '.$p['nombre'];
 $add=function(string $type,string $detail,string $url)use(&$items,$prefix){$items[]=['type'=>$type,'detail'=>$prefix.' · '.$detail,'url'=>$url];};
 $m=$yr===$year?$month:1;
 foreach(nodes118($d) as $key=>$node){[$status]=due118($state['items'][$key]??[],$today,(int)$cfg['dias']);if($cfg['plazos']&&in_array($status,['Próximo a vencer','Vencido'],true))$add($status,$node[1],p100url($pid,$m,'tiempo'));if($editable&&$cfg['programacion']&&$status==='Pendiente de programación')$add('Sin programación',$node[1],p100url($pid,$m,'estructura'));}
 if($cfg['presupuesto'])foreach($d['actividades'] as $a){$s=$budget['actividades'][$a['id']];$status=r17budgetStatus($s,(int)$cfg['umbral']);if($status!==null)$add($status,$a['nombre'].' · '.b9realText($s).' / '.b9plannedText($s),p100url($pid,$m,'monitoreo'));}
 if(($admin||isset($u['r18']['monitoreo:write'][$uid]))&&$cfg['monitoreo']&&$yr===$year&&empty($state['closed'][$month])){ $missing=(int)q($db,'SELECT COUNT(*) FROM pme_hitos h JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id LEFT JOIN pme_avances_hito v ON v.hito_id=h.id AND v.mes=? WHERE o.plan_id=? AND v.nota IS NULL',[$month,$pid])->fetchColumn();if($missing)$add('Monitoreo pendiente',$missing.' hitos sin nota',p100url($pid,$month,'monitoreo'));}
 if($cfg['metas']&&($editable||$canReview))foreach($d['resultados'] as $r){$record=p117record($db,$pid,$yr,(int)$r['id']);if(!empty($record['programa'])&&empty($record['aprobada']))$add('Meta pendiente de aprobación',$r['nombre'],p100url($pid,$m,'metas'));}
 if($canReview&&$cfg['revision'])foreach(r11reviewCuts($state,$yr,$today) as $cut=>$label){if(!q($db,'SELECT 1 FROM pme_revisiones WHERE plan_id=? AND corte=? AND evaluador_id=?',[$pid,$cut,$u['id']])->fetchColumn())$add('Evaluación superior pendiente',['q1'=>'Primer trimestre','semester'=>'Semestral','q3'=>'Tercer trimestre','annual'=>'Anual'][$cut],e94url($pid));}
 if(isset($eReview[$uid])&&$cfg['evidencias']){ $pending=(int)q($db,"SELECT COUNT(*) FROM pme_evidencias e JOIN pme_resultados r ON r.id=e.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? AND NOT EXISTS (SELECT 1 FROM pme_auditoria a WHERE a.entidad='pme_evidencias' AND a.accion='e94_evidence_review' AND a.entidad_id=CAST(e.id AS CHAR))",[$pid])->fetchColumn();if($pending)$add('Evidencias pendientes de revisión',$pending.' documentos sin revisión',e94url($pid));}
 }return $items;
}
function r17notificationUI(array $items):string{
 $out='<header class="pme-heading"><div class="pme-eyebrow">Seguimiento institucional</div><h1>Centro de notificaciones</h1><p>Avisos calculados de acuerdo con sus responsabilidades y permisos.</p></header><section class="panel"><h2>'.count($items).' pendientes</h2><div style="display:grid;gap:10px">';
 foreach($items as $item)$out.='<div style="border:1px solid #34465a;border-radius:9px;padding:14px;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap"><div><strong>'.h($item['type']).'</strong><div>'.h($item['detail']).'</div></div><a class="p101edit" href="'.h($item['url']).'">Consultar</a></div>';
 return $out.(!$items?'<p>Sin avisos pendientes según la política vigente.</p>':'').'</div></section>';
}

// R20: alertas internas y recordatorios personales. No se usa correo, servicio externo ni tareas Windows.
function r20css():string{return '<style>
.r20grid{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px!important;max-width:100%!important;width:100%!important;align-items:start!important;margin:14px 0!important}.r20grid label{display:grid!important;gap:6px;min-width:0;width:100%!important;max-width:none!important;margin:0!important}.r20grid input:not([type=checkbox]),.r20grid select,.r20grid textarea{width:100%!important;max-width:none!important;margin:0!important;min-height:40px}.r20grid .r20wide,.r20grid .p100wide,.r20grid button{grid-column:1/-1}.r20grid button{justify-self:start;padding:10px 18px}.r20grid small{color:#aabed1}.r20editor{margin:18px 0;padding:20px;border:1px solid #35516a;border-radius:14px;background:#142338;max-width:1100px}.r20choice{padding:14px;background:#1a2d40;border-radius:10px}.r20method{padding:10px;background:#203936;border-radius:8px;color:#b9eadc;margin:0}.r20links{display:flex;flex-wrap:wrap;gap:7px;margin:12px 0}.r20cardgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin:14px 0}.r20stat{padding:14px;border:1px solid #3b536a;border-radius:10px;background:#152a3b;color:#edf3fa;text-decoration:none}.r20stat strong{display:block;font-size:25px}.r20stat.r20danger{border-color:#a96874}.r20stat.r20warn{border-color:#a18a51}.r20list{display:grid;gap:9px}.r20item{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:13px;border:1px solid #344c61;border-radius:10px;background:#17283b;flex-wrap:wrap}.r20item>div:first-child{flex:1 1 220px;overflow-wrap:anywhere}.r20item small{color:#b5c5d6}.r20item.r20danger{border-left:4px solid #f4939a}.r20item.r20warn{border-left:4px solid #e9b85b}.r20item.r20normal{border-left:4px solid #72c7bf}.r20actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.r20actions form{margin:0!important}.r20actions button{padding:7px 11px;font-size:13px}.r20policy{width:min(100%,1000px);max-width:none!important;display:grid!important;gap:16px}.r20policy label.r20check{display:flex!important;flex-direction:row!important;align-items:center;gap:9px;margin:0!important;min-width:0}.r20check input{width:auto!important;margin:0!important;flex:none}.r20policy fieldset{border:1px solid #344c61;border-radius:10px;padding:14px;display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:12px}.r20policy fieldset h3,.r20policy fieldset legend{grid-column:1/-1}.r20policy label:not(.r20check){display:grid;gap:7px}.r20policy button{justify-self:start}.r20dialog{background:#14263a;color:#edf3fa;border:1px solid #58a59d;border-radius:15px;width:min(810px,94vw);max-height:86vh;overflow:auto;padding:24px;box-shadow:0 12px 45px #0009}.r20dialog::backdrop{background:#050b15bf}.r20dialog h2{margin:2px 0 8px}.r20dialog .r20actions{justify-content:flex-end;margin-top:16px}.r20dialog .p101edit{color:#e0f2ff!important}.r20toast{position:fixed;top:18px;right:18px;max-width:min(420px,94vw);z-index:1900;background:#20384a;border:1px solid #74d5bd;border-radius:12px;color:#edf3fa;padding:16px;box-shadow:0 8px 26px #0008}.r20toast a{color:#9ee6d1;display:inline-block;margin-top:10px}.r20toast[hidden]{display:none!important}.r20toast button{float:right;background:transparent;border:1px solid #6a8599;color:#fff;border-radius:6px;margin-left:10px}.r20dialog .r20stat{text-decoration:none}.r20dialog .r20item{background:#1b3043}.r20reminder-note{white-space:pre-wrap}
@media(max-width:700px){.r20grid{grid-template-columns:minmax(0,1fr)}.r20editor{padding:12px}.r20dialog{padding:14px}.r20policy fieldset{grid-template-columns:minmax(0,1fr)}}@media(prefers-reduced-motion:no-preference){.r20toast:not([hidden]){animation:r20enter .25s ease-out}@keyframes r20enter{from{transform:translateY(-15px);opacity:0}to{transform:none;opacity:1}}}</style>';}
function r20policyDefaults():array{return ['indicadores20'=>true,'umbral_ind20'=>85,'recordatorios20'=>true,'en_vivo20'=>true,'intervalo20'=>1,'cierres24'=>true];}
function r20policyInput(array $in):array{
 $threshold=filter_var($in['umbral_ind20']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
 $interval=filter_var($in['intervalo20']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10]]);
 if($threshold===false||$interval===false)throw new DomainException('Indique umbral entre 1 y 100 e intervalo de 1 a 10 minutos.');
 return ['indicadores20'=>isset($in['indicadores20']),'umbral_ind20'=>$threshold,'recordatorios20'=>isset($in['recordatorios20']),'en_vivo20'=>isset($in['en_vivo20']),'intervalo20'=>$interval]+(isset($in['politica24'])?['cierres24'=>isset($in['cierres24'])]:[]);
}
function r20policyFields(array $p):string{
 $p=array_replace(r20policyDefaults(),$p);$out='<input type="hidden" name="r20" value="1"><input type="hidden" name="politica24" value="1">';
 foreach(['indicadores20'=>'Avisar indicadores propios pendientes o bajo el umbral','recordatorios20'=>'Permitir recordatorios personales','en_vivo20'=>'Avisar recordatorios durante una sesión activa','cierres24'=>'Avisar a administración de cierres pendientes y próximos'] as $k=>$label)$out.='<label class="r20check"><input type="checkbox" name="'.$k.'" '.($p[$k]?'checked':'').'> '.h($label).'</label>';
 return $out.'<label>Umbral de indicadores propios (%)<input name="umbral_ind20" type="number" min="1" max="100" required value="'.h($p['umbral_ind20']).'"></label><label>Revisar recordatorios cada (minutos)<input name="intervalo20" type="number" min="1" max="10" required value="'.h($p['intervalo20']).'"></label>';
}
function r20policyUI(PDO $db,string $csrf,bool $manage):string{
 $p=array_replace(r17defaults(),r20policyDefaults(),r8policy($db));$out=r20css().'<section class="panel"><h2>Alertas y recordatorios</h2><p>Configure qué compromisos requieren atención y cuándo se muestran al ingresar al PME.</p><form class="r20policy" method="post" action="'.h(m93url('alertas')).'">'.m75fields($csrf,'alertas_guardar').'<fieldset '.($manage?'':'disabled').'><legend>Vencimientos y monitoreo</legend><label>Días de anticipación<input name="dias" type="number" min="1" max="90" required value="'.h($p['dias']).'"></label>';
 foreach(['plazos'=>'Compromisos vencidos y próximos a vencer','monitoreo'=>'Hitos del mes sin nota','inicio'=>'Mostrar aviso emergente al iniciar sesión'] as $k=>$v)$out.='<label class="r20check"><input type="checkbox" name="'.$k.'" '.($p[$k]?'checked':'').'> '.h($v).'</label>';
 $out.='</fieldset><fieldset '.($manage?'':'disabled').'><legend>Control de gestión</legend><input type="hidden" name="r17" value="1">';
 foreach(['programacion'=>'Programación incompleta','presupuesto'=>'Presupuesto próximo al límite o excedido','metas'=>'Metas históricas pendientes de aprobación','revision'=>'Evaluación superior pendiente','evidencias'=>'Evidencias pendientes de revisión'] as $k=>$v)$out.='<label class="r20check"><input type="checkbox" name="'.$k.'" '.($p[$k]?'checked':'').'> '.h($v).'</label>';
 $out.='<label>Umbral de presupuesto (%)<input name="umbral" type="number" min="1" max="100" required value="'.h($p['umbral']).'"></label></fieldset><fieldset '.($manage?'':'disabled').'><legend>Indicadores y recordatorios</legend>'.r20policyFields($p).'</fieldset>'.($manage?'<button class="p100primary">Guardar política</button>':'').'</form><p>Los avisos son internos: al ingresar y mientras la plataforma esté abierta. No se envían correos ni notificaciones con la aplicación cerrada.</p></section>';return $out;
}
function r20tz():DateTimeZone{return new DateTimeZone('America/Guatemala');}
function r20now():DateTimeImmutable{return new DateTimeImmutable('now',r20tz());}
function r20date($raw):DateTimeImmutable{
 if(!is_string($raw)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/D',$raw))throw new DomainException('Seleccione fecha y hora válidas.');
 $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$raw,r20tz());
 if(!$d||$d->format('Y-m-d\TH:i')!==$raw)throw new DomainException('Fecha u hora inválida.');return $d;
}
function r20reminders(PDO $db,int $actor,bool $lock=false):array{
 $all=read118($db,'qa118_r20_rem_'.$actor,$lock);
 if(!$all)return [];
 if(($all['usuario']??null)!==$actor||!is_array($all['items']??null))throw new DomainException('Recordatorios no corresponden al usuario.');
 return $all['items'];
}
function r20personalChange(array $rows,array $in,DateTimeImmutable $now,array $allowedPlans,bool $enabled):array{
 $op=$in['op']??'';$key=$in['id20']??'';if(!is_string($key)||($key!==''&&(!preg_match('/^[a-f0-9]{16}$/D',$key)||!isset($rows[$key]))))throw new DomainException('Recordatorio no encontrado.');
 $old=$rows[$key]??[];$new=$old;
 if($op==='crear'||$op==='editar'){
  if(!$enabled)throw new DomainException('La política institucional no permite programar recordatorios.');
  if(($op==='crear'&&$key!=='')||($op==='editar'&&(!$old||!empty($old['completado']))))throw new DomainException('Operación no permitida.');
  $due=r20date($in['fecha20']??null);if($due->getTimestamp()<= $now->getTimestamp()||$due>$now->modify('+5 years'))throw new DomainException('Seleccione una fecha futura dentro de los próximos cinco años.');
  $repeat=$in['repite20']??null;if(!in_array($repeat,['no','diario','semanal'],true))throw new DomainException('Frecuencia inválida.');
  $title=i19text($in['titulo20']??null,150);$note=$in['nota20']??'';if(!is_string($note)||strlen($note)>500)throw new DomainException('Observación demasiado larga.');
  $plan=filter_var($in['plan20']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);if($plan===false||($plan!==0&&!isset($allowedPlans[$plan])))throw new DomainException('POA no autorizado.');
  if($key===''){if(count($rows)>=100)throw new DomainException('Máximo 100 recordatorios. Retire los finalizados.');$key=bin2hex(random_bytes(8));}
  $new=['titulo'=>$title,'nota'=>trim($note),'plan'=>$plan,'programado'=>$due->format('Y-m-d\TH:i'),'vencimiento'=>$due->format('Y-m-d\TH:i'),'repite'=>$repeat,'completado'=>false];
 }elseif($op==='completar'||$op==='posponer'||$op==='retirar'){
  if(!$old)throw new DomainException('Seleccione un recordatorio.');
  if($op==='retirar'){unset($rows[$key]);return [$rows,['id'=>$key,'anterior'=>$old,'nuevo'=>null]];}
  if(!empty($old['completado']))throw new DomainException('Este recordatorio ya finalizó.');
  if($op==='posponer'){
   $delay=$in['demora20']??'';if(!in_array($delay,['hora','dia'],true))throw new DomainException('Seleccione una demora.');
   $from=max($now->getTimestamp(),r20date($old['vencimiento'])->getTimestamp());$new['vencimiento']=(new DateTimeImmutable('@'.$from))->setTimezone(r20tz())->modify($delay==='hora'?'+1 hour':'+1 day')->format('Y-m-d\TH:i');
  }elseif($old['repite']==='no')$new['completado']=true;
  else{
   $next=r20date($old['programado']);$step=$old['repite']==='diario'?86400:604800;
   $elapsed=max(0,$now->getTimestamp()-$next->getTimestamp());$j=intdiv($elapsed,$step)+1;
   $next=$next->modify('+'.($j*($old['repite']==='diario'?1:7)).' days');
   $new['programado']=$new['vencimiento']=$next->format('Y-m-d\TH:i');
  }
 }else throw new DomainException('Operación inválida.');
 $new['actualizado']=$now->format(DATE_ATOM);$new['version']=bin2hex(random_bytes(8));$rows[$key]=$new;return [$rows,['id'=>$key,'anterior'=>$old,'nuevo'=>$new]];
}
function r20personalPlans(PDO $db,array $u,bool $admin):array{
 if(!$admin){$u['scope']=array_intersect_key($u['scope']??[],$u['r18']['poa:read']??[]);if(!$u['scope'])return [];}
 $out=[];foreach(e94plans($db,$u,$admin) as $p)$out[(int)$p['id']]=(string)$p['anio'].' · '.$p['nombre'];return $out;
}
function r20post(PDO $db,array $u,bool $admin):never{
 $url='/auth/index.php?ambiente=produccion&mod=notificaciones';
 try{
  $db->beginTransaction();
  q($db,"SELECT id FROM pme_roles WHERE codigo='institucional_admin' FOR UPDATE");
  $actor=(int)$u['id'];if(!q($db,'SELECT id FROM pme_usuarios WHERE id=? AND activo=1 AND entra_tenant_id=? AND password_hash IS NULL FOR UPDATE',[$actor,TENANT70])->fetchColumn())throw new DomainException('Autorización no vigente.');
  if(!$admin){$scope=r18scopes($db,$actor);if(empty($scope['notificaciones:read']))throw new DomainException('No tiene permiso de notificaciones.');$u['r18']=$scope;$u['scope']=$scope['notificaciones:read'];}
  else p113guard($db,$u);
  $old=r20reminders($db,$actor,true);$key=$_POST['id20']??'';
  if(is_string($key)&&isset($old[$key])&&(!is_string($_POST['version20']??null)||!hash_equals((string)($old[$key]['version']??''),$_POST['version20'])))throw new DomainException('El recordatorio cambió. Recargue la página.');
  $policy=array_replace(r20policyDefaults(),r8policy($db));
  [$new,$detail]=r20personalChange($old,$_POST,r20now(),r20personalPlans($db,$u,$admin),$policy['recordatorios20']);
  put118($db,'qa118_r20_rem_'.$actor,['usuario'=>$actor,'items'=>$new]);
  q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$actor,'recordatorio20_'.$_POST['op'],'pme_configuracion','qa118_r20_rem_'.$actor,json_encode($detail,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
  $db->commit();$_SESSION['qa118_r20flash']=['ok'=>true,'text'=>'Recordatorio guardado correctamente.'];
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();$_SESSION['qa118_r20flash']=['ok'=>false,'text'=>$e instanceof DomainException?$e->getMessage():'No se guardó el recordatorio.'];}
 header('Location: '.$url.'#recordatorios20',true,303);exit;
}
function r20duePersonal(array $rows,DateTimeImmutable $now):array{
 $out=[];foreach($rows as $id=>$r)if(empty($r['completado'])&&r20date($r['vencimiento'])<=$now)$out[]=['id'=>$id.':'.$r['vencimiento'],'titulo'=>$r['titulo'],'fecha'=>$r['vencimiento']];
 usort($out,fn($a,$b)=>strcmp($a['fecha'],$b['fecha']));return $out;
}
function r20feed(PDO $db,array $u):never{
 $policy=array_replace(r20policyDefaults(),r8policy($db));$items=($policy['recordatorios20']&&$policy['en_vivo20'])?r20duePersonal(r20reminders($db,(int)$u['id']),r20now()):[];
 header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');echo json_encode(['items'=>$items],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);exit;
}
function r20severity(string $type):string{
 return in_array($type,['Vencido','Presupuesto excedido','Indicador bajo meta','Medición de indicador pendiente'],true)?'r20danger':(in_array($type,['Próximo a vencer','Presupuesto próximo al límite','Monitoreo pendiente','Indicadores por aprobar','Recordatorio pendiente','Cierre de período pendiente','Próximo cierre de período'],true)?'r20warn':'r20normal');
}
function r20items(PDO $db,array $u,bool $admin):array{
 // El mismo cálculo se reutiliza en contador, centro y modal dentro de una solicitud.
 static $cache=[];$cacheKey=(int)$u['id'].':'.($admin?'admin':'user').':'.implode(',',array_keys($u['scope']??[]));
 if(isset($cache[$cacheKey]))return $cache[$cacheKey];
 $items=r17notifications($db,$u,$admin);$cfg=array_replace(r20policyDefaults(),r8policy($db));$today=today118();
 if($cfg['indicadores20']){
  $ex=m77read($db);
  foreach(e94plans($db,$u,$admin) as $p){
   $pid=(int)$p['id'];$uid=(int)$p['unidad_id'];$yr=(int)$p['anio'];
   if(($ex[$yr]['estado']??'')!=='planificacion'||(!$admin&&(!isset($u['scope'][$uid])||!isset($u['r18']['poa:read'][$uid]))))continue;
   // Leer únicamente los indicadores existentes del POA autorizado, sin una consulta por nodo.
   $registered=q($db,"SELECT clave,valor FROM pme_configuracion WHERE clave LIKE ? ESCAPE '='",['qa118=_ind19=_'.$pid.'=_%'])->fetchAll();
   if(!$registered)continue;
   $d=p84rows($db,$pid);$prefix=$yr.' · '.$p['nombre'];$m=(int)substr($today,5,2);$labels=i19nodes(['id'=>$pid,'objetivo_general'=>'Objetivo general'],$d);
   $periodState=read118($db,'inst_tiempo118_'.$pid);
   foreach($registered as $entry){
    $rec=json_decode($entry['valor'],true,512,JSON_THROW_ON_ERROR);$node=$rec['nodo']??null;
    if(!is_string($node)||!isset($labels[$node])||($rec['plan']??null)!==$pid||$entry['clave']!==i19key($pid,$node)||!is_array($rec['items']??null)||!$rec['items'])continue;
    $label=$labels[$node];
    $url=p100url($pid,$m,'indicadores_poa').'&nodo_ind='.rawurlencode($node);
    if(empty($rec['aprobada'])){$items[]=['type'=>'Indicadores por aprobar','detail'=>$prefix.' · '.$label,'url'=>$url];continue;}
    foreach($rec['items'] as $item)for($i=0;$i<4;$i++){
     $end=3*($i+1);if(sprintf('%04d-%02d-%02d',$yr,$end,[31,30,30,31][$i])>$today)continue;
     $score=i19score($item,$i)['nota'];$kind=$score===null?'Medición de indicador pendiente':($score<$cfg['umbral_ind20']?'Indicador bajo meta':null);
     if($score===null&&!empty($periodState['closed'][$end]))continue;
     if($kind)$items[]=['type'=>$kind,'detail'=>$prefix.' · '.$item['nombre'].' · '.['T1','S1','T3','Anual'][$i].($score===null?'':' · '.i19fmt($score,'%')),'url'=>$url];
    }
   }
  }
 }
 if($admin&&$cfg['cierres24'])$items=array_merge($items,r24closingAlerts($db,$today,(int)$cfg['dias']));
 if($cfg['recordatorios20'])foreach(r20duePersonal(r20reminders($db,(int)$u['id']),r20now()) as $r)$items[]=['type'=>'Recordatorio pendiente','detail'=>$r['titulo'].' · '.str_replace('T',' ',$r['fecha']),'url'=>'/auth/index.php?ambiente=produccion&mod=notificaciones#recordatorios20','personal'=>$r['id']];
 $order=['r20danger'=>0,'r20warn'=>1,'r20normal'=>2];usort($items,fn($a,$b)=>($order[r20severity($a['type'])]<=>$order[r20severity($b['type'])]));
 return $cache[$cacheKey]=$items;
}
function r20cards(array $items):string{
 $counts=['r20danger'=>0,'r20warn'=>0,'r20normal'=>0];foreach($items as $i)$counts[r20severity($i['type'])]++;
 $url='/auth/index.php?ambiente=produccion&mod=notificaciones';$out='<div class="r20cardgrid">';
 foreach(['r20danger'=>'Prioritarios','r20warn'=>'Requieren atención','r20normal'=>'Otros pendientes'] as $k=>$name)$out.='<a class="r20stat '.$k.'" href="'.h($url.'&prioridad='.$k).'"><small>'.h($name).'</small><strong>'.$counts[$k].'</strong></a>';
 return $out.'</div>';
}
function r20list(array $items,bool $reminders=false):string{
 $out='<div class="r20list">';foreach($items as $i){
  $out.='<article class="r20item '.r20severity($i['type']).'"><div><strong>'.h($i['type']).'</strong><div>'.h($i['detail']).'</div></div><div class="r20actions"><a class="p101edit" href="'.h($i['url']).'">Consultar</a>';
  if($reminders&&!isset($i['personal'])){parse_str((string)parse_url($i['url'],PHP_URL_QUERY),$q);$plan=filter_var($q['plan']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]])?:0;$out.='<a class="p101edit" href="'.h('/auth/index.php?ambiente=produccion&mod=notificaciones&crear20=1&plan20='.$plan.'&tipo20='.rawurlencode($i['type']).'#recordatorios20').'">Programar seguimiento</a>';}
  $out.='</div></article>';
 }
 return $out.($items?'':'<p>Sin pendientes en esta selección.</p>').'</div>';
}
function r20notice(PDO $db,array $u,bool $admin,array $items):string{
 $key='qa118_r20_notice_'.(int)$u['id'];if(isset($_SESSION[$key]))return '';
 $_SESSION[$key]=true;$p=array_replace(r20policyDefaults(),r8policy($db));if(empty($p['inicio'])||!$items)return '';
 return r20css().'<dialog id="r20notice" class="r20dialog" aria-labelledby="r20title"><h2 id="r20title">Tienes '.count($items).' pendientes de seguimiento</h2><p>Revisa primero los compromisos prioritarios. Cerrar este aviso no elimina las tareas.</p>'.r20cards($items).r20list(array_slice($items,0,8),$p['recordatorios20']).(count($items)>8?'<p>Y '.(count($items)-8).' pendientes más en el centro de notificaciones.</p>':'').'<div class="r20actions"><button type="button" class="p101edit" data-r20-close>Entendido</button><a class="p101primary" href="/auth/index.php?ambiente=produccion&mod=notificaciones">Ver todos los pendientes</a></div></dialog>';
}
function r20reminderUI(PDO $db,array $u,bool $admin,string $csrf):string{
 $cfg=array_replace(r20policyDefaults(),r8policy($db));$rows=r20reminders($db,(int)$u['id']);$plans=r20personalPlans($db,$u,$admin);
 $url='/auth/index.php?ambiente=produccion&mod=notificaciones';$now=r20now();
 $edit=$_GET['editar20']??'';$item=is_string($edit)?($rows[$edit]??[]):[];if(!empty($item['completado']))$item=[];if(!$item)$edit='';
 $out='<section id="recordatorios20" class="panel"><h2>Mis recordatorios</h2><p>Programa tu seguimiento personal. Fechas y horas de Guatemala, visibles únicamente para ti en este centro; las operaciones se auditan.</p>';
 $flash=$_SESSION['qa118_r20flash']??null;unset($_SESSION['qa118_r20flash']);if(is_array($flash))$out.='<p role="'.(!empty($flash['ok'])?'status':'alert').'">'.h($flash['text']).'</p>';
 $hidden=fn(string $op,string $key='',array $r=[])=>'<input type="hidden" name="csrf" value="'.h($csrf).'"><input type="hidden" name="action" value="r20_reminder"><input type="hidden" name="op" value="'.h($op).'"><input type="hidden" name="id20" value="'.h($key).'"><input type="hidden" name="version20" value="'.h($r['version']??'').'">';
 if($cfg['recordatorios20']){
  $create=($_GET['crear20']??'')==='1';$plan=(int)($item['plan']??(filter_var($_GET['plan20']??0,FILTER_VALIDATE_INT)?:0));if(!isset($plans[$plan]))$plan=0;$prefill=$create&&is_string($_GET['tipo20']??null)?substr($_GET['tipo20'],0,100):'';
  $out.='<details '.($item||$create?'open':'').'><summary class="p101primary">'.($item?'Editar recordatorio':'Nuevo recordatorio').'</summary><form method="post" action="'.h($url).'" class="r20grid">'.$hidden($item?'editar':'crear',(string)$edit,$item).'<label class="r20wide">¿Qué necesitas recordar?<input name="titulo20" required maxlength="150" value="'.h($item['titulo']??$prefill).'"></label><label>Fecha y hora<input type="datetime-local" name="fecha20" required value="'.h($item['vencimiento']??$now->modify('+1 hour')->format('Y-m-d\TH:i')).'"></label><label>Repetir<select name="repite20">';
  foreach(['no'=>'Una sola vez','diario'=>'Cada día','semanal'=>'Cada semana'] as $k=>$v)$out.='<option value="'.$k.'"'.(($item['repite']??'no')===$k?' selected':'').'>'.h($v).'</option>';
  $out.='</select></label><label class="r20wide">Vincular POA (opcional)<select name="plan20"><option value="0">Sin vínculo</option>';foreach($plans as $pid=>$label)$out.='<option value="'.$pid.'"'.($pid===$plan?' selected':'').'>'.h($label).'</option>';
  $out.='</select></label><label class="r20wide">Observación (opcional)<textarea name="nota20" maxlength="500" rows="2">'.h($item['nota']??'').'</textarea></label><button class="p100primary">Guardar recordatorio</button></form></details>';
 }else $out.='<p>Nuevos recordatorios deshabilitados por política institucional.</p>';
 uasort($rows,fn($a,$b)=>(($a['completado']??false)<=>($b['completado']??false))?:strcmp($a['vencimiento'],$b['vencimiento']));
 $out.='<div class="r20list">';
 foreach($rows as $key=>$r){$done=!empty($r['completado']);$due=!$done&&r20date($r['vencimiento'])<=$now;$out.='<article class="r20item '.($due?'r20warn':'r20normal').'"><div><strong>'.h($r['titulo']).'</strong><div><small>'.h($done?'Finalizado':($due?'Pendiente':'Programado')).' · '.h(str_replace('T',' ',$r['vencimiento'])).' · '.h(['no'=>'Una vez','diario'=>'Diario','semanal'=>'Semanal'][$r['repite']]).'</small></div>'.($r['nota']!==''?'<p class="r20reminder-note">'.h($r['nota']).'</p>':'').(isset($plans[$r['plan']])?'<a href="'.h(p100url((int)$r['plan'],(int)$now->format('n'),'estructura')).'">'.h($plans[$r['plan']]).'</a>':'').'</div><div class="r20actions">';
 if(!$done){if($cfg['recordatorios20'])$out.='<a class="p101edit" href="'.h($url.'&editar20='.$key.'#recordatorios20').'">Editar</a>';
  $out.='<form method="post" action="'.h($url).'">'.$hidden('completar',(string)$key,$r).'<button class="p100primary">'.($r['repite']==='no'?'Completar':'Completar ocurrencia').'</button></form><form method="post" action="'.h($url).'">'.$hidden('posponer',(string)$key,$r).'<button name="demora20" value="hora">Posponer 1 h</button> <button name="demora20" value="dia">Posponer 1 día</button></form>';
 }
 $out.='<details><summary>Retirar</summary><form method="post" action="'.h($url).'">'.$hidden('retirar',(string)$key,$r).'<button>Confirmar retiro</button></form></details></div></article>';
 }
 return $out.(!$rows?'<p>No tienes recordatorios programados.</p>':'').'</div></section>';
}
function r20notificationUI(PDO $db,array $u,bool $admin,string $csrf):string{
 $items=r20items($db,$u,$admin);$filter=$_GET['prioridad']??'';if(!is_string($filter)||!in_array($filter,['r20danger','r20warn','r20normal'],true))$filter='';
 $subset=$filter?array_values(array_filter($items,fn($i)=>r20severity($i['type'])===$filter)):$items;
 $policy=array_replace(r20policyDefaults(),r8policy($db));return r20css().'<header class="pme-heading"><h1>Centro de notificaciones</h1><p>Compromisos y recordatorios según tus permisos.</p></header>'.r20cards($items).r20reminderUI($db,$u,$admin,$csrf).'<section class="panel"><h2>Avisos de seguimiento</h2><p>'.count($subset).' pendientes'.($filter?' en esta prioridad · <a href="/auth/index.php?ambiente=produccion&mod=notificaciones">Ver todos</a>':'').'</p>'.r20list($subset,$policy['recordatorios20']).'</section>';
}
function r20scripts(string $nonce,array $config):string{
 $json=json_encode($config,JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
 $script=<<<'JS'
(function(){
 const cfg=CONFIG;
 const modal=document.getElementById("r20notice");
 if(modal){if(typeof modal.showModal==="function")modal.showModal();else modal.setAttribute("open","");const b=modal.querySelector("[data-r20-close]");if(b)b.addEventListener("click",()=>{if(typeof modal.close==="function")modal.close();else modal.removeAttribute("open");});}
 document.querySelectorAll(".r20choice").forEach(f=>{const t=f.elements.plantilla20,m=f.elements.metodo_ind;if(t&&m){t.addEventListener("change",()=>f.requestSubmit());m.addEventListener("change",()=>{t.value="";f.requestSubmit();});}});
 document.querySelectorAll("[data-r20-auto]").forEach(s=>s.addEventListener("change",()=>{if(s.form)s.form.requestSubmit();}));
 if(!cfg.enabled)return;
 const toast=document.createElement("aside");toast.className="r20toast";toast.hidden=true;toast.setAttribute("role","status");toast.setAttribute("aria-live","polite");
 const close=document.createElement("button");close.type="button";close.textContent="Cerrar";close.onclick=()=>{toast.hidden=true;};
 const title=document.createElement("strong");const detail=document.createElement("div");
 const link=document.createElement("a");link.href="/auth/index.php?ambiente=produccion&mod=notificaciones#recordatorios20";link.textContent="Ver recordatorios";
 toast.append(close,title,detail,link);document.body.appendChild(toast);
 let seen=new Set(cfg.seen||[]);const key="pme-r20-"+cfg.session;
 try{for(const id of JSON.parse(sessionStorage.getItem(key)||"[]"))seen.add(id);}catch(e){}
 function persist(){try{sessionStorage.setItem(key,JSON.stringify(Array.from(seen).slice(-200)));}catch(e){}}
 persist();let busy=false,ended=false,shown=[];
 async function poll(){
   if(busy||ended||document.visibilityState==="hidden")return;busy=true;
   try{
    const res=await fetch("/auth/index.php?ambiente=produccion&mod=notificaciones&feed20=1",{credentials:"same-origin",cache:"no-store",redirect:"error",headers:{"Accept":"application/json"}});
    if(res.status===401||res.status===403||!(res.headers.get("content-type")||"").includes("application/json")){ended=true;toast.hidden=true;return;}
    if(!res.ok)return;
    const payload=await res.json();if(!Array.isArray(payload.items))return;
    if(shown.length&&!shown.some(id=>payload.items.some(i=>i.id===id))){toast.hidden=true;shown=[];}const fresh=payload.items.filter(i=>typeof i.id==="string"&&typeof i.titulo==="string"&&!seen.has(i.id));if(!fresh.length)return;shown=fresh.map(i=>i.id);
    fresh.forEach(i=>seen.add(i.id));persist();
    title.textContent=fresh.length===1?"Recordatorio de seguimiento":"Tienes "+fresh.length+" recordatorios pendientes";
    detail.textContent=fresh.slice(0,3).map(i=>i.titulo).join(" · ")+(fresh.length>3?" y más":"");toast.hidden=false;
   }catch(e){}finally{busy=false;}
 }
 setTimeout(poll,4000);setInterval(poll,Math.max(1,Math.min(10,cfg.interval))*60000);
 document.addEventListener("visibilitychange",()=>{if(document.visibilityState==="visible")poll();});
})();
JS;
 return '<script nonce="'.h($nonce).'">'.str_replace('CONFIG',$json,$script).'</script>';
}

// R24: cierre coordinado, sobre el mismo registro de cierres usado por todas las escrituras.
function r24global(PDO $db,int $year,bool $lock=false):array{return read118($db,'qa118_r24_periodos_'.$year,$lock);}
function r24creationGuard(PDO $db,int $year):void{
 if(r24global($db,$year,true))throw new DomainException('Existen meses cerrados institucionalmente. Consulte el centro de cierre antes de crear otro POA o consolidación de este ejercicio.');
}
function r24ended(int $year,int $month,string $today):bool{return sprintf('%04d-%02d',$year,$month)<substr($today,0,7);}
function r24selection(array $rows,array $input):array{
 $scope=$input['alcance24']??null;
 if($scope==='todos')return array_keys($rows);
 if($scope!=='seleccion'||!is_array($input['unidades24']??null)||!$input['unidades24'])throw new DomainException('Seleccione al menos una unidad.');
 $ids=[];foreach($input['unidades24'] as $raw){$id=p84int($raw);if(!isset($rows[$id])||!$rows[$id]['plan']||isset($ids[$id]))throw new DomainException('Selección inválida o unidad sin POA.');$ids[$id]=true;}return array_keys($ids);
}
// R24.1: evita comparar directamente la intercalación de una columna de auditoría
// con una conversión de otro tipo. Se compara por identificadores canónicos en PHP.
function r24pendingEvidence(PDO $db,int $pid,int $month):int{
 $ids=q($db,'SELECT e.id FROM pme_evidencias e JOIN pme_resultados r ON r.id=e.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? AND e.mes=?',[$pid,$month])->fetchAll(PDO::FETCH_COLUMN);
 if(!$ids)return 0;
 $pending=array_fill_keys(array_map('strval',$ids),true);
 foreach(array_chunk(array_keys($pending),200) as $chunk){
  $sql="SELECT DISTINCT entidad_id FROM pme_auditoria WHERE entidad='pme_evidencias' AND accion='e94_evidence_review' AND entidad_id IN (".implode(',',array_fill(0,count($chunk),'?')).")";
  foreach(q($db,$sql,array_map('strval',$chunk))->fetchAll(PDO::FETCH_COLUMN) as $id)unset($pending[(string)$id]);
 }
 return count($pending);
}
function r24renderSafe(PDO $db,string $csrf):string{
 $level=ob_get_level();
 try{return r24ui($db,$csrf);}
 catch(Throwable $e){
  while(ob_get_level()>$level)ob_end_clean();
  $code=$e instanceof PDOException?((string)($e->errorInfo[0]??$e->getCode()).'/'.(string)($e->errorInfo[1]??'')):get_class($e);
  error_log('PME R24.1 periodos: '.$code.' '.basename($e->getFile()).':'.$e->getLine());
  return '<section class="panel"><h2>Cierre de períodos</h2><p role="alert">No se pudo consultar el estado de los períodos. No se ha cambiado ningún cierre.</p><p>Ejecute el diagnóstico de períodos del paquete R24.1 y contacte a administración. Los demás módulos continúan disponibles.</p><a href="/auth/index.php?ambiente=produccion&amp;mod=mantenimiento">Volver a mantenimiento</a></section>';
 }
}
function r24rows(PDO $db,int $year,int $month,bool $lock=false):array{
 $nodes=c86nodes($db,$year,null,false);$rows=[];
 foreach($nodes as $uid=>&$n){
  if(!in_array($n['mode'],['propio','consolidado'],true))continue;
  $pid=$n['plan'];$state=[];$note=null;$warn=[];$p=null;
  if($pid){
   if($lock)q($db,'SELECT id FROM pme_planes WHERE id=? FOR UPDATE',[$pid])->fetchColumn();
   $state=read118($db,'inst_tiempo118_'.$pid,$lock);
   $p=q($db,'SELECT revision FROM pme_planes WHERE id=?',[$pid])->fetchColumn();
   if($n['mode']==='propio'){
    $d=p84rows($db,$pid);$note=pme53tree($d,$month)['nota'];$n['series'][$month]=$note;
    $b=b9totals($d,b9read($db,$pid),$month,$month)['general'][0];
    if($b['n']>$b['reportadas'])$warn[]='Gasto mensual sin registro en '.($b['n']-$b['reportadas']).' actividades (0 debe registrarse si corresponde)';
    if($b['n']>$b['programadas'])$warn[]='Presupuesto previsto incompleto';
    if($month%3===0){
     $cut=intdiv($month,3)-1;$ind=r22indStats(r22registered($db,$pid,$d),$cut,85);
     if($ind['total']>$ind['measured'])$warn[]='Indicadores propios pendientes de aprobación o medición: '.($ind['total']-$ind['measured']);
     foreach($d['resultados'] as $r){$meta=p117record($db,$pid,$year,(int)$r['id']);if($meta&&(empty($meta['aprobada'])||!isset($meta['real'][$cut])))$warn[]='Meta histórica pendiente: '.$r['nombre'];}
    }
    $pending=r24pendingEvidence($db,$pid,$month);
    if($pending)$warn[]=$pending.' evidencias sin revisión';
   }
   if($month%3===0){
    $cutName=['q1','semester','q3','annual'][intdiv($month,3)-1];
    if(!q($db,'SELECT 1 FROM pme_revisiones WHERE plan_id=? AND corte=? LIMIT 1',[$pid,$cutName])->fetchColumn())$warn[]='Sin evaluación superior registrada (si corresponde)';
   }
  }
  $rows[$uid]=['unit'=>$n['unit']['nombre'],'mode'=>$n['mode'],'plan'=>$pid,'state'=>$state,'closed'=>!empty($state['closed'][$month]),'note'=>$note,'warn'=>$warn,'revision'=>$p];
 }unset($n);
 foreach($rows as $uid=>&$r)if($r['mode']==='consolidado'&&$r['plan'])$r['note']=c86score($nodes,(int)$uid,$month);unset($r);
 return [$rows,$nodes];
}
function r24validateTransition(array $rows,array $nodes,array $selected,bool $close,bool $all,bool $accept):array{
 $chosen=array_fill_keys($selected,true);$targets=[];
 foreach($selected as $uid){
  $r=$rows[$uid]??null;if(!$r)throw new DomainException('Unidad no disponible.');
  if(!$r['plan']){if($close&&$r['mode']==='propio')throw new DomainException('Falta POA: '.$r['unit']);continue;}
  if($close===$r['closed'])continue;
  if($close&&$r['note']===null)throw new DomainException('Calificación incompleta: '.$r['unit']);
  if($close&&$r['warn']&&!$accept)throw new DomainException('Revise y confirme las advertencias de '.$r['unit'].'.');
  if($close&&$r['mode']==='consolidado'){
   $branch=r11branchIds($nodes,(int)$uid);if(!$branch)throw new DomainException('Consolidación incompleta: '.$r['unit']);
   foreach($branch as $cid=>$_)if($cid!==$uid&&empty($rows[$cid]['closed'])&&!isset($chosen[$cid]))throw new DomainException('Cierre primero o seleccione también '.$rows[$cid]['unit'].'.');
  }
  if(!$close){
   foreach($rows as $parent=>$pr)if($pr['mode']==='consolidado'&&$pr['closed']&&!isset($chosen[$parent])&&isset(r11branchIds($nodes,(int)$parent)[$uid]))throw new DomainException('Reabra también la consolidación superior: '.$pr['unit'].'.');
  }
  $targets[$uid]=$r;
 }
 if(!$targets&&!$all)throw new DomainException('No hay períodos que cambiar con la selección actual.');
 return $targets;
}
function r24legacyReopenGuard(PDO $db,array $p,int $month):void{
 if(isset(r24global($db,(int)$p['anio'],true)[$month]))throw new DomainException('Este mes tiene cierre institucional. Reabra desde Mantenimiento > Cierre de períodos.');
 $nodes=c86nodes($db,(int)$p['anio'],null,false);$uid=(int)$p['unidad_id'];
 foreach($nodes as $id=>$n)if($n['mode']==='consolidado'&&$n['plan']&&isset(r11branchIds($nodes,(int)$id)[$uid])&&!empty(read118($db,'inst_tiempo118_'.$n['plan'],true)['closed'][$month]))throw new DomainException('Reabra también la consolidación superior desde Cierre de períodos.');
}
// Se ejecuta dentro de m74post: mismo bloqueo de rol y transacción que las demás escrituras.
function r24save(PDO $db,int $actor,array $input):array{
 if(!$db->inTransaction())throw new LogicException('Se requiere transacción.');
 $year=p84int($input['anio24']??null,2026,2100);$month=p84int($input['mes24']??null,1,12);
 $op=$input['decision24']??null;if(!in_array($op,['cerrar','reabrir'],true)||($input['confirmar24']??'')!=='1')throw new DomainException('Confirme el cambio de período.');
 $reason=r11correction($input['motivo24']??null);$close=$op==='cerrar';$all=($input['alcance24']??'')==='todos';
 if((m77read($db,true)[$year]['estado']??'')!=='planificacion')throw new DomainException('Ejercicio no habilitado para cambios.');
 if($close&&!r24ended($year,$month,today118()))throw new DomainException('Solo puede cerrar meses finalizados.');
 $global=r24global($db,$year,true);
 [$rows,$nodes]=r24rows($db,$year,$month,true);if(!$rows)throw new DomainException('No existen unidades activas.');
 $selected=r24selection($rows,$input);$targets=r24validateTransition($rows,$nodes,$selected,$close,$all,($input['advertencias24']??'')==='1');
 if($all&&$close&&!array_filter($rows,fn($r)=>$r['mode']==='propio'&&$r['plan']))throw new DomainException('No hay POA propios que cerrar.');
 if(!$targets&&(($close&&isset($global[$month]))||(!$close&&!isset($global[$month]))))throw new DomainException('No hay cambios pendientes.');
 $batch=bin2hex(random_bytes(12));$ids=[];
 foreach($targets as $r){
  $pid=(int)$r['plan'];$state=$r['state'];$previous=$state['closed'][$month]??null;
  $detail=['revision'=>(int)$r['revision'],'mes'=>$month,'motivo'=>$reason,'fecha'=>date(DATE_ATOM),'autor'=>$actor,'nota'=>$r['note'],'cerrado'=>$close,'lote'=>$batch,'advertencias'=>$r['warn'],'anterior'=>$previous];
  if($close)$state['closed'][$month]=$detail;else unset($state['closed'][$month]);
  put118($db,'inst_tiempo118_'.$pid,$state);q($db,'UPDATE pme_planes SET revision=revision+1 WHERE id=?',[$pid]);
  q($db,'INSERT INTO pme_auditoria(usuario_id,accion,entidad,entidad_id,detalle) VALUES (?,?,?,?,?)',[$actor,'poa84_'.$op,'pme_planes',(string)$pid,json_encode($detail,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);$ids[]=$pid;
 }
 if($all&&$close)$global[$month]=['lote'=>$batch,'autor'=>$actor,'fecha'=>date(DATE_ATOM),'motivo'=>$reason];elseif(!$close)unset($global[$month]);
 put118($db,'qa118_r24_periodos_'.$year,$global);
 return ['qa118_r24_periodos_'.$year,['lote'=>$batch,'anio'=>$year,'mes'=>$month,'accion'=>$op,'alcance'=>$all?'institucional':'seleccion','planes'=>$ids,'motivo'=>$reason,'institucional'=>isset($global[$month])]];
}
function r24ui(PDO $db,string $csrf):string{
 $years=m77read($db);$year=filter_var($_GET['anio24']??null,FILTER_VALIDATE_INT);if(!$year||!isset($years[$year]))$year=$years?max(array_keys($years)):0;
 $month=filter_var($_GET['mes24']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]])?:1;
 $months=r5months();$global=$year?r24global($db,$year):[];[$rows,$nodes]=$year?r24rows($db,$year,$month):[[],[]];$editable=($years[$year]['estado']??'')==='planificacion';$closed=count(array_filter($rows,fn($r)=>$r['closed']));$total=count(array_filter($rows,fn($r)=>$r['plan']));
 ob_start();?><section class="panel"><style>.r24months{display:grid;grid-template-columns:repeat(auto-fit,minmax(88px,1fr));gap:8px;margin:18px 0}.r24months a{padding:12px 8px;border:1px solid #3a4f65;border-radius:10px;text-decoration:none;background:#17283b;text-align:center;display:grid;gap:4px}.r24months a[aria-current]{border-color:#6edcc3;background:#21443f}.r24months a small{font-size:11px}.r24totals{display:flex;flex-wrap:wrap;gap:12px;margin:12px 0}.r24totals>div{padding:12px 18px;border:1px solid #40556a;border-radius:12px;flex:1;min-width:120px}.r24totals b{font-size:26px;display:block}.r24form{display:grid;gap:12px}.r24form input[type=checkbox],.r24form input[type=radio]{width:auto}.r24warn{color:#f3c27a}.r24closed{color:#8ce4cb}.r24table td{vertical-align:top}.r24decision{display:flex;gap:12px;flex-wrap:wrap}.r24decision label{display:flex;align-items:center;gap:7px}.r24form textarea{box-sizing:border-box;width:100%;min-height:70px}</style><h2>Cierre de períodos</h2><p>Controle el cierre de cada mes por POA o para todas las unidades. Cerrar no elimina datos; los registros del mes pasan a consulta.</p><form method="get" action="/auth/index.php" class="m74form"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="mantenimiento"><input type="hidden" name="tab" value="periodos"><input type="hidden" name="mes24" value="<?=$month?>"><label>Ejercicio<select name="anio24"><?php foreach($years as $y=>$v):?><option value="<?=$y?>" <?=$y===$year?'selected':''?>><?=$y?> · <?=h(m77states()[$v['estado']]??$v['estado'])?></option><?php endforeach;?></select></label><button>Consultar</button></form>
 <?php if($year):?><nav class="r24months" aria-label="Meses"><?php foreach($months as $i=>$m):$num=$i+1;?><a href="<?=h(m93url('periodos').'&anio24='.$year.'&mes24='.$num)?>" <?=$num===$month?'aria-current="page"':''?>><strong><?=h(substr($m,0,3))?></strong><small><?=isset($global[$num])?'🔒 Institucional':(r24ended($year,$num,today118())?'Consultar':'En curso / futuro')?></small></a><?php endforeach;?></nav><h3><?=h($months[$month-1])?> <?=h($year)?> · <?=isset($global[$month])?'Cierre institucional':'Cierre por unidad'?></h3><div class="r24totals"><div><small>POA registrados</small><b><?=$total?></b></div><div><small>Cerrados</small><b><?=$closed?></b></div><div><small>Abiertos</small><b><?=$total-$closed?></b></div></div>
 <form class="r24form" method="post" action="<?=h(m93url('periodos'))?>"><?=m75fields($csrf,'r24_periodo')?><input type="hidden" name="anio24" value="<?=$year?>"><input type="hidden" name="mes24" value="<?=$month?>">
 <div class="d31scroll"><table class="r24table"><thead><tr><th>Seleccionar</th><th>Unidad / tipo</th><th>Nota</th><th>Estado</th><th>Revisión previa</th></tr></thead><tbody><?php foreach($rows as $uid=>$r):?><tr><td><?php if($r['plan']&&$editable):?><input type="checkbox" name="unidades24[]" value="<?=$uid?>" aria-label="<?=h($r['unit'])?>"><?php endif;?></td><td><strong><?=h($r['unit'])?></strong><p><?=h($r['mode'])?></p><?php if($r['plan']&&$r['mode']==='propio'):?><a href="<?=h(p100url($r['plan'],$month,'monitoreo'))?>">Consultar POA</a><?php endif;?></td><td><?=h(r22note($r['note']))?></td><td><?=$r['closed']?'<span class="r24closed">🔒 Cerrado</span>':($r['plan']?'Abierto':'Sin POA')?></td><td><?php if($r['plan']&&$r['note']===null):?><div class="r24warn">Calificación incompleta</div><?php endif;?><?php foreach($r['warn'] as $w):?><div class="r24warn"><?=h($w)?></div><?php endforeach;if($r['plan']&&$r['note']!==null&&!$r['warn']):?>Sin pendientes detectados<?php endif;?></td></tr><?php endforeach;?></tbody></table></div>
 <?php if($editable&&$rows):?><div class="r24decision"><label><input type="radio" name="alcance24" value="seleccion" checked> Unidades seleccionadas</label><label><input type="radio" name="alcance24" value="todos"> Todas las unidades del mes</label></div><div class="r24decision"><?php if(r24ended($year,$month,today118())):?><label><input type="radio" name="decision24" value="cerrar" required> Cerrar mes</label><?php endif;?><label><input type="radio" name="decision24" value="reabrir" required> Reabrir mes</label></div><label>Motivo de cierre o reapertura<textarea name="motivo24" minlength="10" maxlength="500" required></textarea></label><label><input type="checkbox" name="advertencias24" value="1"> He revisado las advertencias mostradas y autorizo cerrar con ellas, cuando corresponda.</label><label><input type="checkbox" name="confirmar24" value="1" required> Confirmo el cambio de período.</label><p>Inválido si falta una nota, un POA propio activo o una dependencia de consolidación necesaria para cerrar el conjunto. Las reaperturas de una unidad con superior cerrado deben incluir su consolidación superior.</p><button class="p100primary">Aplicar cambio de período</button><?php else:?><p>Ejercicio en consulta o sin unidades.</p><?php endif;?></form><?php endif;?></section><?php return ob_get_clean();
}

function r24closingAlerts(PDO $db,string $today,int $days):array{
 $date=new DateTimeImmutable($today);$year=(int)$date->format('Y');$month=(int)$date->format('n');$prev=$date->modify('first day of previous month');$periods=[[(int)$prev->format('Y'),(int)$prev->format('n'),'Cierre de período pendiente']];
 if((int)$date->format('t')-(int)$date->format('j')<=min(15,$days))$periods[]=[$year,$month,'Próximo cierre de período'];
 $years=m77read($db);$out=[];foreach($periods as [$y,$m,$type]){
  if(($years[$y]['estado']??'')!=='planificacion'||isset(r24global($db,$y)[$m]))continue;
  $nodes=c86nodes($db,$y,null,false);$pending=0;foreach($nodes as $n)if($n['mode']==='propio'&&(!$n['plan']||empty(read118($db,'inst_tiempo118_'.$n['plan'])['closed'][$m])))$pending++;
  if($pending)$out[]=['type'=>$type,'detail'=>r5months()[$m-1].' '.$y.' · '.$pending.' unidades propias sin cierre','url'=>m93url('periodos').'&anio24='.$y.'&mes24='.$m];
 }return $out;
}
