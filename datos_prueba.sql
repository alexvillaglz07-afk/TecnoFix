-- =====================================================================================================
-- TecnoFix MX · DATOS DE PRUEBA (7 registros en cada una de las 15 tablas)
-- Ejecutar en phpMyAdmin sobre la base tecnofix (pestaña SQL). Se puede ejecutar varias veces.
-- ¡OJO! Borra TODOS los datos actuales de las tablas (excepto los usuarios 1 a 3) y carga los de prueba.
-- Las fechas se calculan con NOW(), así que siempre se ven "recientes" en el Dashboard y en los reportes.
--
-- USUARIOS (contraseña entre paréntesis)
--   admin (admin123) · cajero (cajero123) · cajero2 (cajero123) · cajero3 INACTIVO (cajero123)
--   tecnico (tecnico123) · tecnico2 (tecnico123) · tecnico3 (tecnico123)
--
-- CONSULTA PÚBLICA (index.php): folio + teléfono, por ejemplo  OS-0003 + 7331234503
-- =====================================================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- Columnas de descuento por porcentaje (si todavía no existen; el sistema también las agrega solo)
ALTER TABLE detalleventa ADD COLUMN IF NOT EXISTS descuento DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE detalleventa ADD COLUMN IF NOT EXISTS descuentoPorcentaje DECIMAL(5,2) DEFAULT NULL;
ALTER TABLE venta ADD COLUMN IF NOT EXISTS descuentoPorcentaje DECIMAL(5,2) DEFAULT NULL;

-- Limpieza (orden: tablas hijas primero)
DELETE FROM bitacorasistema;  DELETE FROM codigoconsulta;  DELETE FROM detalleventa;  DELETE FROM venta;
DELETE FROM refaccionusada;   DELETE FROM servicioaplicado; DELETE FROM historialestadoorden; DELETE FROM movimientoinventario;
DELETE FROM ordenservicio;    DELETE FROM dispositivo;      DELETE FROM cliente;     DELETE FROM articulo;
DELETE FROM serviciocatalogo; DELETE FROM estadoorden;      DELETE FROM usuariointerno WHERE id>3;
ALTER TABLE bitacorasistema AUTO_INCREMENT=1; ALTER TABLE codigoconsulta AUTO_INCREMENT=1; ALTER TABLE detalleventa AUTO_INCREMENT=1;
ALTER TABLE venta AUTO_INCREMENT=1; ALTER TABLE refaccionusada AUTO_INCREMENT=1; ALTER TABLE servicioaplicado AUTO_INCREMENT=1;
ALTER TABLE historialestadoorden AUTO_INCREMENT=1; ALTER TABLE movimientoinventario AUTO_INCREMENT=1; ALTER TABLE ordenservicio AUTO_INCREMENT=1;
ALTER TABLE dispositivo AUTO_INCREMENT=1; ALTER TABLE cliente AUTO_INCREMENT=1; ALTER TABLE articulo AUTO_INCREMENT=1;
ALTER TABLE serviciocatalogo AUTO_INCREMENT=1; ALTER TABLE estadoorden AUTO_INCREMENT=1; ALTER TABLE usuariointerno AUTO_INCREMENT=8;

-- 1) usuariointerno (7): 1 admin · 2 cajeros activos + 1 inactivo · 3 técnicos
INSERT IGNORE INTO usuariointerno (id,nombre,nombreUsuario,hashContrasena,rol,activo) VALUES
(1,'Administrador TecnoFix','admin','$2y$10$5thkh4AKDFYdQTaF82uCxuIjUFsW9DLmFO9nFb/07Ka.sgQl21X4a','administrador',1),
(2,'Cajero TecnoFix','cajero','$2y$10$n4Lqp83GVg34nzkDA3MiTO26FyVUKdPbPMuiCaLI/6k7qZNBzQDzm','cajero',1),
(3,'Técnico TecnoFix','tecnico','$2y$10$6vydPJznnx8uJRAQd/.XZOd.9oxT8nmB7tyo.lFv2yiS78cNf2USS','tecnico',1);
INSERT INTO usuariointerno (id,nombre,nombreUsuario,hashContrasena,rol,activo) VALUES
(4,'Cajera María López','cajero2','$2y$10$nHXzZ2Sn9YLpcIqBBjH2feHbkQWj97r/WlSCHNG5U1OjrsoWuNXQe','cajero',1),
(5,'Técnico Luis Ramírez','tecnico2','$2y$10$.KlZXNuwNFjfcoSpU9m58e814yh4jPXcNXJDGkzDCmr78cz/QcB6W','tecnico',1),
(6,'Técnico Diego Salgado','tecnico3','$2y$10$I.0CCDUC3bhblZmU6/XmP.JjH0orh6CZ4OxE0XJvjx2FRDySKN65W','tecnico',1),
(7,'Ex cajero Pedro Núñez','cajero3','$2y$10$hj5NHXmaKxplbKObd0hPjeuZu5GCyT74CXhU4J7v9CR23.Cw30LQe','cajero',0);

