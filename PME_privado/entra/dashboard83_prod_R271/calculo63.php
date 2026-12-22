<?php
declare(strict_types=1);
function m63num($v): int {
 if(!is_string($v)||!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/D',$v))throw new DomainException('Ingrese una cantidad no negativa con hasta dos decimales.');
 return (int)round((float)$v*100);
}
function m63program(array $p):array {
 $type=$p['tipo']??'';if(!in_array($type,['cantidad','cualitativo','saldo_asc','saldo_desc','tasa_asc','tasa_desc','binario'],true))throw new DomainException('Método inválido.');
 $point=in_array($type,['saldo_asc','saldo_desc','tasa_asc','tasa_desc','binario'],true);
 $unit=in_array($type,['cantidad','saldo_asc','saldo_desc'],true)?trim(is_string($p['unidad']??null)?$p['unidad']:''):'%';
 if($unit===''||strlen($unit)>80)throw new DomainException('Indique una unidad de medida.');
 if($point){$values=[];for($i=0;$i<4;$i++){$v=m63num($p['meta'][$i]??null);if((str_starts_with($type,'tasa')&&$v>10000)||($type==='binario'&&$v!==10000)|| (str_ends_with($type,'_asc')&&$v===0))throw new DomainException('Meta inválida para el método seleccionado.');$values[]=$v;}return ['tipo'=>$type,'unidad'=>$type==='binario'?'%':$unit,'anual'=>$values[3],'metas'=>$values,'entregables'=>[]];}
 $annual=$type==='cantidad'?m63num($p['anual']??null):10000;if($annual<=0)throw new DomainException('La meta anual debe ser positiva.');
 $values=[];$deliver=[];$sum=0;
 for($i=0;$i<4;$i++){$v=m63num($p['meta'][$i]??null);if($type==='cualitativo') {if($v<$sum||$v>10000)throw new DomainException('Los porcentajes acumulados deben ser progresivos.');$sum=$v;$d=$p['entrega'][$i]??'';if(!is_string($d)||trim($d)===''||strlen($d)>500)throw new DomainException('Describa cada entregable cualitativo.');$deliver[]=trim($d);}else{$sum+=$v;}$values[]=$v;}
 if($sum!==$annual)throw new DomainException($type==='cantidad'?'La suma de cantidades debe coincidir con la meta anual.':'La meta acumulada anual debe ser 100%.');
 return ['tipo'=>$type,'unidad'=>$unit,'anual'=>$annual,'metas'=>$values,'entregables'=>$deliver];
}
function m63rows(array $p,array $actual=[]):array {
 $sum=0;$real=0;$complete=true;$out=[];
 if(!in_array($p['tipo'],['cantidad','cualitativo'],true)){foreach($p['metas'] as $i=>$v){$a=$actual[$i]['valor']??null;$c=null;if($a!==null){if(str_ends_with($p['tipo'],'_desc'))$c=$a<=$v?100:($v/$a*100);else $c=$v>0?$a/$v*100:null;}$out[]=['meta'=>$v/100,'real'=>$a===null?null:$a/100,'avance_plan'=>null,'avance_real'=>null,'cumplimiento'=>$c];}return $out;}
 foreach($p['metas'] as $i=>$v){$sum=$p['tipo']==='cantidad'?$sum+$v:$v;$a=$actual[$i]['valor']??null;if($p['tipo']==='cantidad'){if($a===null)$complete=false;else $real+=$a;$r=$complete?$real:null;}else{$r=$a;}
 $out[]=['meta'=>$sum/100,'avance_plan'=>$sum/$p['anual']*100,'real'=>$r===null?null:$r/100,'avance_real'=>$r===null?null:$r/$p['anual']*100,'cumplimiento'=>$r===null||$sum===0?null:$r/$sum*100];}
 return $out;
}
