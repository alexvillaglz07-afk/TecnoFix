<?php
// Definición de cada tabla: columnas visibles (cols), campos del formulario (f), hooks y reglas.
//  f: [campo, etiqueta, tipo, obligatorio, extra]   tipos: text email password number decimal date datetime textarea bool sel select auto
//  baja: columna "activo" -> "eliminar" = dar de baja     lock: campos que no se pueden cambiar al modificar
//  ------delAviso: texto extra que aparece en la ventana de confirmación al eliminar
//  val: validación   post: tras crear   del: antes de eliminar   noreg: sin formulario de alta   ro: solo lectura   tk: tiene ticket
$cli=['Cliente','CONCAT(nombre," - ",telefono)'];$ord=['OrdenServicio','folio','1','id DESC'];
$dis=['Dispositivo','CONCAT(tipo," ",marca," ",modelo)'];$art=['Articulo','nombre','activo=1'];
return [
'Cliente'=>['t'=>'Cliente','delAviso'=>'Si el cliente tiene órdenes o ventas registradas no se podrá eliminar.','cols'=>['id','nombre','telefono','correo','creadoEn'],
 'f'=>[['nombre','Nombre','text',1],['telefono','Teléfono (10 dígitos)','text',1],['correo','Correo','email'],['creadoEn','','auto','0','now']],
 'val'=>function(&$d,$id){
   $d['nombre']=preg_replace('/\s+/',' ',trim($d['nombre']));
   $n=db()->prepare('SELECT id FROM Cliente WHERE LOWER(TRIM(nombre))=LOWER(?) AND id<>?');$n->execute([$d['nombre'],(int)$id]);
   if($n->fetch()) return 'Ya existe un cliente con ese nombre.';
   $d['telefono']=preg_replace('/\D/','',$d['telefono']);
   if(strlen($d['telefono'])!==10) return 'El teléfono debe tener 10 dígitos.';
   $s=db()->prepare('SELECT id FROM Cliente WHERE telefono=? AND id<>?');$s->execute([$d['telefono'],(int)$id]);
   if($s->fetch()) return 'Ya existe un cliente con ese teléfono.';}],
'Dispositivo'=>['t'=>'Dispositivo','cols'=>['id','tipo','marca','modelo','numeroSerie','descripcion'],
 'f'=>[['tipo','Tipo','text',1],['marca','Marca','text',1],['modelo','Modelo','text',1],['numeroSerie','Número de serie','text'],['descripcion','Descripción','text']]],
'UsuarioInterno'=>['t'=>'UsuarioInterno','baja'=>'activo','cols'=>['id','nombre','nombreUsuario','rol','activo'],
 'f'=>[['nombre','Nombre','text',1],['nombreUsuario','Usuario','text',1],['hashContrasena','Contraseña','password',1],['rol','Rol','sel',1,['administrador','cajero','tecnico']],['activo','Activo','bool']],
 'val'=>function(&$d,$id){ if($id && (int)$id===(int)$_SESSION['uid'] && (empty($d['activo']) || $d['rol']!=='administrador')) return 'No puedes desactivarte ni quitarte el rol de administrador a ti mismo.'; },
 'del'=>function($p,$r){ if((int)$r['id']===(int)$_SESSION['uid']) throw new Exception('No puedes dar de baja tu propio usuario.'); }],
'EstadoOrden'=>['t'=>'EstadoOrden','cols'=>['id','codigo','nombre','descripcionPublica','ordenVisual','esFinal'],
 'f'=>[['codigo','Código','text',1],['nombre','Nombre','text',1],['descripcionPublica','Descripción pública','text',1],['ordenVisual','Orden visual','number',1],['esFinal','Es estado final','bool']]],
'ServicioCatalogo'=>['t'=>'ServicioCatalogo','baja'=>'activo','cols'=>['id','nombre','descripcion','precioBase','activo'],
 'f'=>[['nombre','Nombre','text',1],['descripcion','Descripción','text'],['precioBase','Precio base','decimal',1],['activo','Activo','bool']]],
'Articulo'=>['t'=>'Articulo','delAviso'=>'El producto dejará de aparecer en Nueva venta y en la página pública.','baja'=>'activo','cols'=>['id','sku','nombre','tipoArticulo','precioVenta','costoUnitario','existenciaActual','stockMinimo','activo'],
 'f'=>[['sku','Código interno (SKU)','text',1],['nombre','Nombre','text',1],['tipoArticulo','Tipo de artículo','text',1],['precioVenta','Precio de venta','decimal',1],['costoUnitario','Costo unitario','decimal',1],['existenciaActual','Existencia actual','number',1],['stockMinimo','Stock mínimo','number',1],['activo','Activo','bool']]],
'OrdenServicio'=>['t'=>'OrdenServicio','delAviso'=>'También se borrarán su historial de estados, servicios aplicados y códigos de consulta; las refacciones usadas regresarán al inventario.','tk'=>'orden','lock'=>['estadoActualId'],
 'cols'=>['id','folio','clienteId','dispositivoId','tecnicoAsignadoId','estadoActualId','fechaRecepcion','costoEstimado','costoFinal'],
 'f'=>[['clienteId','Cliente','select',1,$cli],['dispositivoId','Dispositivo','select',1,$dis],['tecnicoAsignadoId','Técnico asignado','select',0,['UsuarioInterno','nombre',"rol='tecnico' AND activo=1"]],
  ['estadoActualId','Estado','select',1,['EstadoOrden','nombre','1','ordenVisual']],['folio','','auto','0','x'],['fechaRecepcion','','auto','0','now'],
  ['fallaReportada','Falla reportada','textarea',1],['diagnostico','Diagnóstico','textarea'],['costoEstimado','Costo estimado','decimal'],['costoFinal','Costo final','decimal'],['fechaPrometida','Fecha prometida','date'],['fechaCierre','Fecha de cierre','datetime']],
 'lab'=>['tecnicoAsignadoId'=>['UsuarioInterno','nombre']],
 'post'=>function($p,$id,$d){$p->prepare('UPDATE OrdenServicio SET folio=? WHERE id=?')->execute(['OS-'.str_pad($id,4,'0',STR_PAD_LEFT),$id]);
  $p->prepare('INSERT INTO HistorialEstadoOrden (ordenServicioId,estadoOrdenId,usuarioInternoId,fechaHora,mensajePublico) VALUES (?,?,?,NOW(),?)')->execute([$id,$d['estadoActualId'],$_SESSION['uid'],'Equipo recibido']);},
 // al eliminar una orden se devuelven las refacciones al inventario y se borran sus registros hijos
 'del'=>function($p,$r){$id=$r['id'];
  $s=$p->prepare('SELECT articuloId,cantidad FROM RefaccionUsada WHERE ordenServicioId=?');$s->execute([$id]);
  foreach($s->fetchAll(PDO::FETCH_ASSOC) as $x) mueveStock($p,$x['articuloId'],$x['cantidad'],'Orden eliminada: refacción devuelta',$r['folio']);
  foreach(['RefaccionUsada','ServicioAplicado','CodigoConsulta','HistorialEstadoOrden'] as $t) $p->prepare("DELETE FROM $t WHERE ordenServicioId=?")->execute([$id]);}],
'HistorialEstadoOrden'=>['t'=>'HistorialEstadoOrden','noreg'=>1,'cols'=>['id','ordenServicioId','estadoOrdenId','usuarioInternoId','fechaHora','mensajePublico','notaInterna'],
 'f'=>[['mensajePublico','Mensaje público','text'],['notaInterna','Nota interna','textarea']],
 'lab'=>['ordenServicioId'=>['OrdenServicio','folio'],'estadoOrdenId'=>['EstadoOrden','nombre'],'usuarioInternoId'=>['UsuarioInterno','nombre']]],
'CodigoConsulta'=>['t'=>'CodigoConsulta','lock'=>['ordenServicioId'],'cols'=>['id','ordenServicioId','creadoEn','expiraEn','revocadoEn'],
 'f'=>[['ordenServicioId','Orden de servicio','select',1,$ord],['hashToken','','auto','0','tok'],['creadoEn','','auto','0','now'],['expiraEn','Expira en','datetime',1],['revocadoEn','Revocado en','datetime']]],
'ServicioAplicado'=>['t'=>'ServicioAplicado','lock'=>['ordenServicioId'],'cols'=>['id','ordenServicioId','servicioCatalogoId','cantidad','precioUnitario','observaciones'],
 'f'=>[['ordenServicioId','Orden de servicio','select',1,$ord],['servicioCatalogoId','Servicio','select',1,['ServicioCatalogo','nombre','activo=1']],['cantidad','Cantidad','number',1],['precioUnitario','Precio unitario','decimal',1],['observaciones','Observaciones','text']]],
'RefaccionUsada'=>['t'=>'RefaccionUsada','delAviso'=>'La refacción regresará al inventario.','lock'=>['ordenServicioId','articuloId','cantidad'],'cols'=>['id','ordenServicioId','articuloId','cantidad','costoUnitario'],
 'f'=>[['ordenServicioId','Orden de servicio','select',1,$ord],['articuloId','Artículo','select',1,$art],['cantidad','Cantidad','number',1],['costoUnitario','Costo unitario','decimal',1]],
 'lab'=>['articuloId'=>['Articulo','nombre']],
 'val'=>function(&$d,$id){ if($id) return null; if($d['cantidad']<1) return 'La cantidad debe ser al menos 1.';
   $s=db()->prepare('SELECT existenciaActual FROM Articulo WHERE id=?');$s->execute([$d['articuloId']]);$x=(int)$s->fetchColumn();
   if($d['cantidad']>$x) return "Solo hay $x pieza(s) en existencia."; return null;},
 'post'=>function($p,$id,$d){mueveStock($p,$d['articuloId'],-$d['cantidad'],'Refacción usada en orden',folioOrden($p,$d['ordenServicioId']));},
 'del'=>function($p,$r){mueveStock($p,$r['articuloId'],$r['cantidad'],'Refacción devuelta (registro eliminado)',folioOrden($p,$r['ordenServicioId']));}],
'MovimientoInventario'=>['t'=>'MovimientoInventario','delAviso'=>'La existencia del artículo se ajustará (se revierte el movimiento).','lock'=>['articuloId','tipo','cantidad'],'prot'=>fn($r)=>($r['referenciaOrigen']??'Manual')!=='Manual','cols'=>['id','usuarioInternoId','articuloId','tipo','cantidad','fechaHora','motivo','referenciaOrigen'],
 'f'=>[['articuloId','Artículo','select',1,$art],['tipo','Tipo de movimiento','sel',1,['entrada','salida']],['cantidad','Cantidad','number',1],['motivo','Motivo','text',1],
  ['usuarioInternoId','','auto','0','uid'],['fechaHora','','auto','0','now'],['referenciaOrigen','','auto','0','manual']],
 'lab'=>['usuarioInternoId'=>['UsuarioInterno','nombre']],
 'val'=>function(&$d,$id){ if($id) return null; if($d['cantidad']<1) return 'La cantidad debe ser al menos 1.';
   if($d['tipo']==='salida'){$s=db()->prepare('SELECT existenciaActual FROM Articulo WHERE id=?');$s->execute([$d['articuloId']]);$x=(int)$s->fetchColumn();
     if($d['cantidad']>$x) return "Solo hay $x pieza(s) en existencia."; } return null;},
 'post'=>function($p,$id,$d){$p->prepare('UPDATE Articulo SET existenciaActual=GREATEST(existenciaActual+?,0) WHERE id=?')->execute([$d['tipo']==='entrada'?$d['cantidad']:-$d['cantidad'],$d['articuloId']]);},
 'del'=>function($p,$r){$p->prepare('UPDATE Articulo SET existenciaActual=GREATEST(existenciaActual+?,0) WHERE id=?')->execute([$r['tipo']==='entrada'?-$r['cantidad']:$r['cantidad'],$r['articuloId']]);}],
// La bitácora es un registro de auditoría: solo se consulta y se busca
'BitacoraSistema'=>['t'=>'BitacoraSistema','ro'=>1,'cols'=>['id','usuarioInternoId','fechaHora','accion','entidad','referenciaEntidad','resumen'],'f'=>[],
 'lab'=>['usuarioInternoId'=>['UsuarioInterno','nombre']]],
];
