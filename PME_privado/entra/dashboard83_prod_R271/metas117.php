<?php
declare(strict_types=1);
require_once __DIR__.'/calculo63.php';
function p117methods():array{return ['cantidad'=>'Cantidad acumulativa','cualitativo'=>'Cualitativo acumulativo','saldo_asc'=>'Saldo ascendente','saldo_desc'=>'Saldo descendente','tasa_asc'=>'Tasa ascendente','tasa_desc'=>'Tasa descendente','binario'=>'Binario (sí / no)'];}
function p117cuts():array{return ['Primer trimestre','Semestral','Tercer trimestre','Anual'];}
function p117record(PDO $db,int $pid,int $year,int $rid,bool $lock=false):array{
 $raw=q($db,'SELECT valor FROM pme_configuracion WHERE clave=?'.($lock?' FOR UPDATE':''),['qa118_meta_'.$rid])->fetchColumn();
 if($raw===false)return [];
 $r=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!is_array($r)||(int)($r['plan']??0)!==$pid||(int)($r['anio']??0)!==$year||(int)($r['resultado']??0)!==$rid)throw new DomainException('Meta no corresponde al resultado.');
 return $r;
}
function p117change(array $old,array $input,int $pid,int $year,int $rid,int $actor,bool $admin,bool $structure):array{
 $op=$input['op']??'';$reason=trim(is_string($input['motivo']??null)?$input['motivo']:'');
 if(strlen($reason)<10||strlen($reason)>1000)throw new DomainException('Indique una justificación de 10 a 1000 caracteres.');
 if($op==='meta_programa'){
  if(!$structure||!empty($old['aprobada'])||!empty($old['real']))throw new DomainException('La programación está protegida.');
  $program=m63program($input);
  $new=['plan'=>$pid,'anio'=>$year,'resultado'=>$rid,'programa'=>$program,'aprobada'=>false,'real'=>[]];
 }elseif($op==='meta_aprobar'){
  if(!$admin||!$structure||!$old||!empty($old['aprobada']))throw new DomainException('La meta no se puede aprobar.');
  $new=$old;$new['aprobada']=true;
 }elseif($op==='meta_real'){
  if(!$old||empty($old['aprobada']))throw new DomainException('La meta debe estar aprobada.');
  $i=filter_var($input['corte']??null,FILTER_VALIDATE_INT);if($i===false||$i<0||$i>3||isset($old['real'][$i]))throw new DomainException('Corte inválido o ya registrado.');
  $v=m63num($input['valor']??null);$type=$old['programa']['tipo'];
  if((in_array($type,['cualitativo','tasa_asc','tasa_desc'],true)&&$v>10000)||($type==='binario'&&!in_array($v,[0,10000],true)))throw new DomainException('Valor fuera del rango permitido.');
  if($type==='cualitativo'){foreach($old['real'] as $k=>$row){if(($k<$i&&$row['valor']>$v)||($k>$i&&$row['valor']<$v))throw new DomainException('El avance acumulado debe ser progresivo.');}}
  $new=$old;$new['real'][$i]=['valor'=>$v,'autor'=>$actor,'motivo'=>$reason,'fecha'=>date(DATE_ATOM)];
 }else throw new DomainException('Operación de meta inválida.');
 $new['autor']=$actor;$new['motivo']=$reason;$new['fecha']=date(DATE_ATOM);return $new;
}
function p117save(PDO $db,array $p,array $d,int $actor,bool $admin,array $input):array{
 $rid=p84int($input['resultado']??null);if(!isset(array_column($d['resultados'],null,'id')[$rid]))throw new DomainException('Resultado ajeno al POA.');
 $pid=(int)$p['id'];$year=(int)$p['anio'];$old=p117record($db,$pid,$year,$rid,true);
 $new=p117change($old,$input,$pid,$year,$rid,$actor,$admin,!$d['notas']);
 q($db,'INSERT INTO pme_configuracion(clave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)',['qa118_meta_'.$rid,json_encode($new,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
 return ['resultado'=>$rid,'anterior'=>$old,'nuevo'=>$new];
}
function p117fmt($v,bool $percent=false):string{return $v===null?'Pendiente':number_format((float)$v,2,'.',',').($percent?'%':'');}
function p117table(array $record):string{
 if(!$record)return '<p class="p100hint">Sin meta programada.</p>';
 $p=$record['programa'];$out='<p><strong>'.h(p117methods()[$p['tipo']]).'</strong> · '.h($p['unidad']).' · '.(!empty($record['aprobada'])?'Aprobada':'En preparación').'</p><div class="d31scroll"><table><thead><tr><th>Corte</th><th>Meta acumulada / al cierre</th><th>Valor real</th><th>Avance anual</th><th>Cumplimiento de meta</th></tr></thead><tbody>';
 foreach(m63rows($p,$record['real']??[]) as $i=>$r){$out.='<tr><td>'.h(p117cuts()[$i]).'</td><td>'.h(p117fmt($r['meta'])).'</td><td>'.h(p117fmt($r['real'])).'</td><td>'.h($r['avance_real']===null&&!in_array($p['tipo'],['cantidad','cualitativo'],true)?'No aplica':p117fmt($r['avance_real'],true)).'</td><td>'.h(p117fmt($r['cumplimiento'],true)).'</td></tr>';}
 return $out.'</tbody></table></div>';
}
function p117render(PDO $db,array $p,array $d,string $csrf,int $month,bool $write,bool $admin):string{
 $pid=(int)$p['id'];$year=(int)$p['anio'];$rev=(int)$p['revision'];$results=array_column($d['resultados'],null,'id');$rid=(int)($_GET['resultado']??0);if(!isset($results[$rid]))$rid=(int)array_key_first($results);
 $base=p100url($pid,$month,'metas');$out='<section class="panel"><h2>'.p100icon('file').' Metas y avance físico</h2><p>Medición independiente del cumplimiento operativo de los hitos.</p>';
 if(!$results)return $out.'<p class="p100hint">Registre un resultado en la estructura del POA para configurar su meta.</p></section>';
 $out.='<form method="get" action="/auth/index.php" class="p114filters"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="poa"><input type="hidden" name="plan" value="'.$pid.'"><input type="hidden" name="mes" value="'.$month.'"><input type="hidden" name="vista" value="metas"><label>Resultado<select name="resultado">';foreach($results as $k=>$r)$out.='<option value="'.h($k).'"'.((int)$k===$rid?' selected':'').'>'.h($r['nombre']).'</option>';$out.='</select></label><button>Consultar</button></form>';
 $record=p117record($db,$pid,$year,$rid);$out.=p117table($record);
 $form=function(string $op)use($csrf,$pid,$rev,$month,$rid,$base):string{return '<form method="post" class="p100form" action="'.h($base.'&resultado='.$rid).'">'.p84fields($csrf,$op,$pid,$rev,$month).'<input type="hidden" name="resultado" value="'.$rid.'">';};
 $reason='<label class="p100wide">Justificación<textarea name="motivo" required minlength="10" maxlength="1000" rows="2"></textarea></label>';
 if($write&&!$d['notas']&&empty($record['aprobada'])){
  $type=$_GET['tipo']??($record['programa']['tipo']??'cantidad');if(!is_string($type)||!isset(p117methods()[$type]))$type='cantidad';
  $out.='<h3>Programación</h3><nav class="m74tabs" aria-label="Método de medición">';foreach(p117methods() as $k=>$label)$out.='<a href="'.h($base.'&resultado='.$rid.'&tipo='.$k).'"'.($type===$k?' aria-current="page"':'').'>'.h($label).'</a>';$out.='</nav>';
  $pr=$record['programa']??[];$same=($pr['tipo']??null)===$type;$out.=$form('meta_programa').'<input type="hidden" name="tipo" value="'.h($type).'">';
  if(in_array($type,['cantidad','saldo_asc','saldo_desc'],true))$out.='<label>Unidad de medida<input name="unidad" required maxlength="80" value="'.h($same?$pr['unidad']:'').'"></label>';
  if($type==='cantidad')$out.='<label>Meta anual<input name="anual" type="number" min="0.01" step="0.01" required value="'.h($same?$pr['anual']/100:'').'"></label>';
  $out.='<div class="p100wide d31scroll"><table><thead><tr><th>Corte</th><th>'.($type==='cantidad'?'Cantidad del período':($type==='cualitativo'?'Meta acumulada (%)':'Meta al cierre')).'</th>'.($type==='cualitativo'?'<th>Entregable</th>':'').'</tr></thead><tbody>';
  foreach(p117cuts() as $i=>$label){$v=$same?$pr['metas'][$i]/100:($type==='binario'?100:($type==='cualitativo'?[25,60,75,100][$i]:''));$out.='<tr><td>'.h($label).'</td><td><input aria-label="'.h($label).'" name="meta['.$i.']" type="number" min="0" step="0.01" required value="'.h($v).'" style="max-width:140px"></td>'.($type==='cualitativo'?'<td><input aria-label="Entregable '.h($label).'" name="entrega['.$i.']" maxlength="500" required value="'.h($same?$pr['entregables'][$i]:'').'"></td>':'').'</tr>';}
  $out.='</tbody></table></div>'.$reason.'<div class="p100actions"><button class="p100primary">Guardar meta</button></div></form>';
  if($admin&&$record)$out.='<details class="p100action"><summary>Aprobar meta</summary><p>La aprobación protege la programación frente a cambios posteriores.</p>'.$form('meta_aprobar').$reason.'<div class="p100actions"><button class="p100primary">Confirmar aprobación</button></div></form></details>';
 }
 if($write&&!empty($record['aprobada'])&&count($record['real']??[])<4){$out.='<h3>Registrar avance físico</h3>'.$form('meta_real').'<label>Corte<select name="corte">';foreach(p117cuts() as $i=>$label)if(!isset($record['real'][$i]))$out.='<option value="'.$i.'">'.h($label).'</option>';$out.='</select></label><label>Valor real<input name="valor" type="number" min="0" step="0.01" required></label>'.$reason.'<div class="p100actions"><button class="p100primary">Guardar avance</button></div></form>';}
 return $out.'</section>';
}

// R19: indicadores propios del POA. No modifica las notas historicas ni las metas R117.
function i19methods():array{return [
 'min'=>'Valor al cierre: mayor o igual','max'=>'Valor al cierre: menor o igual',
 'ratio_min'=>'Razón / cobertura (%): mayor o igual','ratio_max'=>'Razón (%): menor o igual',
 'reduc_pp'=>'Reducción trimestral en puntos porcentuales','cobertura_max'=>'Agencias dentro de su meta máxima (%)','cobertura_min'=>'Agencias que alcanzan su meta mínima (%)','acumulado'=>'Cantidad acumulada',
 'cualitativo'=>'Avance cualitativo con criterio por corte','binario'=>'Cumple / no cumple'];}
function i19nodes(array $p,array $d):array{
 $nodes=['general-'.(int)$p['id']=>'OG · '.$p['objetivo_general']];$oCodes=[];
 foreach($d['objetivos'] as $i=>$o){$code='OE'.($i+1);$oCodes[(int)$o['id']]=$code;$nodes['objetivos-'.(int)$o['id']]=$code.' · '.$o['nombre'];}
 $counts=[];foreach($d['resultados'] as $r){$parent=(int)$r['objetivo_id'];$counts[$parent]=($counts[$parent]??0)+1;$nodes['resultados-'.(int)$r['id']]='R'.substr($oCodes[$parent],2).'.'.$counts[$parent].' · '.$r['nombre'];}
 return $nodes;
}
function i19key(int $plan,string $node):string{return 'qa118_ind19_'.$plan.'_'.$node;}
function i19read(PDO $db,int $plan,string $node,bool $lock=false):array{
 $raw=q($db,'SELECT valor FROM pme_configuracion WHERE clave=?'.($lock?' FOR UPDATE':''),[i19key($plan,$node)])->fetchColumn();
 if($raw===false)return ['aprobada'=>false,'items'=>[]];
 $r=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
 if(!is_array($r)||($r['plan']??null)!==$plan||($r['nodo']??null)!==$node||!is_array($r['items']??null))throw new DomainException('Indicadores no corresponden al elemento.');
 return $r;
}
function i19text($value,int $max):string{
 if(!is_string($value)||trim($value)===''||strlen($value)>$max)throw new DomainException('Complete los campos de texto requeridos; revise su longitud.');
 return trim($value);
}
function i19num($value,int $max=99999999999):int{
 $v=m63num($value);if($v>$max)throw new DomainException('Valor fuera del rango permitido.');return $v;
}
function i19program(array $in):array{
 $type=$in['metodo']??null;if(!is_string($type)||!isset(i19methods()[$type]))throw new DomainException('Método inválido.');
 $percent=in_array($type,['ratio_min','ratio_max','reduc_pp','cobertura_max','cobertura_min','cualitativo','binario'],true);
 $unit=$percent?($type==='reduc_pp'?'pp':'%'):i19text($in['unidad']??null,60);
 $weight=i19num($in['peso_ind']??null,10000);if($weight===0)throw new DomainException('El peso debe ser positivo.');
 $targets=[];$criteria=[];
 for($i=0;$i<4;$i++){
  $v=i19num($in['meta_ind'][$i]??null,$percent?10000:99999999999);
  if(in_array($type,['min','ratio_min','acumulado','cualitativo','reduc_pp','cobertura_min','cobertura_max'],true)&&$v===0)throw new DomainException('Las metas de aumento, avance y reducción deben ser positivas.');
  if($type==='binario'&&$v!==10000)throw new DomainException('Para cumplimiento binario indique 100 en cada corte.');
  if(in_array($type,['acumulado','cualitativo'],true)&&$i>0&&$v<$targets[$i-1])throw new DomainException('Las metas acumuladas deben ser progresivas.');
  $targets[]=$v;if($type==='cualitativo')$criteria[]=i19text($in['criterio'][$i]??null,250);
 }
 if($type==='cualitativo'&&$targets[3]!==10000)throw new DomainException('El avance cualitativo anual debe llegar al 100%.');
 $units=[];
 if(in_array($type,['cobertura_max','cobertura_min'],true)){
  $rows=$in['agencias_ind']??null;
  if(is_array($rows)){
   if(count($rows)>30)throw new DomainException('Máximo 30 agencias.');
   $lines=[];foreach($rows as $row){if(!is_array($row)||count($row)!==5)throw new DomainException('Fila inválida.');foreach($row as $v)if(!is_string($v)||str_contains($v,'|')||str_contains($v,"\n")||str_contains($v,"\r"))throw new DomainException('Dato inválido.');
    if(count(array_filter($row,fn($v)=>trim($v)!==''))===0)continue;$lines[]=implode('|',$row);}
  }else{$text=i19text($in['unidades_ind']??null,3000);$lines=preg_split('/\r\n|\r|\n/',$text);}
  foreach($lines as $line){
   $fields=array_map('trim',explode('|',$line));
   if(count($fields)!==5)throw new DomainException('Cada agencia requiere nombre y cuatro metas separadas por |.');
   $label=i19text(array_shift($fields),100);
   if(isset($units[$label])||count($units)>=30)throw new DomainException('Agencia repetida o máximo de 30 agencias.');
   $units[$label]=array_map(fn($v)=>i19num($v,10000),$fields);
  }
  if(!$units)throw new DomainException('Indique las agencias y sus metas.');
 }
 return ['unidades'=>$units,'nombre'=>i19text($in['nombre_ind']??null,180),'metodo'=>$type,'unidad'=>$unit,'peso'=>$weight,'metas'=>$targets,'criterios'=>$criteria,'fuente'=>i19text($in['fuente']??null,250),'definicion'=>i19text($in['definicion']??null,350),'base'=>$type==='reduc_pp'?i19num($in['base_ind']??null,10000):null,'real'=>[]];
}
function i19actual(array $item,array $in,int $cut):array{
 $type=$item['metodo'];$num=null;$den=null;$units=[];
 if(in_array($type,['cobertura_max','cobertura_min'],true)){
  $values=$in['real_unidad']??null;if(!is_array($values)||count($values)!==count($item['unidades']))throw new DomainException('Registre todas las agencias.');
  $ok=0;$j=0;foreach($item['unidades'] as $label=>$metas){$v=i19num($values[$j++]??null,10000);$units[$label]=$v;if($type==='cobertura_max'?$v<=$metas[$cut]:$v>=$metas[$cut])$ok++;}
  $num=$ok*100;$den=count($units)*100;$value=$num/$den*10000;
 }elseif(in_array($type,['ratio_min','ratio_max'],true)){
  $num=i19num($in['numerador']??null);$den=i19num($in['denominador']??null);
  if($den<=0||$num>$den)throw new DomainException('El denominador debe ser mayor a cero y el numerador no puede superarlo. Un universo vacío no es 100%.');
  $value=$num/$den*10000;
 }else{
  $value=i19num($in['valor_ind']??null,in_array($type,['reduc_pp','cualitativo','binario'],true)?10000:99999999999);
  if($type==='binario'&&!in_array($value,[0,10000],true))throw new DomainException('Registre 0 o 100.');
 }
 if($type==='reduc_pp'&&$cut>0&&!isset($item['real'][$cut-1]))throw new DomainException('Registre primero la tasa real del trimestre anterior.');
 if(in_array($type,['acumulado','cualitativo'],true))foreach($item['real'] as $k=>$r){if(($k<$cut&&$r['valor']>$value)||($k>$cut&&$r['valor']<$value))throw new DomainException('El avance acumulado debe conservar su secuencia.');
 }
 return ['unidades'=>$units,'valor'=>$value,'numerador'=>$num,'denominador'=>$den,'respaldo'=>i19text($in['respaldo']??null,350)];
}
function i19score(array $item,int $cut):array{
 $actual=$item['real'][$cut]['valor']??null;$meta=$item['metas'][$cut];$type=$item['metodo'];$metric=$actual;$score=null;
 if($actual!==null){
  if($type==='reduc_pp'){$base=$cut===0?$item['base']:($item['real'][$cut-1]['valor']??null);$metric=$base===null?null:$base-$actual;}
  if($metric!==null){$score=in_array($type,['max','ratio_max'],true)?($metric<=$meta?100:($metric>0?$meta/$metric*100:0)):($meta>0?$metric/$meta*100:null);}
 }
 return ['real'=>$actual===null?null:$actual/100,'medido'=>$metric===null?null:$metric/100,'meta'=>$meta/100,'bruto'=>$score,'nota'=>$score===null?null:max(0,min(100,$score))];
}
function i19aggregate(array $record,int $cut):?float{
 if(empty($record['aprobada'])||!$record['items']||array_sum(array_column($record['items'],'peso'))!==10000)return null;
 $score=0.;foreach($record['items'] as $item){$s=i19score($item,$cut)['nota'];if($s===null)return null;$score+=$s*$item['peso']/10000;}return $score;
}
function i19change(array $record,array $in,bool $admin,bool $structure,int $actor):array{
 $op=$in['op']??'';$reason=i19text($in['motivo']??null,500);if(strlen($reason)<10)throw new DomainException('Justifique con al menos 10 caracteres.');
 $id=$in['indicador']??'';if(!is_string($id)||($id!==''&&!preg_match('/^[a-f0-9]{16}$/D',$id)))throw new DomainException('Indicador inválido.');
 if($op==='ind19_programa'||$op==='ind19_retirar'){
  if(!$structure||!empty($record['aprobada']))throw new DomainException('Programación bloqueada.');
  if($id!==''&&!isset($record['items'][$id]))throw new DomainException('Indicador no encontrado.');
  if($op==='ind19_retirar'){if($id==='')throw new DomainException('Indicador requerido.');unset($record['items'][$id]);}
  else{if($id===''&&count($record['items'])>=15)throw new DomainException('Máximo 15 indicadores por elemento.');$id=$id!==''?$id:bin2hex(random_bytes(8));$record['items'][$id]=i19program($in);}
 }elseif($op==='ind20_pesos'){
  if(!$structure||!empty($record['aprobada'])||!$record['items'])throw new DomainException('Programación bloqueada o sin indicadores.');
  $n=count($record['items']);$base=intdiv(10000,$n);$rest=10000%$n;$i=0;
  foreach($record['items'] as &$it)$it['peso']=$base+($i++<$rest?1:0);unset($it);
 }elseif($op==='ind19_aprobar'){
  if(!$admin||!$structure||!empty($record['aprobada'])||!$record['items']||array_sum(array_column($record['items'],'peso'))!==10000)throw new DomainException('La aprobación requiere administración y pesos que sumen exactamente 100%.');
  $record['aprobada']=true;
 }elseif($op==='ind19_reabrir'){
  if(!$admin||!$structure||empty($record['aprobada']))throw new DomainException('Programación no se puede reabrir.');
  foreach($record['items'] as $it)if(!empty($it['real']))throw new DomainException('Existen mediciones; conserve la programación histórica.');
  $record['aprobada']=false;
 }elseif($op==='ind19_real'){
  if(empty($record['aprobada'])||!isset($record['items'][$id]))throw new DomainException('Apruebe la programación antes de registrar.');
  $cut=p84int($in['corte']??null,0,3);$item=$record['items'][$id];
  if(isset($item['real'][$cut+1])&&$item['metodo']==='reduc_pp')throw new DomainException('El corte siguiente depende de esta tasa; no se puede corregir aisladamente.');
  if(isset($item['real'][$cut])&&!$admin)throw new DomainException('Corte guardado; solo administración puede corregir.');
  $record['items'][$id]['real'][$cut]=i19actual($item,$in,$cut)+['autor'=>$actor,'fecha'=>date(DATE_ATOM),'motivo'=>$reason];
 }else throw new DomainException('Operación de indicadores inválida.');
 $record['autor']=$actor;$record['fecha']=date(DATE_ATOM);$record['motivo']=$reason;return $record;
}
function i19save(PDO $db,array $p,array $d,array $state,array $in,bool $admin,int $actor):array{
 $node=$in['nodo_ind']??null;if(!is_string($node)||!isset(i19nodes($p,$d)[$node]))throw new DomainException('Elemento ajeno al POA.');
 $plan=(int)$p['id'];$op=$in['op'];
 if($op==='ind19_real'){
  $cut=p84int($in['corte']??null,0,3);$end=3*($cut+1);open118($state,$end);
  if(sprintf('%04d-%02d-%02d',$p['anio'],$end,[31,30,30,31][$cut])>today118())throw new DomainException('El corte todavía no ha finalizado.');
 }elseif(!empty($state['closed']))throw new DomainException('Programación bloqueada: existen cierres.');
 $old=i19read($db,$plan,$node,true);if($op==='ind19_programa'){$key=$in['indicador']??'';$in=i20resolve(i20catalog($db),$in,is_string($key)?($old['items'][$key]??[]):[]);}$new=i19change($old,$in,$admin,!$d['notas']&&empty($state['closed']),$actor);$new['plan']=$plan;$new['nodo']=$node;
 q($db,'INSERT INTO pme_configuracion(clave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=VALUES(valor)',[i19key($plan,$node),json_encode($new,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
 return ['nodo'=>$node,'anterior'=>$old,'nuevo'=>$new];
}
function i19fmt($n,string $unit=''):string{return $n===null?'Pendiente':number_format((float)$n,2,'.',',').($unit!==''?' '.$unit:'');}
function i19render(PDO $db,array $p,array $d,string $csrf,int $month,bool $write,bool $admin):string{
 $nodes=i19nodes($p,$d);$node=$_GET['nodo_ind']??'';if(!is_string($node)||!isset($nodes[$node]))$node=array_key_first($nodes);
 $id=(int)$p['id'];$rev=(int)$p['revision'];$state=$p['_r5time'];$base=p100url($id,$month,'indicadores_poa');$url=$base.'&nodo_ind='.rawurlencode($node);$rec=i19read($db,$id,$node);
 $program=$write&&!$d['notas']&&empty($state['closed'])&&empty($rec['aprobada']);$rules21=$p['_r21']['rules']??[];$canCreate21=$admin||!empty($rules21['indicador:create']);$canEdit21=$admin||!empty($rules21['indicador:edit']);$canRetire21=$admin||!empty($rules21['indicador:retire']);$canWeights21=$admin||!empty($rules21['indicador:weights']);
 $cuts=['T1 · Marzo','S1 · Junio','T3 · Septiembre','Anual · Diciembre'];
 $out=r20css().'<section class="panel"><h2>Indicadores propios del POA</h2><p>Mida los efectos y resultados de cada objetivo, independientemente de los hitos y de los indicadores institucionales.</p><form method="get" action="/auth/index.php" class="p114filters"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="poa"><input type="hidden" name="plan" value="'.$id.'"><input type="hidden" name="mes" value="'.$month.'"><input type="hidden" name="vista" value="indicadores_poa"><label>Objetivo o resultado<select name="nodo_ind" data-r20-auto>';
 foreach($nodes as $k=>$label)$out.='<option value="'.h($k).'"'.($k===$node?' selected':'').'>'.h($label).'</option>';
 $out.='</select></label><button class="p100primary">Consultar</button></form><h3>'.h($nodes[$node]).'</h3><p><strong>'.(!empty($rec['aprobada'])?'Programación aprobada':'Programación pendiente de aprobación').'</strong> · Peso total: '.h(i19fmt(array_sum(array_column($rec['items'],'peso'))/100,'%')).'</p>';
 $form=fn(string $op,string $key='')=>'<form method="post" class="p100form" action="'.h($url).'">'.p84fields($csrf,$op,$id,$rev,$month).'<input type="hidden" name="nodo_ind" value="'.h($node).'"><input type="hidden" name="indicador" value="'.h($key).'">';
 $reason='<label class="p100wide">Justificación<textarea name="motivo" required minlength="10" maxlength="500" rows="2"></textarea></label>';
 $out.='<div class="d31scroll"><table><thead><tr><th>Evaluación de indicadores</th>';foreach($cuts as $c)$out.='<th>'.h($c).'</th>';$out.='</tr></thead><tbody><tr><td>Nota ponderada (máx. 100%)</td>';foreach($cuts as $i=>$c)$out.='<td>'.h(i19fmt(i19aggregate($rec,$i),'%')).'</td>';$out.='</tr></tbody></table></div>';
 foreach($rec['items'] as $key=>$item){
  $out.='<article class="p100node"><div class="p100body"><h3>'.h($item['nombre']).'</h3><p>'.h(i19methods()[$item['metodo']]).' · Peso '.h(i19fmt($item['peso']/100,'%')).'</p><p>'.h($item['definicion']).'</p><p>Fuente: '.h($item['fuente']).'</p>'.($item['base']!==null?'<p>Línea base: '.h(i19fmt($item['base']/100,'%')).'</p>':'').'<div class="d31scroll"><table><thead><tr><th>Corte</th><th>Meta</th><th>Real</th><th>Medición</th><th>Cumplimiento</th><th>Registro</th></tr></thead><tbody>';
  foreach($cuts as $i=>$c){
   $s=i19score($item,$i);$row=$item['real'][$i]??null;$end=3*($i+1);$can=$write&&!empty($rec['aprobada'])&&empty($state['closed'][$end])&&sprintf('%04d-%02d-%02d',$p['anio'],$end,[31,30,30,31][$i])<=today118()&&(!$row||$admin)&&($item['metodo']!=='reduc_pp'||(($i===0||isset($item['real'][$i-1]))&&!isset($item['real'][$i+1])));
   $out.='<tr><td>'.h($c).(!empty($item['criterios'][$i])?'<p>'.h($item['criterios'][$i]).'</p>':'').'</td><td>'.h(i19fmt($s['meta'],$item['unidad'])).'</td><td>'.h(i19fmt($s['real'],$item['metodo']==='reduc_pp'?'%':$item['unidad'])).'</td><td>'.h(i19fmt($s['medido'],$item['unidad'])).'</td><td>'.h(i19fmt($s['bruto'],'%')).'</td><td>'.($row?h($row['respaldo']).($row['numerador']!==null?'<p>'.h(i19fmt($row['numerador']/100)).' / '.h(i19fmt($row['denominador']/100)).'</p>':''):'Sin registro');
   if($row&&!empty($row['unidades'])){$out.='<ul>';foreach($row['unidades'] as $name=>$v)$out.='<li>'.h($name).': '.h(i19fmt($v/100,'%')).' / meta '.h(i19fmt($item['unidades'][$name][$i]/100,'%')).'</li>';$out.='</ul>';}
   if($can){$fields='';
    if(in_array($item['metodo'],['cobertura_max','cobertura_min'],true)){$j=0;foreach($item['unidades'] as $name=>$targets)$fields.='<label>'.h($name).' · meta '.h(i19fmt($targets[$i]/100,'%')).'<input type="number" min="0" max="100" step="0.01" name="real_unidad['.($j++).']" required value="'.h(isset($row['unidades'][$name])?$row['unidades'][$name]/100:'').'"></label>';}
    elseif(in_array($item['metodo'],['ratio_min','ratio_max'],true))$fields='<label>Numerador<input type="number" min="0" step="0.01" name="numerador" required></label><label>Denominador<input type="number" min="0.01" step="0.01" name="denominador" required></label>';
    else $fields='<label>'.($item['metodo']==='reduc_pp'?'Tasa real (%)':'Valor real').'<input type="number" min="0" step="0.01" name="valor_ind" required></label>';
    $out.='<details><summary>'.($row?'Corregir':'Registrar').'</summary>'.$form('ind19_real',$key).'<input type="hidden" name="corte" value="'.$i.'">'.$fields.'<label>Referencia verificable / evidencia<textarea name="respaldo" maxlength="350" required rows="2"></textarea></label>'.$reason.'<button class="p100primary">Guardar medición</button></form></details>';
   }
   $out.='</td></tr>';
  }
  $out.='</tbody></table></div>';
  if($program&&($canEdit21||$canRetire21))$out.='<div class="p101tools">'.($canEdit21?'<a class="p101edit" href="'.h($url.'&editar_ind='.$key.'#i19editor').'">Editar indicador</a>':'').($canRetire21?'<details><summary>Retirar borrador</summary>'.$form('ind19_retirar',$key).$reason.'<button>Confirmar retiro</button></form></details>':'').'</div>';
  $out.='</div></article>';
 }
 if($program){
  $edit=$_GET['editar_ind']??'';$item=is_string($edit)?($rec['items'][$edit]??[]):[];if(!$item||!$canEdit21){$edit='';$item=[];}
  if(($item&&$canEdit21)||(!$item&&$canCreate21)){
  $type=$item['metodo']??($_GET['metodo_ind']??'min');if(!is_string($type)||!isset(i19methods()[$type]))$type='min';
  $cat=i20catalog($db);[$type,$choices,$fields]=i20formStart($cat,$url,$node,$id,$month,$type,$item,(string)$edit,$rec);
  $out.=r20css().'<div id="i19editor" class="r20editor"><h3>'.($item?'Editar indicador':'Nuevo indicador').'</h3>'.$choices.str_replace('class="p100form"','class="r20grid"',$form('ind19_programa',(string)$edit)).$fields;
  if($type==='reduc_pp')$out.='<label>Tasa base al cierre del año anterior (%)<input name="base_ind" type="number" min="0" max="100" step="0.01" required value="'.h(isset($item['base'])?$item['base']/100:'').'"></label><p>Se compara cada trimestre con la tasa real del trimestre anterior, no con una meta teórica.</p>';
  if(in_array($type,['cobertura_max','cobertura_min'],true)){
   $rows=[];foreach($item['unidades']??[] as $name=>$targets)$rows[]=[$name,...array_map(fn($v)=>$v/100,$targets)];
   $n=max(count($rows),filter_var($_GET['filas_ind']??8,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>30]])?:8);
   $out.='<div class="p100wide"><h4>Metas individuales por agencia (%)</h4><p>Registre únicamente las agencias que forman el universo. Las metas se fijan antes de aprobar; no se importan desde otros POA.</p>';
   $out.='<p>Filas disponibles: ';foreach([8,12,20,30] as $size)$out.='<a class="p101edit" href="'.h($url.'&metodo_ind='.$type.'&editar_ind='.$edit.'&plantilla20='.rawurlencode(is_string($_GET['plantilla20']??null)?$_GET['plantilla20']:'').'&filas_ind='.$size.'#i19editor').'">'.$size.'</a> ';$out.=' (cambie el número antes de completar el formulario).</p>';
   $out.='<div class="d31scroll"><table><thead><tr><th>Agencia</th><th>T1</th><th>S1</th><th>T3</th><th>Anual</th></tr></thead><tbody>';
   for($j=0;$j<$n;$j++){$out.='<tr><td><input aria-label="Agencia '.($j+1).'" name="agencias_ind['.$j.'][0]" maxlength="100" value="'.h($rows[$j][0]??'').'"></td>';for($k=1;$k<5;$k++)$out.='<td><input aria-label="Meta corte '.$k.' agencia '.($j+1).'" name="agencias_ind['.$j.']['.$k.']" type="number" min="0" max="100" step="0.01" value="'.h($rows[$j][$k]??'').'"></td>';$out.='</tr>';}
   $out.='</tbody></table></div></div>';
  }
  $out.='<div class="p100wide d31scroll"><table><thead><tr><th>Corte</th><th>'.($type==='reduc_pp'?'Reducción exigida (pp)':'Meta').'</th>'.($type==='cualitativo'?'<th>Criterio verificable</th>':'').'</tr></thead><tbody>';
  foreach($cuts as $i=>$c)$out.='<tr><td>'.h($c).'</td><td><input aria-label="'.h($c).'" name="meta_ind['.$i.']" type="number" min="0" step="0.01" required value="'.h(isset($item['metas'][$i])?$item['metas'][$i]/100:($type==='binario'?100:'')).'"></td>'.($type==='cualitativo'?'<td><input name="criterio['.$i.']" maxlength="250" required value="'.h($item['criterios'][$i]??'').'"></td>':'').'</tr>';
  $out.='</tbody></table></div>'.($item?$reason:'').'<div class="r20wide"><button class="p100primary">Guardar indicador</button></div></form></div>';
  }
  if($canWeights21&&count($rec['items'])>1)$out.='<details><summary>Distribuir pesos iguales automáticamente</summary>'.$form('ind20_pesos').$reason.'<button class="p100primary">Distribuir al 100%</button></form></details>';
  if($admin&&$rec['items'])$out.='<details class="p100action"><summary>Aprobar programación del elemento</summary><p>Los pesos deben sumar 100%. Después de aprobar no se podrán modificar metas ni fórmulas.</p>'.$form('ind19_aprobar').$reason.'<button class="p100primary">Confirmar aprobación</button></form></details>';
 }
 if($admin&&$write&&!$d['notas']&&empty($state['closed'])&&!empty($rec['aprobada'])&&!array_filter($rec['items'],fn($it)=>!empty($it['real'])))$out.='<details><summary>Reabrir programación aprobada (sin mediciones)</summary>'.$form('ind19_reabrir').$reason.'<button>Confirmar reapertura</button></form></details>';
 if(str_starts_with($node,'resultados-'))$out.='<p><a href="'.h(p100url($id,$month,'metas').'&resultado='.(int)substr($node,11)).'">Consultar meta histórica del resultado (R117)</a></p>';
 return $out.'</section>';
}

function i19overview(PDO $db,array $p,array $d,int $month):string{
 $out='<section class="panel"><h2>Evaluación de indicadores propios del POA</h2><p>Nota independiente de la evaluación de actividades e hitos. Solo se calcula con programación aprobada y todos los indicadores medidos.</p><div class="d31scroll"><table><thead><tr><th>Objetivo / resultado</th><th>T1</th><th>S1</th><th>T3</th><th>Anual</th></tr></thead><tbody>';
 foreach(i19nodes($p,$d) as $node=>$label){$rec=i19read($db,(int)$p['id'],$node);$out.='<tr><td><a href="'.h(p100url((int)$p['id'],$month,'indicadores_poa').'&nodo_ind='.$node).'">'.h($label).'</a></td>';for($i=0;$i<4;$i++)$out.='<td>'.h(!$rec['items']?'Sin indicadores':i19fmt(i19aggregate($rec,$i),'%')).'</td>';$out.='</tr>';}
 return $out.'</tbody></table></div></section>';
}

// R20 - catalogos administrables para indicadores propios. Cada indicador conserva una copia de sus etiquetas.
function i20simpleMethods():array{return [
 'min'=>'Alcanzar o superar un valor','max'=>'Mantener un valor por debajo de un límite',
 'ratio_min'=>'Alcanzar un porcentaje (numerador / denominador)','ratio_max'=>'No superar un porcentaje (numerador / denominador)',
 'reduc_pp'=>'Reducir una tasa en puntos porcentuales','acumulado'=>'Alcanzar una cantidad acumulada',
 'cualitativo'=>'Completar entregables o avances de un proyecto','binario'=>'Cumplir un compromiso (sí / no)',
 'cobertura_max'=>'Agencias dentro de su meta máxima','cobertura_min'=>'Agencias que alcanzan su meta mínima'];}
function i20defaults():array{
 $units=[];foreach(['gtq'=>'Quetzales (Q)','cantidad'=>'Unidades','asociados'=>'Asociados','creditos'=>'Créditos','dias'=>'Días','horas'=>'Horas','agencias'=>'Agencias','procesos'=>'Procesos','documentos'=>'Documentos','porcentaje'=>'Porcentaje (%)','servicios'=>'Servicios','personas'=>'Personas'] as $id=>$name)$units[$id]=['nombre'=>$name,'activo'=>true];
 $sources=[];foreach(['finanzas'=>'Sistema financiero','cartera'=>'Informe de cartera','gestion'=>'Informe de gestión','auditoria'=>'Informe de auditoría','tecnico'=>'Informe técnico','rrhh'=>'Registro de personal','evidencia'=>'Evidencia documental'] as $id=>$name)$sources[$id]=['nombre'=>$name,'activo'=>true];
 $templates=[
 'calidad'=>['nombre'=>'Calidad de cartera vigente al día','metodo'=>'ratio_min','unidad'=>'','fuente'=>'cartera','definicion'=>'Saldo de cartera vigente al día / saldo total de cartera aplicable × 100. Consolidar sumando saldos comparables.','activo'=>true],
 'mora'=>['nombre'=>'Reducción trimestral de mora','metodo'=>'reduc_pp','unidad'=>'','fuente'=>'cartera','definicion'=>'Tasa real de mora del trimestre anterior menos tasa real del trimestre actual, en puntos porcentuales.','activo'=>true],
 'preventiva'=>['nombre'=>'Gestión preventiva documentada','metodo'=>'ratio_min','unidad'=>'','fuente'=>'cartera','definicion'=>'Créditos elegibles de 1 a 30 días de atraso con gestión documentada / total de créditos elegibles × 100.','activo'=>true],
 'riesgo'=>['nombre'=>'Agencias dentro de su meta de cartera en riesgo','metodo'=>'cobertura_max','unidad'=>'','fuente'=>'cartera','definicion'=>'Agencias cuya tasa real no supera su meta individual / total de agencias del universo aprobado × 100.','activo'=>true],
 'servicio'=>['nombre'=>'Disponibilidad de servicios tecnológicos','metodo'=>'ratio_min','unidad'=>'','fuente'=>'tecnico','definicion'=>'Tiempo disponible / tiempo total del período según alcance y exclusiones definidos en la fuente × 100.','activo'=>true],
 'procesos'=>['nombre'=>'Procesos implementados','metodo'=>'acumulado','unidad'=>'procesos','fuente'=>'gestion','definicion'=>'Cantidad acumulada de procesos implementados y verificados al cierre de cada corte.','activo'=>true]
 ];
 return ['unidades'=>$units,'fuentes'=>$sources,'plantillas'=>$templates];
}
function i20catalog(PDO $db,bool $lock=false):array{
 $v=read118($db,'qa118_r20_catalogo',$lock);return $v?:i20defaults();
}
function i20catalogChange(array $cat,array $in):array{
 $group=$in['grupo20']??null;if(!is_string($group)||!in_array($group,['unidades','fuentes','plantillas'],true))throw new DomainException('Catálogo inválido.');
 $id=$in['id20']??'';if(!is_string($id)||($id!==''&&!isset($cat[$group][$id])))throw new DomainException('Registro no encontrado.');
 $name=i19text($in['nombre20']??null,$group==='unidades'?60:($group==='fuentes'?250:180));
 $active=$in['activo20']??null;if(!in_array($active,['0','1'],true))throw new DomainException('Estado inválido.');
 if($id===''&&count($cat[$group])>=100)throw new DomainException('Máximo 100 registros por catálogo.');
 foreach($cat[$group] as $key=>$r)if($key!==$id&&strcasecmp($r['nombre'],$name)===0)throw new DomainException('Nombre duplicado.');
 $new=['nombre'=>$name,'activo'=>$active==='1'];
 if($group==='plantillas'){
  $method=$in['metodo20']??null;if(!is_string($method)||!isset(i19methods()[$method]))throw new DomainException('Método inválido.');
  $source=$in['fuente20']??null;if(!is_string($source)||empty($cat['fuentes'][$source]['activo']))throw new DomainException('Seleccione una fuente activa.');
  $unit='';if(in_array($method,['min','max','acumulado'],true)){$unit=$in['unidad20']??null;if(!is_string($unit)||empty($cat['unidades'][$unit]['activo']))throw new DomainException('Seleccione una unidad activa.');}
  $new+=['metodo'=>$method,'unidad'=>$unit,'fuente'=>$source,'definicion'=>i19text($in['definicion20']??null,350)];
 }
 if($id==='')$id='c'.bin2hex(random_bytes(8));$old=$cat[$group][$id]??[];$cat[$group][$id]=$new;
 return [$cat,['grupo'=>$group,'id'=>$id,'anterior'=>$old,'nuevo'=>$new]];
}
function i20options(array $rows,string $selected='',bool $empty=true):string{
 $out=$empty?'<option value="">Seleccione</option>':'';foreach($rows as $id=>$r)if(!empty($r['activo']))$out.='<option value="'.h($id).'"'.((string)$id===$selected?' selected':'').'>'.h($r['nombre']).'</option>';return $out;
}
function i20catalogUI(PDO $db,string $csrf,bool $manage):string{
 $cat=i20catalog($db);$out='<section class="panel"><h2>Catálogos de indicadores propios</h2><p>Las modificaciones se aplican a nuevas capturas; los indicadores guardados conservan sus etiquetas y fórmulas.</p>';
 foreach(['unidades'=>'Unidades de medida','fuentes'=>'Fuentes de verificación','plantillas'=>'Biblioteca de indicadores'] as $group=>$title){
  $out.='<section class="panel"><h3>'.h($title).'</h3><div class="d31scroll"><table><thead><tr><th>Nombre</th><th>Estado</th>'.($group==='plantillas'?'<th>Método</th>':'').($manage?'<th>Acción</th>':'').'</tr></thead><tbody>';
  foreach($cat[$group] as $id=>$r)$out.='<tr><td>'.h($r['nombre']).'</td><td>'.($r['activo']?'Activo':'Inactivo').'</td>'.($group==='plantillas'?'<td>'.h(i20simpleMethods()[$r['metodo']]).'</td>':'').($manage?'<td><a class="p101edit" href="'.h(m93url('catalogo_poa').'&grupo20='.$group.'&editar20='.$id.'#catalogo20-'.$group).'">Editar</a></td>':'').'</tr>';
  $out.='</tbody></table></div>';
  if($manage){
   $edit=$_GET['editar20']??'';$sel=$_GET['grupo20']??'';$row=$sel===$group&&is_string($edit)?($cat[$group][$edit]??[]):[];if(!$row)$edit='';
   $out.='<div class="r20links"><a class="p101edit" href="'.h(m93url('catalogo_poa').'&grupo20='.$group.'#catalogo20-'.$group).'">Nuevo</a>';
   $out.='</div>';
   if($sel===$group){
    $out.='<form id="catalogo20-'.$group.'" method="post" action="'.h(m93url('catalogo_poa')).'" class="r20grid">'.m75fields($csrf,'catalogo20_guardar').'<input type="hidden" name="grupo20" value="'.h($group).'"><input type="hidden" name="id20" value="'.h($edit).'"><label>Nombre<input name="nombre20" required maxlength="'.($group==='unidades'?60:($group==='fuentes'?250:180)).'" value="'.h($row['nombre']??'').'"></label><label>Estado<select name="activo20"><option value="1"'.(($row['activo']??true)?' selected':'').'>Activo</option><option value="0"'.(!($row['activo']??true)?' selected':'').'>Inactivo</option></select></label>';
    if($group==='plantillas'){$out.='<label>Método<select name="metodo20">';foreach(i20simpleMethods() as $id=>$label)$out.='<option value="'.h($id).'"'.(($row['metodo']??'')===$id?' selected':'').'>'.h($label).'</option>';$out.='</select></label><label>Unidad (solo valores o cantidades)<select name="unidad20">'.i20options($cat['unidades'],$row['unidad']??'').'</select></label><label>Fuente<select name="fuente20" required>'.i20options($cat['fuentes'],$row['fuente']??'').'</select></label><label class="r20wide">Definición técnica<textarea name="definicion20" required maxlength="350">'.h($row['definicion']??'').'</textarea></label>';}
    $out.='<div class="r20wide"><button class="p100primary">Guardar registro</button></div></form>';
   }
  }
  $out.='</section>';
 }
 return r20css().$out.'</section>';
}
function i20resolve(array $cat,array $in,array $old):array{
 // La unidad y fuente se resuelven en servidor. Las etiquetas históricas no cambian.
 $type=$in['metodo']??null;
 if(in_array($type,['min','max','acumulado'],true)){
  $key=$in['unidad20']??null;
  if($key==='historica'&&$old&&($old['metodo']??null)===$type)$in['unidad']=$old['unidad'];
  elseif(is_string($key)&&!empty($cat['unidades'][$key]['activo']))$in['unidad']=$cat['unidades'][$key]['nombre'];
  else throw new DomainException('Seleccione una unidad de medida activa.');
 }
 $key=$in['fuente20']??null;
 if($key==='historica'&&$old)$in['fuente']=$old['fuente'];
 elseif(is_string($key)&&!empty($cat['fuentes'][$key]['activo']))$in['fuente']=$cat['fuentes'][$key]['nombre'];
 else throw new DomainException('Seleccione una fuente de verificación activa.');
 if(!$old)$in['motivo']='Registro inicial del indicador propio.';
 return $in;
}
function i20formStart(array $cat,string $url,string $node,int $id,int $month,string $type,array $item,string $edit,array $rec):array{
 $template=$_GET['plantilla20']??'';$preset=[];
 if(!$item&&is_string($template)&&!empty($cat['plantillas'][$template]['activo'])){
  $preset=$cat['plantillas'][$template];
  if(empty($cat['fuentes'][$preset['fuente']]['activo'])||($preset['unidad']!==''&&empty($cat['unidades'][$preset['unidad']]['activo'])))$preset=[];
 }
 if($preset)$type=$preset['metodo'];
 $choices='';
 if(!$item){
  $choices='<form class="r20grid r20choice" method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="poa"><input type="hidden" name="plan" value="'.$id.'"><input type="hidden" name="mes" value="'.$month.'"><input type="hidden" name="vista" value="indicadores_poa"><input type="hidden" name="nodo_ind" value="'.h($node).'"><label>Usar plantilla (opcional)<select name="plantilla20"><option value="">Crear indicador propio</option>';foreach($cat['plantillas'] as $k=>$t)if($t['activo']&&!empty($cat['fuentes'][$t['fuente']]['activo'])&&($t['unidad']===''||!empty($cat['unidades'][$t['unidad']]['activo'])))$choices.='<option value="'.h($k).'"'.($template===$k?' selected':'').'>'.h($t['nombre']).'</option>';$choices.='</select></label><label>¿Qué desea medir?<select name="metodo_ind">';foreach(i20simpleMethods() as $k=>$v)$choices.='<option value="'.h($k).'"'.($type===$k?' selected':'').'>'.h($v).'</option>';$choices.='</select></label><div class="r20wide"><button class="p101edit">Continuar con esta selección</button></div></form>';
 }
 $remaining=max(0,10000-array_sum(array_column($rec['items'],'peso')))/100;
 $source='';foreach($cat['fuentes'] as $k=>$v)if($v['activo']&&($item['fuente']??null)===$v['nombre'])$source=(string)$k;
 $unit='';foreach($cat['unidades'] as $k=>$v)if($v['activo']&&($item['unidad']??null)===$v['nombre'])$unit=(string)$k;
 $source=$preset['fuente']??$source;$unit=$preset['unidad']??$unit;
 $fields='<input type="hidden" name="metodo" value="'.h($type).'"><p class="r20wide r20method"><strong>Método aplicado:</strong> '.h(i20simpleMethods()[$type]).'</p><label class="r20wide">Nombre del indicador<input name="nombre_ind" maxlength="180" required value="'.h($item['nombre']??$preset['nombre']??'').'"></label><label class="r20wide">¿Qué se medirá? <small>(defina el universo o criterio, no la fórmula de calificación)</small><textarea name="definicion" maxlength="350" required rows="2">'.h($item['definicion']??$preset['definicion']??'').'</textarea></label><label>Fuente de verificación<select name="fuente20" required>'.i20options($cat['fuentes'],$source).($item&&$source===''?'<option selected value="historica">'.h($item['fuente']).' (conservar anterior)</option>':'').'</select></label><label>Ponderación (%)<small>Puede distribuir los pesos automáticamente después de agregar indicadores.</small><input name="peso_ind" type="number" min="0.01" max="100" step="0.01" required value="'.h(isset($item['peso'])?$item['peso']/100:($remaining>0?$remaining:round(100/(count($rec['items'])+1),2))).'"></label>';
 if(in_array($type,['min','max','acumulado'],true))$fields.='<label>Unidad de medida<select name="unidad20" required>'.i20options($cat['unidades'],$unit).($item&&$unit===''?'<option selected value="historica">'.h($item['unidad']).' (conservar anterior)</option>':'').'</select></label>';
 else $fields.='<p class="r20method"><strong>Unidad automática:</strong> '.($type==='reduc_pp'?'Puntos porcentuales':'Porcentaje (%)').'</p>';
 return [$type,$choices,$fields];
}
