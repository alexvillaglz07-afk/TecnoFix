<?php
// Ticket para el cliente (venta u orden de servicio): se imprime o se envía por WhatsApp al número que se indique.
require_once 'lib.php';
if(!isset($_SESSION['uid'])){header('Location: login.php');exit;}
$rol=$_SESSION['rol']; $t=$_GET['t']??''; $id=(int)($_GET['id']??0); $p=db(); $din=fn($n)=>'$'.number_format((float)$n,2);
$tk=['datos'=>[],'items'=>[],'tot'=>[],'pie'=>'']; $tel=''; $volver='menu.php';
// ------Fecha y hora en el ticket: formato legible dd/mm/aaaa y hora de 12 h (ej. 30/11/2026 · 04:35 p. m.)
function fechaTk($f){ $t=strtotime((string)$f); return $t?date('d/m/Y',$t):''; }
function horaTk($f){ $t=strtotime((string)$f); return $t?str_replace(['am','pm'],['a. m.','p. m.'],date('h:i a',$t)):''; }
$pctTk=fn($n)=>rtrim(rtrim(number_format((float)$n,2),'0'),'.').'%';
if($t==='venta'){
  if(!in_array($rol,['administrador','cajero'])){http_response_code(403);die('Sin permiso');}
  $q=$p->prepare('SELECT v.*,c.nombre cliente,c.telefono,u.nombre cajero FROM Venta v LEFT JOIN Cliente c ON c.id=v.clienteId LEFT JOIN UsuarioInterno u ON u.id=v.usuarioInternoId WHERE v.id=?');
  $q->execute([$id]); $v=$q->fetch(PDO::FETCH_ASSOC); if(!$v) die('Venta no encontrada');
  asegurarEsquema();
  $d=$p->prepare('SELECT d.cantidad,d.precioUnitario,d.subtotal,d.descuento,d.descuentoPorcentaje,a.nombre FROM DetalleVenta d JOIN Articulo a ON a.id=d.articuloId WHERE d.ventaId=?'); $d->execute([$id]);
  $tk['titulo']='Ticket de venta '.$v['folio'];
  $tk['datos']=[['Fecha',fechaTk($v['fecha'])],['Hora',horaTk($v['fecha'])],['Cliente',$v['cliente']?:'Público general'],['Atendió',$v['cajero']]];
  if($v['estado']==='devuelta'){ $tk['titulo'].=' (DEVUELTA)'; $tk['datos'][]=['Estado','DEVUELTA']; }
  // ------Cada producto muestra su descuento (en pesos o porcentaje) debajo de su renglón
  $dLin=0;
  foreach($d->fetchAll(PDO::FETCH_ASSOC) as $x){ $ld=(float)$x['descuento']; $dLin+=$ld;
    $tk['items'][]=[$x['cantidad'].' x '.$x['nombre'].' ('.$din($x['precioUnitario']).')',$din($x['cantidad']*$x['precioUnitario'])];
    if($ld>0) $tk['items'][]=['   Desc.'.($x['descuentoPorcentaje']!==null?' '.$pctTk($x['descuentoPorcentaje']):''),'-'.$din($ld)]; }
  $dGen=round((float)$v['descuento']-$dLin,2);
  $tk['tot']=[['Subtotal',$din($v['subtotal'])]];
  if($dLin>0) $tk['tot'][]=['Desc. productos','-'.$din($dLin)];
  if($dGen>0) $tk['tot'][]=['Descuento'.($v['descuentoPorcentaje']!==null?' '.$pctTk($v['descuentoPorcentaje']):''),'-'.$din($dGen)];
  $tk['tot'][]=['TOTAL',$din($v['total'])];
  $tk['pie']='¡Gracias por tu compra!'; $tel=$v['telefono']??''; $volver='modulo.php?m=Ventas&s='.urlencode('Consultar ventas');
}elseif($t==='orden'){
  if(!in_array($rol,['administrador','cajero'])){http_response_code(403);die('Sin permiso');}   // ------El ticket es el comprobante del cliente (teléfono y costos): lo emiten administrador y cajero, no el técnico
  $q=$p->prepare('SELECT o.*,c.nombre cliente,c.telefono,d.tipo,d.marca,d.modelo,d.numeroSerie,e.nombre estado FROM OrdenServicio o JOIN Cliente c ON c.id=o.clienteId JOIN Dispositivo d ON d.id=o.dispositivoId JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.id=?');
  $q->execute([$id]); $o=$q->fetch(PDO::FETCH_ASSOC); if(!$o) die('Orden no encontrada');

  $tk['titulo']='Orden de servicio '.$o['folio'];
  $tk['datos']=[['Fecha de recepción',fechaTk($o['fechaRecepcion'])],['Hora',horaTk($o['fechaRecepcion'])],['Cliente',$o['cliente']],['Equipo',trim($o['tipo'].' '.$o['marca'].' '.$o['modelo'])]];
  if($o['numeroSerie']) $tk['datos'][]=['No. de serie',$o['numeroSerie']];
  $tk['datos'][]=['Falla reportada',$o['fallaReportada']]; $tk['datos'][]=['Estado',$o['estado']];
  if($o['fechaPrometida']) $tk['datos'][]=['Fecha prometida',$o['fechaPrometida']];
  if($o['costoEstimado']!==null) $tk['tot']=[['Costo estimado',$din($o['costoEstimado'])]];
  $tk['pie']='Con tu folio '.$o['folio'].' y tu teléfono puedes consultar el estado de tu reparación en nuestra página. Conserva este ticket.';
  $tel=$o['telefono']??''; $volver='modulo.php?m='.urlencode('Órdenes de servicio').'&s='.urlencode('Seguimiento y estados');
}else die('Ticket no válido');
// ------Fecha y hora en que se emite / reimprime el ticket
$emitido=date('d/m/Y').' '.horaTk(date('Y-m-d H:i:s')); $tk['emitido']='Emitido: '.$emitido;