-- 2) estadoorden (7)
INSERT INTO estadoorden (id,codigo,nombre,descripcionPublica,ordenVisual,esFinal) VALUES
(1,'RECIBIDO','Recibido','Recibimos tu equipo y pronto comenzaremos la revisión.',1,0),
(2,'DIAGNOSTICO','En diagnóstico','Estamos revisando tu equipo para encontrar la falla.',2,0),
(3,'ESPERA_REFACCION','En espera de refacción','Estamos esperando la pieza para reparar tu equipo.',3,0),
(4,'REPARACION','En reparación','Tu equipo está siendo reparado.',4,0),
(5,'LISTO','Listo para entrega','¡Tu equipo está listo! Puedes pasar a recogerlo.',5,0),
(6,'ENTREGADO','Entregado','Equipo entregado al cliente.',6,1),
(7,'CANCELADO','Cancelado','La orden fue cancelada.',7,1);

-- 3) serviciocatalogo (7; el último está inactivo)
INSERT INTO serviciocatalogo (id,nombre,descripcion,precioBase,activo) VALUES
(1,'Cambio de pantalla','Celulares, tabletas y computadoras',600.00,1),
(2,'Cambio de batería','Celulares y tabletas',350.00,1),
(3,'Formateo con respaldo','Computadoras',400.00,1),
(4,'Instalación de programas','Office, antivirus y otros',150.00,1),
(5,'Cambio de puerto de carga','Celulares y tabletas',300.00,1),
(6,'Recuperación de contraseña','Desbloqueo de cuentas y equipos',200.00,1),
(7,'Reparación de placa (microsoldadura)','Servicio suspendido por el momento',800.00,0);

-- 4) articulo (7; los últimos 3 con stock bajo)
INSERT INTO articulo (id,sku,nombre,tipoArticulo,precioVenta,costoUnitario,existenciaActual,stockMinimo,activo) VALUES
(1,'CAB-USB-C','Cable USB-C 1m','Accesorio',80.00,35.00,27,5,1),
(2,'MICA-UNI','Mica de cristal universal','Accesorio',60.00,20.00,31,10,1),
(3,'BAT-IP11','Batería iPhone 11','Refacción',450.00,280.00,3,2,1),
(4,'PANT-A14','Pantalla Samsung Galaxy A14','Refacción',850.00,520.00,1,2,1),
(5,'FUN-UNI','Funda transparente universal','Accesorio',90.00,30.00,17,5,1),
(6,'CARG-20W','Cargador rápido 20W','Accesorio',220.00,110.00,4,4,1),
(7,'SSD-240','Disco SSD 240 GB','Refacción',550.00,330.00,2,2,1);

-- 5) cliente (7)
INSERT INTO cliente (id,nombre,telefono,correo,creadoEn) VALUES
(1,'Rosa María Hernández Díaz','7331234501','rosa.hernandez@correo.com',NOW()-INTERVAL 20 DAY),
(2,'José Luis Barrera Nava','7331234502',NULL,NOW()-INTERVAL 18 DAY),
(3,'Carmen Ortega Salgado','7331234503','carmen.ortega@correo.com',NOW()-INTERVAL 15 DAY),
(4,'Miguel Ángel Reyes Pineda','7331234504',NULL,NOW()-INTERVAL 12 DAY),
(5,'Guadalupe Flores Mena','7331234505','lupita.flores@correo.com',NOW()-INTERVAL 10 DAY),
(6,'Fernando Castañeda Rojas','7331234506','fer.castaneda@correo.com',NOW()-INTERVAL 9 DAY),
(7,'Ana Laura Domínguez Cruz','7331234507',NULL,NOW()-INTERVAL 8 DAY);

