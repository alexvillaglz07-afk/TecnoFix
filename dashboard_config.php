<?php
// ------CONFIGURACIÓN DEL DASHBOARD
// ------Aquí se decide QUÉ se muestra y A QUIÉN. El motor (dashboard.php) no necesita cambios para:
// ------  · quitar un bloque           -> borrar (o comentar) su entrada en 'widgets'
// ------  · cambiar el orden           -> mover la entrada de lugar
// ------  · cambiar título/etiquetas   -> editar 'titulo', 'kpis' o 'columnas'
// ------  · mostrar tabla en vez de gráfica al abrir -> 'inicio'=>'tabla'
// ------  · cambiar el tipo de gráfica -> 'grafica'=>'bar' | 'barh' (barras horizontales) | 'line' | 'doughnut'
// ------  · agregar un bloque nuevo    -> copiar uno parecido y cambiar su 'sql'
// ------
// ------Cada widget:
// ------  'id'       identificador único (también sirve para recordar si el usuario lo dejó en tabla o gráfica)
// ------  'vista'    general | tecnico | cajero   (qué pantalla lo muestra; ver 'vistas' abajo)
// ------  'tipo'     kpi (tarjetas con números) | tabla | grafica (gráfica con botón para ver como tabla)
// ------  'ancho'    1 = media pantalla · 2 = pantalla completa
// ------  'sql'      consulta. Parámetros disponibles: :ini y :fin (rango de fechas; :fin es exclusivo) · :uid (usuario que se está viendo)
// ------             {PERIODO:columna} se reemplaza por el día o el mes según el largo del rango (para gráficas en el tiempo)
// ------  'kpis'     (tipo kpi)      columna => [etiqueta, formato, icono]
// ------  'columnas' (tabla/gráfica)  columna => [etiqueta, formato]. La 1a columna es la etiqueta del eje / categoría
// ------  'series'   (gráfica)       columnas que se dibujan (deben tener la misma unidad: nunca mezclar $ con piezas)
// ------  formatos:  num (entero) · din (dinero) · dias (1 decimal + "días") · txt · fecha · pct
// ------  'nota'     texto pequeño de ayuda bajo el título (opcional)

// ------Estados que cuentan como "equipo reparado" (códigos de la tabla estadoorden). Cambiar aquí si se agregan estados.
$REPARADO="'LISTO','ENTREGADO'";
// ------Subconsulta: fecha en que cada orden llegó por primera vez a un estado de "reparado"
$REP="(SELECT h.ordenServicioId oid, MIN(h.fechaHora) f FROM HistorialEstadoOrden h JOIN EstadoOrden eh ON eh.id=h.estadoOrdenId WHERE eh.codigo IN ($REPARADO) GROUP BY h.ordenServicioId)";
// ------Orden atrasada: abierta, sin estar lista, y con fecha prometida vencida
$ATR="e.esFinal=0 AND e.codigo NOT IN ($REPARADO) AND o.fechaPrometida IS NOT NULL AND o.fechaPrometida<CURDATE()";
// ------Ventas válidas (las devueltas no cuentan)
$VOK="v.estado<>'devuelta' AND v.fecha>=:ini AND v.fecha<:fin";
// ------Reparaciones cobradas (igual que en el Corte de caja)
$ROK="e.esFinal=1 AND e.codigo<>'CANCELADO' AND o.fechaCierre>=:ini AND o.fechaCierre<:fin";

