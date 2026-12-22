<?php
// Motor de consulta QA22. No ejecuta acciones al acceder directamente.
function pme22avg(array $v): ?float {return !$v || in_array(null,$v,true)?null:array_sum($v)/count($v);}
function pme22activity(array $h,string $method): ?float {
 if(!$h)return null; $sum=0.;$w=0.;
 foreach($h as $x){if($x['nota']===null)return null;$n=(float)$x['nota'];$p=(float)$x['peso'];if($n<0||$n>100||$p<0||$p>100)return null;$w+=$p;$sum+=$n*($method==='weighted'?$p/100:1/count($h));}
 return $method==='weighted'&&abs($w-100)>0.00001?null:$sum;
}
require_once __DIR__.'/calculo53.php';
function pme22own(PDO $db,$pid,int $month):?float {
 $sql=[
 'objetivos'=>'SELECT id FROM pme_objetivos WHERE plan_id=?',
 'resultados'=>'SELECT r.id,r.objetivo_id FROM pme_resultados r JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=?',
 'actividades'=>'SELECT a.id,a.resultado_id,a.metodo FROM pme_actividades a JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=?',
 'hitos'=>'SELECT h.id,h.actividad_id,h.peso FROM pme_hitos h JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=?',
 'notas'=>'SELECT v.hito_id,v.mes,v.nota FROM pme_avances_hito v JOIN pme_hitos h ON h.id=v.hito_id JOIN pme_actividades a ON a.id=h.actividad_id JOIN pme_resultados r ON r.id=a.resultado_id JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? AND v.mes=?'];
 $d=[];foreach($sql as $k=>$query)$d[$k]=q($db,$query,$k==='notas'?[$pid,$month]:[$pid])->fetchAll(PDO::FETCH_ASSOC);
 return pme53tree($d,$month)['nota'];
}