-- 6) dispositivo (7)
INSERT INTO dispositivo (id,tipo,marca,modelo,numeroSerie,descripcion) VALUES
(1,'Celular','Samsung','Galaxy A14','R58T20ABC1X','Pantalla estrellada, con funda negra'),
(2,'Celular','Apple','iPhone 11','F17Z9K2LPQ3','No carga y se apaga solo'),
(3,'Laptop','HP','Pavilion 15','5CD2301XYZ','Muy lenta, se traba al abrir programas'),
(4,'Celular','Motorola','Moto G54','ZY22HJ8K4M','No enciende, sin golpes visibles'),
(5,'Laptop','Lenovo','IdeaPad 3','PF3K8M1N7','Requiere formateo y respaldo de información'),
(6,'Tableta','Samsung','Galaxy Tab A8','R9PT30DEF2L','El táctil no responde'),
(7,'Laptop','Dell','Inspiron 14','DL7J4Q9V1','No da video al encender');

-- 7) ordenservicio (7): técnico 3 -> OS-0001/0003/0007 · técnico 5 -> OS-0002/0004 · técnico 6 -> OS-0005/0006
--    OS-0003 y OS-0006 están ATRASADAS (fecha prometida vencida y aún abiertas)
INSERT INTO ordenservicio (id,clienteId,tecnicoAsignadoId,estadoActualId,dispositivoId,folio,fechaRecepcion,fallaReportada,diagnostico,costoEstimado,costoFinal,fechaPrometida,fechaCierre) VALUES
(1,1,3,6,1,'OS-0001',NOW()-INTERVAL 10 DAY,'Pantalla estrellada, no se ve bien','Display roto; se cambia pantalla y se instala mica',1450.00,1600.00,CURDATE()-INTERVAL 7 DAY,NOW()-INTERVAL 6 DAY),
(2,2,5,5,2,'OS-0002',NOW()-INTERVAL 6 DAY,'No carga y se apaga solo','Batería en mal estado',800.00,800.00,CURDATE()-INTERVAL 1 DAY,NULL),
(3,3,3,4,3,'OS-0003',NOW()-INTERVAL 4 DAY,'Laptop muy lenta, se traba','Disco duro lento; requiere SSD y formateo',1100.00,NULL,CURDATE()-INTERVAL 1 DAY,NULL),
(4,4,5,2,4,'OS-0004',NOW()-INTERVAL 2 DAY,'El celular no enciende',NULL,NULL,NULL,CURDATE()+INTERVAL 2 DAY,NULL),
(5,5,6,1,5,'OS-0005',NOW()-INTERVAL 1 DAY,'Formateo y respaldo de información',NULL,400.00,NULL,CURDATE()+INTERVAL 3 DAY,NULL),
(6,6,6,3,6,'OS-0006',NOW()-INTERVAL 8 DAY,'La pantalla no responde al tacto','Digitalizador dañado; se pidió la pieza',1100.00,NULL,CURDATE()-INTERVAL 3 DAY,NULL),
(7,7,3,7,7,'OS-0007',NOW()-INTERVAL 12 DAY,'No da video','Placa dañada; la reparación no es costeable',1800.00,NULL,CURDATE()-INTERVAL 9 DAY,NOW()-INTERVAL 9 DAY);

