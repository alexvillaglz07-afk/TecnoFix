<?php
// Menú: nombre => [icono, roles con acceso, submenús]   (los roles se afinan después)
$menu=[
'Clientes'=>['👤',['administrador','cajero'],['Registrar cliente','Consultar clientes']],
'Dispositivos'=>['📱',['administrador','cajero','tecnico'],['Registrar dispositivo','Consultar dispositivos']],
'Órdenes de servicio'=>['🛠️',['administrador','cajero','tecnico'],['Nueva orden','Seguimiento y estados','Reporte por estatus','Historial de estados','Códigos de consulta']],   // ------Nuevo submenú: Reporte por estatus
'Servicios'=>['🧰',['administrador','tecnico'],['Catálogo de servicios','Servicios aplicados']],
'Inventario'=>['📦',['administrador','tecnico'],['Artículos','Movimientos de inventario','Refacciones usadas']],
'Ventas'=>['💰',['administrador','cajero'],['Nueva venta','Consultar ventas','Corte de caja']],
'Administración'=>['⚙️',['administrador'],['Registrar usuario','Consultar usuarios','Bitácora del sistema','Estados de orden']],
];
// ------Submenús con acceso más limitado que su módulo (si no aparece aquí, lo ven todos los roles del módulo).
// ------Técnico: solo consulta lo de SUS órdenes (no registra clientes ni dispositivos, no ve catálogo, artículos ni códigos de consulta).
$subRoles=[
'Registrar dispositivo'=>['administrador','cajero'],
'Nueva orden'=>['administrador','cajero'],
'Códigos de consulta'=>['administrador','cajero'],
'Catálogo de servicios'=>['administrador'],
'Artículos'=>['administrador'],'Movimientos de inventario'=>['administrador'],
];
// submenú => [entidad, modo]   modos: reg (formulario) · cons (tabla) · all (formulario + tabla) · seg (tabla + cambio de estado) · vnueva / vcons (ventas)
$rutas=[
'Registrar cliente'=>['Cliente','reg'],'Consultar clientes'=>['Cliente','cons'],
'Registrar dispositivo'=>['Dispositivo','reg'],'Consultar dispositivos'=>['Dispositivo','cons'],
'Nueva orden'=>['OrdenServicio','reg'],'Seguimiento y estados'=>['OrdenServicio','seg'],'Reporte por estatus'=>['OrdenServicio','rep'],   // ------modo rep -> reporte_estatus.php
'Historial de estados'=>['HistorialEstadoOrden','cons'],'Códigos de consulta'=>['CodigoConsulta','all'],
'Catálogo de servicios'=>['ServicioCatalogo','all'],'Servicios aplicados'=>['ServicioAplicado','all'],
'Artículos'=>['Articulo','all'],'Movimientos de inventario'=>['MovimientoInventario','all'],'Refacciones usadas'=>['RefaccionUsada','all'],
'Nueva venta'=>['Venta','vnueva'],'Consultar ventas'=>['Venta','vcons'],'Corte de caja'=>['Venta','corte'],
'Registrar usuario'=>['UsuarioInterno','reg'],'Consultar usuarios'=>['UsuarioInterno','cons'],
'Bitácora del sistema'=>['BitacoraSistema','cons'],'Estados de orden'=>['EstadoOrden','all'],
];