return [
// ------Vistas: quién puede ver cada una. 'rolUsuario' = de qué rol se elige al usuario (el admin puede ver a cualquiera).
'vistas'=>[
  'general'=>['titulo'=>'🏢 General del negocio','roles'=>['administrador']],
  'tecnico'=>['titulo'=>'🛠️ Técnico','roles'=>['administrador','tecnico'],'rolUsuario'=>['tecnico']],
  'cajero' =>['titulo'=>'💰 Cajero','roles'=>['administrador','cajero'],'rolUsuario'=>['cajero','administrador']],
],
// ------Vista con la que abre cada rol
'inicio'=>['administrador'=>'general','tecnico'=>'tecnico','cajero'=>'cajero'],

'widgets'=>[

/* =====================================================  VISTA GENERAL (solo administrador)  ===================================================== */
['id'=>'gen_kpis','vista'=>'general','tipo'=>'kpi','ancho'=>2,'titulo'=>'Resumen del periodo',
 'sql'=>"SELECT
   (SELECT COALESCE(SUM(v.total),0) FROM Venta v WHERE $VOK) ventas,
   (SELECT COALESCE(SUM(COALESCE(o.costoFinal,o.costoEstimado,0)),0) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $ROK) reparaciones,
   (SELECT COALESCE(SUM(v.total),0) FROM Venta v WHERE $VOK)
    -(SELECT COALESCE(SUM(d.cantidad*a.costoUnitario),0) FROM DetalleVenta d JOIN Venta v ON v.id=d.ventaId JOIN Articulo a ON a.id=d.articuloId WHERE $VOK)
    +(SELECT COALESCE(SUM(COALESCE(o.costoFinal,o.costoEstimado,0)),0) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $ROK)
    -(SELECT COALESCE(SUM(r.cantidad*r.costoUnitario),0) FROM RefaccionUsada r JOIN OrdenServicio o ON o.id=r.ordenServicioId JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $ROK) ganancia,
   (SELECT COUNT(*) FROM OrdenServicio o WHERE o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin) recibidas,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id WHERE rep.f>=:ini AND rep.f<:fin) reparados,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE e.esFinal=0) abiertas,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $ATR) atrasadas,
   (SELECT COUNT(*) FROM Articulo WHERE activo=1 AND existenciaActual<=stockMinimo) stock_bajo",
 'kpis'=>['ventas'=>['Ventas de productos','din','🛒'],'reparaciones'=>['Reparaciones cobradas','din','🛠️'],'ganancia'=>['Ganancia aprox.','din','📈'],
   'recibidas'=>['Equipos recibidos','num','📥'],'reparados'=>['Equipos reparados','num','✅'],'abiertas'=>['Órdenes abiertas (hoy)','num','🔓'],
   'atrasadas'=>['Órdenes atrasadas (hoy)','num','⏰'],'stock_bajo'=>['Artículos con stock bajo','num','📦']]],

['id'=>'gen_ingresos','vista'=>'general','tipo'=>'grafica','grafica'=>'line','ancho'=>2,'titulo'=>'Ingresos en el tiempo',
 'sql'=>"SELECT periodo, SUM(ventas) ventas, SUM(reparaciones) reparaciones FROM (
   SELECT {PERIODO:v.fecha} periodo, v.total ventas, 0 reparaciones FROM Venta v WHERE $VOK
   UNION ALL
   SELECT {PERIODO:o.fechaCierre}, 0, COALESCE(o.costoFinal,o.costoEstimado,0) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE $ROK
  ) x GROUP BY periodo ORDER BY periodo",
 'columnas'=>['periodo'=>['Periodo','txt'],'ventas'=>['Ventas','din'],'reparaciones'=>['Reparaciones','din']],'series'=>['ventas','reparaciones']],

['id'=>'gen_estados','vista'=>'general','tipo'=>'grafica','grafica'=>'doughnut','ancho'=>1,'titulo'=>'Órdenes abiertas por estado','nota'=>'Situación actual (no depende del rango de fechas).',
 'sql'=>"SELECT e.nombre estado, COUNT(*) ordenes FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE e.esFinal=0 GROUP BY e.id,e.nombre,e.ordenVisual ORDER BY e.ordenVisual",
 'columnas'=>['estado'=>['Estado','txt'],'ordenes'=>['Órdenes','num']],'series'=>['ordenes']],

