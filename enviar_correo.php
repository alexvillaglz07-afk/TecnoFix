<?php
// Envía el ticket (PDF generado en la pantalla del ticket) al correo del cliente.
require_once 'lib.php'; require 'mail_config.php';
require 'lib/phpmailer/Exception.php'; require 'lib/phpmailer/PHPMailer.php'; require 'lib/phpmailer/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
header('Content-Type: application/json; charset=utf-8');
function fin($ok,$m){ echo json_encode(['ok'=>$ok,'msg'=>$m],JSON_UNESCAPED_UNICODE); exit; }
if(!isset($_SESSION['uid'])) fin(false,'Tu sesión expiró. Vuelve a iniciar sesión.');
if(($_POST['csrf']??'')!==csrf()) fin(false,'Solicitud no válida. Recarga la página.');
if(MAIL_USER==='' || MAIL_PASS==='') fin(false,'El correo aún no está configurado. Llena los datos en mail_config.php.');

$t=$_POST['t']??''; $id=(int)($_POST['id']??0); $correo=trim($_POST['correo']??'');
if(!filter_var($correo,FILTER_VALIDATE_EMAIL)) fin(false,'Escribe un correo válido.');
$f=$_FILES['pdf']??null;
if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>3*1024*1024) fin(false,'No se pudo recibir el PDF del ticket.');
if(file_get_contents($f['tmp_name'],false,null,0,5)!=='%PDF-') fin(false,'El archivo del ticket no es un PDF válido.');

$p=db();
if($t==='venta'){
  if(!in_array($_SESSION['rol'],['administrador','cajero'])) fin(false,'Sin permiso.');
  $q=$p->prepare('SELECT v.folio,c.nombre FROM Venta v LEFT JOIN Cliente c ON c.id=v.clienteId WHERE v.id=?'); $q->execute([$id]); $r=$q->fetch(PDO::FETCH_ASSOC);
  $asunto='Ticket de venta '; $cuerpo='Adjuntamos el ticket de tu compra.';
}elseif($t==='orden'){
  $q=$p->prepare('SELECT o.folio,c.nombre FROM OrdenServicio o JOIN Cliente c ON c.id=o.clienteId WHERE o.id=?'); $q->execute([$id]); $r=$q->fetch(PDO::FETCH_ASSOC);
  $asunto='Orden de servicio '; $cuerpo='Adjuntamos el comprobante de recepción de tu equipo. Con tu folio y tu teléfono puedes consultar el estado de tu reparación.';
}else fin(false,'Ticket no válido.');
if(!$r) fin(false,'No se encontró el registro.');

try{
  $m=new PHPMailer(true); $m->CharSet='UTF-8'; $m->isSMTP(); $m->Host=MAIL_HOST; $m->Port=MAIL_PORT; $m->Timeout=20;
  $m->SMTPAuth=true; $m->Username=MAIL_USER; $m->Password=MAIL_PASS;
  if(MAIL_SEGURIDAD==='ssl') $m->SMTPSecure=PHPMailer::ENCRYPTION_SMTPS; elseif(MAIL_SEGURIDAD==='tls') $m->SMTPSecure=PHPMailer::ENCRYPTION_STARTTLS; else{ $m->SMTPSecure=''; $m->SMTPAutoTLS=false; }
  $m->setFrom(MAIL_USER,MAIL_NOMBRE); $m->addAddress($correo,$r['nombre']??'');
  $m->Subject=$asunto.$r['folio'].' · TecnoFix MX';
  $m->Body="Hola".($r['nombre']?' '.$r['nombre']:'').",\n\n$cuerpo\n\nGracias por confiar en TecnoFix MX.\nI. Zaragoza 108C, Col. Centro, Iguala, Gro. · Tel. 733 109 5818";
  $m->addAttachment($f['tmp_name'],preg_replace('/[^A-Za-z0-9_-]+/','_',$asunto.$r['folio']).'.pdf','base64','application/pdf');
  $m->send();
}catch(Throwable $x){
  fin(false,'No se pudo enviar el correo: '.mb_substr(preg_replace('/\s+/',' ',strip_tags($x->getMessage())),0,160));
}
bit('Envío','Ticket',$id,'Ticket '.$r['folio'].' enviado por correo');
fin(true,'Ticket enviado a '.$correo.'.');
