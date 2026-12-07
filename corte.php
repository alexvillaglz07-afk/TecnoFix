<?php
// (Se incluye desde modulo.php) Corte de caja: cuánto se cobró y cuánto se ganó.
// Administrador: todo (productos + reparaciones + ganancia + por cajero). Cajero: solo sus propias ventas, sin costos ni ganancia.
$p=db(); $din=fn($n)=>'$'.number_format((float)$n,2);
$fecha=function($x,$def){ $x=(string)$x; return (preg_match('/^\d{4}-\d{2}-\d{2}$/',$x) && strtotime($x))?$x:$def; };
$hoy=date('Y-m-d'); $d1=$fecha($_GET['desde']??'',$hoy); $d2=$fecha($_GET['hasta']??'',$hoy); if($d1>$d2){ [$d1,$d2]=[$d2,$d1]; }
$ini=$d1.' 00:00:00'; $fin=date('Y-m-d',strtotime($d2.' +1 day')).' 00:00:00'; $rng=[$ini,$fin];
$cajId=$esAdmin?(int)($_GET['cajero']??0):(int)$_SESSION['uid'];   // el cajero solo ve lo suyo
$fc=$cajId?' AND v.usuarioInternoId='.$cajId:'';
$q=function($sql,$par=[]) use($p){ $s=$p->prepare($sql); $s->execute($par); return $s; };

// ventas de productos (las devueltas no cuentan)
$vp=$q("SELECT COUNT(*) n,COALESCE(SUM(v.subtotal),0) sub,COALESCE(SUM(v.descuento),0) des,COALESCE(SUM(v.total),0) tot FROM Venta v WHERE v.estado<>'devuelta' AND v.fecha>=? AND v.fecha<?$fc",$rng)->fetch(PDO::FETCH_ASSOC);
$dev=$q("SELECT COUNT(*) n,COALESCE(SUM(v.total),0) tot FROM Venta v WHERE v.estado='devuelta' AND v.fecha>=? AND v.fecha<?$fc",$rng)->fetch(PDO::FETCH_ASSOC);
$costoP=(float)$q("SELECT COALESCE(SUM(d.cantidad*a.costoUnitario),0) FROM DetalleVenta d JOIN Venta v ON v.id=d.ventaId JOIN Articulo a ON a.id=d.articuloId WHERE v.estado<>'devuelta' AND v.fecha>=? AND v.fecha<?$fc",$rng)->fetchColumn();

// reparaciones cobradas (orden en estado final que no sea cancelada, por fecha de cierre) — solo administrador
$verR=$esAdmin && !$cajId; $nR=0; $totR=0; $costoR=0; $sinFinal=0; $porCaj=[];
if($verR){
  $w="e.esFinal=1 AND e.codigo<>'CANCELADO' AND o.fechaCierre>=? AND o.fechaCierre<?";
  $r=$q("SELECT COUNT(*) n,COALESCE(SUM(COALESCE(o.costoFinal,o.costoEstimado,0)),0) tot,COALESCE(SUM(o.costoFinal IS NULL),0) sf FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $w",$rng)->fetch(PDO::FETCH_ASSOC);
  $nR=(int)$r['n']; $totR=(float)$r['tot']; $sinFinal=(int)$r['sf'];
  $costoR=(float)$q("SELECT COALESCE(SUM(r.cantidad*r.costoUnitario),0) FROM RefaccionUsada r JOIN OrdenServicio o ON o.id=r.ordenServicioId JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $w",$rng)->fetchColumn();
  $porCaj=$q("SELECT u.nombre,COUNT(*) n,SUM(v.total) tot FROM Venta v LEFT JOIN UsuarioInterno u ON u.id=v.usuarioInternoId WHERE v.estado<>'devuelta' AND v.fecha>=? AND v.fecha<? GROUP BY v.usuarioInternoId,u.nombre ORDER BY tot DESC",$rng)->fetchAll(PDO::FETCH_ASSOC);
}
$totP=(float)$vp['tot']; $total=$totP+$totR; $gP=$totP-$costoP; $gR=$totR-$costoR; $gan=$gP+$gR;