-- 8) historialestadoorden (7): el último cambio de estado de cada orden
INSERT INTO historialestadoorden (id,ordenServicioId,estadoOrdenId,usuarioInternoId,fechaHora,mensajePublico,notaInterna) VALUES
(1,1,6,4,NOW()-INTERVAL 6 DAY,'Equipo entregado al cliente.','Cliente revisó el equipo y pagó $1,600.'),
(2,2,5,5,NOW()-INTERVAL 2 DAY,'¡Tu equipo está listo! Puedes pasar a recogerlo.','Avisar por llamada; el cliente no usa WhatsApp.'),
(3,3,4,3,NOW()-INTERVAL 3 DAY,'Tu equipo está siendo reparado.','Se instala SSD y se hace respaldo de documentos.'),
(4,4,2,5,NOW()-INTERVAL 1 DAY,'Estamos revisando tu equipo para encontrar la falla.',NULL),
(5,5,1,4,NOW()-INTERVAL 1 DAY,'Recibimos tu equipo y pronto comenzaremos la revisión.','Cliente dejó cargador.'),
(6,6,3,6,NOW()-INTERVAL 5 DAY,'Estamos esperando la pieza para reparar tu equipo.','Pieza pedida al proveedor, llega en 3 días.'),
(7,7,7,4,NOW()-INTERVAL 9 DAY,'La orden fue cancelada.','Cliente decidió no reparar por el costo.');

-- 9) servicioaplicado (7)
INSERT INTO servicioaplicado (id,ordenServicioId,servicioCatalogoId,cantidad,precioUnitario,observaciones) VALUES
(1,1,1,1,600.00,'Pantalla nueva instalada'),
(2,1,4,1,150.00,'Respaldo de contactos y apps'),
(3,2,2,1,350.00,'Batería nueva'),
(4,3,3,1,400.00,'Formateo con respaldo de documentos'),
(5,3,4,1,150.00,'Instalación de Office y antivirus'),
(6,5,3,1,400.00,'Programado al iniciar la revisión'),
(7,6,1,1,600.00,'Pendiente de recibir la pieza');

-- 10) refaccionusada (7)
INSERT INTO refaccionusada (id,ordenServicioId,articuloId,cantidad,costoUnitario) VALUES
(1,1,4,1,520.00),
(2,1,2,1,20.00),
(3,2,3,1,280.00),
(4,2,1,1,35.00),
(5,3,7,1,330.00),
(6,4,6,1,110.00),
(7,6,2,1,20.00);

-- 11) movimientoinventario (7)
INSERT INTO movimientoinventario (id,usuarioInternoId,articuloId,tipo,cantidad,fechaHora,motivo,referenciaOrigen) VALUES
(1,1,1,'entrada',30,NOW()-INTERVAL 15 DAY,'Compra a proveedor','Manual'),
(2,1,6,'entrada',6,NOW()-INTERVAL 15 DAY,'Compra a proveedor','Manual'),
(3,3,4,'salida',1,NOW()-INTERVAL 10 DAY,'Refacción usada en orden','OS-0001'),
(4,4,2,'salida',2,NOW()-INTERVAL 9 DAY,'Venta','V-0001'),
(5,5,3,'salida',1,NOW()-INTERVAL 6 DAY,'Refacción usada en orden','OS-0002'),
(6,3,7,'salida',1,NOW()-INTERVAL 4 DAY,'Refacción usada en orden','OS-0003'),
(7,4,6,'entrada',1,NOW()-INTERVAL 1 DAY,'Devolución de venta','V-0006');

-- 12) venta (7): V-0003 con descuento por producto (10%) · V-0004 con descuento general (10%) · V-0006 DEVUELTA · V-0007 con descuento en pesos
INSERT INTO venta (id,usuarioInternoId,clienteId,folio,fecha,subtotal,descuento,descuentoPorcentaje,total,estado) VALUES
(1,4,NULL,'V-0001',NOW()-INTERVAL 9 DAY,120.00,0.00,NULL,120.00,'pagada'),
(2,2,1,'V-0002',NOW()-INTERVAL 7 DAY,90.00,0.00,NULL,90.00,'pagada'),
(3,2,NULL,'V-0003',NOW()-INTERVAL 5 DAY,220.00,22.00,NULL,198.00,'pagada'),
(4,4,5,'V-0004',NOW()-INTERVAL 3 DAY,240.00,24.00,10.00,216.00,'pagada'),
(5,2,7,'V-0005',NOW()-INTERVAL 2 DAY,450.00,0.00,NULL,450.00,'pagada'),
(6,4,NULL,'V-0006',NOW()-INTERVAL 1 DAY,220.00,0.00,NULL,220.00,'devuelta'),
(7,2,3,'V-0007',NOW()-INTERVAL 2 HOUR,300.00,30.00,NULL,270.00,'pagada');

