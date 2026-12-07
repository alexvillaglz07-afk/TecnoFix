/* ------Actualización de la base de datos TecnoFix (descuentos por porcentaje).
   ------Ejecutar UNA vez en phpMyAdmin sobre la base tecnofix. El sistema también la aplica solo al entrar (lib.php -> asegurarEsquema).
   ------Si alguna columna ya existe, MySQL avisará "Duplicate column": puede ignorarse. */
SET NAMES utf8mb4;

/* ------Descuento aplicado a cada producto de la venta (en pesos) y el porcentaje usado, si fue por porcentaje */
ALTER TABLE detalleventa ADD COLUMN descuento DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE detalleventa ADD COLUMN descuentoPorcentaje DECIMAL(5,2) DEFAULT NULL;

/* ------Porcentaje del descuento general de la venta (NULL = el descuento general fue en pesos) */
ALTER TABLE venta ADD COLUMN descuentoPorcentaje DECIMAL(5,2) DEFAULT NULL;
