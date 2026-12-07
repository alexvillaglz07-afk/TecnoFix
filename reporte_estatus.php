<?php
// ------Reporte de seguimiento por estatus (se incluye desde modulo.php, modo 'rep')
// ------Botones por estado con su conteo: al presionar uno se filtra la tabla. Incluye "Abiertas" y "Atrasadas".
// ------Técnico: ve ÚNICAMENTE sus órdenes asignadas (no puede ver las de otros técnicos). Administrador / cajero: todas, con filtro por técnico.
$p=db(); $din=fn($n)=>$n===null?'—':'$'.number_format((float)$n,2);
$fecha=function($x){ $x=(string)$x; return (preg_match('/^\d{4}-\d{2}-\d{2}$/',$x) && strtotime($x))?$x:''; };
$d1=$fecha($_GET['desde']??''); $d2=$fecha($_GET['hasta']??''); if($d1&&$d2&&$d1>$d2){ [$d1,$d2]=[$d2,$d1]; }
$esTec=($rol==='tecnico');
$mias=$esTec?1:0;                                                    // ------El técnico siempre ve solo las suyas
$tec=$esTec?(int)$_SESSION['uid']:(int)($_GET['tec']??0);
$st=$_GET['st']??'';                                                  // ------'' todas · 'abiertas' · 'atrasadas' · id de estado

// ------Filtros base (fechas de recepción y técnico); el filtro de estado se aplica aparte para poder contar por botón
$w=['1']; $par=[];
if($d1){ $w[]='o.fechaRecepcion>=?'; $par[]=$d1.' 00:00:00'; }
if($d2){ $w[]='o.fechaRecepcion<?'; $par[]=date('Y-m-d',strtotime($d2.' +1 day')).' 00:00:00'; }
if($tec){ $w[]='o.tecnicoAsignadoId=?'; $par[]=$tec; }
$W=implode(' AND ',$w);
$atrasada="(e.esFinal=0 AND e.codigo<>'LISTO' AND o.fechaPrometida IS NOT NULL AND o.fechaPrometida<CURDATE())";

