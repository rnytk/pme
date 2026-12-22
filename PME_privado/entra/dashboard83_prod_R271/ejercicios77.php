<?php
declare(strict_types=1);
// Institutional settings, deliberately separate from qa38_ejercicios.
function m77states():array{return ['preparacion'=>'En preparación','planificacion'=>'Planificación habilitada','pausado'=>'Planificación suspendida','cerrado'=>'Cerrado · Solo consulta'];}
function m77cuts():array{return ['Primer trimestre','Semestral','Tercer trimestre','Anual'];}
function m77read(PDO $db,bool $lock=false):array{
 $rows=q($db,"SELECT valor FROM pme_configuracion WHERE clave='inst_ejercicios77'".($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_COLUMN);
 if(count($rows)>1)throw new DomainException('Configuración duplicada.');
 if(!$rows)return [];
 $data=json_decode($rows[0],true,512,JSON_THROW_ON_ERROR);if(!is_array($data))throw new DomainException('Registro de ejercicios inválido.');
 foreach($data as $y=>$r){if(!is_int($y)||$y<2026||$y>2100||!is_array($r)||!isset(m77states()[$r['estado']??''])||!is_array($r['parametros']??null))throw new DomainException('Registro de ejercicios inválido.');m77validateStored($r['parametros']);}
 ksort($data);return $data;
}
function m77validateStored(array $p):void{
 $weights=$p['pesos']??null;$v=$p['verde']??null;$a=$p['amarillo']??null;
 if(!is_array($weights)||array_keys($weights)!==[0,1,2,3]||!is_int($v)||!is_int($a)||$a<=0||$a>=$v||$v>10000||($p['azul']??null)!==10000)throw new DomainException('Parámetros institucionales inválidos.');
 foreach($weights as $w)if(!is_int($w)||$w<0||$w>10000)throw new DomainException('Ponderación inválida.');
 if(array_sum($weights)!==10000)throw new DomainException('Las cuatro ponderaciones deben sumar exactamente 100%.');
}
function m77percent($s):int{if(!is_string($s)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$s))throw new DomainException('Ingrese porcentajes con hasta dos decimales.');$parts=explode('.',$s);$n=(int)$parts[0]*100+(int)str_pad($parts[1]??'',2,'0');if($n>10000)throw new DomainException('Porcentaje fuera del rango 0–100.');return $n;}
function m77fmt(int $n):string{return number_format($n/100,2,'.','');}
function m77version(array $r):string{return hash('sha256',json_encode($r,JSON_THROW_ON_ERROR));}
function m77prepare(array $post,?array $old,bool $hasPlans):array{
 $state=$post['estado']??null;if(!is_string($state)||!isset(m77states()[$state]))throw new DomainException('Estado inválido.');
 if($old&&$old['estado']==='cerrado')throw new DomainException('El ejercicio cerrado no se puede modificar.');
 $allowed=['preparacion'=>['preparacion','planificacion'],'planificacion'=>['planificacion','pausado','cerrado'],'pausado'=>['pausado','planificacion','cerrado']];
 if(!$old&&$state!=='preparacion'||$old&&!in_array($state,$allowed[$old['estado']]??[],true))throw new DomainException('Transición de estado no permitida.');
 $weights=$post['pesos']??null;if(!is_array($weights)||array_keys($weights)!==[0,1,2,3])throw new DomainException('Indique los cuatro cortes.');
 $p=['pesos'=>array_map('m77percent',$weights),'verde'=>m77percent($post['verde']??null),'amarillo'=>m77percent($post['amarillo']??null),'azul'=>10000];m77validateStored($p);
 if($old&&($hasPlans||$old['estado']!=='preparacion')&&$p!==$old['parametros'])throw new DomainException('Los parámetros quedan protegidos al habilitar la planificación o cuando existen planes.');
 if($state==='cerrado'&&($post['confirmar_cierre']??'')!=='1')throw new DomainException('Confirme el cierre definitivo del ejercicio.');
 return ['estado'=>$state,'parametros'=>$p];
}
function m77save(PDO $db):array{
 $year=filter_var($_POST['anio']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>2026,'max_range'=>2100]]);if(!$year)throw new DomainException('Ejercicio inválido (2026–2100).');
 $all=m77read($db,true);$old=$all[$year]??null;$version=$_POST['version']??null;if(!is_string($version)||!hash_equals($old?m77version($old):'',$version))throw new DomainException('El ejercicio cambió. Recargue antes de guardar.');
 $hasPlans=(bool)q($db,"SELECT 1 FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE p.anio=? AND LEFT(u.codigo,5)='INST_' LIMIT 1",[$year])->fetchColumn();
 if(!$old&&$hasPlans)throw new DomainException('Existen planes institucionales sin configuración de ejercicio. Requiere revisión.');
 $new=m77prepare($_POST,$old,$hasPlans);$exists=(bool)$all;$all[$year]=$new;ksort($all);$json=json_encode($all,JSON_THROW_ON_ERROR);
 // Check actual row presence even when the stored register is empty.
 if(q($db,"SELECT 1 FROM pme_configuracion WHERE clave='inst_ejercicios77' FOR UPDATE")->fetchColumn())q($db,"UPDATE pme_configuracion SET valor=? WHERE clave='inst_ejercicios77'",[$json]);else q($db,'INSERT INTO pme_configuracion(clave,valor) VALUES (?,?)',['inst_ejercicios77',$json]);
 return [$year,['clave'=>'inst_ejercicios77','anterior'=>$old,'nuevo'=>$new]];
}
function m77form(string $csrf,?int $y=null,?array $r=null):string{
 $p=$r['parametros']??['pesos'=>[2500,2500,2500,2500],'verde'=>7600,'amarillo'=>5100,'azul'=>10000];$state=$r['estado']??'preparacion';$locked=$state!=='preparacion';
 ob_start();?><form method="post" action="/auth/index.php?ambiente=produccion&mod=mantenimiento#ejercicios" class="m74form pme-exercise-form"><?=m75fields($csrf,'ejercicio_guardar')?><input type="hidden" name="version" value="<?=h($r?m77version($r):'')?>"><fieldset><legend>Información general</legend><label>Ejercicio<input name="anio" type="number" min="2026" max="2100" required value="<?=h($y??2027)?>" <?=$r?'readonly':''?>></label>
 <label>Estado<select name="estado"><?php foreach(m77states() as $k=>$v):if(!in_array($k,(['preparacion'=>($r?['preparacion','planificacion']:['preparacion']),'planificacion'=>['planificacion','pausado','cerrado'],'pausado'=>['pausado','planificacion','cerrado']][$state]??[]),true))continue;?><option value="<?=h($k)?>" <?=$state===$k?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label></fieldset><fieldset><legend>Ponderaciones de evaluación (total requerido: 100%)</legend>
 <?php foreach(m77cuts() as $i=>$label):?><label><?=h($label)?> (%)<input type="number" name="pesos[]" min="0" max="100" step="0.01" required value="<?=h(m77fmt($p['pesos'][$i]))?>" <?=$locked?'readonly':''?>></label><?php endforeach;?></fieldset><fieldset><legend>Semáforo de cumplimiento</legend>
 <label>Verde desde (%)<input type="number" name="verde" min="0.01" max="100" step="0.01" required value="<?=h(m77fmt($p['verde']))?>" <?=$locked?'readonly':''?>></label><label>Amarillo desde (%)<input type="number" name="amarillo" min="0.01" max="100" step="0.01" required value="<?=h(m77fmt($p['amarillo']))?>" <?=$locked?'readonly':''?>></label>
 </fieldset><?php if($locked):?><label><input type="checkbox" name="confirmar_cierre" value="1"> Confirmar cierre definitivo (solo si selecciona Cerrado)</label><?php endif;?><div class="pme-exercise-actions"><button><?=$r?'Guardar configuración':'Guardar ejercicio en preparación'?></button></div></form><?php return ob_get_clean();
}
function m77render(PDO $db,string $csrf,bool $manage):string{
 $rows=m77read($db);ob_start();?><section class="panel" id="ejercicios"><style>.m74form.pme-exercise-form{display:block}.pme-exercise-form fieldset{display:flex;flex-wrap:wrap;gap:12px;padding:12px 16px;margin:0 0 14px;max-width:100%;box-sizing:border-box}.pme-exercise-form legend{padding:0 6px;font-weight:600}.pme-exercise-form fieldset label{flex:0 1 190px;min-width:120px;max-width:100%}.pme-exercise-actions{display:flex;justify-content:flex-end;padding:8px 0}.pme-exercise-actions button{width:auto}.pme-exercise-form input{box-sizing:border-box}</style><h2>Ejercicios y parametrización institucional</h2><p>Configure los ejercicios anuales. El monitoreo es mensual y los cortes se realizan en marzo, junio, septiembre y diciembre.</p><p>Los cuatro pesos deben sumar 100%. Valores iniciales propuestos: 25% por corte, verde desde 76%, amarillo desde 51%, azul superior a 100%. Los parámetros se protegen al habilitar la planificación.</p><p><strong>Inicio:</strong> guarde el ejercicio en preparación. Después abra «Configurar ejercicio» debajo de la tabla, seleccione «Planificación habilitada» y guarde los cambios. Solo entonces podrá crear el POA.</p>
 <?php if($manage):?><details><summary>Registrar ejercicio anual</summary><?=m77form($csrf)?></details><?php endif;?><div class="d31scroll"><table><thead><tr><th>Ejercicio</th><th>Estado</th><?php foreach(m77cuts() as $label):?><th><?=h($label)?></th><?php endforeach;?><th>Verde / Amarillo</th></tr></thead><tbody><?php foreach($rows as $y=>$r):?><tr><td><?=h($y)?></td><td><?=h(m77states()[$r['estado']])?></td><?php foreach($r['parametros']['pesos'] as $w):?><td><?=h(m77fmt($w))?>%</td><?php endforeach;?><td><?=h(m77fmt($r['parametros']['verde']))?>% / <?=h(m77fmt($r['parametros']['amarillo']))?>%</td></tr><?php endforeach;?></tbody></table></div><?php if(!$rows):?><p>No hay ejercicios institucionales registrados.</p><?php endif;?>
 <?php if($manage):foreach($rows as $y=>$r):if($r['estado']==='cerrado')continue;?><details><summary>Configurar ejercicio <?=h($y)?><?=$r['estado']==='preparacion'?' · Habilitar planificación':''?></summary><?=m77form($csrf,$y,$r)?></details><?php endforeach;endif;?></section><?php return ob_get_clean();
}
