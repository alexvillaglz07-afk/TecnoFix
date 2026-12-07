<?php
// Despachador de módulos: formularios de alta, consulta con búsqueda y tabla con modificar / eliminar.
require_once 'lib.php'; require_once 'plantilla.php'; require_once 'crud.php';
if(!isset($_SESSION['uid'])){header('Location: login.php');exit;}
$rol=$_SESSION['rol']; $esAdmin=($rol==='administrador');   // ------Los permisos por rol están en permisos.php
require 'menu_data.php';
$m=$_GET['m']??''; $s=$_GET['s']??'';
if(!isset($menu[$m],$rutas[$s]) || !in_array($rol,$menu[$m][1]) || !in_array($s,$menu[$m][2]) || !subOk($s,$rol)){   // ------subOk: submenús restringidos por rol
  http_response_code(403); top('Acceso denegado'); echo '<div class="panel">No tienes acceso a esta sección.</div>'; bottom(); exit;
}
[$ent,$modo]=$rutas[$s];
$base='modulo.php?m='.urlencode($m).'&s='.urlencode($s);
if($modo==='corte'){ require 'corte.php'; exit; }
if($modo==='rep'){ require 'reporte_estatus.php'; exit; }   // ------Reporte de seguimiento por estatus
if($modo==='vnueva'||$modo==='vcons'){ require 'ventas.php'; exit; }

$E=(require 'entidades.php')[$ent]; $E['f']=$E['f']??[];
$tieneForm=!empty($E['f']); $ro=!empty($E['ro']);
// ------Permisos del rol actual sobre esta entidad (ver permisos.php)
$puedeAlta=$tieneForm && empty($E['noreg']) && in_array($modo,['reg','all']) && puede('alta',$ent);
$puedeMod=$tieneForm && !$ro && puede('mod',$ent);
$modoDel=$ro?null:modoEliminar($ent);   // 'directo' | 'autorizado' (pide contraseña de administrador) | null
function protegido($E,$id){ // movimientos generados por el sistema: no se editan ni se borran a mano
  if(empty($E['prot'])) return;
  $q=db()->prepare("SELECT * FROM {$E['t']} WHERE id=?"); $q->execute([$id]); $r=$q->fetch(PDO::FETCH_ASSOC);
  if($r && $E['prot']($r)) throw new Exception('Este movimiento lo generó el sistema (venta, orden o devolución) y no se puede modificar ni eliminar.');
}
$err=''; $val=[]; $edit=(int)($_GET['edit']??0); $est=(int)($_GET['est']??0);

if($_SERVER['REQUEST_METHOD']==='POST'){
  chk(); $acc=$_POST['accion']??'';
  try{
    if($acc==='crear' && $puedeAlta){
      [$d,$er]=leer($E,false,null);
      if(!$er && esTecnico() && isset($d['ordenServicioId']) && !ordenPropia($d['ordenServicioId'])) $er='Solo puedes registrar información en tus propias órdenes.';   // ------El técnico solo trabaja sobre SUS órdenes
      if($er){ $err=$er; $val=$_POST; }
      else{
        $id=insertar($E,$d); bit('Alta',$E['t'],$id,'Alta de '.$E['t'].' #'.$id);
        $msg='Registro guardado correctamente.';
        if(!empty($E['tk'])) $msg.=' <a href="ticket.php?t='.e($E['tk']).'&id='.$id.'">🧾 Ver / enviar ticket al cliente</a>';
        flash(true,$msg,true); redir($base);
      }
    }elseif($puedeMod && $acc==='editar'){
      $id=(int)($_POST['id']??0); protegido($E,$id);
      [$d,$er]=leer($E,true,$id);
      if($er){ $err=$er; $val=$_POST; $edit=$id; }
      else{ actualizar($E,$id,$d); bit('Modificación',$E['t'],$id,'Modificación de '.$E['t'].' #'.$id); flash(true,'Cambios guardados.'); redir($base); }
    }elseif($modoDel && $acc==='borrar'){
      $id=(int)($_POST['id']??0); protegido($E,$id);
      // ------Cajero: la eliminación solo procede si un administrador escribe su contraseña (queda registrado quién autorizó)
      $aut=($modoDel==='autorizado')?autorizarAdmin($_POST['claveAdmin']??''):null;
      $res=borrar($E,$id);
      if($aut!==null) bit('Eliminación autorizada',$E['t'],$id,'Autorizó el administrador '.$aut.' · solicitó '.($_SESSION['nombre']??'?'));
      flash(true,$res); redir($base);
    }elseif($modo==='seg' && $acc==='estado' && puedeEstado((int)($_POST['id']??0))){
      $id=(int)($_POST['id']??0); $nuevo=(int)($_POST['estado']??0); $p=db();
      $q=$p->prepare('SELECT esFinal,descripcionPublica FROM EstadoOrden WHERE id=?'); $q->execute([$nuevo]); $es=$q->fetch(PDO::FETCH_ASSOC);
      if(!$es) throw new Exception('Selecciona un estado válido.');
      $msgPub=trim($_POST['mensaje']??'')?:$es['descripcionPublica']; $nota=trim($_POST['nota']??'')?:null;
      $p->beginTransaction();
      try{
        $p->prepare('UPDATE OrdenServicio SET estadoActualId=?, fechaCierre=IF(?,COALESCE(fechaCierre,NOW()),NULL) WHERE id=?')->execute([$nuevo,(int)$es['esFinal'],$id]);
        $p->prepare('INSERT INTO HistorialEstadoOrden (ordenServicioId,estadoOrdenId,usuarioInternoId,fechaHora,mensajePublico,notaInterna) VALUES (?,?,?,NOW(),?,?)')->execute([$id,$nuevo,$_SESSION['uid'],mb_substr($msgPub,0,255),$nota]);
        $p->commit();
      }catch(Exception $x){ $p->rollBack(); throw $x; }
      bit('Cambio de estado','OrdenServicio',$id,'Cambio de estado de la orden #'.$id);
      flash(true,'Estado actualizado y registrado en el historial.'); redir($base);
    }elseif($acc!==''){
      throw new Exception('No tienes permiso para realizar esta acción.');   // ------Rol sin permiso (aunque alguien manipule el formulario)
    }
  }catch(Exception $x){
    $msg=($x instanceof PDOException)?errBD($x):$x->getMessage();
    if($acc==='borrar' && ($modoDel??null)==='autorizado'){ flash(false,$msg); redir($base.'&del='.(int)($_POST['id']??0).'#autorizar'); }   // ------vuelve a la ventana para reintentar
    if(in_array($acc,['borrar','estado'])){ flash(false,$msg); redir($base); }
    $err=$msg; $val=$_POST; if($acc==='editar') $edit=(int)($_POST['id']??0);
  }
}