['id'=>'gen_tecnicos','vista'=>'general','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Equipos reparados por técnico',
 'sql'=>"SELECT u.nombre tecnico,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id WHERE o.tecnicoAsignadoId=u.id AND rep.f>=:ini AND rep.f<:fin) reparados,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=u.id AND e.esFinal=0) en_proceso,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=u.id AND $ATR) atrasadas
  FROM UsuarioInterno u WHERE u.rol='tecnico' AND u.activo=1 ORDER BY reparados DESC",
 'columnas'=>['tecnico'=>['Técnico','txt'],'reparados'=>['Reparados','num'],'en_proceso'=>['En proceso (hoy)','num'],'atrasadas'=>['Atrasadas (hoy)','num']],'series'=>['reparados']],

['id'=>'gen_cajeros','vista'=>'general','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Ventas por cajero',
 'sql'=>"SELECT COALESCE(u.nombre,'—') cajero, COUNT(*) ventas, SUM(v.total) total FROM Venta v LEFT JOIN UsuarioInterno u ON u.id=v.usuarioInternoId WHERE $VOK GROUP BY v.usuarioInternoId,u.nombre ORDER BY total DESC",
 'columnas'=>['cajero'=>['Cajero','txt'],'ventas'=>['Ventas','num'],'total'=>['Total','din']],'series'=>['total']],

['id'=>'gen_productos','vista'=>'general','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Productos más vendidos',
 'sql'=>"SELECT a.nombre producto, SUM(d.cantidad) piezas, SUM(d.subtotal) importe FROM DetalleVenta d JOIN Venta v ON v.id=d.ventaId JOIN Articulo a ON a.id=d.articuloId WHERE $VOK GROUP BY a.id,a.nombre ORDER BY piezas DESC LIMIT 10",
 'columnas'=>['producto'=>['Producto','txt'],'piezas'=>['Piezas','num'],'importe'=>['Importe','din']],'series'=>['piezas']],

['id'=>'gen_servicios','vista'=>'general','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Servicios más solicitados','nota'=>'Servicios aplicados a órdenes recibidas en el periodo.',
 'sql'=>"SELECT sc.nombre servicio, SUM(sa.cantidad) veces, SUM(sa.cantidad*sa.precioUnitario) importe FROM ServicioAplicado sa JOIN ServicioCatalogo sc ON sc.id=sa.servicioCatalogoId JOIN OrdenServicio o ON o.id=sa.ordenServicioId WHERE o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin GROUP BY sc.id,sc.nombre ORDER BY veces DESC LIMIT 10",
 'columnas'=>['servicio'=>['Servicio','txt'],'veces'=>['Veces','num'],'importe'=>['Importe','din']],'series'=>['veces']],

['id'=>'gen_stock','vista'=>'general','tipo'=>'tabla','ancho'=>1,'titulo'=>'📦 Artículos con stock bajo','nota'=>'Existencia igual o menor al stock mínimo.',
 'sql'=>"SELECT nombre articulo, sku, existenciaActual existencia, stockMinimo minimo FROM Articulo WHERE activo=1 AND existenciaActual<=stockMinimo ORDER BY existenciaActual, nombre",
 'columnas'=>['articulo'=>['Artículo','txt'],'sku'=>['SKU','txt'],'existencia'=>['Existencia','num'],'minimo'=>['Mínimo','num']]],

['id'=>'gen_atrasadas','vista'=>'general','tipo'=>'tabla','ancho'=>2,'titulo'=>'⏰ Órdenes atrasadas',
 'sql'=>"SELECT o.folio, c.nombre cliente, CONCAT_WS(' ',d.tipo,d.marca,d.modelo) equipo, COALESCE(u.nombre,'Sin asignar') tecnico, e.nombre estado, o.fechaPrometida prometida, DATEDIFF(CURDATE(),o.fechaPrometida) dias
  FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId LEFT JOIN Cliente c ON c.id=o.clienteId LEFT JOIN Dispositivo d ON d.id=o.dispositivoId LEFT JOIN UsuarioInterno u ON u.id=o.tecnicoAsignadoId
  WHERE $ATR ORDER BY o.fechaPrometida LIMIT 50",
 'columnas'=>['folio'=>['Folio','txt'],'cliente'=>['Cliente','txt'],'equipo'=>['Equipo','txt'],'tecnico'=>['Técnico','txt'],'estado'=>['Estado','txt'],'prometida'=>['Prometida','fecha'],'dias'=>['Días de atraso','num']]],

