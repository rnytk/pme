<?php
declare(strict_types=1);
function p113guard(PDO $db,array $u):void {
 if(!in_array('seguridad:manage',$u['permisos']??[],true)||!q($db,"SELECT 1 FROM pme_asignaciones a JOIN pme_roles r ON r.id=a.rol_id WHERE a.usuario_id=? AND a.activo=1 AND a.alcance='institucional' AND a.unidad_id IS NULL AND r.activo=1 AND r.codigo='institucional_admin'",[$u['id']])->fetchColumn()){http_response_code(403);exit('Acceso denegado');}
}
function p114label(string $key):string {
 return ['poa84_programacion'=>'Programación autorizada','poa84_fecha_real'=>'Registrar fechas reales de ejecución','poa84_meta_programa'=>'Programar meta de resultado','poa84_meta_aprobar'=>'Aprobar meta de resultado','poa84_meta_real'=>'Registrar avance físico','poa_version115'=>'Capturar versión de estructura del POA','institucional_politica_evidencias'=>'Actualizar política de evidencias','i87_catalogo_inicial'=>'Incorporar catálogo institucional','i105_categoria'=>'Corregir categoría de indicador','i87_catalogo'=>'Registrar indicador','poa84_elemento'=>'Modificar estructura del POA','poa84_crear'=>'Crear POA','institucional_ejercicio_guardar'=>'Guardar ejercicio anual','institucional_unidad_guardar'=>'Guardar unidad organizacional','c86_crear'=>'Registrar consolidación','pme_configuracion'=>'Configuración','pme_indicadores'=>'Indicadores','pme_planes'=>'Plan operativo anual','pme_usuarios'=>'Usuarios','pme_unidades'=>'Unidades','pme_evidencias'=>'Evidencias'][$key]??$key;
}
function p114get(string $k):string {return is_string($_GET[$k]??null)?trim($_GET[$k]):'';}
function p114date(string $s):bool {return preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s)===1 && checkdate((int)substr($s,5,2),(int)substr($s,8,2),(int)substr($s,0,4));}
function p114url(array $args):string {return '/auth/index.php?'.http_build_query(['ambiente'=>'produccion']+$args);}
function p114fmt(?float $v):string {return $v===null?'Sin datos':number_format($v,2).'%';}
function p114weighted(array $series,array $weights):?float {if(count($weights)!==4||abs(array_sum($weights)-100)>0.00001)return null;$sum=0.;foreach(['q1'=>3,'semester'=>6,'q3'=>9,'annual'=>12] as $key=>$end){if(!isset($weights[$key])||$weights[$key]<0||$weights[$key]>100)return null;$n=pme22avg(array_slice($series,0,$end));if($n===null&&$weights[$key]>0)return null;$sum+=($n??0)*$weights[$key]/100;}return $sum;}
function p116csvCell(string $value):string {
 // Evitar fórmulas al abrir texto no confiable en una hoja de cálculo.
 if(preg_match('/^[\s\x{FEFF}]*[=+@-]/u',$value)||preg_match('/^[\t\r\n]/',$value))return "'".$value;
 return $value;
}
function p116csv(array $rows,int $year,string $view):never {
 $stream=fopen('php://temp','w+b');if($stream===false)throw new RuntimeException('No se pudo preparar el informe');
 fwrite($stream,"\xEF\xBB\xBF");
 foreach($rows as $row){if(fputcsv($stream,array_map(fn($v)=>p116csvCell((string)$v),$row),';','"','',"\r\n")===false)throw new RuntimeException('No se pudo escribir el informe');}
 rewind($stream);
 header('Content-Type: text/csv; charset=UTF-8');
 header('Content-Disposition: attachment; filename="PME_'.$year.'_'.$view.'.csv"');
 header('Cache-Control: no-store, private');header('X-Content-Type-Options: nosniff');
 fpassthru($stream);fclose($stream);exit;
}
function p113render(PDO $db,array $u,string $mod):string {
 if(!(($mod==='auditoria'&&r18institutional($u,'auditoria:read'))||($mod==='versiones'&&r18institutional($u,'versiones:read'))))p113guard($db,$u);
 if($mod==='versiones')return p115versions($db);
 $audit=$mod==='auditoria';
 $out='<header class="pme-heading"><div class="pme-eyebrow">Gestión institucional</div><h1>'.($audit?'Auditoría institucional':'Informes gerenciales').'</h1><p>'.($audit?'Trazabilidad de operaciones.':'Planificación y cumplimiento por ejercicio.').'</p></header>';
 if($audit){
 $users=q($db,'SELECT id,nombre FROM pme_usuarios ORDER BY nombre')->fetchAll();$ops=q($db,'SELECT DISTINCT accion FROM pme_auditoria ORDER BY accion')->fetchAll(PDO::FETCH_COLUMN);
 $uid=p114get('responsable');$op=p114get('operacion');$from=p114get('desde');$to=p114get('hasta');$where=[];$args=[];
 if($uid!==''&&ctype_digit($uid)){$where[]='a.usuario_id=?';$args[]=$uid;}if(in_array($op,$ops,true)){$where[]='a.accion=?';$args[]=$op;}if(p114date($from)){$where[]='a.creado_en>=?';$args[]=$from;}if(p114date($to)){$where[]='a.creado_en<DATE_ADD(?, INTERVAL 1 DAY)';$args[]=$to;}
 $page=max(1,min(100000,(int)p114get('pagina')));$offset=($page-1)*50;
 $rows=q($db,'SELECT a.id,a.creado_en,a.accion,a.entidad,a.entidad_id,u.nombre FROM pme_auditoria a LEFT JOIN pme_usuarios u ON u.id=a.usuario_id'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY a.id DESC LIMIT 51 OFFSET '.$offset,$args)->fetchAll();$more=count($rows)>50;$rows=array_slice($rows,0,50);
 $out.='<section class="panel"><form class="p114filters" method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="auditoria"><label>Responsable<select name="responsable"><option value="">Todos</option>';foreach($users as $r)$out.='<option value="'.h($r['id']).'"'.((string)$r['id']===$uid?' selected':'').'>'.h($r['nombre']).'</option>';$out.='</select></label><label>Operación<select name="operacion"><option value="">Todas</option>';foreach($ops as $v)$out.='<option value="'.h($v).'"'.($v===$op?' selected':'').'>'.h(p114label($v)).'</option>';$out.='</select></label><label>Desde<input type="date" name="desde" value="'.h($from).'"></label><label>Hasta<input type="date" name="hasta" value="'.h($to).'"></label><button>Filtrar</button><a class="p101edit" href="'.h(p114url(['mod'=>'auditoria'])).'">Limpiar</a></form><h2>Historial de operaciones</h2><div class="d31scroll"><table><thead><tr><th>Fecha y hora</th><th>Responsable</th><th>Operación</th><th>Entidad</th><th>Referencia</th></tr></thead><tbody>';
 foreach($rows as $r){$out.='<tr><td>'.h(substr($r['creado_en'],8,2).'/'.substr($r['creado_en'],5,2).'/'.substr($r['creado_en'],0,4).' '.substr($r['creado_en'],11,8)).'</td><td>'.h($r['nombre']??'Sistema').'</td><td>'.h(p114label($r['accion'])).'</td><td>'.h(p114label($r['entidad'])).'</td><td>'.h($r['entidad_id']??'—').'</td></tr>';}
 if(!$rows)$out.='<tr><td colspan="5">No hay operaciones para los filtros seleccionados.</td></tr>';
 $out.='</tbody></table></div><nav class="m74tabs" aria-label="Paginación">';$base=['mod'=>'auditoria','responsable'=>$uid,'operacion'=>$op,'desde'=>$from,'hasta'=>$to];if($page>1)$out.='<a href="'.h(p114url($base+['pagina'=>$page-1])).'">Anterior</a>';$out.='<span>Página '.h($page).'</span>';if($more)$out.='<a href="'.h(p114url($base+['pagina'=>$page+1])).'">Siguiente</a>';return $out.'</nav></section>';
 }
 $out.='<nav class="m74tabs"><a href="'.h(p114url(['mod'=>'pdf'])).'">Centro de informes PDF</a></nav>';
 $years=q($db,'SELECT DISTINCT anio FROM pme_planes ORDER BY anio DESC')->fetchAll(PDO::FETCH_COLUMN);$year=(int)p114get('ejercicio');if(!in_array($year,array_map('intval',$years),true))$year=(int)($years[0]??0);
 $view=p114get('informe');if(!in_array($view,['estructura','mensual','cortes','metas'],true))$view='estructura';$months=['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
 $out.='<section class="panel"><form method="get" action="/auth/index.php" class="p114filters"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="informes"><input type="hidden" name="informe" value="'.h($view).'"><label>Ejercicio<select name="ejercicio">';foreach($years as $y)$out.='<option value="'.h($y).'"'.((int)$y===$year?' selected':'').'>'.h($y).'</option>';$out.='</select></label><button>Consultar</button></form><nav class="m74tabs p114tabs">';foreach(['estructura'=>'Planificación','mensual'=>'Cumplimiento mensual','cortes'=>'Evaluación por cortes','metas'=>'Metas y avance físico'] as $k=>$v)$out.='<a class="'.($view===$k?'p114active':'').'" href="'.h(p114url(['mod'=>'informes','ejercicio'=>$year,'informe'=>$k])).'">'.h($v).'</a>';$out.='</nav><div class="p116tools"><a class="p116export" href="'.h(p114url(['mod'=>'informes','ejercicio'=>$year,'informe'=>$view,'exportar'=>'csv'])).'"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/></svg> Descargar CSV</a></div>';
 $csv=[];
 if($view==='estructura'){
 $csv[]=['Unidad','Objetivos específicos','Resultados','Actividades','Hitos','Revisión actual'];
 $rows=q($db,'SELECT p.id,p.revision,u.nombre unidad,COUNT(DISTINCT o.id) objetivos,COUNT(DISTINCT r.id) resultados,COUNT(DISTINCT a.id) actividades,COUNT(DISTINCT h.id) hitos FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id LEFT JOIN pme_objetivos o ON o.plan_id=p.id LEFT JOIN pme_resultados r ON r.objetivo_id=o.id LEFT JOIN pme_actividades a ON a.resultado_id=r.id LEFT JOIN pme_hitos h ON h.actividad_id=a.id WHERE p.anio=? GROUP BY p.id,p.revision,u.nombre ORDER BY u.nombre',[$year])->fetchAll();
 $out.='<h2>Estructura registrada</h2><div class="d31scroll"><table><thead><tr><th>Unidad</th><th>Objetivos</th><th>Resultados</th><th>Actividades</th><th>Hitos</th><th>Revisión actual</th></tr></thead><tbody>';foreach($rows as $r){$out.='<tr>';$line=[];foreach(['unidad','objetivos','resultados','actividades','hitos','revision'] as $k){$out.='<td>'.h($r[$k]).'</td>';$line[]=$r[$k];}$csv[]=$line;$out.='</tr>';}if(!$rows)$out.='<tr><td colspan="6">No hay POA registrados.</td></tr>';
 }elseif($view==='metas'){
 $headers=['Unidad','Resultado','Método','Unidad de medida','Estado','Corte','Meta acumulada / al cierre','Real acumulado / al cierre','Avance anual','Cumplimiento'];$csv[]=$headers;
 $out.='<h2>Metas y avance físico</h2><p>Medición independiente de la calificación operativa. Las metas sin aprobación no se consideran resultados oficiales.</p><div class="d31scroll"><table><thead><tr>';foreach($headers as $label)$out.='<th>'.h($label).'</th>';$out.='</tr></thead><tbody>';$count=0;
 $plans=q($db,"SELECT p.id,u.nombre unidad FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id WHERE p.anio=? AND u.modalidad='propio' AND LEFT(u.codigo,5)='INST_' ORDER BY u.nombre",[$year])->fetchAll();
 foreach($plans as $plan){$pid=(int)$plan['id'];$rs=q($db,'SELECT r.id,r.nombre FROM pme_resultados r JOIN pme_objetivos o ON o.id=r.objetivo_id WHERE o.plan_id=? ORDER BY r.id',[$pid])->fetchAll();foreach($rs as $r){$record=p117record($db,$pid,$year,(int)$r['id']);$p=$record['programa']??null;$state=!empty($record['aprobada'])?'Aprobada':($p?'En preparación':'Sin meta');$lines=$p?m63rows($p,$record['real']??[]):[null];foreach($lines as $i=>$v){$line=[$plan['unidad'],$r['nombre'],$p?p117methods()[$p['tipo']]:'—',$p['unidad']??'—',$state,$v?p117cuts()[$i]:'—',$v?p117fmt($v['meta']):'—',$v?p117fmt($v['real']):'—',$v?p117fmt($v['avance_real'],true):'—',$v?p117fmt($v['cumplimiento'],true):'—'];$csv[]=$line;$out.='<tr>';foreach($line as $cell)$out.='<td>'.h($cell).'</td>';$out.='</tr>';$count++;}}}
 if(!$count)$out.='<tr><td colspan="10">No hay resultados registrados.</td></tr>';
 }else{
 $csv[]=array_merge(['Unidad','Modalidad'],$view==='mensual'?$months:['Primer trimestre','Semestral','Tercer trimestre','Anual','Ponderada']);$nodes=$year?c86nodes($db,$year):[];$out.='<h2>'.($view==='mensual'?'Cumplimiento mensual':'Evaluación acumulada por cortes').'</h2><p>Las notas ausentes no equivalen a cero. Las unidades superiores no se suman a sus subordinadas.</p><div class="d31scroll"><table><thead><tr><th>Unidad</th><th>Modalidad</th>';foreach($view==='mensual'?$months:['Primer trimestre','Semestral','Tercer trimestre','Anual','Ponderada'] as $v)$out.='<th>'.h($v).'</th>';$out.='</tr></thead><tbody>';$count=0;
 foreach($nodes as $uid=>$n){if(!$n['plan'])continue;$count++;$series=[];for($m=1;$m<=12;$m++)$series[]=c86score($nodes,(int)$uid,$m);$out.='<tr><td>'.h($n['unit']['nombre']).'</td><td>'.h($n['mode']).'</td>';if($view==='mensual')$values=$series;else{$values=[];foreach([3,6,9,12] as $end)$values[]=pme22avg(array_slice($series,0,$end));$weights=array_column(q($db,'SELECT corte,peso FROM pme_cortes WHERE plan_id=?',[$n['plan']])->fetchAll(),'peso','corte');$values[]=p114weighted($series,$weights);}$csv[]=array_merge([$n['unit']['nombre'],$n['mode']],array_map('p114fmt',$values));foreach($values as $v)$out.='<td>'.h(p114fmt($v)).'</td>';$out.='</tr>';}
 if(!$count)$out.='<tr><td colspan="14">No hay planes disponibles.</td></tr>';
 }
 if(p114get('exportar')==='csv')p116csv($csv,$year,$view);
 return $out.'</tbody></table></div></section>';
}

function p115versions(PDO $db):string {
 $plans=q($db,'SELECT p.id,p.anio,p.revision,u.nombre FROM pme_planes p JOIN pme_unidades u ON u.id=p.unidad_id ORDER BY p.anio DESC,u.nombre')->fetchAll();
 $id=(int)p114get('plan');if(!in_array($id,array_map('intval',array_column($plans,'id')),true))$id=(int)($plans[0]['id']??0);
 $out='<header class="pme-heading"><div class="pme-eyebrow">Gestión institucional</div><h1>Versiones del POA</h1><p>Historial de cambios de la planificación.</p></header><section class="panel"><form class="p114filters" method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="versiones"><label>Plan operativo anual<select name="plan">';
 foreach($plans as $p)$out.='<option value="'.h($p['id']).'"'.((int)$p['id']===$id?' selected':'').'>'.h($p['anio'].' — '.$p['nombre']).'</option>';
 $out.='</select></label><button>Consultar</button></form><p>Las versiones conservan la estructura y los pesos al momento de la edición. No incluyen notas ni permiten restaurar o modificar evaluaciones.</p>';
 $rows=q($db,"SELECT a.id,a.creado_en,u.nombre,JSON_UNQUOTE(JSON_EXTRACT(a.detalle,'$.revision')) revision FROM pme_auditoria a LEFT JOIN pme_usuarios u ON u.id=a.usuario_id WHERE a.accion='poa_version115' AND a.entidad='pme_planes' AND a.entidad_id=? ORDER BY a.id DESC LIMIT 100",[(string)$id])->fetchAll();
 $out.='<div class="d31scroll"><table><thead><tr><th>Revisión</th><th>Fecha</th><th>Responsable de captura</th><th>Acción</th></tr></thead><tbody>';
 foreach($rows as $r)$out.='<tr><td>'.h($r['revision']).'</td><td>'.h(substr($r['creado_en'],0,19)).'</td><td>'.h($r['nombre']??'Sistema').'</td><td><a class="p101edit" href="'.h(p114url(['mod'=>'versiones','plan'=>$id,'captura'=>$r['id']])).'">Consultar versión</a></td></tr>';
 if(!$rows)$out.='<tr><td colspan="4">Todavía no hay capturas. Se registrarán al crear o editar la estructura; las revisiones anteriores no se reconstruyen.</td></tr>';
 $out.='</tbody></table></div></section>';
 $out.=history118($db,$id);$capture=(int)p114get('captura');if($capture<=0)return $out;
 $raw=q($db,"SELECT detalle FROM pme_auditoria WHERE id=? AND accion='poa_version115' AND entidad='pme_planes' AND entidad_id=?",[$capture,(string)$id])->fetchColumn();if(!$raw)return $out;
 $v=json_decode($raw,true,512,JSON_THROW_ON_ERROR);$out.='<section class="panel"><h2>Revisión '.h($v['revision']).'</h2><p>'.h($v['unidad']).' · '.h($v['anio']).'</p><h3>Objetivo general</h3><p>'.h($v['objetivo_general']).'</p>';
 foreach(['objetivos'=>'Objetivos específicos','resultados'=>'Resultados','actividades'=>'Actividades','hitos'=>'Hitos','cortes'=>'Ponderaciones de cortes'] as $k=>$label){$out.='<h3>'.h($label).'</h3><div class="d31scroll"><table><tbody>';foreach(($k==='cortes'?$v['cortes']:$v['estructura'][$k]) as $r){$out.='<tr>';foreach($r as $key=>$value)$out.='<td><small>'.h(['id'=>'ID','nombre'=>'Descripción','objetivo_id'=>'Objetivo superior','resultado_id'=>'Resultado superior','actividad_id'=>'Actividad superior','metodo'=>'Modalidad','peso'=>'Peso (%)','corte'=>'Corte'][$key]??$key).'</small><br>'.h($value).'</td>';$out.='</tr>';}$out.='</tbody></table></div>';}
 if(isset($v['programacion'])){
 $out.='<h3>Programación prevista de esta revisión</h3><div class="d31scroll"><table><thead><tr><th>Compromiso</th><th>Responsable</th><th>Inicio previsto</th><th>Fin previsto</th></tr></thead><tbody>';
 foreach(['resultados','actividades','hitos'] as $level)foreach($v['estructura'][$level]??[] as $item){$dates=$v['programacion'][$level.'-'.$item['id']]??[];$out.='<tr><td>'.h(r5label($level).' · '.$item['nombre']).'</td><td>'.h($dates['responsable']??'Pendiente').'</td><td>'.h(r5date($dates['inicio']??'')).'</td><td>'.h(r5date($dates['fin']??'')).'</td></tr>';}
 $out.='</tbody></table></div>';
 }else $out.='<p>Esta captura anterior no conserva la programación prevista.</p>';
 return $out.'</section>';
}