$dir='I. Zaragoza 108C, Col. Centro, Iguala, Gro. · Tel. 733 109 5818';
// texto para WhatsApp: el ticket en bloque monoespaciado (WhatsApp respeta las columnas y no se deforma)
$A=32;
function lineas($t,$n){$n=max(1,$n);$o=[];foreach(explode("\n",(string)$t) as $par){$cur='';foreach(preg_split('/\s+/u',$par) as $w){
  while(mb_strlen($w)>$n){ if($cur!==''){$o[]=$cur;$cur='';} $o[]=mb_substr($w,0,$n);$w=mb_substr($w,$n);}
  $x=$cur===''?$w:"$cur $w"; if(mb_strlen($x)>$n){$o[]=$cur;$cur=$w;}else $cur=$x;} $o[]=$cur;} return $o;}
function centrar($t,$n){$o=[];foreach(lineas($t,$n) as $l)$o[]=str_repeat(' ',max(0,intdiv($n-mb_strlen($l),2))).$l;return $o;}
function fila($a,$b,$n){ if(mb_strlen($a)+mb_strlen($b)+1<=$n) return [$a.str_repeat(' ',$n-mb_strlen($a)-mb_strlen($b)).$b];
  if(mb_strlen($b)>intdiv($n,2)) return array_merge(lineas($a,$n),array_map(fn($l)=>'  '.$l,lineas($b,$n-2))); // valor largo: va en líneas propias
  $o=lineas($a,$n-mb_strlen($b)-1); $u=array_pop($o); $o[]=$u.str_repeat(' ',max(1,$n-mb_strlen($u)-mb_strlen($b))).$b; return $o;}