top($s); verFlash();
if($err) echo '<div class="flash no">'.e($err).'</div>';

// ---- formulario de modificar ----
if($edit && !empty($E['prot'])){ try{ protegido($E,$edit); }catch(Exception $x){ echo '<div class="flash no">'.e($x->getMessage()).'</div>'; $edit=0; } }
if($edit && $puedeMod){
  if(!$val){ $q=db()->prepare("SELECT * FROM {$E['t']} WHERE id=?"); $q->execute([$edit]); $val=$q->fetch(PDO::FETCH_ASSOC)?:[]; }
  $nb=array_map(fn($c)=>etiqueta($c,$E),$E['lock']??[]);
  if($val) echo '<div class="panel" id="editar"><h2>✏️ Modificar registro #'.$edit.'</h2>'.($nb?'<p class="cnt">🔒 No se pueden cambiar (protege el inventario y el historial): '.e(implode(', ',$nb)).'.</p>':'').formulario($E,$base,$val,true,$edit).'</div>';
  else echo '<div class="flash no">El registro ya no existe.</div>';
}elseif($puedeAlta && $modo==='all'){
  // en pantallas con tabla el formulario va plegado: se abre con el botón "Nuevo"
  echo '<details class="panel nuevo" id="nuevo"'.($err?' open':'').'><summary>➕ Nuevo registro</summary>'.formulario($E,$base,$val,false).'</details>';
}elseif($puedeAlta){
  echo '<div class="panel"><h2>➕ '.e($s).'</h2>'.formulario($E,$base,$val,false).'</div>';
}

// ---- cambio de estado de una orden ----
if($modo==='seg' && $est && puedeEstado($est)){
  $q=db()->prepare('SELECT folio,estadoActualId FROM OrdenServicio WHERE id=?'); $q->execute([$est]); $o=$q->fetch(PDO::FETCH_ASSOC);
  if($o){
    // ------Si el nuevo estado es final (Entregado / Cancelado) se pide confirmación, porque cierra la orden
    echo '<div class="panel"><h2>🔄 Cambiar estado · '.e($o['folio']).'</h2><form method="post" action="'.e($base).'" id="fEst" data-confirm-titulo="Cerrar orden" data-confirm-boton="✅ Sí, cambiar estado"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="estado"><input type="hidden" name="id" value="'.$est.'"><div class="fg">';
    echo '<div><label>Nuevo estado *</label><select name="estado" required id="selEst">';
    $finales=db()->query('SELECT id FROM EstadoOrden WHERE esFinal=1')->fetchAll(PDO::FETCH_COLUMN);
    foreach(opts('EstadoOrden','nombre','1','ordenVisual') as $k=>$l) echo '<option value="'.$k.'"'.($k==$o['estadoActualId']?' selected':'').(in_array($k,$finales)?' data-final="1"':'').'>'.e($l).'</option>';
    echo '</select></div><div><label>Mensaje para el cliente (opcional)</label><input name="mensaje" maxlength="255" placeholder="Si lo dejas vacío se usa la descripción pública del estado"></div>';
    echo '<div><label>Nota interna (opcional)</label><textarea name="nota" rows="2" maxlength="500"></textarea></div></div>';
    echo '<div class="acc"><button>💾 Guardar estado</button> <a class="mini" href="'.e($base).'">Cancelar</a></div></form></div>';
    echo '<script>(function(){const s=document.getElementById("selEst"),f=document.getElementById("fEst"),fol='.json_encode($o['folio']).';'
        .'const upd=()=>{const o=s.selectedOptions[0];if(o&&o.dataset.final)f.dataset.confirm="La orden "+fol+" pasará a «"+o.text+"», que es un estado FINAL: se registrará la fecha de cierre. ¿Continuar?";else delete f.dataset.confirm;};s.onchange=upd;upd();})();</script>';
  }
}