-- 13) detalleventa (7)
INSERT INTO detalleventa (id,ventaId,articuloId,cantidad,precioUnitario,subtotal,descuento,descuentoPorcentaje) VALUES
(1,1,2,2,60.00,120.00,0.00,NULL),
(2,2,5,1,90.00,90.00,0.00,NULL),
(3,3,6,1,220.00,198.00,22.00,10.00),
(4,4,1,3,80.00,240.00,0.00,NULL),
(5,5,3,1,450.00,450.00,0.00,NULL),
(6,6,6,1,220.00,220.00,0.00,NULL),
(7,7,2,5,60.00,300.00,0.00,NULL);

-- 14) codigoconsulta (7). Tokens de prueba: A1B2C301 ... A1B2C307 (guardados como SHA-256). OS-0001 revocado · OS-0007 expirado
INSERT INTO codigoconsulta (id,ordenServicioId,hashToken,creadoEn,expiraEn,revocadoEn) VALUES
(1,1,'9eebaa3a64da13ed3d32a142abea6175db64dacfe34138d43999c2b2dbf993b2',NOW()-INTERVAL 10 DAY,NOW()+INTERVAL 20 DAY,NOW()-INTERVAL 6 DAY),
(2,2,'36a598dccce6dafb70666bfeddf2e8efaaa6ec2d4e5ba6e19a50df61c5d885bf',NOW()-INTERVAL 6 DAY,NOW()+INTERVAL 24 DAY,NULL),
(3,3,'ab55654508a5c7fd0c78950c2815c53d1f0b40ab3bbca770d46ba39abe8d28c9',NOW()-INTERVAL 4 DAY,NOW()+INTERVAL 26 DAY,NULL),
(4,4,'e07a44ae27e184e377d74b1ee23fc5aa865dc007f75a3b930d0b04c650442b76',NOW()-INTERVAL 2 DAY,NOW()+INTERVAL 28 DAY,NULL),
(5,5,'4809edda42d79ed2ac5e4a38c01ccb8e897cf22ab877ad17f87242856933441c',NOW()-INTERVAL 1 DAY,NOW()+INTERVAL 29 DAY,NULL),
(6,6,'69bcc458432936b0fcc99fc9f1d8017f99ffee29e13070eed508415ed37c14b8',NOW()-INTERVAL 8 DAY,NOW()+INTERVAL 22 DAY,NULL),
(7,7,'714d01c40b0c6ac0588932a5aafb2e73576c8231ba90770f969ec3669b08580c',NOW()-INTERVAL 12 DAY,NOW()-INTERVAL 2 DAY,NULL);

-- 15) bitacorasistema (7)
INSERT INTO bitacorasistema (id,usuarioInternoId,fechaHora,accion,entidad,referenciaEntidad,resumen) VALUES
(1,2,NOW()-INTERVAL 20 DAY,'Alta','Cliente','1','Alta de Cliente #1'),
(2,2,NOW()-INTERVAL 10 DAY,'Alta','OrdenServicio','1','Alta de OrdenServicio #1'),
(3,3,NOW()-INTERVAL 3 DAY,'Cambio de estado','OrdenServicio','3','Cambio de estado de la orden #3'),
(4,4,NOW()-INTERVAL 3 DAY,'Alta','Venta','4','Venta V-0004 por $216.00 (descuento $24.00)'),
(5,4,NOW()-INTERVAL 1 DAY,'Devolución','Venta','6','Venta V-0006 devuelta; inventario regresado · Autorizó el administrador Administrador TecnoFix · solicitó Cajera María López'),
(6,1,NOW()-INTERVAL 1 DAY,'Modificación','Cliente','3','Modificación de Cliente #3'),
(7,4,NOW()-INTERVAL 5 HOUR,'Autorización fallida','Seguridad','0','Contraseña de administrador incorrecta (intento de Cajera María López)');

SET FOREIGN_KEY_CHECKS=1;