$L=array_merge(centrar('TecnoFix MX',$A),[str_repeat('-',$A)],centrar($tk['titulo'],$A),[str_repeat('-',$A)]);
foreach($tk['datos'] as [$a,$b]){ $L=array_merge($L,fila($a.':',(string)$b,$A)); }
if($tk['items']){ $L[]=str_repeat('-',$A); foreach($tk['items'] as [$a,$b]) $L=array_merge($L,fila($a,$b,$A)); }
if($tk['tot']){ $L[]=str_repeat('-',$A); foreach($tk['tot'] as [$a,$b]) $L=array_merge($L,fila($a,$b,$A)); }
$L[]=str_repeat('-',$A); $L=array_merge($L,centrar($tk['pie'],$A),centrar($tk['emitido'],$A),[''],centrar('I. Zaragoza 108C, Iguala, Gro.',$A),centrar('Tel. 733 109 5818',$A));
$w="```\n".implode("\n",$L)."\n```";
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Ticket · TecnoFix MX</title>
<style>
body{font-family:"Segoe UI",Arial,sans-serif;background:#e9eef7;margin:0;padding:20px;color:#111}
.wrap{max-width:380px;margin:auto}
.tk{background:#fff;padding:18px;border-radius:6px;box-shadow:0 2px 10px #0003;font-size:14px}
.tk img{display:block;width:150px;margin:0 auto 6px}.tk h1{font-size:16px;text-align:center;margin:8px 0}.c{text-align:center;color:#555;font-size:12px}
.tk hr{border:0;border-top:1px dashed #888;margin:10px 0}.r{display:flex;justify-content:space-between;gap:10px;margin:3px 0}.r span:last-child{text-align:right}
.tot{font-weight:700;font-size:17px}
.env{background:#fff;margin-top:14px;padding:16px;border-radius:10px;box-shadow:0 2px 10px #0002}
.env label{font-weight:600;display:block;margin-bottom:6px}
#er.ok{color:#0a7a2f}.env input{width:100%;box-sizing:border-box;padding:11px;font-size:16px;border:1px solid #9aa9c4;border-radius:8px}
.b{display:block;width:100%;margin-top:10px;padding:12px;border:0;border-radius:8px;font-size:16px;font-weight:700;cursor:pointer;text-align:center;text-decoration:none;box-sizing:border-box}
.wa{background:#25d366;color:#04230f}.im{background:#0b2a5b;color:#fff}.vv{background:#dfe6f3;color:#0b2a5b}
  .ayu{font-size:13px;color:#444;margin-top:8px;line-height:1.35}
#er{color:#b00020;margin-top:8px;font-size:14px;min-height:18px}
@media print{body{background:#fff;padding:0}.env,.b{display:none}.tk{box-shadow:none}}
</style></head><body><div class="wrap">
<div class="tk"><img src="assets/logo.png" alt="TecnoFix MX"><div class="c"><?= e($dir) ?></div><hr><h1><?= e($tk['titulo']) ?></h1>
<?php foreach($tk['datos'] as [$a,$b]): ?><div class="r"><span><?= e($a) ?>:</span><span><?= e($b) ?></span></div><?php endforeach; ?>
<?php if($tk['items']): ?><hr><?php foreach($tk['items'] as [$a,$b]): ?><div class="r"><span><?= e($a) ?></span><span><?= e($b) ?></span></div><?php endforeach; endif; ?>
<?php if($tk['tot']): ?><hr><?php foreach($tk['tot'] as [$a,$b]): ?><div class="r <?= $a==='TOTAL'?'tot':'' ?>"><span><?= e($a) ?></span><span><?= e($b) ?></span></div><?php endforeach; endif; ?>
<hr><div class="c"><?= e($tk['pie']) ?></div><div class="c"><?= e($tk['emitido']) ?></div></div>
<div class="env"><label for="num">Número de WhatsApp del cliente (10 dígitos)</label>
<input id="num" type="tel" inputmode="numeric" maxlength="15" value="">
<div id="er"></div>
<button type="button" class="b wa" id="epng">📲 Abrir chat y copiar imagen</button>
<button type="button" class="b wa" id="epdf">📄 Enviar ticket como PDF</button>
<button type="button" class="b im" id="comp">📤 Compartir (elegir contacto)</button>
<button type="button" class="b vv" id="env">💬 Enviar como texto</button>
<label for="mail" style="margin-top:16px">Correo del cliente</label>
<input id="mail" type="email" maxlength="100" value="">
<button type="button" class="b im" id="ecor">✉️ Enviar ticket por correo (PDF)</button>
<button type="button" class="b vv" onclick="window.print()">🖨️ Imprimir</button>
<a class="b vv" href="<?= e($volver) ?>">← Volver</a></div></div>
<script>
const TXT=<?= json_encode($w,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const TK=<?= json_encode($tk+['dir'=>$dir],JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const NOMBRE=TK.titulo.replace(/[^A-Za-z0-9]+/g,'_');
const $=i=>document.getElementById(i),er=m=>$('er').textContent=m||'';
function numero(){let d=$('num').value.replace(/\D/g,'');if(d.length===13&&d.startsWith('521'))d='52'+d.slice(3);if(d.length===10)d='52'+d;
  if(!(d.length===12&&d.startsWith('52'))){er('Escribe un número de 10 dígitos.');return null;}er();return d;}
// Dibuja el ticket en un canvas (imagen con formato fijo, sin depender de librerías)
async function dibuja(){
  const S=2,W=420,P=20,c=document.createElement('canvas');c.width=W*S;c.height=4000*S;const g=c.getContext('2d');g.scale(S,S);
  g.fillStyle='#fff';g.fillRect(0,0,W,4000);let y=P;
  const logo=await new Promise(r=>{const i=new Image();i.onload=()=>r(i);i.onerror=()=>r(null);i.src='assets/logo.png';});
  if(logo){const w=170,h=logo.height*w/logo.width;g.drawImage(logo,(W-w)/2,y,w,h);y+=h+4;}
  const F=(sz,b)=>g.font=(b?'700 ':'400 ')+sz+'px "Segoe UI",Arial,sans-serif';
  const lin=(t,mw)=>{const o=[];String(t).split('\n').forEach(p=>{let cur='';p.split(' ').forEach(w=>{const x=cur?cur+' '+w:w;if(g.measureText(x).width>mw&&cur){o.push(cur);cur=w}else cur=x});o.push(cur)});return o;};
  const centro=(t,sz,b,col)=>{F(sz,b);g.fillStyle=col||'#111';g.textAlign='center';lin(t,W-2*P).forEach(l=>{y+=sz+5;g.fillText(l,W/2,y)});};
  const hr=()=>{y+=8;g.setLineDash([4,3]);g.strokeStyle='#888';g.beginPath();g.moveTo(P,y);g.lineTo(W-P,y);g.stroke();g.setLineDash([]);y+=6;};
  const fila=(a,b,sz,bold,izqAncho)=>{F(sz,bold);const A=lin(a,(W-2*P)*izqAncho),B=lin(b,(W-2*P)*(0.95-izqAncho)),n=Math.max(A.length,B.length);g.fillStyle='#111';
    A.forEach((l,i)=>{g.textAlign='left';g.fillText(l,P,y+(i+1)*(sz+5))});B.forEach((l,i)=>{g.textAlign='right';g.fillText(l,W-P,y+(i+1)*(sz+5))});y+=n*(sz+5);};
  centro(TK.dir,11,false,'#555');hr();centro(TK.titulo,17,true);y+=4;
  TK.datos.forEach(([a,b])=>fila(a+':',b,14,false,.38));
  if(TK.items.length){hr();TK.items.forEach(([a,b])=>fila(a,b,14,false,.68));}
  if(TK.tot.length){hr();TK.tot.forEach(([a,b])=>fila(a,b,a==='TOTAL'?18:14,a==='TOTAL',.5));}
  hr();centro(TK.pie,12,false,'#444');centro(TK.emitido,11,false,'#666');
  const H=Math.ceil(y+P),o=document.createElement('canvas');o.width=W*S;o.height=H*S;const x=o.getContext('2d');
  x.fillStyle='#fff';x.fillRect(0,0,o.width,o.height);x.drawImage(c,0,0,W*S,H*S,0,0,W*S,H*S);return o;
}
const aBlob=(cv,t,q)=>new Promise(r=>cv.toBlob(r,t,q));
function baja(blob,nombre){const a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download=nombre;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(a.href),4000);}
// PDF de una página con la imagen del ticket (ancho 80 mm)
function pdfDeJpeg(jpg,w,h){
  const pw=226.77,ph=+(pw*h/w).toFixed(2),enc=new TextEncoder(),parts=[],off=[];let len=0;
  const add=x=>{const b=typeof x==='string'?enc.encode(x):x;parts.push(b);len+=b.length;};
  add('%PDF-1.4\n');off[1]=len;add('1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n');off[2]=len;add('2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n');
  off[3]=len;add('3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 '+pw+' '+ph+']/Resources<</XObject<</Im0 4 0 R>>>>/Contents 5 0 R>>endobj\n');
  off[4]=len;add('4 0 obj<</Type/XObject/Subtype/Image/Width '+w+'/Height '+h+'/ColorSpace/DeviceRGB/BitsPerComponent 8/Filter/DCTDecode/Length '+jpg.length+'>>stream\n');add(jpg);add('\nendstream endobj\n');
  const cc='q '+pw+' 0 0 '+ph+' 0 0 cm /Im0 Do Q';off[5]=len;add('5 0 obj<</Length '+cc.length+'>>stream\n'+cc+'\nendstream endobj\n');
  const xr=len;add('xref\n0 6\n0000000000 65535 f \n');for(let i=1;i<=5;i++)add(String(off[i]).padStart(10,'0')+' 00000 n \n');
  add('trailer<</Size 6/Root 1 0 R>>\nstartxref\n'+xr+'\n%%EOF');return new Blob(parts,{type:'application/pdf'});
}
async function enviar(tipo){
  const d=numero();if(!d)return;const url='https://wa.me/'+d;
  if(tipo==='png'){
    // 1) primero se copia la imagen (la pestaña aún tiene el foco), 2) después se abre el chat
    const pBlob=dibuja().then(cv=>aBlob(cv,'image/png'));let ok=false;
    try{await navigator.clipboard.write([new ClipboardItem({'image/png':pBlob})]);ok=true;}catch(e){}
    const blob=await pBlob;if(!ok)baja(blob,NOMBRE+'.png');
    window.open(url,'_blank');
    er(ok?'Imagen copiada ✔. En el chat haz clic en el cuadro de mensaje y presiona Ctrl + V.':(window.isSecureContext?'No se pudo copiar: se descargó «'+NOMBRE+'.png», adjúntala en el chat con el clip 📎.':'Para copiar la imagen abre el sistema como http://localhost/TecnoFix. Se descargó «'+NOMBRE+'.png»: adjúntala con el clip 📎.'));
    return;
  }
  const w=window.open('','_blank'),cv=await dibuja();
  const j=new Uint8Array(await (await aBlob(cv,'image/jpeg',.95)).arrayBuffer()),nom=NOMBRE+'.pdf';
  baja(pdfDeJpeg(j,cv.width,cv.height),nom);if(w)w.location.href=url;else window.open(url,'_blank');
  er('Se descargó «'+nom+'». En el chat de WhatsApp toca el clip 📎 y elige ese archivo.');
}
$('epng').onclick=()=>enviar('png');$('epdf').onclick=()=>enviar('pdf');
$('env').onclick=()=>{const d=numero();if(d)window.open('https://wa.me/'+d+'?text='+encodeURIComponent(TXT),'_blank');};
$('comp').onclick=async()=>{
  const blob=await aBlob(await dibuja(),'image/png'),file=new File([blob],NOMBRE+'.png',{type:'image/png'});
  if(navigator.canShare&&navigator.canShare({files:[file]})){try{await navigator.share({files:[file],text:TK.titulo});er();return;}catch(e){if(e.name==='AbortError')return;}}
  baja(blob,NOMBRE+'.png');er('Este navegador no permite compartir archivos: la imagen se descargó, adjúntala en el chat con el clip 📎.');
};
$('ecor').onclick=async()=>{
  const c=$('mail').value.trim();if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(c)){$('er').className='';er('Escribe un correo válido.');return;}
  const b=$('ecor');b.disabled=true;$('er').className='';er('Enviando…');
  try{
    const cv=await dibuja(),j=new Uint8Array(await (await aBlob(cv,'image/jpeg',.95)).arrayBuffer()),fd=new FormData();
    fd.append('csrf',<?= json_encode(csrf()) ?>);fd.append('t',<?= json_encode($t) ?>);fd.append('id',<?= (int)$id ?>);fd.append('correo',c);fd.append('pdf',pdfDeJpeg(j,cv.width,cv.height),NOMBRE+'.pdf');
    const r=await (await fetch('enviar_correo.php',{method:'POST',body:fd})).json();$('er').className=r.ok?'ok':'';er(r.msg);
  }catch(e){$('er').className='';er('No se pudo enviar. Revisa tu conexión e inténtalo de nuevo.');}
  b.disabled=false;
};
</script>
</body></html>
