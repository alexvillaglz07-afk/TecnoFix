<?php
// (Se incluye desde modulo.php) Nueva venta con ticket · Consultar / modificar / eliminar ventas
$p=db(); $conCli='CONCAT(nombre," - ",telefono)';
asegurarEsquema();   // ------Crea las columnas de descuento por porcentaje si la base aún no las tiene

// ------Calcula un descuento: tipo '%' (porcentaje sobre $base) o '$' (monto fijo). Devuelve [monto en pesos, porcentaje o null]
function calcDescuento($tipo,$valor,$base,$que){
  $valor=max(0,(float)$valor); $base=round((float)$base,2);
  if($tipo==='%'){
    if($valor>100) throw new Exception("El porcentaje de descuento $que no puede ser mayor a 100%.");
    return [round($base*$valor/100,2),$valor>0?round($valor,2):null];
  }
  $valor=round($valor,2);
  if($valor>$base) throw new Exception("El descuento $que no puede ser mayor a $".number_format($base,2).'.');
  return [$valor,null];
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  chk(); $acc=$_POST['accion']??'';
  try{
    if($acc==='venta' && $modo==='vnueva'){
      // ------Cada renglón conserva su propio descuento (en $ o en %); la existencia se valida sumando por artículo
      $lin=[]; $porArt=[];
      foreach(($_POST['art']??[]) as $i=>$a){
        $a=(int)$a; $c=(int)($_POST['cant'][$i]??0);
        if($a>0&&$c>0){ $lin[]=[$a,$c,($_POST['dtipo'][$i]??'$')==='%'?'%':'$',(float)($_POST['dval'][$i]??0)]; $porArt[$a]=($porArt[$a]??0)+$c; }
      }
      if(!$lin) throw new Exception('Agrega al menos un artículo con cantidad válida.');
      $cli=(int)($_POST['clienteId']??0)?:null; $det=[]; $sub=0; $descLin=0; $info=[];
      $p->beginTransaction();
      foreach($porArt as $a=>$c){
        $q=$p->prepare('SELECT nombre,precioVenta,existenciaActual FROM Articulo WHERE id=? AND activo=1 FOR UPDATE'); $q->execute([$a]); $r=$q->fetch(PDO::FETCH_ASSOC);
        if(!$r) throw new Exception('Uno de los artículos ya no está disponible.');
        if($r['existenciaActual']<$c) throw new Exception('Existencia insuficiente de «'.$r['nombre'].'» (hay '.$r['existenciaActual'].').');
        $info[$a]=$r;
      }
      foreach($lin as [$a,$c,$dt,$dv]){
        $pu=(float)$info[$a]['precioVenta']; $bruto=round($pu*$c,2);
        [$ld,$lp]=calcDescuento($dt,$dv,$bruto,'de «'.$info[$a]['nombre'].'»');   // ------Descuento de un solo producto
        $det[]=[$a,$c,$pu,round($bruto-$ld,2),$ld,$lp]; $sub+=$bruto; $descLin+=$ld;
      }
      $sub=round($sub,2); $descLin=round($descLin,2);
      // ------Descuento general: en pesos o en porcentaje del total (ya con los descuentos por producto aplicados)
      [$dg,$gp]=calcDescuento(($_POST['gtipo']??'$')==='%'?'%':'$',$_POST['gval']??0,$sub-$descLin,'general');
      $desc=round($descLin+$dg,2); $total=round($sub-$desc,2);
      $p->prepare('INSERT INTO Venta (usuarioInternoId,clienteId,folio,fecha,subtotal,descuento,descuentoPorcentaje,total,estado) VALUES (?,?,?,NOW(),?,?,?,?,?)')
        ->execute([$_SESSION['uid'],$cli,'',$sub,$desc,$gp,$total,'pagada']);
      $id=(int)$p->lastInsertId(); $folio='V-'.str_pad($id,4,'0',STR_PAD_LEFT);
      $p->prepare('UPDATE Venta SET folio=? WHERE id=?')->execute([$folio,$id]);
      foreach($det as [$a,$c,$pu,$st,$ld,$lp]){
        $p->prepare('INSERT INTO DetalleVenta (ventaId,articuloId,cantidad,precioUnitario,subtotal,descuento,descuentoPorcentaje) VALUES (?,?,?,?,?,?,?)')->execute([$id,$a,$c,$pu,$st,$ld,$lp]);
      }
      foreach($porArt as $a=>$c) mueveStock($p,$a,-$c,'Venta',$folio);
      $p->commit(); bit('Alta','Venta',$id,'Venta '.$folio.' por $'.number_format($total,2).($desc>0?' (descuento $'.number_format($desc,2).')':''));
      redir('ticket.php?t=venta&id='.$id);
    }elseif($acc==='editar' && $esAdmin){
      $id=(int)($_POST['id']??0); $q=$p->prepare('SELECT subtotal,estado FROM Venta WHERE id=?'); $q->execute([$id]); $vv=$q->fetch(PDO::FETCH_ASSOC);
      if(!$vv) throw new Exception('La venta ya no existe.');
      if($vv['estado']==='devuelta') throw new Exception('Una venta devuelta ya no se puede modificar.');
      // ------Al modificar solo cambia el descuento general; los descuentos por producto se conservan
      $q=$p->prepare('SELECT COALESCE(SUM(descuento),0) FROM DetalleVenta WHERE ventaId=?'); $q->execute([$id]); $descLin=round((float)$q->fetchColumn(),2);
      $sub=(float)$vv['subtotal'];
      [$dg,$gp]=calcDescuento(($_POST['gtipo']??'$')==='%'?'%':'$',$_POST['gval']??0,$sub-$descLin,'general');
      $desc=round($descLin+$dg,2);
      $p->prepare('UPDATE Venta SET clienteId=?,descuento=?,descuentoPorcentaje=?,total=? WHERE id=?')->execute([((int)($_POST['clienteId']??0))?:null,$desc,$gp,round($sub-$desc,2),$id]);
      bit('Modificación','Venta',$id,'Modificación de venta #'.$id); flash(true,'Venta actualizada.');
    }elseif($acc==='devolver' && modoDevolver()){
      $id=(int)($_POST['id']??0); $autoriza=null;
      if(modoDevolver()==='directo'){   // ------Administrador: confirma con su propia contraseña
        $h=$p->prepare('SELECT hashContrasena FROM UsuarioInterno WHERE id=? AND activo=1'); $h->execute([$_SESSION['uid']]);
        if(!password_verify((string)($_POST['clave']??''),(string)$h->fetchColumn())) throw new Exception('Contraseña incorrecta: la devolución no se realizó.');
      }else $autoriza=autorizarAdmin($_POST['clave']??'');   // ------Cajero: necesita la contraseña de un administrador
      $p->beginTransaction();
      $q=$p->prepare('SELECT folio,estado FROM Venta WHERE id=? FOR UPDATE'); $q->execute([$id]); $vv=$q->fetch(PDO::FETCH_ASSOC);
      if(!$vv) throw new Exception('La venta ya no existe.');
      if($vv['estado']==='devuelta') throw new Exception('Esta venta ya fue devuelta.');
      $q=$p->prepare('SELECT articuloId,cantidad FROM DetalleVenta WHERE ventaId=?'); $q->execute([$id]);
      foreach($q->fetchAll(PDO::FETCH_ASSOC) as $x) mueveStock($p,$x['articuloId'],$x['cantidad'],'Devolución de venta',$vv['folio']);
      $p->prepare('UPDATE Venta SET estado=? WHERE id=?')->execute(['devuelta',$id]);
      $p->commit(); bit('Devolución','Venta',$id,'Venta '.$vv['folio'].' devuelta; inventario regresado'.($autoriza?' · Autorizó el administrador '.$autoriza.' · solicitó '.$_SESSION['nombre']:''));
      flash(true,'Venta '.$vv['folio'].' marcada como DEVUELTA y los artículos regresaron al inventario. El registro se conserva.');
    }
  }catch(Exception $x){
    if($p->inTransaction()) $p->rollBack();
    if($acc==='devolver') $irA=$base.'&dev='.(int)($_POST['id']??0).'#devolucion';   // vuelve al mismo cuadro para reintentar
    flash(false,($x instanceof PDOException)?errBD($x):$x->getMessage());
  }
  redir($irA??$base);
}