/* =====================================================  VISTA TÉCNICO (cada técnico ve lo suyo)  ===================================================== */
['id'=>'tec_kpis','vista'=>'tecnico','tipo'=>'kpi','ancho'=>2,'titulo'=>'Mi desempeño en el periodo',
 'sql'=>"SELECT
   (SELECT COUNT(*) FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id WHERE o.tecnicoAsignadoId=:uid AND rep.f>=:ini AND rep.f<:fin) reparados,
   (SELECT COUNT(*) FROM OrdenServicio o WHERE o.tecnicoAsignadoId=:uid AND o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin) asignados,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=:uid AND e.esFinal=0 AND e.codigo NOT IN ($REPARADO)) en_proceso,
   (SELECT COUNT(*) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=:uid AND $ATR) atrasadas,
   (SELECT AVG(TIMESTAMPDIFF(HOUR,o.fechaRecepcion,rep.f))/24 FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id WHERE o.tecnicoAsignadoId=:uid AND rep.f>=:ini AND rep.f<:fin) dias_prom,
   (SELECT COALESCE(SUM(COALESCE(o.costoFinal,o.costoEstimado,0)),0) FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=:uid AND $ROK) ingresos",
 'kpis'=>['reparados'=>['Equipos reparados','num','✅'],'asignados'=>['Equipos asignados','num','📥'],'en_proceso'=>['En proceso (hoy)','num','🔧'],
   'atrasadas'=>['Atrasadas (hoy)','num','⏰'],'dias_prom'=>['Tiempo promedio de reparación','dias','⏱️'],'ingresos'=>['Reparaciones cobradas','din','💵']]],

['id'=>'tec_periodo','vista'=>'tecnico','tipo'=>'grafica','grafica'=>'bar','ancho'=>2,'titulo'=>'Equipos reparados en el tiempo',
 'sql'=>"SELECT {PERIODO:rep.f} periodo, COUNT(*) reparados FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id WHERE o.tecnicoAsignadoId=:uid AND rep.f>=:ini AND rep.f<:fin GROUP BY periodo ORDER BY periodo",
 'columnas'=>['periodo'=>['Periodo','txt'],'reparados'=>['Reparados','num']],'series'=>['reparados']],

['id'=>'tec_estados','vista'=>'tecnico','tipo'=>'grafica','grafica'=>'doughnut','ancho'=>1,'titulo'=>'Mis órdenes por estado','nota'=>'Órdenes asignadas recibidas en el periodo, según su estado actual.',
 'sql'=>"SELECT e.nombre estado, COUNT(*) ordenes FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId WHERE o.tecnicoAsignadoId=:uid AND o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin GROUP BY e.id,e.nombre,e.ordenVisual ORDER BY e.ordenVisual",
 'columnas'=>['estado'=>['Estado','txt'],'ordenes'=>['Órdenes','num']],'series'=>['ordenes']],

['id'=>'tec_tipos','vista'=>'tecnico','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Tipos de equipo reparados',
 'sql'=>"SELECT COALESCE(NULLIF(TRIM(d.tipo),''),'Sin tipo') tipo_equipo, COUNT(*) equipos FROM OrdenServicio o JOIN $REP rep ON rep.oid=o.id LEFT JOIN Dispositivo d ON d.id=o.dispositivoId WHERE o.tecnicoAsignadoId=:uid AND rep.f>=:ini AND rep.f<:fin GROUP BY tipo_equipo ORDER BY equipos DESC LIMIT 10",
 'columnas'=>['tipo_equipo'=>['Tipo de equipo','txt'],'equipos'=>['Equipos','num']],'series'=>['equipos']],