$q=$p->prepare("SELECT o.id,o.folio,o.fechaRecepcion,o.fechaPrometida,o.costoEstimado,o.costoFinal,o.estadoActualId,
  c.nombre cliente,c.telefono,CONCAT_WS(' ',d.tipo,d.marca,d.modelo) equipo,u.nombre tecnico,e.nombre estado,e.esFinal,e.codigo,
  $atrasada atrasada,
  DATEDIFF(NOW(),COALESCE((SELECT MAX(h.fechaHora) FROM HistorialEstadoOrden h WHERE h.ordenServicioId=o.id),o.fechaRecepcion)) dias
  FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId LEFT JOIN Cliente c ON c.id=o.clienteId
  LEFT JOIN Dispositivo d ON d.id=o.dispositivoId LEFT JOIN UsuarioInterno u ON u.id=o.tecnicoAsignadoId
  WHERE $W ORDER BY e.ordenVisual,o.fechaPrometida IS NULL,o.fechaPrometida,o.id DESC");
$q->execute($par); $todas=$q->fetchAll(PDO::FETCH_ASSOC);

$estados=$p->query('SELECT id,nombre,esFinal FROM EstadoOrden ORDER BY ordenVisual')->fetchAll(PDO::FETCH_ASSOC);
$cnt=['abiertas'=>0,'atrasadas'=>0]; foreach($estados as $x) $cnt[$x['id']]=0;
foreach($todas as $r){ $cnt[$r['estadoActualId']]=($cnt[$r['estadoActualId']]??0)+1; if(!$r['esFinal']) $cnt['abiertas']++; if($r['atrasada']) $cnt['atrasadas']++; }
$filas=array_values(array_filter($todas,function($r)use($st){
  if($st==='') return true; if($st==='abiertas') return !$r['esFinal']; if($st==='atrasadas') return (bool)$r['atrasada'];
  return (string)$r['estadoActualId']===(string)$st; }));

// ------Exportar a Excel (CSV) con los mismos filtros
if(($_GET['csv']??'')==='1'){
  header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="reporte_estatus_'.date('Ymd_His').'.csv"');
  $o=fopen('php://output','w'); fwrite($o,"\xEF\xBB\xBF");
  fputcsv($o,['Folio','Cliente','Teléfono','Equipo','Técnico','Estado','Recepción','Fecha prometida','Días en el estado','Atrasada','Costo estimado','Costo final']);
  foreach($filas as $r) fputcsv($o,[$r['folio'],$r['cliente'],$r['telefono'],$r['equipo'],$r['tecnico']?:'Sin asignar',$r['estado'],$r['fechaRecepcion'],$r['fechaPrometida'],$r['dias'],$r['atrasada']?'Sí':'No',$r['costoEstimado'],$r['costoFinal']]);
  exit;
}

top($s); verFlash();
// ------URL con los filtros actuales (para que los botones conserven fechas y técnico)
$url=function($cambios=[])use($m,$s,$d1,$d2,$tec,$mias,$esTec,$st){
  $q=['m'=>$m,'s'=>$s,'desde'=>$d1,'hasta'=>$d2,'st'=>$st]+($esTec?['mias'=>$mias]:['tec'=>$tec]);
  return 'modulo.php?'.http_build_query(array_filter(array_merge($q,$cambios),fn($v)=>$v!==''&&$v!==null));
};
$colores=['c1','c2','c3','c4','c5','c6','c7','c8'];
$clsEst=[]; foreach($estados as $i=>$x) $clsEst[$x['id']]=$colores[$i%8];   // ------Cada estado conserva su color en botones y en la tabla
$nomFiltro=$st===''?'Todas':($st==='abiertas'?'Abiertas':($st==='atrasadas'?'Atrasadas':(array_column($estados,'nombre','id')[$st]??'—')));
$subt=trim(($tec?(string)$p->query('SELECT nombre FROM UsuarioInterno WHERE id='.(int)$tec)->fetchColumn():'').(($d1||$d2)?(($tec?' · ':'').'Recibidas del '.($d1?date('d/m/Y',strtotime($d1)):'inicio').' al '.($d2?date('d/m/Y',strtotime($d2)):'hoy')):''));
?>
<div class="rep">
<div class="panel noimp"><form class="barra" method="get" action="modulo.php">
<input type="hidden" name="m" value="<?= e($m) ?>"><input type="hidden" name="s" value="<?= e($s) ?>"><input type="hidden" name="st" value="<?= e($st) ?>">
<div class="campos">
<label>Recibidas desde<input type="date" name="desde" value="<?= e($d1) ?>"></label>
<label>Hasta<input type="date" name="hasta" value="<?= e($d2) ?>"></label>
<?php if($esTec): ?><div class="nota">Solo se muestran tus órdenes asignadas</div>
<?php else: ?><label>Técnico<select name="tec"><option value="0">Todos</option><?php foreach(opts('UsuarioInterno','nombre',"rol='tecnico'") as $k=>$l): ?><option value="<?= $k ?>"<?= $k==$tec?' selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></label><?php endif; ?>
</div>
<div class="acciones">
<button class="btn pri">Aplicar</button>
<a class="btn" href="<?= e($base) ?>">Limpiar</a>
<a class="btn" href="<?= e($url(['csv'=>'1'])) ?>">Exportar CSV</a>
<button type="button" class="btn" onclick="print()">Imprimir</button>
</div></form></div>

<div class="panel">
<div class="enc"><h2>Seguimiento por estatus</h2><?php if($subt!==''): ?><span class="sub"><?= e($subt) ?></span><?php endif; ?></div>
<?php /* ------Botones de estatus: cada uno muestra cuántas órdenes hay y filtra la tabla al presionarlo */ ?>
<div class="chips noimp" role="group" aria-label="Filtrar por estatus">
<a class="chip k0<?= $st===''?' on':'' ?>" href="<?= e($url(['st'=>''])) ?>"><span>Todas</span><b><?= count($todas) ?></b></a>
<a class="chip k1<?= $st==='abiertas'?' on':'' ?>" href="<?= e($url(['st'=>'abiertas'])) ?>"><span>Abiertas</span><b><?= $cnt['abiertas'] ?></b></a>
<a class="chip alerta<?= $st==='atrasadas'?' on':'' ?>" href="<?= e($url(['st'=>'atrasadas'])) ?>"><span>Atrasadas</span><b><?= $cnt['atrasadas'] ?></b></a>
<?php foreach($estados as $x): ?><a class="chip <?= $clsEst[$x['id']] ?><?= (string)$st===(string)$x['id']?' on':'' ?>" href="<?= e($url(['st'=>$x['id']])) ?>"><span><?= e($x['nombre']) ?></span><b><?= (int)$cnt[$x['id']] ?></b></a><?php endforeach; ?>
</div>
<p class="cnt">Mostrando <b><?= e($nomFiltro) ?></b> · <?= count($filas) ?> orden(es). Se consideran atrasadas las órdenes abiertas cuya fecha prometida ya pasó.</p>
<?php if(!$filas): ?><p class="vacio">No hay órdenes con este filtro.</p><?php else: ?>
<input type="search" class="noimp" id="rbus" placeholder="Buscar en esta tabla: folio, cliente, equipo…">
<div class="tw"><table class="t" id="rtab"><thead><tr><th>Folio</th><th>Cliente</th><th>Teléfono</th><th>Equipo</th><th>Técnico</th><th>Estado</th><th>Recepción</th><th>Prometida</th><th class="num">Días en estado</th><th class="num">Costo</th><th class="noimp ctr">Acciones</th></tr></thead><tbody>
<?php foreach($filas as $r): $verTk=in_array($rol,['administrador','cajero']); $verEst=puedeEstado($r['id']); ?><tr class="<?= $r['atrasada']?'atr':'' ?>">
<td><b><?= e($r['folio']) ?></b></td><td><?= e($r['cliente']) ?></td><td><?= e($r['telefono']) ?></td><td><?= e($r['equipo']) ?></td><td><?= e($r['tecnico']?:'Sin asignar') ?></td>
<td><span class="est <?= $clsEst[$r['estadoActualId']]??'' ?>"><i></i><?= e($r['estado']) ?></span><?= $r['atrasada']?'<span class="tag">Atrasada</span>':'' ?></td>
<td><?= e(date('d/m/Y',strtotime($r['fechaRecepcion']))) ?></td><td><?= $r['fechaPrometida']?e(date('d/m/Y',strtotime($r['fechaPrometida']))):'—' ?></td>
<td class="num"><?= (int)$r['dias'] ?></td><td class="num"><?= $din($r['costoFinal']??$r['costoEstimado']) ?></td>
<td class="noimp ac"><div class="grupo"><?php if($verTk): ?><a class="btn sm" href="ticket.php?t=orden&id=<?= (int)$r['id'] ?>">Ticket</a><?php endif; ?><?php if($verEst): ?><a class="btn sm" href="modulo.php?m=<?= urlencode('Órdenes de servicio') ?>&s=<?= urlencode('Seguimiento y estados') ?>&est=<?= (int)$r['id'] ?>">Estado</a><?php endif; ?><?php if(!$verTk && !$verEst): ?><span class="nota">—</span><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<script>document.getElementById('rbus').oninput=function(){const n=this.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'');
document.querySelectorAll('#rtab tbody tr').forEach(tr=>tr.hidden=n&&!tr.textContent.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').includes(n));};</script>
<?php endif; ?></div>
</div>
<?php bottom();
