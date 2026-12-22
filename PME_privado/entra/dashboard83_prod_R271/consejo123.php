<?php
declare(strict_types=1);
// Informe de planificación: no requiere ponderaciones ni incluye ejecución real.
function r13plans(array $plans,int $year,array $scope,bool $admin):array{
 $out=[];foreach($plans as $p){if((int)$p['anio']!==$year||(!$admin&&!isset($scope[(int)$p['unidad_id']])))continue;$out[(int)$p['id']]=$p;}return $out;
}
function r13section(string $title,array $head,array $rows):array{return ['title'=>$title,'head'=>$head,'rows'=>$rows];}
function r13payload(PDO $db,array $u,bool $admin,int $year,array $t):array{
 if($db->query('SELECT DATABASE()')->fetchColumn()!==PME_DB_NAME)throw new DomainException('Base no autorizada.');
 if($admin)p113guard($db,$u);
 if(!isset(m77read($db)[$year]))throw new DomainException('Ejercicio no disponible.');
 $plans=r13plans(e94plans($db,$u,$admin),$year,$u['scope']??[],$admin);
 if(!$plans)throw new DomainException('No hay POA propios autorizados para este ejercicio.');
 $paper=read118($db,'inst_papel118');$sections=[];$summary=[];$counts=[0,0,0];$total=b9zero();$chart=[];
 foreach($plans as $id=>$selection){
  $p=p84plan($db,$id);if((int)$p['anio']!==$year||(int)$p['unidad_id']!==(int)$selection['unidad_id']||!(int)$p['activo'])throw new DomainException('El alcance cambió. Recargue la consulta.');
  $d=p84rows($db,$id);$state=read118($db,'inst_tiempo118_'.$id);$budget=b9totals($d,b9read($db,$id));$s=$budget['general'][0];$total=b9merge($total,$s);
  $n=array_map(fn($k)=>count($d[$k]),['objetivos','resultados','actividades']);foreach($n as $i=>$v)$counts[$i]+=$v;
  $summary[]=array_merge([$p['unidad']],array_map('strval',$n),[b9plannedText($s)]);
  $chart[]=['name'=>$p['unidad'],'amount'=>$s['previsto'],'known'=>$s['programadas']>0,'partial'=>$s['programadas']<$s['n']];
  $key='poa_'.$id;$sections[$key.'_general']=r13section('PLAN OPERATIVO ANUAL · '.$p['unidad'],['Objetivo general','Presupuesto previsto'],[[$p['objetivo_general'],b9plannedText($s)]]);
  $rows=[];$oi=0;foreach($d['objetivos'] as $o){$oi++;$ri=0;$rows[]=['OE'.$oi.' · '.$o['nombre'],'—',b9plannedText($budget['objetivos'][$o['id']]),'—'];
   foreach($d['resultados'] as $r){if((int)$r['objetivo_id']!==(int)$o['id'])continue;$ri++;$ai=0;$v=$state['items']['resultados-'.$r['id']]??[];$rows[]=['R'.$oi.'.'.$ri.' · '.$r['nombre'],r5range($v,'inicio','fin'),b9plannedText($budget['resultados'][$r['id']]),$v['responsable']??'Pendiente'];
    foreach($d['actividades'] as $a){if((int)$a['resultado_id']!==(int)$r['id'])continue;$ai++;$v=$state['items']['actividades-'.$a['id']]??[];$rows[]=['A'.$oi.'.'.$ri.'.'.$ai.' · '.$a['nombre'],r5range($v,'inicio','fin'),b9plannedText($budget['actividades'][$a['id']]),$v['responsable']??'Pendiente'];
    }
   }
  }
  $sections[$key.'_estructura']=r13section('Matriz de planificación · subtotales por nivel (no sumar entre niveles)',['Objetivos, resultados y actividades','Fechas previstas','Presupuesto previsto','Responsable'],$rows);
  $rows=[];foreach(q($db,"SELECT i.categoria,i.nombre,COALESCE(a.nombre,r.nombre,o.nombre) elemento FROM pme_indicadores_vinculos v JOIN pme_indicadores i ON i.id=v.indicador_id LEFT JOIN pme_actividades a ON a.id=v.actividad_id LEFT JOIN pme_resultados r ON r.id=COALESCE(v.resultado_id,a.resultado_id) JOIN pme_objetivos o ON o.id=COALESCE(v.objetivo_id,r.objetivo_id) WHERE o.plan_id=? ORDER BY i.categoria,i.nombre",[$id])->fetchAll() as $r)$rows[]=[$r['categoria'],$r['nombre'],$r['elemento']];
  $sections[$key.'_indicadores']=r13section('Indicadores vinculados',['Categoría','Indicador','Compromiso'],$rows);
 }
 $summary[]=array_merge(['TOTAL (POA propios)'],array_map('strval',$counts),[b9plannedText($total)]);
 $sections=['resumen'=>r13section('Resumen ejecutivo por unidad',['Unidad','OE','Res.','Act.','Presupuesto previsto'], $summary)]+$sections;
 $sections['aprobacion']=r13section('Presentación para aprobación',['Referencia','Registro del Consejo'],[['Resolución / acta','________________________________'],['Fecha de aprobación','________________________________'],['Firmas autorizadas','________________________________']]);
 $t['titulo']=count($plans)>1?'Plan operativo anual consolidado':'Plan operativo anual';$t['subtitulo']=$admin?'Propuesta de planificación para aprobación del Consejo':'Planificación del alcance autorizado';
 return ['kind'=>'consejo','template'=>$t,'scope'=>'Ejercicio '.$year.' · '.count($plans).' POA propios autorizados · '.($admin?'Alcance institucional':'Alcance autorizado del usuario'),'date'=>today118(),'sections'=>$sections,'name'=>$u['nombre'],'profile'=>[],'paper'=>$paper['data']??null,'chart'=>$chart,'total'=>b9plannedText($total),'count'=>count($plans)];
}
function r13render(PDO $db,array $u,bool $admin,int $year):string{
 $templates=array_filter(read118($db,'inst_pdf118'),fn($t)=>!empty($t['activa'])&&($admin||!empty($t['compartir'])));
 if(!$templates)$templates=['consejo'=>base118()];
 $tid=p114get('plantilla');$t=$templates[$tid]??reset($templates);$selected=isset($templates[$tid])?$tid:array_key_first($templates);
 ob_start();?><header class="pme-heading"><div class="pme-eyebrow">Consolidación gerencial · Planificación</div><h1>Generar POA PDF</h1><p>Documento de planificación para aprobación. No registra aprobaciones ni modifica los POA.</p></header><section class="panel"><form id="r14filters" class="p114filters" method="get" action="/auth/index.php"><input type="hidden" name="ambiente" value="produccion"><input type="hidden" name="mod" value="consolidacion"><input type="hidden" name="consejo" value="1"><label>Ejercicio<select name="anio"><?php foreach(m77read($db) as $y=>$v):?><option value="<?=h($y)?>" <?=$year===$y?'selected':''?>><?=h($y)?></option><?php endforeach;?></select></label><label>Presentación institucional<select name="plantilla"><?php foreach($templates as $k=>$v):?><option value="<?=h($k)?>" <?=$selected===$k?'selected':''?>><?=h($v['titulo'])?></option><?php endforeach;?></select></label><noscript><button>Consultar</button></noscript></form>
 <?php try{$payload=r13payload($db,$u,$admin,$year,$t);$encoded=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);?><div class="r7cards"><div><small>POA incluidos</small><strong><?=h($payload['count'])?></strong></div><div><small>Presupuesto previsto</small><strong><?=h($payload['total'])?></strong></div><div><small>Presentación</small><strong><?=empty($payload['paper'])?'Sin membrete configurado':'Membrete institucional'?></strong></div></div><?=r5css()?>
 <style>#build118 [hidden]{display:none!important}</style><div id="build118" data-direct="1" data-report="<?=h($encoded)?>"><p>Incluye todos los POA propios activos del ejercicio dentro de su alcance. Los presupuestos pendientes se identifican; no se suman niveles superiores. El contenido de planificación es fijo; se reutilizan márgenes, orientación, encabezado y pie de la plantilla.</p><div hidden><?php foreach($payload['sections'] as $key=>$s):?><input type="checkbox" name="<?=h($key)?>" checked><?php endforeach;?></div><label>Orientación horizontal <input type="checkbox" name="landscape" <?=!empty($t['horizontal'])?'checked':''?>></label><textarea hidden></textarea><div class="p116tools" style="gap:12px;flex-wrap:wrap"><span role="status" aria-live="polite"></span><button type="button" data-preview>Vista previa</button><button type="button" class="p100primary" data-download>Descargar PDF</button><a class="p116export" target="_blank" rel="noopener" hidden> Abrir PDF generado</a><a class="p116export" download="POA-Consejo-<?=h($year)?>.pdf" hidden>Descarga alternativa</a></div></div>
 <?php }catch(Throwable $e){error_log('PME consejo: '.get_class($e));?><p role="alert"><?=h($e instanceof DomainException?$e->getMessage():'No se pudo preparar el informe completo. Consulte al administrador.')?></p><?php }?></section><?php return ob_get_clean();
}