['id'=>'tec_servicios','vista'=>'tecnico','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Servicios que más realicé',
 'sql'=>"SELECT sc.nombre servicio, SUM(sa.cantidad) veces, SUM(sa.cantidad*sa.precioUnitario) importe FROM ServicioAplicado sa JOIN ServicioCatalogo sc ON sc.id=sa.servicioCatalogoId JOIN OrdenServicio o ON o.id=sa.ordenServicioId WHERE o.tecnicoAsignadoId=:uid AND o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin GROUP BY sc.id,sc.nombre ORDER BY veces DESC LIMIT 10",
 'columnas'=>['servicio'=>['Servicio','txt'],'veces'=>['Veces','num'],'importe'=>['Importe','din']],'series'=>['veces']],

['id'=>'tec_refacciones','vista'=>'tecnico','tipo'=>'tabla','ancho'=>1,'titulo'=>'🔩 Refacciones que usé',
 'sql'=>"SELECT a.nombre refaccion, SUM(r.cantidad) piezas, SUM(r.cantidad*r.costoUnitario) costo FROM RefaccionUsada r JOIN Articulo a ON a.id=r.articuloId JOIN OrdenServicio o ON o.id=r.ordenServicioId WHERE o.tecnicoAsignadoId=:uid AND o.fechaRecepcion>=:ini AND o.fechaRecepcion<:fin GROUP BY a.id,a.nombre ORDER BY piezas DESC",
 'columnas'=>['refaccion'=>['Refacción','txt'],'piezas'=>['Piezas','num'],'costo'=>['Costo','din']]],

['id'=>'tec_pendientes','vista'=>'tecnico','tipo'=>'tabla','ancho'=>2,'titulo'=>'📋 Mis órdenes pendientes','nota'=>'Órdenes abiertas asignadas, ordenadas por fecha prometida (situación actual).',
 'sql'=>"SELECT o.folio, c.nombre cliente, CONCAT_WS(' ',d.tipo,d.marca,d.modelo) equipo, e.nombre estado, o.fechaRecepcion recibido, o.fechaPrometida prometida, IF($ATR,'⏰ Sí','No') atrasada
  FROM OrdenServicio o JOIN EstadoOrden e ON e.id=o.estadoActualId LEFT JOIN Cliente c ON c.id=o.clienteId LEFT JOIN Dispositivo d ON d.id=o.dispositivoId
  WHERE o.tecnicoAsignadoId=:uid AND e.esFinal=0 ORDER BY o.fechaPrometida IS NULL, o.fechaPrometida, o.id LIMIT 100",
 'columnas'=>['folio'=>['Folio','txt'],'cliente'=>['Cliente','txt'],'equipo'=>['Equipo','txt'],'estado'=>['Estado','txt'],'recibido'=>['Recibido','fecha'],'prometida'=>['Prometida','fecha'],'atrasada'=>['Atrasada','txt']]],