top($s); verFlash();
$din=fn($n)=>'$'.number_format((float)$n,2);
$pct=fn($n)=>rtrim(rtrim(number_format((float)$n,2),'0'),'.').'%';   // ------Formato de porcentaje: 10% · 12.5%
if($modo==='vnueva'){
  $arts=$p->query('SELECT id,sku,nombre,precioVenta precio,existenciaActual stock FROM Articulo WHERE activo=1 AND existenciaActual>0 ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
  foreach($arts as &$a){ $a['precio']=(float)$a['precio']; $a['stock']=(int)$a['stock']; } unset($a);
  if(!$arts){ echo '<div class="panel">No hay artículos activos con existencia. Primero registra artículos o entradas en <b>Inventario</b>.</div>'; bottom(); exit; }
  ?>
<div class="panel"><h2>➕ Nueva venta</h2>
<form method="post" action="<?= e($base) ?>" id="vf" data-confirm-titulo="Confirmar venta" data-confirm-boton="💰 Sí, registrar venta"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="accion" value="venta">
<div class="fg"><div><label>Cliente (opcional)</label><select name="clienteId" id="vcli"><option value="">Público general</option>
<?php foreach(opts('Cliente',$conCli) as $k=>$l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div></div>
<?php /* ------Columna nueva "Descuento": cada producto puede llevar descuento en pesos o en porcentaje */ ?>
<div class="tw"><table class="t vl" id="lin"><thead><tr><th>Artículo</th><th>Cantidad</th><th>Precio</th><th>Descuento</th><th>Subtotal</th><th></th></tr></thead><tbody></tbody></table></div>
<button type="button" class="mini" id="add">+ Agregar artículo</button>
<?php /* ------Descuento general: en pesos o en porcentaje del total */ ?>
<div class="fg" style="margin-top:14px"><div><label for="gval">Descuento general</label>
<div class="dsc"><select name="gtipo" id="gtipo" aria-label="Tipo de descuento general"><option value="$">$ Pesos</option><option value="%">% Porcentaje</option></select><input type="number" step="0.01" min="0" name="gval" id="gval" value="0"></div>
<p class="cnt">Se aplica sobre el total, después de los descuentos por producto.</p></div>
<div><p>Subtotal: <b id="sub">$0.00</b></p><p id="rdl" class="cnt">Descuento en productos: <b id="dl">-$0.00</b></p><p id="rdg" class="cnt">Descuento general: <b id="dg">-$0.00</b></p><p class="tot">Total: <span id="tot">$0.00</span></p></div></div>
<div class="acc"><button>💰 Registrar venta y generar ticket</button></div></form></div>
<script>
const ART=<?= json_encode($arts,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const tb=document.querySelector('#lin tbody'),$=s=>document.querySelector(s),money=n=>'$'+n.toFixed(2),r2=n=>Math.round(n*100)/100;
// ------Descuento en pesos de un importe: tipo '%' o '$' (nunca mayor al importe)
const descuento=(tipo,val,base)=>r2(tipo==='%'?base*Math.min(100,Math.max(0,val))/100:Math.min(Math.max(0,val),base));
function recalcula(){let sub=0,dl=0;const res=[];tb.querySelectorAll('tr').forEach(tr=>{const a=ART.find(x=>x.id==tr.querySelector('select[name="art[]"]').value),i=tr.querySelector('input[name="cant[]"]');
 const c=parseInt(i.value)||0,pu=a?a.precio:0,b=r2(pu*c),dt=tr.querySelector('.dt').value,dvI=tr.querySelector('.dv'),d=descuento(dt,parseFloat(dvI.value)||0,b);
 i.max=a?a.stock:'';dvI.max=dt==='%'?100:(b||'');
 tr.querySelector('.pu').textContent=a?money(pu):'';tr.querySelector('.st').innerHTML=a?(d>0?'<s class="cnt">'+money(b)+'</s> ':'')+money(b-d):'';sub+=b;dl+=d;
 if(a)res.push(c+' × '+a.nombre+(d>0?' (desc. '+(dt==='%'?(parseFloat(dvI.value)||0)+'%':money(d))+')':''));});
 sub=r2(sub);dl=r2(dl);const base=r2(sub-dl),gt=$('#gtipo').value,gv=parseFloat($('#gval').value)||0,dg=descuento(gt,gv,base),tot=r2(base-dg);
 $('#gval').max=gt==='%'?100:base;
 $('#sub').textContent=money(sub);$('#dl').textContent='-'+money(dl);$('#dg').textContent='-'+money(dg)+(gt==='%'&&gv>0?' ('+Math.min(100,gv)+'%)':'');
 $('#rdl').hidden=!dl;$('#rdg').hidden=!dg;$('#tot').textContent=money(tot);
 // ------Resumen que aparece en la ventana de confirmación antes de registrar la venta
 $('#vf').dataset.confirm='Cliente: '+$('#vcli').selectedOptions[0].text+'\n'+res.join('\n')+'\n\nSubtotal: '+money(sub)+(dl+dg>0?'\nDescuentos: -'+money(r2(dl+dg)):'')+'\nTOTAL: '+money(tot);}
function agrega(){const tr=document.createElement('tr'),s=document.createElement('select');s.name='art[]';s.required=true;s.add(new Option('— Selecciona —',''));
 ART.forEach(a=>s.add(new Option(a.nombre+' ('+a.sku+') · existencia '+a.stock,a.id)));
 const i=document.createElement('input');i.type='number';i.name='cant[]';i.min=1;i.value=1;i.required=true;
 // ------Descuento del renglón: selector $ / % y valor
 const dw=document.createElement('div');dw.className='dsc';const dt=document.createElement('select');dt.name='dtipo[]';dt.className='dt';dt.setAttribute('aria-label','Tipo de descuento');
 dt.add(new Option('$','$'));dt.add(new Option('%','%'));const dv=document.createElement('input');dv.type='number';dv.name='dval[]';dv.className='dv';dv.min=0;dv.step='0.01';dv.value=0;dw.append(dt,dv);
 const b=document.createElement('button');b.type='button';b.className='mini rojo';b.textContent='✕';b.title='Quitar artículo';
 // ------Confirmación antes de quitar un artículo ya elegido de la venta
 b.onclick=async()=>{if(tb.rows.length<=1)return;const a=ART.find(x=>x.id==s.value);
  if(a&&!(await tfConfirmar({titulo:'Quitar artículo',mensaje:'¿Quitar «'+a.nombre+'» de esta venta?',boton:'Sí, quitar',peligro:true})))return;tr.remove();recalcula();};
 [s,i,null,dw].forEach((x,k)=>{const td=document.createElement('td');if(k===2)td.className='pu';else td.append(x);tr.append(td);});
 const st=document.createElement('td');st.className='st';tr.append(st);
 const t=document.createElement('td');t.append(b);tr.append(t);tb.append(tr);s.onchange=i.oninput=dt.onchange=dv.oninput=recalcula;recalcula();}
$('#add').onclick=agrega;$('#gval').oninput=$('#gtipo').onchange=$('#vcli').onchange=recalcula;agrega();
</script>
<?php
}else{ // ---- consultar ventas ----
  $ver=(int)($_GET['ver']??0); $edit=(int)($_GET['edit']??0);
  if($ver){
    $q=$p->prepare('SELECT folio,fecha,subtotal,descuento,descuentoPorcentaje,total FROM Venta WHERE id=?'); $q->execute([$ver]); $v=$q->fetch(PDO::FETCH_ASSOC);
    if($v){
      $q=$p->prepare('SELECT a.nombre,a.sku,d.cantidad,d.precioUnitario,d.subtotal,d.descuento,d.descuentoPorcentaje FROM DetalleVenta d JOIN Articulo a ON a.id=d.articuloId WHERE d.ventaId=?'); $q->execute([$ver]);
      // ------Detalle con fecha/hora y columna de descuento por producto
      echo '<div class="panel" id="detalle"><h2>👁 Detalle de la venta '.e($v['folio']).'</h2><p class="cnt">📅 '.e(date('d/m/Y',strtotime($v['fecha']))).' · 🕒 '.e(date('h:i a',strtotime($v['fecha']))).'</p><div class="tw"><table class="t"><thead><tr><th>Artículo</th><th>SKU</th><th>Cant.</th><th>Precio</th><th>Descuento</th><th>Subtotal</th></tr></thead><tbody>';
      $dLin=0;
      foreach($q->fetchAll(PDO::FETCH_ASSOC) as $x){ $dLin+=(float)$x['descuento'];
        echo '<tr><td>'.e($x['nombre']).'</td><td>'.e($x['sku']).'</td><td>'.(int)$x['cantidad'].'</td><td>'.$din($x['precioUnitario']).'</td><td>'.((float)$x['descuento']>0?'-'.$din($x['descuento']).($x['descuentoPorcentaje']!==null?' ('.$pct($x['descuentoPorcentaje']).')':''):'—').'</td><td>'.$din($x['subtotal']).'</td></tr>'; }
      $dGen=(float)$v['descuento']-$dLin;
      echo '</tbody></table></div><p>Subtotal: '.$din($v['subtotal']).($dLin>0?' · Desc. productos: -'.$din($dLin):'').' · Desc. general: -'.$din($dGen).($v['descuentoPorcentaje']!==null?' ('.$pct($v['descuentoPorcentaje']).')':'').' · <span class="tot">Total: '.$din($v['total']).'</span></p>'
          .'<a class="mini" href="ticket.php?t=venta&id='.$ver.'">🧾 Ticket</a> <a class="mini" href="'.e($base).'">Cerrar</a></div>';
    }
  }
  if($edit && $esAdmin){
    $q=$p->prepare('SELECT folio,clienteId,subtotal,descuento,descuentoPorcentaje,estado FROM Venta WHERE id=?'); $q->execute([$edit]); $v=$q->fetch(PDO::FETCH_ASSOC);
    if($v && $v['estado']==='devuelta') echo '<div class="flash no">Una venta devuelta ya no se puede modificar.</div>';
    elseif($v){
      $q=$p->prepare('SELECT COALESCE(SUM(descuento),0) FROM DetalleVenta WHERE ventaId=?'); $q->execute([$edit]); $dLin=(float)$q->fetchColumn();
      $esPct=$v['descuentoPorcentaje']!==null; $gval=$esPct?(float)$v['descuentoPorcentaje']:round((float)$v['descuento']-$dLin,2);
      // ------Modificar venta: descuento general en pesos o en porcentaje + confirmación al guardar
      echo '<div class="panel" id="editar"><h2>✏️ Modificar venta '.e($v['folio']).'</h2><form method="post" action="'.e($base).'" data-confirm="¿Guardar los cambios de la venta '.e($v['folio']).'? El total se recalculará con el nuevo descuento." data-confirm-titulo="Modificar venta"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="editar"><input type="hidden" name="id" value="'.$edit.'"><div class="fg">'
          .'<div><label>Cliente</label><select name="clienteId"><option value="">Público general</option>';
      foreach(opts('Cliente',$conCli) as $k=>$l) echo '<option value="'.$k.'"'.($k==$v['clienteId']?' selected':'').'>'.e($l).'</option>';
      echo '</select></div><div><label>Descuento general — subtotal '.$din($v['subtotal']).($dLin>0?' (ya con -'.$din($dLin).' en productos)':'').'</label>'
          .'<div class="dsc"><select name="gtipo" aria-label="Tipo de descuento"><option value="$"'.($esPct?'':' selected').'>$ Pesos</option><option value="%"'.($esPct?' selected':'').'>% Porcentaje</option></select><input type="number" step="0.01" min="0" name="gval" value="'.e($gval).'"></div></div></div>'
          .'<p class="cnt">Los artículos de una venta no se editan; si hubo un error, haz una devolución (el inventario regresa y la venta queda como devuelta) y regístrala de nuevo.</p>'
          .'<div class="acc"><button>💾 Guardar cambios</button> <a class="mini" href="'.e($base).'">Cancelar</a></div></form></div>';
    }
  }
  $devId=(int)($_GET['dev']??0);
  if($devId && modoDevolver()){
    $q=$p->prepare('SELECT v.folio,v.fecha,v.total,v.estado,c.nombre cliente FROM Venta v LEFT JOIN Cliente c ON c.id=v.clienteId WHERE v.id=?'); $q->execute([$devId]); $dv=$q->fetch(PDO::FETCH_ASSOC);
    if($dv && $dv['estado']!=='devuelta'){
      $q=$p->prepare('SELECT a.nombre,d.cantidad FROM DetalleVenta d JOIN Articulo a ON a.id=d.articuloId WHERE d.ventaId=?'); $q->execute([$devId]);
      echo '<div class="modal" id="devolucion"><form class="mbox" method="post" action="'.e($base).'" autocomplete="off"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="devolver"><input type="hidden" name="id" value="'.$devId.'">'
          .'<h2>↩️ Devolución de la venta '.e($dv['folio']).'</h2><p class="cnt">'.e($dv['fecha']).' · '.e($dv['cliente']?:'Público general').' · Total '.$din($dv['total']).'</p>'
          .'<p>Regresarán al inventario:</p><ul>';
      foreach($q->fetchAll(PDO::FETCH_ASSOC) as $x) echo '<li>'.(int)$x['cantidad'].' × '.e($x['nombre']).'</li>';
      echo '</ul><p class="cnt">La venta no se borra: queda registrada como <b>DEVUELTA</b>.</p>'
          .'<label for="dclv">'.(modoDevolver()==='directo'?'Tu contraseña (para confirmar)':'Contraseña de un administrador (autorización)').' *</label><input id="dclv" type="password" name="clave" required autofocus autocomplete="new-password">'
          .'<div class="acc"><button>✅ Confirmar devolución</button> <a class="mini" href="'.e($base).'">Cancelar</a></div></form></div>'
          .'<script>addEventListener("keydown",function(e){if(e.key==="Escape")location.href='.json_encode($base).';});</script>';
    }
  }
  $rows=$p->query('SELECT v.id,v.folio,v.fecha,c.nombre cliente,u.nombre cajero,v.subtotal,v.descuento,v.descuentoPorcentaje,v.total,v.estado FROM Venta v LEFT JOIN Cliente c ON c.id=v.clienteId LEFT JOIN UsuarioInterno u ON u.id=v.usuarioInternoId ORDER BY v.id DESC LIMIT 5000')->fetchAll(PDO::FETCH_ASSOC);
  $items=[];
  foreach($rows as $r){
    $a='<a class="mini" href="'.e($base).'&ver='.$r['id'].'#detalle">👁 Ver</a><a class="mini" href="ticket.php?t=venta&id='.$r['id'].'">🧾 Ticket</a>';
    $dev=($r['estado']==='devuelta');
    if($esAdmin && !$dev) $a.='<a class="mini" href="'.e($base).'&edit='.$r['id'].'#editar">✏️ Modificar</a>';   // ------Modificar venta: solo administrador
    if(modoDevolver() && !$dev) $a.='<a class="mini rojo" href="'.e($base).'&dev='.$r['id'].'#devolucion">↩️ Devolución</a>';   // ------Cajero: con contraseña de administrador
    $items[]=['c'=>[$r['folio'],$r['fecha'],$r['cliente']?:'Público general',$r['cajero'],$din($r['subtotal']),$din($r['descuento']).($r['descuentoPorcentaje']!==null?' ('.$pct($r['descuentoPorcentaje']).')':''),$din($r['total']),$dev?'DEVUELTA':ucfirst((string)$r['estado'])],'a'=>$a,'k'=>$dev?'off':''];
  }
  verTabla(['Folio','Fecha','Cliente','Cajero','Subtotal','Descuento','Total','Estado'],$items,$base,true);
}
bottom();
