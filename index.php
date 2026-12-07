<?php
require 'config.php';
const WA = '527331095818';
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function wa($t){return 'https://wa.me/'.WA.'?text='.rawurlencode($t);}
$prods=[]; $aviso=''; $okReg=false; $orden=null; $hist=[]; $errCons='';
try {
 if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion']??'')==='registro') {
  $n=trim($_POST['nombre']??''); $t=preg_replace('/\D/','',$_POST['telefono']??''); $c=trim($_POST['correo']??'');
  if ($n==='' || strlen($t)!==10) { $aviso='Escribe tu nombre y un teléfono de 10 dígitos.'; }
  else {
   $st=db()->prepare('SELECT id FROM Cliente WHERE telefono=?'); $st->execute([$t]);
   if ($st->fetch()) { $aviso='Ese teléfono ya está registrado. ¡Ya puedes consultar tus reparaciones!'; $okReg=true; }
   else { db()->prepare('INSERT INTO Cliente (nombre,telefono,correo,creadoEn) VALUES (?,?,?,NOW())')->execute([$n,$t,$c?:null]); $aviso='¡Registro exitoso! Gracias, '.e($n).'.'; $okReg=true; }
  }
 }
 if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['accion']??'')==='consulta') {
  $f=trim($_POST['folio']??''); $t=preg_replace('/\D/','',$_POST['telefono']??'');
  $st=db()->prepare('SELECT o.id,o.folio,o.fechaRecepcion,o.fallaReportada,o.fechaPrometida,d.tipo,d.marca,d.modelo,s.nombre estado,s.descripcionPublica
    FROM OrdenServicio o JOIN Cliente c ON c.id=o.clienteId JOIN EstadoOrden s ON s.id=o.estadoActualId JOIN Dispositivo d ON d.id=o.dispositivoId
    WHERE o.folio=? AND c.telefono=?');
  $st->execute([$f,$t]); $orden=$st->fetch(PDO::FETCH_ASSOC);
  if ($orden) { $h=db()->prepare('SELECT h.fechaHora,s.nombre,h.mensajePublico FROM HistorialEstadoOrden h JOIN EstadoOrden s ON s.id=h.estadoOrdenId WHERE h.ordenServicioId=? ORDER BY h.fechaHora DESC'); $h->execute([$orden['id']]); $hist=$h->fetchAll(PDO::FETCH_ASSOC); }
  else $errCons='No encontramos una reparación con ese folio y teléfono. Verifica tus datos o escríbenos por WhatsApp.';
 }
 $serv=db()->query('SELECT nombre,descripcion,precioBase FROM ServicioCatalogo WHERE activo=1 ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);
 $prods=db()->query('SELECT nombre,tipoArticulo,precioVenta FROM Articulo WHERE activo=1 AND existenciaActual>0 ORDER BY tipoArticulo,nombre')->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $ex) { $aviso=$aviso?:'El servicio no está disponible por el momento. Intenta más tarde.'; $serv=[]; $prods=[]; }
if (!$serv) { // catálogo base (según los servicios de TecnoFix MX); se reemplaza al llenar ServicioCatalogo
 $serv=[]; foreach (['📱 Celulares'=>['Cambio de pantalla','Cambio de batería','Mantenimiento de mojado','Desbloqueos','Liberaciones','Cambio de centro de carga','Eliminación de virus'],
  '💻 Computadoras'=>['Cambio de pantalla','Formateo con respaldo','Formateo sin respaldo','Instalación de programas']] as $g=>$l) foreach ($l as $x) $serv[]=['nombre'=>$x,'grupo'=>$g,'descripcion'=>'','precioBase'=>null]; }
$tab=($_SERVER['REQUEST_METHOD']==='POST')?((($_POST['accion']??'')==='consulta')?'estado':'registro'):'inicio';
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>TecnoFix MX - Reparación de celulares y computadoras</title><link rel="stylesheet" href="assets/publico.css"></head><body>
<header class="hd"><img src="assets/logo.png" alt="TecnoFix MX"><nav id="menu"><a href="#inicio">Inicio</a><a href="#servicios">Servicios</a><a href="#productos">Productos</a><a href="#estado">Mi reparación</a><a href="#registro">Registrarme</a><a href="#ubicacion">Ubicación</a></nav></header>
<main id="vista"><div id="pistas">
<section id="inicio" class="hero"><img class="hlogo" src="assets/logo.png" alt="TecnoFix MX"><h1>Reparación de celulares y computadoras</h1><p>Soluciones tecnológicas profesionales · Servicio rápido y confiable · Garantía en reparaciones</p>
<a class="btn" href="<?= wa('Hola, quiero cotizar una reparación.') ?>" target="_blank">💬 Cotiza por WhatsApp</a></section>
<section id="servicios"><h2>Nuestros servicios</h2><p class="nota">Los precios son aproximados: el costo final depende del modelo y de la falla. Cada reparación se cotiza de forma personalizada.</p>
<div class="cards"><?php foreach ($serv as $s): ?><div class="c"><h3><?= e($s['grupo']??'🛠️ Servicio') ?></h3><b><?= e($s['nombre']) ?></b>
<?php if (!empty($s['descripcion'])): ?><p><?= e($s['descripcion']) ?></p><?php endif; ?>
<p class="pr"><?= $s['precioBase']!==null ? 'Desde $'.number_format($s['precioBase'],2).' (aprox.)' : 'Precio aproximado: cotiza con nosotros' ?></p>
<a class="btn sm" href="<?= wa('Hola, quiero cotizar: '.$s['nombre']) ?>" target="_blank">Cotizar</a></div><?php endforeach; ?></div></section>
<section id="productos"><h2>Productos</h2><p class="nota">Accesorios y refacciones disponibles. Precios sujetos a cambio; confirma disponibilidad por WhatsApp.</p>
<?php if(!$prods): ?><p class="nota">Por el momento no hay productos para mostrar. Escríbenos y con gusto te ayudamos.</p><?php else: ?><div class="cards"><?php foreach($prods as $x): ?><div class="c"><h3><?= e($x['tipoArticulo']) ?></h3><b><?= e($x['nombre']) ?></b><p class="pr">$<?= number_format((float)$x['precioVenta'],2) ?></p>
<a class="btn sm" href="<?= wa('Hola, me interesa: '.$x['nombre']) ?>" target="_blank">Preguntar</a></div><?php endforeach; ?></div><?php endif; ?></section>
<section id="estado" class="alt"><h2>Consulta el estado de tu reparación</h2>
<form method="post" class="f"><input type="hidden" name="accion" value="consulta"><label>Folio<input name="folio" required placeholder="Ej. OS-0001"></label>
<label>Teléfono (10 dígitos)<input name="telefono" required inputmode="numeric" maxlength="10"></label><button class="btn">Consultar</button></form>
<?php if ($errCons): ?><p class="msg er"><?= e($errCons) ?></p><?php endif; ?>
<?php if ($orden): ?><div class="res"><h3>Folio <?= e($orden['folio']) ?> · <span class="est"><?= e($orden['estado']) ?></span></h3><p><?= e($orden['descripcionPublica']) ?></p>
<p><b>Equipo:</b> <?= e($orden['tipo'].' '.$orden['marca'].' '.$orden['modelo']) ?><br><b>Recibido:</b> <?= e($orden['fechaRecepcion']) ?><?php if ($orden['fechaPrometida']): ?><br><b>Fecha prometida:</b> <?= e($orden['fechaPrometida']) ?><?php endif; ?></p>
<?php if ($hist): ?><ul><?php foreach ($hist as $h): ?><li><b><?= e($h['nombre']) ?></b> · <?= e($h['fechaHora']) ?><?= $h['mensajePublico']?' — '.e($h['mensajePublico']):'' ?></li><?php endforeach; ?></ul><?php endif; ?></div><?php endif; ?></section>
<section id="registro"><h2>Regístrate como cliente</h2><p class="nota">Solo necesitamos tu nombre y teléfono para dar seguimiento a tus reparaciones.</p>
<?php if ($aviso): ?><p class="msg <?= $okReg?'ok':'er' ?>"><?= $aviso ?></p><?php endif; ?>
<form method="post" class="f"><input type="hidden" name="accion" value="registro"><label>Nombre completo<input name="nombre" required maxlength="100"></label>
<label>Teléfono (10 dígitos)<input name="telefono" required inputmode="numeric" maxlength="10"></label><label>Correo (opcional)<input name="correo" type="email" maxlength="100"></label><button class="btn">Registrarme</button></form></section>
<section id="ubicacion" class="alt"><h2>Ubicación y contacto</h2><p>📍 I. Zaragoza 108C, Col. Centro, Iguala de la Independencia, Gro.<br>🕘 Lunes a sábado de 9:00 a 18:00 · 📞 733 109 5818 · Facebook y TikTok: @TecnofixMX</p>
<a class="btn" href="<?= wa('Hola, quiero información.') ?>" target="_blank">💬 Escríbenos por WhatsApp</a>
<iframe title="Mapa" loading="lazy" src="https://maps.google.com/maps?q=I.+Zaragoza+108C,+Centro,+Iguala+de+la+Independencia,+Guerrero&output=embed"></iframe></section>
</div></main>
<footer>© TecnoFix MX · Soluciones que conectan · Tecnología que transforma</footer>
<script>
const P=[...document.querySelectorAll("#pistas>section")],ids=P.map(s=>s.id),links=[...document.querySelectorAll("#menu a")];
let cur=-1;
function ir(h,anim){let i=ids.indexOf(h);if(i<0)i=0;if(i===cur)return;
 P.forEach((s,k)=>{s.classList.remove("on","der","izq");if(k===i){s.classList.add("on");if(anim!==false&&cur>=0)s.classList.add(i>cur?"der":"izq");}});
 links.forEach(a=>a.classList.toggle("sel",a.hash==="#"+ids[i]));cur=i;scrollTo(0,0);}
addEventListener("hashchange",()=>ir(location.hash.slice(1)));
ir(location.hash?location.hash.slice(1):"<?= $tab ?>",false);
</script></body></html>