/* =====================================================  VISTA CAJERO (cada cajero ve lo suyo)  ===================================================== */
['id'=>'caj_kpis','vista'=>'cajero','tipo'=>'kpi','ancho'=>2,'titulo'=>'Mis ventas en el periodo',
 'sql'=>"SELECT
   (SELECT COUNT(*) FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK) ventas,
   (SELECT COALESCE(SUM(v.total),0) FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK) total,
   (SELECT COALESCE(AVG(v.total),0) FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK) promedio,
   (SELECT COALESCE(SUM(d.cantidad),0) FROM DetalleVenta d JOIN Venta v ON v.id=d.ventaId WHERE v.usuarioInternoId=:uid AND $VOK) piezas,
   (SELECT COALESCE(SUM(v.descuento),0) FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK) descuentos,
   (SELECT COUNT(*) FROM Venta v WHERE v.usuarioInternoId=:uid AND v.estado='devuelta' AND v.fecha>=:ini AND v.fecha<:fin) devueltas,
   (SELECT COUNT(*) FROM HistorialEstadoOrden h WHERE h.usuarioInternoId=:uid AND h.fechaHora>=:ini AND h.fechaHora<:fin
      AND h.id=(SELECT MIN(h2.id) FROM HistorialEstadoOrden h2 WHERE h2.ordenServicioId=h.ordenServicioId)) recibidos",
 'kpis'=>['ventas'=>['Ventas realizadas','num','🧾'],'total'=>['Total vendido','din','💰'],'promedio'=>['Ticket promedio','din','📊'],'piezas'=>['Piezas vendidas','num','📦'],
   'descuentos'=>['Descuentos otorgados','din','🏷️'],'devueltas'=>['Ventas devueltas','num','↩️'],'recibidos'=>['Equipos recibidos','num','📥']]],

['id'=>'caj_periodo','vista'=>'cajero','tipo'=>'grafica','grafica'=>'bar','ancho'=>2,'titulo'=>'Total vendido en el tiempo',
 'sql'=>"SELECT {PERIODO:v.fecha} periodo, SUM(v.total) total, COUNT(*) ventas FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK GROUP BY periodo ORDER BY periodo",
 'columnas'=>['periodo'=>['Periodo','txt'],'total'=>['Total vendido','din'],'ventas'=>['Ventas','num']],'series'=>['total']],

['id'=>'caj_productos','vista'=>'cajero','tipo'=>'grafica','grafica'=>'barh','ancho'=>1,'titulo'=>'Productos que más vendí',
 'sql'=>"SELECT a.nombre producto, SUM(d.cantidad) piezas, SUM(d.subtotal) importe FROM DetalleVenta d JOIN Venta v ON v.id=d.ventaId JOIN Articulo a ON a.id=d.articuloId WHERE v.usuarioInternoId=:uid AND $VOK GROUP BY a.id,a.nombre ORDER BY piezas DESC LIMIT 10",
 'columnas'=>['producto'=>['Producto','txt'],'piezas'=>['Piezas','num'],'importe'=>['Importe','din']],'series'=>['piezas']],

['id'=>'caj_horas','vista'=>'cajero','tipo'=>'grafica','grafica'=>'bar','ancho'=>1,'titulo'=>'¿A qué hora vendo más?',
 'sql'=>"SELECT CONCAT(LPAD(HOUR(v.fecha),2,'0'),':00') hora, COUNT(*) ventas, SUM(v.total) total FROM Venta v WHERE v.usuarioInternoId=:uid AND $VOK GROUP BY hora ORDER BY hora",
 'columnas'=>['hora'=>['Hora','txt'],'ventas'=>['Ventas','num'],'total'=>['Total','din']],'series'=>['ventas']],

['id'=>'caj_ultimas','vista'=>'cajero','tipo'=>'tabla','ancho'=>2,'titulo'=>'🧾 Mis últimas ventas',
 'sql'=>"SELECT v.folio, v.fecha, COALESCE(c.nombre,'Público general') cliente, v.descuento, v.total, IF(v.estado='devuelta','DEVUELTA','Pagada') estado FROM Venta v LEFT JOIN Cliente c ON c.id=v.clienteId WHERE v.usuarioInternoId=:uid AND v.fecha>=:ini AND v.fecha<:fin ORDER BY v.id DESC LIMIT 15",
 'columnas'=>['folio'=>['Folio','txt'],'fecha'=>['Fecha y hora','txt'],'cliente'=>['Cliente','txt'],'descuento'=>['Descuento','din'],'total'=>['Total','din'],'estado'=>['Estado','txt']]],
],
];