top($s); verFlash();
$nombreCaj=$cajId?(string)$q('SELECT nombre FROM UsuarioInterno WHERE id=?',[$cajId])->fetchColumn():'';
?>
<div class="panel noimp"><form class="bus" method="get" action="modulo.php">
<input type="hidden" name="m" value="<?= e($_GET['m']??'') ?>"><input type="hidden" name="s" value="<?= e($_GET['s']??'') ?>">
<label>Desde <input type="date" name="desde" value="<?= e($d1) ?>" style="width:auto"></label>
<label>Hasta <input type="date" name="hasta" value="<?= e($d2) ?>" style="width:auto"></label>
<?php if($esAdmin): ?><label>Cajero <select name="cajero" style="width:auto"><option value="0">Todos</option><?php foreach(opts('UsuarioInterno','nombre',"rol IN ('administrador','cajero')") as $k=>$l): ?><option value="<?= $k ?>"<?= $k==$cajId?' selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<button>Ver corte</button><a class="mini" href="<?= e($base) ?>">Hoy</a><button type="button" onclick="print()">🖨️ Imprimir</button></form></div>

<div class="panel"><h2>💵 Corte de caja · <?= $d1===$d2?e($d1):e($d1).' al '.e($d2) ?><?= $nombreCaj?' · '.e($nombreCaj):'' ?></h2>
<div class="kpis">
<div class="kpi"><span>Total cobrado</span><b><?= $din($total) ?></b></div>
<?php if($esAdmin): ?><div class="kpi"><span>📈 Ganancia aprox.</span><b><?= $din($gan) ?></b></div><?php endif; ?>
</div>
<div class="tw"><table class="t"><thead><tr><th>Concepto</th><th class="num">Cobrado</th></tr></thead><tbody>
<tr><td>🛒 Ventas de productos (<?= (int)$vp['n'] ?>)</td><td class="num"><?= $din($totP) ?></td></tr>
<?php if($verR): ?><tr><td>🛠️ Reparaciones cobradas (<?= $nR ?>)</td><td class="num"><?= $din($totR) ?></td></tr><?php endif; ?>
<tr><td><b>Total</b></td><td class="num"><b><?= $din($total) ?></b></td></tr></tbody></table></div></div>

<div class="panel"><h2>🛒 Ventas de productos</h2><div class="tw"><table class="t"><tbody>
<tr><td>Ventas realizadas</td><td class="num"><?= (int)$vp['n'] ?></td></tr>
<tr><td>Subtotal</td><td class="num"><?= $din($vp['sub']) ?></td></tr><tr><td>Descuentos</td><td class="num">-<?= $din($vp['des']) ?></td></tr>
<tr><td><b>Total vendido</b></td><td class="num"><b><?= $din($totP) ?></b></td></tr>
<?php if($esAdmin): ?><tr><td>Costo de los artículos</td><td class="num">-<?= $din($costoP) ?></td></tr><tr><td><b>Ganancia en productos</b></td><td class="num"><b><?= $din($gP) ?></b></td></tr><?php endif; ?>
<tr><td>Ventas devueltas (no se suman)</td><td class="num"><?= (int)$dev['n'] ?> · <?= $din($dev['tot']) ?></td></tr>
</tbody></table></div></div>

<?php if($verR): ?>
<div class="panel"><h2>🛠️ Reparaciones cobradas</h2>
<p class="cnt">Cuentan las órdenes que quedaron en estado final (sin contar canceladas) con fecha de cierre dentro del rango. Se toma el costo final; si falta, el estimado.</p>
<div class="tw"><table class="t"><tbody>
<tr><td>Órdenes cerradas</td><td class="num"><?= $nR ?></td></tr>
<tr><td><b>Ingreso por reparaciones</b></td><td class="num"><b><?= $din($totR) ?></b></td></tr>
<tr><td>Costo de refacciones usadas</td><td class="num">-<?= $din($costoR) ?></td></tr>
<tr><td><b>Ganancia en reparaciones</b></td><td class="num"><b><?= $din($gR) ?></b></td></tr>
</tbody></table></div>
<?php if($sinFinal): ?><p class="flash no"><?= $sinFinal ?> orden(es) cerrada(s) no tienen <b>costo final</b>; se usó el costo estimado. Complétalo en Órdenes de servicio → Seguimiento → Modificar.</p><?php endif; ?></div>

<div class="panel"><h2>👤 Ventas por cajero</h2><?php if(!$porCaj): ?><p class="vacio">Sin ventas en este rango.</p><?php else: ?><div class="tw"><table class="t"><thead><tr><th>Cajero</th><th class="num">Ventas</th><th class="num">Total</th></tr></thead><tbody>
<?php foreach($porCaj as $r): ?><tr><td><?= e($r['nombre']?:'—') ?></td><td class="num"><?= (int)$r['n'] ?></td><td class="num"><?= $din($r['tot']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php endif; ?>
<?php if($esAdmin): ?><p class="cnt">La ganancia es aproximada: usa el costo <i>actual</i> de cada artículo (no el que tenía al venderse) y no incluye gastos como renta o sueldos.</p><?php endif; ?>
<?php bottom();
