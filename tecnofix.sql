-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 07-12-2026 a las 17:41:20
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `tecnofix`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `articulo`
--

CREATE TABLE `articulo` (
  `id` int(11) NOT NULL,
  `sku` varchar(30) DEFAULT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `tipoArticulo` varchar(50) DEFAULT NULL,
  `precioVenta` decimal(10,2) DEFAULT NULL,
  `costoUnitario` decimal(10,2) DEFAULT NULL,
  `existenciaActual` int(11) DEFAULT NULL,
  `stockMinimo` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `articulo`
--

INSERT INTO `articulo` (`id`, `sku`, `nombre`, `tipoArticulo`, `precioVenta`, `costoUnitario`, `existenciaActual`, `stockMinimo`, `activo`) VALUES
(1, 'REF-001', 'Pantalla LCD para Samsung A32', 'Refacción', 1200.00, 750.00, 7, 2, 1),
(2, 'MAT-002', 'Pasta térmica para procesador', 'Consumible', 160.00, 85.00, 13, 3, 1),
(3, 'MAT-002', 'Pasta térmica para procesador', 'Consumible', 85.00, 60.00, 2, 1, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bitacorasistema`
--

CREATE TABLE `bitacorasistema` (
  `id` int(11) NOT NULL,
  `usuarioInternoId` int(11) DEFAULT NULL,
  `fechaHora` datetime DEFAULT NULL,
  `accion` varchar(50) DEFAULT NULL,
  `entidad` varchar(50) DEFAULT NULL,
  `referenciaEntidad` varchar(50) DEFAULT NULL,
  `resumen` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `bitacorasistema`
--

INSERT INTO `bitacorasistema` (`id`, `usuarioInternoId`, `fechaHora`, `accion`, `entidad`, `referenciaEntidad`, `resumen`) VALUES
(1, 1, '2026-11-30 18:58:53', 'Alta', 'Cliente', '1', 'Alta de Cliente #1'),
(2, 1, '2026-11-30 19:00:49', 'Modificación', 'Cliente', '1', 'Modificación de Cliente #1'),
(3, 1, '2026-11-30 19:01:39', 'Alta', 'Cliente', '2', 'Alta de Cliente #2'),
(4, 1, '2026-11-30 19:02:26', 'Modificación', 'Cliente', '2', 'Modificación de Cliente #2'),
(5, 1, '2026-11-30 19:03:35', 'Modificación', 'Cliente', '2', 'Modificación de Cliente #2'),
(6, 1, '2026-11-30 19:03:47', 'Modificación', 'Cliente', '2', 'Modificación de Cliente #2'),
(7, 1, '2026-11-30 19:06:32', 'Eliminación', 'Cliente', '2', 'Eliminación de Cliente #2'),
(8, 1, '2026-11-30 19:12:38', 'Alta', 'Dispositivo', '1', 'Alta de Dispositivo #1'),
(9, 1, '2026-11-30 19:13:51', 'Alta', 'Dispositivo', '2', 'Alta de Dispositivo #2'),
(10, 1, '2026-11-30 19:17:12', 'Modificación', 'Dispositivo', '2', 'Modificación de Dispositivo #2'),
(11, 1, '2026-11-30 19:18:03', 'Eliminación', 'Dispositivo', '2', 'Eliminación de Dispositivo #2'),
(12, 1, '2026-11-30 20:02:52', 'Alta', 'ServicioCatalogo', '1', 'Alta de ServicioCatalogo #1'),
(13, 1, '2026-11-30 20:03:30', 'Alta', 'ServicioCatalogo', '2', 'Alta de ServicioCatalogo #2'),
(14, 1, '2026-11-30 20:04:49', 'Modificación', 'ServicioCatalogo', '2', 'Modificación de ServicioCatalogo #2'),
(15, 1, '2026-11-30 20:05:22', 'Modificación', 'ServicioCatalogo', '2', 'Modificación de ServicioCatalogo #2'),
(16, 1, '2026-11-30 20:05:38', 'Baja', 'ServicioCatalogo', '2', 'Baja de ServicioCatalogo #2'),
(17, 1, '2026-11-30 20:08:26', 'Alta', 'Articulo', '1', 'Alta de Articulo #1'),
(18, 1, '2026-11-30 20:09:17', 'Alta', 'Articulo', '2', 'Alta de Articulo #2'),
(19, 1, '2026-11-30 20:18:55', 'Modificación', 'Articulo', '2', 'Modificación de Articulo #2'),
(20, 1, '2026-11-30 20:19:34', 'Baja', 'Articulo', '2', 'Baja de Articulo #2'),
(21, 1, '2026-11-30 20:21:22', 'Alta', 'MovimientoInventario', '1', 'Alta de MovimientoInventario #1'),
(22, 1, '2026-11-30 20:22:00', 'Modificación', 'Articulo', '2', 'Modificación de Articulo #2'),
(23, 1, '2026-11-30 20:22:40', 'Alta', 'MovimientoInventario', '2', 'Alta de MovimientoInventario #2'),
(24, 1, '2026-11-30 20:23:00', 'Eliminación', 'MovimientoInventario', '2', 'Eliminación de MovimientoInventario #2'),
(25, 1, '2026-11-30 20:23:45', 'Alta', 'MovimientoInventario', '3', 'Alta de MovimientoInventario #3'),
(26, 1, '2026-11-30 20:25:29', 'Modificación', 'MovimientoInventario', '3', 'Modificación de MovimientoInventario #3'),
(27, 1, '2026-11-30 20:26:31', 'Modificación', 'ServicioCatalogo', '2', 'Modificación de ServicioCatalogo #2'),
(28, 1, '2026-11-30 20:29:54', 'Alta', 'Venta', '1', 'Venta V-0001 por $1,285.00 (descuento $75.00)'),
(29, 1, '2026-11-30 20:31:09', 'Alta', 'Venta', '2', 'Venta V-0002 por $1,200.00'),
(30, 1, '2026-11-30 20:32:12', 'Modificación', 'Venta', '1', 'Modificación de venta #1'),
(31, 1, '2026-11-30 20:34:33', 'Devolución', 'Venta', '2', 'Venta V-0002 devuelta; inventario regresado'),
(32, 1, '2026-11-30 20:37:15', 'Alta', 'UsuarioInterno', '4', 'Alta de UsuarioInterno #4'),
(33, 1, '2026-11-30 20:37:44', 'Alta', 'UsuarioInterno', '5', 'Alta de UsuarioInterno #5'),
(34, 1, '2026-11-30 20:37:55', 'Baja', 'UsuarioInterno', '5', 'Baja de UsuarioInterno #5'),
(35, 1, '2026-11-30 20:38:03', 'Modificación', 'UsuarioInterno', '5', 'Modificación de UsuarioInterno #5'),
(36, 1, '2026-11-30 20:39:19', 'Modificación', 'UsuarioInterno', '4', 'Modificación de UsuarioInterno #4'),
(37, 1, '2026-11-30 20:39:34', 'Baja', 'UsuarioInterno', '5', 'Baja de UsuarioInterno #5'),
(38, 1, '2026-11-30 20:44:21', 'Alta', 'EstadoOrden', '1', 'Alta de EstadoOrden #1'),
(39, 1, '2026-11-30 20:45:21', 'Alta', 'EstadoOrden', '2', 'Alta de EstadoOrden #2'),
(40, 1, '2026-11-30 20:45:42', 'Alta', 'EstadoOrden', '3', 'Alta de EstadoOrden #3'),
(41, 1, '2026-11-30 20:46:07', 'Alta', 'EstadoOrden', '4', 'Alta de EstadoOrden #4'),
(42, 1, '2026-11-30 20:46:28', 'Alta', 'EstadoOrden', '5', 'Alta de EstadoOrden #5'),
(43, 1, '2026-11-30 20:48:08', 'Modificación', 'EstadoOrden', '5', 'Modificación de EstadoOrden #5'),
(44, 1, '2026-11-30 20:48:32', 'Modificación', 'EstadoOrden', '5', 'Modificación de EstadoOrden #5'),
(45, 1, '2026-11-30 20:48:46', 'Eliminación', 'EstadoOrden', '5', 'Eliminación de EstadoOrden #5'),
(46, 1, '2026-11-30 20:49:16', 'Alta', 'EstadoOrden', '6', 'Alta de EstadoOrden #6'),
(47, 1, '2026-11-30 20:50:03', 'Alta', 'Dispositivo', '3', 'Alta de Dispositivo #3'),
(48, 1, '2026-11-30 20:52:28', 'Alta', 'Dispositivo', '4', 'Alta de Dispositivo #4'),
(49, 1, '2026-11-30 20:52:48', 'Eliminación', 'Dispositivo', '4', 'Eliminación de Dispositivo #4'),
(50, 1, '2026-11-30 20:54:47', 'Alta', 'OrdenServicio', '1', 'Alta de OrdenServicio #1'),
(51, 1, '2026-11-30 20:55:38', 'Alta', 'Cliente', '3', 'Alta de Cliente #3'),
(52, 1, '2026-11-30 20:56:29', 'Alta', 'OrdenServicio', '2', 'Alta de OrdenServicio #2'),
(53, 1, '2026-11-30 20:57:52', 'Modificación', 'OrdenServicio', '1', 'Modificación de OrdenServicio #1'),
(54, 1, '2026-11-30 20:58:26', 'Cambio de estado', 'OrdenServicio', '2', 'Cambio de estado de la orden #2'),
(55, 1, '2026-11-30 20:58:42', 'Eliminación', 'OrdenServicio', '2', 'Eliminación de OrdenServicio #2'),
(56, 1, '2026-11-30 21:01:01', 'Alta', 'OrdenServicio', '3', 'Alta de OrdenServicio #3'),
(57, 1, '2026-11-30 21:02:52', 'Modificación', 'HistorialEstadoOrden', '4', 'Modificación de HistorialEstadoOrden #4'),
(58, 1, '2026-11-30 21:03:09', 'Eliminación', 'HistorialEstadoOrden', '4', 'Eliminación de HistorialEstadoOrden #4'),
(59, 1, '2026-11-30 21:05:06', 'Alta', 'CodigoConsulta', '1', 'Alta de CodigoConsulta #1'),
(60, 1, '2026-11-30 21:05:37', 'Alta', 'CodigoConsulta', '2', 'Alta de CodigoConsulta #2'),
(61, 1, '2026-11-30 21:06:08', 'Modificación', 'CodigoConsulta', '2', 'Modificación de CodigoConsulta #2'),
(62, 1, '2026-11-30 21:06:22', 'Eliminación', 'CodigoConsulta', '2', 'Eliminación de CodigoConsulta #2'),
(63, 1, '2026-11-30 21:08:09', 'Alta', 'ServicioAplicado', '1', 'Alta de ServicioAplicado #1'),
(64, 1, '2026-11-30 21:08:35', 'Alta', 'ServicioAplicado', '2', 'Alta de ServicioAplicado #2'),
(65, 1, '2026-11-30 21:09:15', 'Modificación', 'ServicioAplicado', '2', 'Modificación de ServicioAplicado #2'),
(66, 1, '2026-11-30 21:09:31', 'Eliminación', 'ServicioAplicado', '2', 'Eliminación de ServicioAplicado #2'),
(67, 1, '2026-11-30 21:10:00', 'Alta', 'ServicioAplicado', '3', 'Alta de ServicioAplicado #3'),
(68, 1, '2026-11-30 21:11:22', 'Alta', 'RefaccionUsada', '1', 'Alta de RefaccionUsada #1'),
(69, 1, '2026-11-30 21:11:47', 'Alta', 'RefaccionUsada', '2', 'Alta de RefaccionUsada #2'),
(70, 1, '2026-11-30 21:12:36', 'Modificación', 'RefaccionUsada', '2', 'Modificación de RefaccionUsada #2'),
(71, 1, '2026-11-30 21:12:52', 'Eliminación', 'RefaccionUsada', '2', 'Eliminación de RefaccionUsada #2'),
(72, 1, '2026-11-30 21:25:02', 'Alta', 'Dispositivo', '5', 'Alta de Dispositivo #5'),
(73, 1, '2026-11-30 21:25:42', 'Alta', 'ServicioCatalogo', '3', 'Alta de ServicioCatalogo #3'),
(74, 1, '2026-11-30 21:25:50', 'Baja', 'ServicioCatalogo', '3', 'Baja de ServicioCatalogo #3'),
(75, 1, '2026-11-30 21:26:23', 'Alta', 'Articulo', '3', 'Alta de Articulo #3');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cliente`
--

CREATE TABLE `cliente` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `creadoEn` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `cliente`
--

INSERT INTO `cliente` (`id`, `nombre`, `telefono`, `correo`, `creadoEn`) VALUES
(1, 'PRUEBA01', '7337654321', 'prueba01@gmail.com', '2026-11-30 18:58:53'),
(3, 'PRUEBA02', '7339876543', 'prueba02@gmail.com', '2026-11-30 20:55:38');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `codigoconsulta`
--

CREATE TABLE `codigoconsulta` (
  `id` int(11) NOT NULL,
  `ordenServicioId` int(11) DEFAULT NULL,
  `hashToken` varchar(255) DEFAULT NULL,
  `creadoEn` datetime DEFAULT NULL,
  `expiraEn` datetime DEFAULT NULL,
  `revocadoEn` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `codigoconsulta`
--

INSERT INTO `codigoconsulta` (`id`, `ordenServicioId`, `hashToken`, `creadoEn`, `expiraEn`, `revocadoEn`) VALUES
(1, 3, '50345fd39cfab68e3345b5a43653b7ee92a3c14fa854475a6d3108dfdd831378', '2026-11-30 21:05:06', '2026-12-07 23:59:00', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalleventa`
--

CREATE TABLE `detalleventa` (
  `id` int(11) NOT NULL,
  `ventaId` int(11) DEFAULT NULL,
  `articuloId` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precioUnitario` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `descuento` decimal(10,2) NOT NULL DEFAULT 0.00,
  `descuentoPorcentaje` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `detalleventa`
--

INSERT INTO `detalleventa` (`id`, `ventaId`, `articuloId`, `cantidad`, `precioUnitario`, `subtotal`, `descuento`, `descuentoPorcentaje`) VALUES
(1, 1, 1, 1, 1200.00, 1140.00, 60.00, 5.00),
(2, 1, 2, 1, 160.00, 145.00, 15.00, NULL),
(3, 2, 1, 1, 1200.00, 1200.00, 0.00, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `dispositivo`
--

CREATE TABLE `dispositivo` (
  `id` int(11) NOT NULL,
  `tipo` varchar(30) DEFAULT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `numeroSerie` varchar(50) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `dispositivo`
--

INSERT INTO `dispositivo` (`id`, `tipo`, `marca`, `modelo`, `numeroSerie`, `descripcion`) VALUES
(1, 'Laptop', 'HP', 'Pavilion 15-eg0001la', 'HP5CD123456', 'Laptop con lentitud al iniciar y bajo rendimiento. Requiere mantenimiento preventivo, limpieza interna, cambio de pasta térmica y revisión del disco duro.'),
(3, 'Teléfono celular', 'Samsung', 'Galaxy A32', 'R58N123456A', 'Equipo con pantalla dañada y problemas de respuesta táctil. Requiere reemplazo del módulo de pantalla, revisión del funcionamiento táctil y pruebas generales.'),
(5, 'Teléfono celular', 'Samsung', 'Galaxy A32', 'R58N123456A', 'Equipo con pantalla dañada y problemas de respuesta táctil. Requiere reemplazo del módulo de pantalla, revisión del funcionamiento táctil y pruebas generales.');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estadoorden`
--

CREATE TABLE `estadoorden` (
  `id` int(11) NOT NULL,
  `codigo` varchar(30) DEFAULT NULL,
  `nombre` varchar(50) DEFAULT NULL,
  `descripcionPublica` varchar(255) DEFAULT NULL,
  `ordenVisual` int(11) DEFAULT NULL,
  `esFinal` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `estadoorden`
--

INSERT INTO `estadoorden` (`id`, `codigo`, `nombre`, `descripcionPublica`, `ordenVisual`, `esFinal`) VALUES
(1, 'PEND', 'Pendiente', 'La orden de servicio ha sido registrada y está esperando revisión por parte del técnico.', 1, 0),
(2, 'DIAG', 'En diagnóstico', 'El equipo está siendo revisado para identificar la falla y determinar la reparación necesaria.', 2, 0),
(3, 'REPA', 'En reparación', 'El técnico está realizando los trabajos necesarios para reparar el equipo.', 3, 0),
(4, 'LIST', 'Listo para entregar', 'La reparación ha finalizado y el equipo está disponible para ser recogido por el cliente.', 4, 0),
(6, 'ENTRE', 'Entregado', 'El equipo ha sido entregado al cliente y la orden de servicio ha concluido.', 5, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `historialestadoorden`
--

CREATE TABLE `historialestadoorden` (
  `id` int(11) NOT NULL,
  `ordenServicioId` int(11) DEFAULT NULL,
  `estadoOrdenId` int(11) DEFAULT NULL,
  `usuarioInternoId` int(11) DEFAULT NULL,
  `fechaHora` datetime DEFAULT NULL,
  `mensajePublico` varchar(255) DEFAULT NULL,
  `notaInterna` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `historialestadoorden`
--

INSERT INTO `historialestadoorden` (`id`, `ordenServicioId`, `estadoOrdenId`, `usuarioInternoId`, `fechaHora`, `mensajePublico`, `notaInterna`) VALUES
(1, 1, 2, 1, '2026-11-30 20:54:47', 'Equipo recibido', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientoinventario`
--

CREATE TABLE `movimientoinventario` (
  `id` int(11) NOT NULL,
  `usuarioInternoId` int(11) DEFAULT NULL,
  `articuloId` int(11) DEFAULT NULL,
  `tipo` varchar(20) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `fechaHora` datetime DEFAULT NULL,
  `motivo` varchar(150) DEFAULT NULL,
  `referenciaOrigen` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientoinventario`
--

INSERT INTO `movimientoinventario` (`id`, `usuarioInternoId`, `articuloId`, `tipo`, `cantidad`, `fechaHora`, `motivo`, `referenciaOrigen`) VALUES
(1, 1, 1, 'entrada', 4, '2026-11-30 20:21:22', 'Compra de nuevas pantallas para abastecer el inventario de refacciones.', 'Manual'),
(3, 1, 2, 'salida', 1, '2026-11-30 20:23:45', 'Utilización de pasta para reparación y reemplazo de módulo dañado de un Xiaomi Redmi 12.', 'Manual'),
(4, 1, 1, 'salida', 1, '2026-11-30 20:29:54', 'Venta', 'V-0001'),
(5, 1, 2, 'salida', 1, '2026-11-30 20:29:54', 'Venta', 'V-0001'),
(6, 1, 1, 'salida', 1, '2026-11-30 20:31:09', 'Venta', 'V-0002'),
(7, 1, 1, 'entrada', 1, '2026-11-30 20:34:33', 'Devolución de venta', 'V-0002'),
(8, 1, 1, 'salida', 1, '2026-11-30 21:11:22', 'Refacción usada en orden', 'OS-0003'),
(9, 1, 2, 'salida', 1, '2026-11-30 21:11:47', 'Refacción usada en orden', 'OS-0001'),
(10, 1, 2, 'entrada', 1, '2026-11-30 21:12:52', 'Refacción devuelta (registro eliminado)', 'OS-0001');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenservicio`
--

CREATE TABLE `ordenservicio` (
  `id` int(11) NOT NULL,
  `clienteId` int(11) DEFAULT NULL,
  `tecnicoAsignadoId` int(11) DEFAULT NULL,
  `estadoActualId` int(11) DEFAULT NULL,
  `dispositivoId` int(11) DEFAULT NULL,
  `folio` varchar(20) DEFAULT NULL,
  `fechaRecepcion` datetime DEFAULT NULL,
  `fallaReportada` varchar(500) DEFAULT NULL,
  `diagnostico` varchar(500) DEFAULT NULL,
  `costoEstimado` decimal(10,2) DEFAULT NULL,
  `costoFinal` decimal(10,2) DEFAULT NULL,
  `fechaPrometida` date DEFAULT NULL,
  `fechaCierre` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ordenservicio`
--

INSERT INTO `ordenservicio` (`id`, `clienteId`, `tecnicoAsignadoId`, `estadoActualId`, `dispositivoId`, `folio`, `fechaRecepcion`, `fallaReportada`, `diagnostico`, `costoEstimado`, `costoFinal`, `fechaPrometida`, `fechaCierre`) VALUES
(1, 1, 3, 2, 1, 'OS-0001', '2026-11-30 20:54:47', 'La computadora presenta lentitud al iniciar, se congela constantemente y tarda en abrir los programas.', 'Se detecta acumulación de polvo en el sistema de ventilación y posible deterioro de la pasta térmica. Se recomienda mantenimiento preventivo.', 550.00, NULL, '2026-12-03', NULL),
(3, 3, 3, 3, 3, 'OS-0003', '2026-11-30 21:01:01', 'La pantalla está dañada y el táctil no responde correctamente en algunas zonas.', 'Se requiere reemplazar el módulo de pantalla y realizar pruebas de funcionamiento táctil.', 850.00, NULL, '2026-12-03', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `refaccionusada`
--

CREATE TABLE `refaccionusada` (
  `id` int(11) NOT NULL,
  `ordenServicioId` int(11) DEFAULT NULL,
  `articuloId` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `costoUnitario` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `refaccionusada`
--

INSERT INTO `refaccionusada` (`id`, `ordenServicioId`, `articuloId`, `cantidad`, `costoUnitario`) VALUES
(1, 3, 1, 1, 750.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicioaplicado`
--

CREATE TABLE `servicioaplicado` (
  `id` int(11) NOT NULL,
  `ordenServicioId` int(11) DEFAULT NULL,
  `servicioCatalogoId` int(11) DEFAULT NULL,
  `cantidad` int(11) DEFAULT NULL,
  `precioUnitario` decimal(10,2) DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servicioaplicado`
--

INSERT INTO `servicioaplicado` (`id`, `ordenServicioId`, `servicioCatalogoId`, `cantidad`, `precioUnitario`, `observaciones`) VALUES
(1, 1, 1, 1, 450.00, 'Se realizará limpieza interna, eliminación de polvo, cambio de pasta térmica y revisión del sistema de ventilación.'),
(3, 1, 1, 1, 450.00, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `serviciocatalogo`
--

CREATE TABLE `serviciocatalogo` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `precioBase` decimal(10,2) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `serviciocatalogo`
--

INSERT INTO `serviciocatalogo` (`id`, `nombre`, `descripcion`, `precioBase`, `activo`) VALUES
(1, 'Mantenimiento preventivo de computadora', 'Limpieza interna, eliminación de polvo, cambio de pasta térmica y optimización del sistema operativo.', 450.00, 1),
(2, 'Cambio de pantalla de celular', 'Diagnóstico, retiro de pantalla dañada e instalación de una nueva pantalla con pruebas de funcionamiento táctil.', 100.00, 1),
(3, 'Cambio de pantalla de celular', 'Diagnóstico, retiro de pantalla dañada e instalación de una nueva pantalla con pruebas de funcionamiento táctil.', 100.00, 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuariointerno`
--

CREATE TABLE `usuariointerno` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) DEFAULT NULL,
  `nombreUsuario` varchar(50) DEFAULT NULL,
  `hashContrasena` varchar(255) DEFAULT NULL,
  `rol` varchar(30) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuariointerno`
--

INSERT INTO `usuariointerno` (`id`, `nombre`, `nombreUsuario`, `hashContrasena`, `rol`, `activo`) VALUES
(1, 'Administrador TecnoFix', 'admin', '$2y$10$5thkh4AKDFYdQTaF82uCxuIjUFsW9DLmFO9nFb/07Ka.sgQl21X4a', 'administrador', 1),
(2, 'Cajero TecnoFix', 'cajero', '$2y$10$n4Lqp83GVg34nzkDA3MiTO26FyVUKdPbPMuiCaLI/6k7qZNBzQDzm', 'cajero', 1),
(3, 'Técnico TecnoFix', 'tecnico', '$2y$10$6vydPJznnx8uJRAQd/.XZOd.9oxT8nmB7tyo.lFv2yiS78cNf2USS', 'tecnico', 1),
(4, 'Carlos Hernández Perez', 'carlos.caja2', '$2y$10$gSg444KqrQQfrxJ0qxPs2eP.NTKgVeng0XaooSvKuWiHRHW6YQkBK', 'cajero', 1),
(5, 'Miguel Ángel Torres', 'miguel.tecnico', '$2y$10$STpGFKfgmcjsXAYKn0FlxO19I08Jy4isoTYsNZYR6Df/q7hxY8Ok6', 'tecnico', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `venta`
--

CREATE TABLE `venta` (
  `id` int(11) NOT NULL,
  `usuarioInternoId` int(11) DEFAULT NULL,
  `clienteId` int(11) DEFAULT NULL,
  `folio` varchar(20) DEFAULT NULL,
  `fecha` datetime DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `descuento` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  `estado` varchar(20) DEFAULT NULL,
  `descuentoPorcentaje` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `venta`
--

INSERT INTO `venta` (`id`, `usuarioInternoId`, `clienteId`, `folio`, `fecha`, `subtotal`, `descuento`, `total`, `estado`, `descuentoPorcentaje`) VALUES
(1, 1, NULL, 'V-0001', '2026-11-30 20:29:54', 1360.00, 85.00, 1275.00, 'pagada', NULL),
(2, 1, 1, 'V-0002', '2026-11-30 20:31:09', 1200.00, 0.00, 1200.00, 'devuelta', NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `articulo`
--
ALTER TABLE `articulo`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `bitacorasistema`
--
ALTER TABLE `bitacorasistema`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuarioInternoId` (`usuarioInternoId`);

--
-- Indices de la tabla `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `codigoconsulta`
--
ALTER TABLE `codigoconsulta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ordenServicioId` (`ordenServicioId`);

--
-- Indices de la tabla `detalleventa`
--
ALTER TABLE `detalleventa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ventaId` (`ventaId`),
  ADD KEY `articuloId` (`articuloId`);

--
-- Indices de la tabla `dispositivo`
--
ALTER TABLE `dispositivo`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `estadoorden`
--
ALTER TABLE `estadoorden`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `codigo` (`codigo`);

--
-- Indices de la tabla `historialestadoorden`
--
ALTER TABLE `historialestadoorden`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ordenServicioId` (`ordenServicioId`),
  ADD KEY `estadoOrdenId` (`estadoOrdenId`),
  ADD KEY `usuarioInternoId` (`usuarioInternoId`);

--
-- Indices de la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuarioInternoId` (`usuarioInternoId`),
  ADD KEY `articuloId` (`articuloId`);

--
-- Indices de la tabla `ordenservicio`
--
ALTER TABLE `ordenservicio`
  ADD PRIMARY KEY (`id`),
  ADD KEY `clienteId` (`clienteId`),
  ADD KEY `tecnicoAsignadoId` (`tecnicoAsignadoId`),
  ADD KEY `estadoActualId` (`estadoActualId`),
  ADD KEY `dispositivoId` (`dispositivoId`);

--
-- Indices de la tabla `refaccionusada`
--
ALTER TABLE `refaccionusada`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ordenServicioId` (`ordenServicioId`),
  ADD KEY `articuloId` (`articuloId`);

--
-- Indices de la tabla `servicioaplicado`
--
ALTER TABLE `servicioaplicado`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ordenServicioId` (`ordenServicioId`),
  ADD KEY `servicioCatalogoId` (`servicioCatalogoId`);

--
-- Indices de la tabla `serviciocatalogo`
--
ALTER TABLE `serviciocatalogo`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuariointerno`
--
ALTER TABLE `usuariointerno`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombreUsuario` (`nombreUsuario`);

--
-- Indices de la tabla `venta`
--
ALTER TABLE `venta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuarioInternoId` (`usuarioInternoId`),
  ADD KEY `clienteId` (`clienteId`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `articulo`
--
ALTER TABLE `articulo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `bitacorasistema`
--
ALTER TABLE `bitacorasistema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT de la tabla `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `codigoconsulta`
--
ALTER TABLE `codigoconsulta`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `detalleventa`
--
ALTER TABLE `detalleventa`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `dispositivo`
--
ALTER TABLE `dispositivo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `estadoorden`
--
ALTER TABLE `estadoorden`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `historialestadoorden`
--
ALTER TABLE `historialestadoorden`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `ordenservicio`
--
ALTER TABLE `ordenservicio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `refaccionusada`
--
ALTER TABLE `refaccionusada`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `servicioaplicado`
--
ALTER TABLE `servicioaplicado`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `serviciocatalogo`
--
ALTER TABLE `serviciocatalogo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `usuariointerno`
--
ALTER TABLE `usuariointerno`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `venta`
--
ALTER TABLE `venta`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `bitacorasistema`
--
ALTER TABLE `bitacorasistema`
  ADD CONSTRAINT `bitacorasistema_ibfk_1` FOREIGN KEY (`usuarioInternoId`) REFERENCES `usuariointerno` (`id`);

--
-- Filtros para la tabla `codigoconsulta`
--
ALTER TABLE `codigoconsulta`
  ADD CONSTRAINT `codigoconsulta_ibfk_1` FOREIGN KEY (`ordenServicioId`) REFERENCES `ordenservicio` (`id`);

--
-- Filtros para la tabla `detalleventa`
--
ALTER TABLE `detalleventa`
  ADD CONSTRAINT `detalleventa_ibfk_1` FOREIGN KEY (`ventaId`) REFERENCES `venta` (`id`),
  ADD CONSTRAINT `detalleventa_ibfk_2` FOREIGN KEY (`articuloId`) REFERENCES `articulo` (`id`);

--
-- Filtros para la tabla `historialestadoorden`
--
ALTER TABLE `historialestadoorden`
  ADD CONSTRAINT `historialestadoorden_ibfk_1` FOREIGN KEY (`ordenServicioId`) REFERENCES `ordenservicio` (`id`),
  ADD CONSTRAINT `historialestadoorden_ibfk_2` FOREIGN KEY (`estadoOrdenId`) REFERENCES `estadoorden` (`id`),
  ADD CONSTRAINT `historialestadoorden_ibfk_3` FOREIGN KEY (`usuarioInternoId`) REFERENCES `usuariointerno` (`id`);

--
-- Filtros para la tabla `movimientoinventario`
--
ALTER TABLE `movimientoinventario`
  ADD CONSTRAINT `movimientoinventario_ibfk_1` FOREIGN KEY (`usuarioInternoId`) REFERENCES `usuariointerno` (`id`),
  ADD CONSTRAINT `movimientoinventario_ibfk_2` FOREIGN KEY (`articuloId`) REFERENCES `articulo` (`id`);

--
-- Filtros para la tabla `ordenservicio`
--
ALTER TABLE `ordenservicio`
  ADD CONSTRAINT `ordenservicio_ibfk_1` FOREIGN KEY (`clienteId`) REFERENCES `cliente` (`id`),
  ADD CONSTRAINT `ordenservicio_ibfk_2` FOREIGN KEY (`tecnicoAsignadoId`) REFERENCES `usuariointerno` (`id`),
  ADD CONSTRAINT `ordenservicio_ibfk_3` FOREIGN KEY (`estadoActualId`) REFERENCES `estadoorden` (`id`),
  ADD CONSTRAINT `ordenservicio_ibfk_4` FOREIGN KEY (`dispositivoId`) REFERENCES `dispositivo` (`id`);

--
-- Filtros para la tabla `refaccionusada`
--
ALTER TABLE `refaccionusada`
  ADD CONSTRAINT `refaccionusada_ibfk_1` FOREIGN KEY (`ordenServicioId`) REFERENCES `ordenservicio` (`id`),
  ADD CONSTRAINT `refaccionusada_ibfk_2` FOREIGN KEY (`articuloId`) REFERENCES `articulo` (`id`);

--
-- Filtros para la tabla `servicioaplicado`
--
ALTER TABLE `servicioaplicado`
  ADD CONSTRAINT `servicioaplicado_ibfk_1` FOREIGN KEY (`ordenServicioId`) REFERENCES `ordenservicio` (`id`),
  ADD CONSTRAINT `servicioaplicado_ibfk_2` FOREIGN KEY (`servicioCatalogoId`) REFERENCES `serviciocatalogo` (`id`);

--
-- Filtros para la tabla `venta`
--
ALTER TABLE `venta`
  ADD CONSTRAINT `venta_ibfk_1` FOREIGN KEY (`usuarioInternoId`) REFERENCES `usuariointerno` (`id`),
  ADD CONSTRAINT `venta_ibfk_2` FOREIGN KEY (`clienteId`) REFERENCES `cliente` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
