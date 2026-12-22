<?php
// Núcleo compartido: las propuestas son exclusivamente escenarios de consulta.
function pme53tree(array $d,int $month,array $excluded=[]):array {
 if($month<1||$month>12)throw new DomainException('Mes inválido.');
 $skip=fn($type,$id)=>isset($excluded[$type][(int)$id]);
 $notes=[];$warnings=[];$ov=[];$results=[];$activities=[];$hits=[];
 foreach($d['notas'] as $n)if((int)$n['mes']===$month)$notes[(int)$n['hito_id']]=$n['nota'];
 foreach($d['resultados'] as $r)$results[(int)$r['objetivo_id']][]=$r;
 foreach($d['actividades'] as $a)$activities[(int)$a['resultado_id']][]=$a;
 foreach($d['hitos'] as $h)$hits[(int)$h['actividad_id']][]=$h;
 foreach($d['objetivos'] as $o){if($skip('objetivos',$o['id']))continue;$rv=[];
  foreach($results[(int)$o['id']]??[] as $r){if($skip('resultados',$r['id']))continue;$av=[];
   foreach($activities[(int)$r['id']]??[] as $a){if($skip('actividades',$a['id']))continue;$hv=[];
    foreach($hits[(int)$a['id']]??[] as $h){if($skip('hitos',$h['id']))continue;$hv[]=['nota'=>$notes[(int)$h['id']]??null,'peso'=>$h['peso']];}
    if(!$hv)$warnings[]='Actividad '.$a['id'].' sin hitos vigentes.';
    if($hv&&$a['metodo']==='weighted'&&(abs(array_sum(array_column($hv,'peso'))-100)>0.00001||min(array_column($hv,'peso'))<0||max(array_column($hv,'peso'))>100))$warnings[]='Actividad '.$a['id'].': ponderaciones inválidas o incompletas.';
    $av[]=pme22activity($hv,$a['metodo']);
   }if(!$av)$warnings[]='Resultado '.$r['id'].' sin actividades vigentes.';$rv[]=pme22avg($av);
  }if(!$rv)$warnings[]='Objetivo '.$o['id'].' sin resultados vigentes.';$ov[]=pme22avg($rv);
 }if(!$ov)$warnings[]='POA sin objetivos vigentes.';$score=pme22avg($ov);
 return ['nota'=>$score,'estado'=>$score===null?'pendiente':'calculado','avisos'=>array_values(array_unique($warnings))];
}
function pme53preview(array $d,array $p):array {
 $level=$p['nivel']??'';$month=(int)($p['mes']??0);$id=(int)($p['elemento']??0);
 if(($p['accion']??'')!=='inactivar'||!in_array($level,['objetivos','resultados','actividades','hitos'],true)||$month<1||$month>12||!isset(array_column($d[$level],null,'id')[$id]))throw new DomainException('Propuesta de inactivación inválida.');
 $out=[];for($m=1;$m<=12;$m++)$out[$m]=['base'=>pme53tree($d,$m),'simulado'=>pme53tree($d,$m,$m>=$month?[$level=>[$id=>true]]:[])];return $out;
}
function pme53cuts(array $preview):array {
 $out=[];foreach(['Primer trimestre'=>3,'Semestral'=>6,'Tercer trimestre'=>9,'Anual'=>12] as $name=>$end){foreach(['base','simulado'] as $k){$v=[];for($m=1;$m<=$end;$m++)$v[]=$preview[$m][$k]['nota'];$out[$name][$k]=pme22avg($v);}}return $out;
}
