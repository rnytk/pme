<?php
declare(strict_types=1);
// Institutional catalog only. Called inside the serialized QA75 security transaction.
function m76rows(PDO $db,bool $lock=false):array{
 $out=[];foreach(q($db,"SELECT id,codigo,nombre,padre_id,modalidad,activo FROM pme_unidades WHERE LEFT(codigo,5)='INST_' ORDER BY nombre,id".($lock?' FOR UPDATE':''))->fetchAll() as $r)$out[(int)$r['id']]=$r;return $out;
}
function m76check(array $rows):void{
 foreach($rows as $id=>$r){$seen=[];$k=$id;while($k!==0){if(isset($seen[$k])||!isset($rows[$k]))throw new DomainException('Jerarquía circular o unidad superior no institucional.');$seen[$k]=true;$p=(int)($rows[$k]['padre_id']??0);if($p&&(!isset($rows[$p])||((int)$rows[$k]['activo']&&!(int)$rows[$p]['activo'])))throw new DomainException('Una unidad activa necesita una unidad superior activa.');$k=$p;}}
}
function m76save(PDO $db):array{
 $rows=m76rows($db,true);$raw=$_POST['id']??'';$parent=$_POST['padre']??'';$name=$_POST['nombre']??null;$mode=$_POST['modalidad']??null;$code=$_POST['codigo']??null;$state=m75state();
 if(!is_string($raw)||!is_string($parent)||!is_string($name)||!is_string($mode)||!is_string($code))throw new DomainException('Formulario inválido.');
 $name=trim($name);$code=strtoupper(trim($code));if($name===''||strlen($name)>200||!preg_match('/^[A-Z0-9][A-Z0-9_-]{0,39}$/D',$code)||!in_array($mode,['propio','consolidado','mixto'],true))throw new DomainException('Comprueba nombre, código y modalidad.');
 $pid=$parent===''?null:filter_var($parent,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($pid!==null&&(!$pid||!isset($rows[$pid])))throw new DomainException('Unidad superior inválida.');
 if($raw===''){$new=['codigo'=>'INST_'.$code,'nombre'=>$name,'padre_id'=>$pid,'modalidad'=>$mode,'activo'=>$state];$test=$rows;$test[-1]=$new;m76check($test);q($db,'INSERT INTO pme_unidades(codigo,nombre,padre_id,modalidad,activo) VALUES (?,?,?,?,?)',array_values($new));return [$db->lastInsertId(),['nuevo'=>$new]];}
 $id=filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id||!isset($rows[$id]))throw new DomainException('Unidad no institucional.');$old=$rows[$id];$version=$_POST['version']??'';if(!is_string($version)||!hash_equals(m76version($old),$version))throw new DomainException('La unidad cambió. Recarga antes de guardar.');
 if($old['codigo']!=='INST_'.$code)throw new DomainException('El código de una unidad existente no se modifica.');
 $new=array_replace($old,['nombre'=>$name,'padre_id'=>$pid,'modalidad'=>$mode,'activo'=>$state]);$rows[$id]=$new;m76check($rows);
 // Preserve historical relationships and authorization: no structural edits once referenced.
 if((int)($old['padre_id']??0)!==(int)$pid||$old['modalidad']!==$mode||$old['nombre']!==$name||((int)$old['activo']!==$state)){
  if(q($db,'SELECT 1 FROM pme_planes WHERE unidad_id=? LIMIT 1',[$id])->fetchColumn()||q($db,'SELECT 1 FROM pme_asignaciones WHERE unidad_id=? LIMIT 1',[$id])->fetchColumn())throw new DomainException('Unidad con planes o asignaciones: cambios reservados al versionamiento institucional.');
  // Moving an ancestor can change the scope of referenced descendants.
  foreach($rows as $child=>$r){$k=$child;while($k){if($k===$id&&$child!==$id){if(q($db,'SELECT 1 FROM pme_planes WHERE unidad_id=? LIMIT 1',[$child])->fetchColumn()||q($db,'SELECT 1 FROM pme_asignaciones WHERE unidad_id=? LIMIT 1',[$child])->fetchColumn())throw new DomainException('La estructura contiene unidades con historial o asignaciones.');break;}$k=(int)($rows[$k]['padre_id']??0);}}
 }
 q($db,'UPDATE pme_unidades SET nombre=?,padre_id=?,modalidad=?,activo=? WHERE id=?',[$name,$pid,$mode,$state,$id]);return [$id,['anterior'=>$old,'nuevo'=>$new]];
}
function m76version(array $r):string{return hash('sha256',json_encode($r,JSON_THROW_ON_ERROR));}
function m76form(array $rows,string $csrf,?array $r=null):string{
 ob_start();?><form method="post" action="/auth/index.php?ambiente=produccion&mod=mantenimiento#unidades" class="m74form"><?=m75fields($csrf,'unidad_guardar')?>
 <input type="hidden" name="id" value="<?=h($r['id']??'')?>"><input type="hidden" name="version" value="<?=h($r?m76version($r):'')?>">
 <label>Código<input name="codigo" maxlength="40" required value="<?=h($r?substr($r['codigo'],5):'')?>" <?=$r?'readonly':''?>></label><label>Nombre de unidad<input name="nombre" maxlength="200" required value="<?=h($r['nombre']??'')?>"></label>
 <label>Unidad superior<select name="padre"><option value="">Sin superior (raíz)</option><?php foreach($rows as $id=>$p):if($r&&(int)$r['id']===$id)continue;?><option value="<?=h($id)?>" <?= (int)($r['padre_id']??0)===$id?'selected':''?>><?=h($p['nombre'].($p['activo']?'':' · Inactiva'))?></option><?php endforeach;?></select></label>
 <label>Modalidad<select name="modalidad"><?php foreach(['propio'=>'POA propio','consolidado'=>'Consolidado','mixto'=>'Mixto'] as $k=>$v):?><option value="<?=$k?>" <?=($r['modalidad']??'propio')===$k?'selected':''?>><?=h($v)?></option><?php endforeach;?></select></label>
 <label>Estado<select name="estado"><option value="1" <?=($r['activo']??1)?'selected':''?>>Activa</option><option value="0" <?=($r['activo']??1)?'':'selected'?>>Inactiva</option></select></label><button>Guardar unidad</button></form><?php return ob_get_clean();
}
function m76render(PDO $db,string $csrf,bool $manage):string{
 $rows=m76rows($db);ob_start();?><section class="panel" id="unidades"><h2>Estructura organizacional</h2><p>Administre gerencias, supervisiones, jefaturas y agencias.</p><p>Las unidades con planes o asignaciones quedan protegidas hasta integrar su versionamiento. La modalidad no crea ni consolida automáticamente un POA.</p>
 <?php if($manage):?><details><summary>Registrar unidad</summary><?=m76form($rows,$csrf)?></details><?php endif;?>
 <div class="d31scroll"><table><thead><tr><th>Código</th><th>Unidad</th><th>Superior</th><th>Modalidad</th><th>Estado</th></tr></thead><tbody><?php foreach($rows as $r):?><tr><td><?=h(substr($r['codigo'],5))?></td><td><?=h($r['nombre'])?></td><td><?=h($rows[(int)($r['padre_id']??0)]['nombre']??'—')?></td><td><?=h($r['modalidad'])?></td><td><?=$r['activo']?'Activa':'Inactiva'?></td></tr><?php endforeach;?></tbody></table></div><?php if(!$rows):?><p>Aún no hay unidades institucionales registradas.</p><?php endif;?>
 <?php if($manage):foreach($rows as $r):?><details><summary>Editar <?=h($r['nombre'])?></summary><?=m76form($rows,$csrf,$r)?></details><?php endforeach;endif;?></section><?php return ob_get_clean();
}
