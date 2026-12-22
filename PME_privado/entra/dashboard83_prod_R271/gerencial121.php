<?php
declare(strict_types=1);
// R11: lectura gerencial. Los importes no se ponderan ni se duplican.
require_once __DIR__.'/consejo123.php';
function r11scope(array $nodes,array $scope):array{
 return array_filter($nodes,static fn($n,$id)=>isset($scope[$id])&&str_starts_with((string)($n['unit']['codigo']??''),'INST_'),ARRAY_FILTER_USE_BOTH);
}
function r11leafIds(array $nodes,int $id,array $path=[]):?array{
 if(isset($path[$id])||!isset($nodes[$id]))return null;
 $path[$id]=true;$n=$nodes[$id];if(empty($n['plan']))return null;
 if($n['mode']==='propio')return [$id=>true];
 if($n['mode']!=='consolidado'||empty($n['children']))return null;
 $children=array_map('intval',$n['children']);$links=array_map('intval',array_keys($n['links']));sort($children);sort($links);
 if($children!==$links||count(array_unique($children))!==count($children))return null;
 $out=[];foreach($children as $child){$part=r11leafIds($nodes,$child,$path);if($part===null||array_intersect_key($out,$part))return null;$out+=$part;}return $out;
}
function r11branchIds(array $nodes,int $id):array{
 if(r11leafIds($nodes,$id)===null)return [];
 $out=[$id=>true];if($nodes[$id]['mode']==='consolidado')foreach($nodes[$id]['children'] as $child)$out+=r11branchIds($nodes,(int)$child);return $out;
}
function r11sum(array $leaves,array $ids):?array{
 $v=['budget'=>b9zero(),'counts'=>array_fill_keys(['Sin programar','En plazo / pendientes','Próximos a vencer','Vencidos','Finalizados a tiempo','Finalizados tarde'],0),'plans'=>0,'closed'=>0,'indicators'=>r11indicatorZero()];
 foreach($ids as $id=>$_){if(!isset($leaves[$id]))return null;$r=$leaves[$id];$v['budget']=b9merge($v['budget'],$r['budget']);foreach($v['counts'] as $k=>$n)$v['counts'][$k]+=$r['counts'][$k];$v['plans']++;$v['closed']+=(int)($r['closed']??0);foreach($v['indicators'] as $key=>$_c){foreach(['linked','measured'] as $metric)$v['indicators'][$key][$metric]+=(int)($r['indicators'][$key][$metric]??0);}}return $v;
}
function r11correction($reason):string{if(!is_string($reason)||strlen(trim($reason))<10||strlen($reason)>500)throw new DomainException('Ingrese el motivo de corrección (10 a 500 caracteres).');return trim($reason);}
function r11indicatorZero():array{return array_fill_keys(['estrategico','impacto','efectividad'],['linked'=>0,'measured'=>0]);}
function r11indicatorData(PDO $db,int $plan,int $first,int $last):array{
 $out=r11indicatorZero();
 foreach(q($db,"SELECT i.categoria,COUNT(DISTINCT v.id) linked,COUNT(DISTINCT CASE WHEN m.id IS NOT NULL AND (m.valor_numerico IS NOT NULL OR m.valor_cualitativo IS NOT NULL) THEN v.id END) measured FROM pme_indicadores_vinculos v JOIN pme_indicadores i ON i.id=v.indicador_id LEFT JOIN pme_actividades a ON a.id=v.actividad_id LEFT JOIN pme_resultados r ON r.id=COALESCE(v.resultado_id,a.resultado_id) JOIN pme_objetivos o ON o.id=COALESCE(v.objetivo_id,r.objetivo_id) LEFT JOIN pme_mediciones m ON m.vinculo_id=v.id AND ((m.periodo='mensual' AND m.mes BETWEEN ? AND ?) OR (CASE m.periodo WHEN 'q1' THEN 3 WHEN 'semester' THEN 6 WHEN 'q3' THEN 9 WHEN 'annual' THEN 12 END BETWEEN ? AND ?)) WHERE o.plan_id=? AND i.categoria IN ('estrategico','impacto','efectividad') GROUP BY i.categoria",[$first,$last,$first,$last,$plan])->fetchAll() as $r){$out[$r['categoria']]=['linked'=>(int)$r['linked'],'measured'=>(int)$r['measured']];}return $out;
}
function r11indicatorText(array $v,string $category):string{$s=$v['indicators'][$category];return $s['measured'].' / '.$s['linked'];}
function r11coverage(array $s):string{return $s['programadas'].' / '.$s['n'].' previstas · '.$s['reportadas'].' / '.$s['n'].' con gasto registrado';}
function r11values(?array $v):array{
 if($v===null)return array_fill(0,9,'Sin consolidación completa');$s=$v['budget'];$c=$v['counts'];$finished=$c['Finalizados a tiempo']+$c['Finalizados tarde'];
 return [b9plannedText($s),b9realText($s),b9balance($s),b9ratio($s),r11coverage($s),(string)$c['Próximos a vencer'],(string)$c['Vencidos'],(string)$finished,$finished?number_format(100*$c['Finalizados a tiempo']/$finished,2).'%':'Sin finalizaciones'];
}
function r11render(PDO $db,array $u,bool $admin):string{
 // El controlador autentica; la consulta vuelve a restringir las unidades visibles.
 if($db->query('SELECT DATABASE()')->fetchColumn()!==PME_DB_NAME)throw new RuntimeException('Base no autorizada');
 if($admin)p113guard($db,$u);
 $years=m77read($db);$year=filter_var($_GET['anio']??0,FILTER_VALIDATE_INT);if(!isset($years[$year]))$year=$years?(int)array_key_last($years):0;
 if(($_GET['consejo']??'')==='1')return r13render($db,$u,$admin,(int)$year);
 $month=filter_var($_GET['mes']??date('n'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]])?:1;
 $all=$year?c86nodes($db,(int)$year,$admin?null:($u['scope']??[])):[];
 $nodes=r11scope($all,$admin?array_fill_keys(array_keys($all),true):($u['scope']??[]));$today=today118();$leaves=[];
 foreach($nodes as $uid=>$n){if($n['mode']!=='propio'||!$n['plan'])continue;$id=(int)$n['plan'];$d=p84rows($db,$id);$state=read118($db,'inst_tiempo118_'.$id);$leaves[$uid]=['budget'=>b9totals($d,b9read($db,$id),1,$month)['general'][0],'counts'=>r7counts($d,$state,$today),'closed'=>!empty($state['closed'][$month]),'indicators'=>r11indicatorData($db,$id,$month,$month)];}
 $total=r11sum($leaves,array_fill_keys(array_keys($leaves),true));
 $head=['Unidad (no sumar filas de consolidados)','Modalidad','Nota mensual','Revisiones superiores T1 / S1 / T3 / A','POA propios incluidos','Previsto anual','Ejecutado ene–mes','Saldo sobre registros','% ejecución','Cobertura presupuestaria','Próximos a vencer','Vencidos','Finalizados','% oportunos entre finalizados','POA con mes cerrado','Estratégicos medidos / vinculados','Impacto medidos / vinculados','Efectividad medidos / vinculados'];$rows=[];
 foreach($nodes as $uid=>$n){if(!$n['plan'])continue;$ids=r11leafIds($nodes,(int)$uid);$v=$ids===null?null:r11sum($leaves,$ids);$note=$ids===null?null:c86score($nodes,(int)$uid,$month);$reviews=['q1'=>0,'semester'=>0,'q3'=>0,'annual'=>0];foreach(q($db,'SELECT corte,COUNT(*) total FROM pme_revisiones WHERE plan_id=? GROUP BY corte',[(int)$n['plan']])->fetchAll() as $r){if(isset($reviews[$r['corte']]))$reviews[$r['corte']]=(int)$r['total'];}
 $rows[]=array_merge([$n['unit']['nombre'],$n['mode'],p114fmt($note),implode(' / ',$reviews),$v===null?'—':(string)$v['plans']],r11values($v),$v===null?array_fill(0,4,'—'):[$v['closed'].' / '.$v['plans'],r11indicatorText($v,'estrategico'),r11indicatorText($v,'impacto'),r11indicatorText($v,'efectividad')]);}
 if(($_GET['exportar']??'')==='csv')p116csv(array_merge([$head],$rows),(int)$year,'consolidacion');
 $views=['operativo'=>['Cumplimiento y revisión',[0,1,2,3,4,14]],'financiero'=>['Presupuesto',[0,1,5,6,7,8,9]],'plazos'=>['Puntualidad',[0,1,10,11,12,13]],'indicadores'=>['Indicadores',[0,1,15,16,17]]];$view=is_string($_GET['dimension']??null)?$_GET['dimension']:'operativo';if(!isset($views[$view]))$view='operativo';$visible=$views[$view][1];
 ob_start();?><header class="pme-heading"><div class="pme-eyebrow">Gestión gerencial · Producción</div><h1>Consolidación integral</h1><p>Seguimiento de unidades autorizadas por ejercicio y mes.</p></header><section class="panel"><form method="get" action="/auth/index.php" class="p114filters"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="consolidacion"><input type="hidden" name="dimension" value="<?=h($view)?>"><label>Ejercicio<select name="anio"><?php foreach($years as $y=>$r):?><option value="<?=h($y)?>" <?=$y==$year?'selected':''?>><?=h($y)?></option><?php endforeach;?></select></label><label>Mes de corte<select name="mes"><?php foreach(r5months() as $i=>$m):?><option value="<?=$i+1?>" <?=$i+1===$month?'selected':''?>><?=h($m)?></option><?php endforeach;?></select></label><button>Consultar</button></form><div class="r7cards"><?php foreach(['POA propios incluidos'=>(string)$total['plans'],'Previsto anual'=>b9plannedText($total['budget']),'Ejecutado acumulado'=>b9realText($total['budget']),'Ejecución presupuestaria'=>b9ratio($total['budget']),'Vencidos hoy'=>(string)$total['counts']['Vencidos'],'Finalizados tarde'=>(string)$total['counts']['Finalizados tarde'],'POA con mes cerrado'=>$total['closed'].' / '.$total['plans']] as $k=>$v):?><div><small><?=h($k)?></small><strong><?=h($v)?></strong></div><?php endforeach;?></div><?=r5css()?><p>Los totales cuentan cada POA propio una sola vez. La puntualidad refleja el estado actual al <?=h(r5date($today))?>, no un cierre histórico del mes seleccionado. El presupuesto anual se compara con gastos registrados de enero al mes elegido; no equivale a una liquidación financiera.</p><p>La cobertura de indicadores cuenta vínculos medidos en el mes o corte que termina en ese mes; no es una medición de impacto. Las notas de consolidación utilizan las ponderaciones existentes. Las revisiones superiores se cuentan por corte y no se suman a la nota operativa. Las ramas incompletas o fuera del alcance no se presentan como consolidados completos.</p><nav class="m74tabs p114tabs" aria-label="Dimensiones de gestión"><?php foreach($views as $k=>$item):?><a class="<?=$k===$view?'p114active':''?>" href="<?=h(p114url(['mod'=>'consolidacion','anio'=>$year,'mes'=>$month,'dimension'=>$k]))?>"><?=h($item[0])?></a><?php endforeach;?></nav><?php if($admin||!empty($u['r18']['informes:poa'])):?><a class="p116export" href="<?=h(p114url(['mod'=>'consolidacion','anio'=>$year,'consejo'=>'1']))?>">Generar POA PDF</a><?php endif;?> <a class="p116export" href="<?=h(p114url(['mod'=>'consolidacion','anio'=>$year,'mes'=>$month,'exportar'=>'csv']))?>">Descargar CSV</a><div class="d31scroll"><table><thead><tr><?php foreach($visible as $i):?><th><?=h($head[$i])?></th><?php endforeach;?></tr></thead><tbody><?php foreach($rows as $r):?><tr><?php foreach($visible as $i):?><td><?=h($r[$i])?></td><?php endforeach;?></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="<?=count($visible)?>">No hay POA autorizados en este ejercicio.</td></tr><?php endif;?></tbody></table></div></section><?php return ob_get_clean();
}
// Evaluación superior separada: solo unidades propias o consolidadas, nunca mixtas.
function r11reviewPlan(PDO $db,int $plan,bool $lock=false):array{
 $r=q($db,"SELECT p.*,u.nombre unidad,u.activo,u.modalidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE p.id=? AND u.modalidad IN ('propio','consolidado') AND u.activo=1 AND LEFT(u.codigo,5)='INST_'".($lock?' FOR UPDATE':''),[$plan])->fetch();
 if(!$r)throw new DomainException('POA no disponible para evaluación.');return $r;
}
function r11reviewCuts(array $state,int $year,string $today,array $already=[]):array{
 $out=[];foreach(['q1'=>3,'semester'=>6,'q3'=>9,'annual'=>12] as $cut=>$month){if(sprintf('%04d-%02d',$year,$month)<=substr($today,0,7)&&empty($state['closed'][$month])&&!isset($already[$cut]))$out[$cut]=$month;}return $out;
}
function r11reviewComplete(PDO $db,array $p,array $u,bool $admin):bool{
 if($p['modalidad']==='propio')return true;
 $all=c86nodes($db,(int)$p['anio'],$admin?null:($u['scope']??[]),false);$nodes=r11scope($all,$admin?array_fill_keys(array_keys($all),true):($u['scope']??[]));$uid=(int)$p['unidad_id'];return isset($nodes[$uid])&&$nodes[$uid]['plan']===(int)$p['id']&&r11leafIds($nodes,$uid)!==null;
}
function r11pdfPlans(PDO $db,array $u,bool $admin):array{
 $plans=[];foreach(m77read($db) as $year=>$config){$all=c86nodes($db,(int)$year,$admin?null:($u['scope']??[]),false);$nodes=r11scope($all,$admin?array_fill_keys(array_keys($all),true):($u['scope']??[]));foreach($nodes as $uid=>$n){if($n['mode']!=='consolidado'||!$n['plan']||r11leafIds($nodes,(int)$uid)===null)continue;$plans[(int)$n['plan']]=['id'=>(int)$n['plan'],'unidad_id'=>(int)$uid,'anio'=>(int)$year,'nombre'=>$n['unit']['nombre'].' (consolidado)','consolidado'=>true];}}return $plans;
}
function r11pdfData(PDO $db,array $selection,array $u,bool $admin,array $t,string $period):array{
 $year=(int)$selection['anio'];$uid=(int)$selection['unidad_id'];$all=c86nodes($db,$year,$admin?null:($u['scope']??[]));$nodes=r11scope($all,$admin?array_fill_keys(array_keys($all),true):($u['scope']??[]));$ids=r11leafIds($nodes,$uid);if($ids===null||$nodes[$uid]['plan']!==(int)$selection['id'])throw new DomainException('Consolidación incompleta o no autorizada.');
 $cuts=['q1'=>3,'semester'=>6,'q3'=>9,'annual'=>12];$last=$cuts[$period]??(int)$period;if($last<1||$last>12)throw new DomainException('Período inválido.');
 $first=isset($cuts[$period])?1:$last;$today=today118();$leaves=[];$rows=['consolidacion_operativa'=>[],'consolidacion_financiera'=>[],'consolidacion_plazos'=>[],'consolidacion_indicadores'=>[],'firma'=>[]];
 foreach($ids as $id=>$_){$pid=(int)$nodes[$id]['plan'];$d=p84rows($db,$pid);$b=b9read($db,$pid);$s=b9totals($d,$b,1,$last)['general'][0];$p=b9totals($d,$b,$first,$last)['general'][0];$leaves[$id]=['budget'=>$s,'period'=>$p,'counts'=>r7counts($d,read118($db,'inst_tiempo118_'.$pid),$today),'indicators'=>r11indicatorData($db,$pid,$first,$last)];}
 foreach(r11branchIds($nodes,$uid) as $id=>$_){$part=r11leafIds($nodes,(int)$id);$v=r11sum($leaves,$part);$s=$v['budget'];$p=b9zero();foreach($part as $leaf=>$_p)$p=b9merge($p,$leaves[$leaf]['period']);$c=$v['counts'];$name=$nodes[$id]['unit']['nombre'];$series=[];for($m=$first;$m<=$last;$m++)$series[]=c86score($nodes,(int)$id,$m);$reviewCount=(int)q($db,"SELECT COUNT(*) FROM pme_revisiones WHERE plan_id=? AND corte IN ('q1','semester','q3','annual') AND CASE corte WHEN 'q1' THEN 3 WHEN 'semester' THEN 6 WHEN 'q3' THEN 9 WHEN 'annual' THEN 12 END BETWEEN ? AND ?",[(int)$nodes[$id]['plan'],$first,$last])->fetchColumn();$rows['consolidacion_operativa'][]=[$name,p114fmt(pme22avg($series)),(string)$reviewCount,(string)$v['plans']];$rows['consolidacion_financiera'][]=[$name,b9plannedText($s),b9realText($p),b9realText($s),b9balance($s),b9ratio($s),r11coverage($s)];$rows['consolidacion_plazos'][]=[$name,(string)$c['Sin programar'],(string)$c['Próximos a vencer'],(string)$c['Vencidos'],(string)$c['Finalizados a tiempo'],(string)$c['Finalizados tarde']];$rows['consolidacion_indicadores'][]=[$name,r11indicatorText($v,'estrategico'),r11indicatorText($v,'impacto'),r11indicatorText($v,'efectividad')];}
 $sections=[];foreach($rows as $key=>$data){if(!isset($t['cols'][$key]))continue;[$title,$heads]=columns118()[$key];$ix=$t['cols'][$key];$sections[$key]=['title'=>$title,'head'=>array_map(fn($i)=>$heads[$i],$ix),'rows'=>array_map(fn($r)=>array_map(fn($i)=>$r[$i],$ix),$data)];}
 if(!array_intersect_key($sections,array_flip(['consolidacion_operativa','consolidacion_financiera','consolidacion_plazos','consolidacion_indicadores'])))throw new DomainException('La plantilla no habilita secciones de consolidación.');return $sections;
}
