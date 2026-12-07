<?php
// ------PERMISOS POR ROL (un solo lugar para ajustarlos). Basado en la entrevista, pregunta 16:
// ------  · Administrador: acceso completo; ve las órdenes pendientes de TODOS los técnicos.
// ------  · Cajero: registra clientes, dispositivos y órdenes, actualiza estados y cobra (ventas / corte). Para ELIMINAR necesita la contraseña de un administrador.
// ------  · Técnico: ve y cambia el estado de SUS órdenes asignadas (el técnico 1 no ve las del técnico 2). No modifica datos ni elimina nada.
// ------Reglas por entidad: 'alta' crear · 'mod' modificar · 'del' eliminar directo · 'delAut' eliminar con contraseña de administrador.
// ------Lo que no aparezca aquí es SOLO del administrador.
function permisos(): array { static $P=null; return $P??=[
  // ------Quién puede cambiar el estado de una orden. El técnico solo puede hacerlo en SUS órdenes (se valida en puedeEstado)
  'estado'=>['administrador','cajero','tecnico'],
  'ent'=>[
    'Cliente'        =>['alta'=>['administrador','cajero'],'mod'=>['administrador','cajero'],'del'=>['administrador'],'delAut'=>['cajero']],
    'Dispositivo'    =>['alta'=>['administrador','cajero'],'mod'=>['administrador','cajero'],'del'=>['administrador'],'delAut'=>['cajero']],
    'OrdenServicio'  =>['alta'=>['administrador','cajero'],'mod'=>['administrador','cajero'],'del'=>['administrador'],'delAut'=>['cajero']],
    'CodigoConsulta' =>['alta'=>['administrador','cajero'],'mod'=>['administrador'],'del'=>['administrador']],
    'ServicioAplicado'=>['alta'=>['administrador','tecnico'],'mod'=>['administrador'],'del'=>['administrador']],
    'RefaccionUsada' =>['alta'=>['administrador','tecnico'],'mod'=>['administrador'],'del'=>['administrador']],
  ],
  // ------Devolución de venta: el administrador con su contraseña; el cajero con la contraseña de un administrador
  'devolucion'=>['directo'=>['administrador'],'autorizado'=>['cajero']],
]; }

function esTecnico(): bool { return ($_SESSION['rol']??'')==='tecnico'; }
function puede($acc,$ent): bool {
  $r=permisos()['ent'][$ent][$acc]??($acc==='delAut'?[]:['administrador']);
  return in_array($_SESSION['rol']??'',$r,true);
}
// ------'directo' = elimina el administrador · 'autorizado' = pide contraseña de administrador · null = no puede
function modoEliminar($ent){ if(puede('del',$ent)) return 'directo'; if(puede('delAut',$ent)) return 'autorizado'; return null; }
function modoDevolver(){ $r=$_SESSION['rol']??''; $d=permisos()['devolucion'];
  return in_array($r,$d['directo'],true)?'directo':(in_array($r,$d['autorizado'],true)?'autorizado':null); }
// ------Submenús restringidos (menu_data.php -> $subRoles). Sin entrada = lo ven todos los roles del módulo
function subOk($s,$rol): bool { global $subRoles; return !isset($subRoles[$s]) || in_array($rol,$subRoles[$s],true); }

// ------Órdenes del técnico: ¿esta orden es suya?
function ordenPropia($id): bool {
  $q=db()->prepare('SELECT 1 FROM OrdenServicio WHERE id=? AND tecnicoAsignadoId=?'); $q->execute([(int)$id,(int)($_SESSION['uid']??0)]); return (bool)$q->fetchColumn();
}
function puedeEstado($ordenId): bool {
  if(!in_array($_SESSION['rol']??'',permisos()['estado'],true)) return false;
  return !esTecnico() || ordenPropia($ordenId);
}
// ------Filtro SQL de filas visibles. Técnico: solo lo que pertenece a SUS órdenes. Otros roles: todo.
function filtroTecnico($ent): string {
  if(!esTecnico()) return '1';
  $u=(int)$_SESSION['uid'];
  switch($ent){
    case 'OrdenServicio': return "tecnicoAsignadoId=$u";
    case 'Dispositivo': return "id IN (SELECT dispositivoId FROM OrdenServicio WHERE tecnicoAsignadoId=$u)";
    case 'HistorialEstadoOrden': case 'ServicioAplicado': case 'RefaccionUsada': return "ordenServicioId IN (SELECT id FROM OrdenServicio WHERE tecnicoAsignadoId=$u)";
    default: return '0';   // cualquier otra tabla: el técnico no ve nada
  }
}

// ------Autorización con contraseña de administrador (para que un cajero elimine / devuelva). Devuelve el nombre del administrador que autorizó.
// ------Después de 3 contraseñas incorrectas se bloquea 60 segundos y cada intento fallido queda en la bitácora.
function autorizarAdmin($clave): string {
  $ahora=time();
  if(($_SESSION['autBloq']??0)>$ahora) throw new Exception('Demasiados intentos fallidos. Espera '.($_SESSION['autBloq']-$ahora).' segundos.');
  if((string)$clave==='') throw new Exception('Se requiere la contraseña de un administrador.');
  foreach(db()->query("SELECT nombre,hashContrasena FROM UsuarioInterno WHERE rol='administrador' AND activo=1")->fetchAll(PDO::FETCH_ASSOC) as $a)
    if(password_verify((string)$clave,$a['hashContrasena'])){ $_SESSION['autInt']=0; return $a['nombre']; }
  $_SESSION['autInt']=($_SESSION['autInt']??0)+1;
  bit('Autorización fallida','Seguridad',0,'Contraseña de administrador incorrecta (intento de '.($_SESSION['nombre']??'?').')');
  if($_SESSION['autInt']>=3){ $_SESSION['autBloq']=$ahora+60; $_SESSION['autInt']=0; throw new Exception('Contraseña de administrador incorrecta. Se bloqueó la autorización por 60 segundos.'); }
  throw new Exception('Contraseña de administrador incorrecta. No se realizó la acción.');
}
