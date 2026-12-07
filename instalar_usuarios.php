<?php // Ejecutar UNA vez: http://localhost/TecnoFix/instalar_usuarios.php  (luego borrar este archivo)
require 'config.php';
$u = [['Administrador TecnoFix','admin','admin123','administrador'],
      ['Cajero TecnoFix','cajero','cajero123','cajero'],
      ['Técnico TecnoFix','tecnico','tecnico123','tecnico']];
$st = db()->prepare('INSERT INTO UsuarioInterno (nombre,nombreUsuario,hashContrasena,rol,activo) VALUES (?,?,?,?,1)');
foreach ($u as $x) { try { $st->execute([$x[0],$x[1],password_hash($x[2],PASSWORD_DEFAULT),$x[3]]); echo "Creado: $x[1]<br>"; } catch (Exception $e) { echo "Ya existe: $x[1]<br>"; } }
