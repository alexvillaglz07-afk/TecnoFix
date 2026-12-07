-- Datos mínimos para poder probar el sistema (ejecutar una sola vez en phpMyAdmin, base tecnofix)
SET NAMES utf8mb4;
INSERT INTO estadoorden (codigo,nombre,descripcionPublica,ordenVisual,esFinal) VALUES
('RECIBIDO','Recibido','Recibimos tu equipo y pronto comenzaremos la revisión.',1,0),
('DIAGNOSTICO','En diagnóstico','Estamos revisando tu equipo para encontrar la falla.',2,0),
('REPARACION','En reparación','Tu equipo está siendo reparado.',3,0),
('LISTO','Listo para entrega','¡Tu equipo está listo! Puedes pasar a recogerlo.',4,0),
('ENTREGADO','Entregado','Equipo entregado al cliente.',5,1),
('CANCELADO','Cancelado','La orden fue cancelada.',6,1);
INSERT INTO serviciocatalogo (nombre,descripcion,precioBase,activo) VALUES
('Cambio de pantalla','Celulares y computadoras',600.00,1),('Cambio de batería','Celulares',350.00,1),('Formateo con respaldo','Computadoras',400.00,1);
INSERT INTO articulo (sku,nombre,tipoArticulo,precioVenta,costoUnitario,existenciaActual,stockMinimo,activo) VALUES
('CAB-USB-C','Cable USB-C 1m','Accesorio',80.00,35.00,25,5,1),('MICA-UNI','Mica de cristal universal','Accesorio',60.00,20.00,40,10,1),('BAT-IP11','Batería iPhone 11','Refacción',450.00,280.00,6,2,1);
