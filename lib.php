<?php
require_once 'config.php';
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function csrf(){return $_SESSION['csrf']??=bin2hex(random_bytes(16));}
function chk(){if(($_POST['csrf']??'')!==csrf()){http_response_code(400);die('Solicitud no válida');}}
require_once 'permisos.php';   // ------Permisos por rol
function bit($acc,$ent,$ref,$res){try{db()->prepare('INSERT INTO BitacoraSistema (usuarioInternoId,fechaHora,accion,entidad,referenciaEntidad,resumen) VALUES (?,NOW(),?,?,?,?)')->execute([$_SESSION['uid'],$acc,$ent,$ref,$res]);}catch(Exception $x){}}
function opts($t,$lab,$w='1',$o='l'){return db()->query("SELECT id,$lab l FROM $t WHERE $w ORDER BY $o")->fetchAll(PDO::FETCH_KEY_PAIR);}
function auto($x){switch($x){case 'now':return date('Y-m-d H:i:s');
 case 'tok':$t=bin2hex(random_bytes(4));$_SESSION['msg']='Código de consulta (anótalo, no se vuelve a mostrar): '.$t;return hash('sha256',$t);
 case 'uid':return (int)$_SESSION['uid'];
 case 'manual':return 'Manual';
 default:return '';}}

// ------Actualización automática de la base de datos: agrega las columnas nuevas (descuentos por porcentaje) si todavía no existen.
// ------Se revisa una sola vez por sesión. Equivale a ejecutar actualizacion_bd.sql en phpMyAdmin.
function asegurarEsquema(){
  if(!empty($_SESSION['esquemaV2'])) return;
  $nuevas=[
    ['detalleventa','descuento','DECIMAL(10,2) NOT NULL DEFAULT 0'],
    ['detalleventa','descuentoPorcentaje','DECIMAL(5,2) DEFAULT NULL'],
    ['venta','descuentoPorcentaje','DECIMAL(5,2) DEFAULT NULL'],
  ];
  try{
    $q=db()->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)=? AND COLUMN_NAME=?');
    foreach($nuevas as [$t,$c,$def]){ $q->execute([$t,$c]); if(!$q->fetchColumn()) db()->exec("ALTER TABLE $t ADD COLUMN $c $def"); }
    $_SESSION['esquemaV2']=1;
  }catch(Exception $x){ /* ------Si el usuario de MySQL no tiene permiso de ALTER, ejecutar actualizacion_bd.sql a mano */ }
}