// ---- ventana: el cajero pide eliminar -> el administrador escribe su contraseña ----
$delId=(int)($_GET['del']??0);
if($delId && $modoDel==='autorizado'){
  $q=db()->prepare("SELECT * FROM {$E['t']} WHERE id=?"); $q->execute([$delId]); $rd=$q->fetch(PDO::FETCH_ASSOC);
  if($rd){
    $baja=!empty($E['baja']); $dsc=isset($rd['nombre'])?$rd['nombre']:($rd['folio']??('#'.$rd['id']));
    echo '<div class="modal" id="autorizar"><form class="mbox" method="post" action="'.e($base).'" autocomplete="off"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="'.$delId.'">'
        .'<h2>🔐 Autorización del administrador</h2><p>Vas a '.($baja?'dar de baja':'eliminar').' <b>«'.e($dsc).'»</b>.'.($baja?'':' Esta acción no se puede deshacer.').'</p>'
        .(!empty($E['delAviso'])?'<p class="cnt">'.e($E['delAviso']).'</p>':'')
        .'<p class="cnt">Para continuar, un administrador debe escribir su contraseña.</p>'
        .'<label for="claveAdm">Contraseña del administrador *</label><input id="claveAdm" type="password" name="claveAdmin" required autofocus autocomplete="new-password">'
        .'<div class="acc"><button class="peligro">🗑️ Autorizar y '.($baja?'dar de baja':'eliminar').'</button> <a class="mini" href="'.e($base).'">Cancelar</a></div></form></div>'
        .'<script>addEventListener("keydown",function(e){if(e.key==="Escape")location.href='.json_encode($base).';});</script>';
  }
}

// ---- tabla ----
if(in_array($modo,['cons','all','seg'])){
  $cols=$E['cols']; $tipos=tiposCampos($E); $mapa=mapaEtiquetas($E); $baja=$E['baja']??null;
  $sel=implode(',',array_unique(array_merge(['id'],$cols)));
  $fil=filtroTecnico($ent);   // ------Técnico: solo sus órdenes (y lo que depende de ellas). Administrador y cajero: todo
  $rows=db()->query("SELECT $sel FROM {$E['t']} WHERE $fil ORDER BY id DESC LIMIT 5000")->fetchAll(PDO::FETCH_ASSOC);
  $items=[];
  foreach($rows as $r){
    $c=[]; foreach($cols as $k) $c[]=celda($k,$r[$k],$tipos[$k]??'',$mapa);
    $a='';
    if(!empty($E['tk']) && !esTecnico()) $a.='<a class="mini" href="ticket.php?t='.e($E['tk']).'&id='.$r['id'].'">🧾 Ticket</a>';
    $bloq=!empty($E['prot']) && $E['prot']($r);
    if($bloq) $a.='<span class="cnt">🔒 Generado por el sistema</span>';
    if(!$ro && !$bloq){
      if($modo==='seg' && puedeEstado($r['id'])) $a.='<a class="mini" href="'.e($base).'&est='.$r['id'].'">🔄 Estado</a>';
      if($puedeMod)     $a.='<a class="mini" href="'.e($base).'&edit='.$r['id'].'#editar">✏️ Modificar</a>';
      // ------La confirmación muestra qué se va a borrar (nombre / folio) y el aviso propio de la entidad (delAviso en entidades.php)
      $desc=isset($r['nombre'])?$r['nombre'].(isset($r['sku'])&&$r['sku']!==''?' ('.$r['sku'].')':''):($r['folio']??('#'.$r['id']));
      if($modoDel==='directo')         $a.=btnBorrar($base,$r['id'],(bool)$baja,(string)$desc,$E['delAviso']??'');
      elseif($modoDel==='autorizado')  $a.='<a class="mini rojo" href="'.e($base).'&del='.$r['id'].'#autorizar">🗑️ '.($baja?'Dar de baja':'Eliminar').'</a>';   // ------pide contraseña de administrador
    }
    $items[]=['c'=>$c,'a'=>$a,'k'=>($baja && isset($r[$baja]) && !$r[$baja])?'off':''];
  }
  verTabla(array_map(fn($k)=>etiqueta($k,$E),$cols),$items,$base,(bool)array_filter(array_column($items,'a')));   // ------columna Acciones solo si algún renglón tiene acciones
}
bottom();
