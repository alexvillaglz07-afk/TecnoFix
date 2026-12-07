<?php
session_start();
// ------Zona horaria de México: así la fecha y hora de tickets, cortes y registros automáticos coinciden con la hora local
date_default_timezone_set('America/Mexico_City');
function db(): PDO {
  static $pdo=null;   // una sola conexión por página (antes se abría una nueva en cada consulta)
  return $pdo??=new PDO('mysql:host=localhost;dbname=TecnoFix;charset=utf8mb4', 'root', '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
}
