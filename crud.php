<?php
// Motor genérico: formularios, búsqueda, tabla con modificar / eliminar.
// Se alimenta de entidades.php. Lo usan modulo.php y ventas.php.

function redir($u){ header('Location: '.$u); exit; }
function flash($ok,$m,$raw=false){ $_SESSION['flash']=[$ok,$raw?$m:e($m)]; }
function verFlash(){
  if(!empty($_SESSION['flash'])){ [$ok,$m]=$_SESSION['flash']; echo '<div class="flash '.($ok?'ok':'no').'">'.$m.'</div>'; unset($_SESSION['flash']); }
  if(!empty($_SESSION['msg'])){ echo '<div class="flash ok">🔑 '.e($_SESSION['msg']).'</div>'; unset($_SESSION['msg']); }
}
function errBD(PDOException $x){
  $c=$x->errorInfo[1]??0;
  if($c==1062) return 'Ya existe un registro con ese dato (valor duplicado).';
  if($c==1451) return 'No se puede eliminar: tiene registros relacionados (órdenes, ventas, etc.). Elimina primero lo relacionado.';
  if($c==1452) return 'Alguno de los datos relacionados ya no existe.';
  return 'No se pudo completar la operación.';
}
function norm($s){ return strtr(mb_strtolower((string)$s,'UTF-8'),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n']); }

// ---------- inventario ----------
function folioOrden($p,$id){ $s=$p->prepare('SELECT folio FROM OrdenServicio WHERE id=?'); $s->execute([$id]); return (string)$s->fetchColumn(); }
function mueveStock($p,$articulo,$delta,$motivo,$ref){
  $p->prepare('UPDATE Articulo SET existenciaActual=GREATEST(existenciaActual+?,0) WHERE id=?')->execute([$delta,$articulo]);
  $p->prepare('INSERT INTO MovimientoInventario (usuarioInternoId,articuloId,tipo,cantidad,fechaHora,motivo,referenciaOrigen) VALUES (?,?,?,?,NOW(),?,?)')
    ->execute([$_SESSION['uid'],$articulo,$delta<0?'salida':'entrada',abs($delta),$motivo,$ref]);
}

// ---------- etiquetas y formato ----------
function etiqueta($c,$E){
  static $dic=['id'=>'#','creadoEn'=>'Creado','fechaRecepcion'=>'Recepción','clienteId'=>'Cliente','dispositivoId'=>'Dispositivo','estadoActualId'=>'Estado',
    'tecnicoAsignadoId'=>'Técnico','ordenServicioId'=>'Orden','estadoOrdenId'=>'Estado','usuarioInternoId'=>'Usuario','fechaHora'=>'Fecha y hora',
    'mensajePublico'=>'Mensaje público','notaInterna'=>'Nota interna','expiraEn'=>'Expira','revocadoEn'=>'Revocado','servicioCatalogoId'=>'Servicio',
    'articuloId'=>'Artículo','referenciaEntidad'=>'Referencia','referenciaOrigen'=>'Origen','numeroSerie'=>'No. de serie','nombreUsuario'=>'Usuario',
    'costoEstimado'=>'Costo estimado','costoFinal'=>'Costo final','costoUnitario'=>'Costo unitario','precioUnitario'=>'Precio unit.','precioVenta'=>'Precio venta','precioBase'=>'Precio base',
    'existenciaActual'=>'Existencia','stockMinimo'=>'Stock mín.','tipoArticulo'=>'Tipo','descripcionPublica'=>'Descripción pública','ordenVisual'=>'Orden','esFinal'=>'Final'];
  foreach($E['f']??[] as $f) if($f[0]===$c && $f[1]!=='') return trim(preg_replace('/\s*\(.*\)/','',$f[1]));
  return $dic[$c]??ucfirst(trim(preg_replace('/(?<!^)([A-Z])/',' $1',$c)));
}
function mapaEtiquetas($E){
  $m=[];
  foreach($E['f']??[] as $f) if($f[2]==='select') $m[$f[0]]=opts($f[4][0],$f[4][1]);
  foreach($E['lab']??[] as $c=>$x) $m[$c]=opts($x[0],$x[1]);
  return $m;
}
function tiposCampos($E){ $t=[]; foreach($E['f']??[] as $f) $t[$f[0]]=$f[2]; return $t; }
function celda($c,$v,$tipo,$mapa){
  if($v===null||$v==='') return '';
  if(isset($mapa[$c])) return $mapa[$c][$v]??('#'.$v);
  if($tipo==='bool') return $v?'Sí':'No';
  if($tipo==='decimal') return '$'.number_format((float)$v,2);
  return (string)$v;
}

// ---------- formulario ----------
function campo($f,$v,$edit,$E){
  $n=$f[0]; $lab=$f[1]; $t=$f[2]; $req=!empty($f[3]); $x=$f[4]??null;
  if($t==='auto') return '';
  $bloq=$edit && in_array($n,$E['lock']??[]);
  $a=(($req && !($t==='password'&&$edit))?' required':'').($bloq?' disabled':'');
  $nm=' name="'.e($n).'" id="f_'.e($n).'"';
  if($t==='bool'){
    if($v===null && !$edit) $v=1;
    return '<div><label class="chk"><input type="hidden" name="'.e($n).'" value="0"'.($bloq?' disabled':'').'><input type="checkbox" name="'.e($n).'" value="1"'.($v?' checked':'').($bloq?' disabled':'').'> '.e($lab).'</label></div>';
  }
  $h='<div><label for="f_'.e($n).'">'.e($lab).($req?' *':'').'</label>';
  switch($t){
    case 'textarea': $h.='<textarea'.$nm.' rows="3"'.$a.'>'.e($v).'</textarea>'; break;
    case 'select':
      $w=$x[2]??'1'; if(esTecnico() && $x[0]==='OrdenServicio') $w.=' AND tecnicoAsignadoId='.(int)$_SESSION['uid'];   // ------El técnico solo elige sus órdenes
      $o=opts($x[0],$x[1],$w,$x[3]??'l');
      if($v!==null && $v!=='' && !isset($o[$v])){ $all=opts($x[0],$x[1]); if(isset($all[$v])) $o[$v]=$all[$v]; }
      $h.='<select'.$nm.$a.'><option value="">'.($req?'— Selecciona —':'— Ninguno —').'</option>';
      foreach($o as $k=>$l) $h.='<option value="'.e($k).'"'.((string)$v===(string)$k?' selected':'').'>'.e($l).'</option>';
      $h.='</select>'; break;
    case 'sel':
      $h.='<select'.$nm.$a.'><option value="">— Selecciona —</option>';
      foreach($x as $k) $h.='<option value="'.e($k).'"'.((string)$v===(string)$k?' selected':'').'>'.e(ucfirst($k)).'</option>';
      $h.='</select>'; break;
    case 'password': $h.='<input type="password" autocomplete="new-password"'.$nm.$a.' placeholder="'.($edit?'Dejar vacío para no cambiarla':'').'">'; break;
    case 'number':   $h.='<input type="number" step="1" min="0"'.$nm.$a.' value="'.e($v).'">'; break;
    case 'decimal':  $h.='<input type="number" step="0.01" min="0"'.$nm.$a.' value="'.e($v).'">'; break;
    case 'date':     $h.='<input type="date"'.$nm.$a.' value="'.e($v).'">'; break;
    case 'datetime': $h.='<input type="datetime-local"'.$nm.$a.' value="'.e($v?str_replace(' ','T',substr($v,0,16)):'').'">'; break;
    case 'email':    $h.='<input type="email" maxlength="100"'.$nm.$a.' value="'.e($v).'">'; break;
    default:         $h.='<input type="text" maxlength="255"'.$nm.$a.' value="'.e($v).'">';
  }
  return $h.'</div>';
}
function formulario($E,$base,$val,$edit,$id=null){
  $h='<form method="post" action="'.e($base).'"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="'.($edit?'editar':'crear').'">';
  if($edit) $h.='<input type="hidden" name="id" value="'.(int)$id.'">';
  $h.='<div class="fg">';
  foreach($E['f'] as $f) $h.=campo($f,$val[$f[0]]??null,$edit,$E);
  $h.='</div><div class="acc"><button>💾 '.($edit?'Guardar cambios':'Guardar').'</button>'.($edit?' <a class="mini" href="'.e($base).'">Cancelar</a>':'').'</div></form>';
  return $h;
}

// ---------- leer y validar lo enviado ----------
function leer($E,$edit,$id){
  $d=[];
  foreach($E['f'] as $f){
    [$n,$lab,$t]=$f; $req=!empty($f[3]);
    if($t==='auto') continue;
    if($edit && in_array($n,$E['lock']??[])) continue;
    $v=$_POST[$n]??null; if(is_string($v)) $v=trim($v);
    if($t==='bool'){ $d[$n]=($v==='1')?1:0; continue; }
    if($t==='password'){
      if($v===''||$v===null){ if($edit) continue; return [null,"El campo «$lab» es obligatorio."]; }
      $d[$n]=password_hash($v,PASSWORD_DEFAULT); continue;
    }
    if($v===''||$v===null){ if($req) return [null,"El campo «$lab» es obligatorio."]; $d[$n]=null; continue; }
    switch($t){
      case 'number':  if(!preg_match('/^\d+$/',$v)) return [null,"«$lab» debe ser un número entero (0 o más)."]; $d[$n]=(int)$v; break;
      case 'decimal': if(!is_numeric($v)||$v<0) return [null,"«$lab» debe ser un monto válido (0 o más)."]; $d[$n]=round((float)$v,2); break;
      case 'datetime':$d[$n]=str_replace('T',' ',$v).(strlen($v)===16?':00':''); break;
      case 'email':   if(!filter_var($v,FILTER_VALIDATE_EMAIL)) return [null,"«$lab» no es un correo válido."]; $d[$n]=$v; break;
      case 'select':  $d[$n]=(int)$v; break;
      case 'sel':     if(!in_array($v,$f[4],true)) return [null,"«$lab» no es válido."]; $d[$n]=$v; break;
      default:        $d[$n]=$v;
    }
  }
  if(isset($E['val']) && ($er=$E['val']($d,$id))) return [null,$er];
  return [$d,null];
}

// ---------- altas, cambios y bajas ----------
function insertar($E,$d){
  foreach($E['f'] as $f) if($f[2]==='auto') $d[$f[0]]=auto($f[4]);
  $p=db(); $p->beginTransaction();
  try{
    $c=array_keys($d);
    $p->prepare("INSERT INTO {$E['t']} (".implode(',',$c).") VALUES (".implode(',',array_fill(0,count($c),'?')).")")->execute(array_values($d));
    $id=(int)$p->lastInsertId();
    if(isset($E['post'])) $E['post']($p,$id,$d);
    $p->commit();
  }catch(Exception $x){ $p->rollBack(); unset($_SESSION['msg']); throw $x; }
  return $id;
}
function actualizar($E,$id,$d){
  if(!$d) return;
  $set=implode(',',array_map(fn($c)=>"$c=?",array_keys($d)));
  db()->prepare("UPDATE {$E['t']} SET $set WHERE id=?")->execute([...array_values($d),$id]);
}
function borrar($E,$id){
  $p=db(); $s=$p->prepare("SELECT * FROM {$E['t']} WHERE id=?"); $s->execute([$id]); $r=$s->fetch(PDO::FETCH_ASSOC);
  if(!$r) throw new Exception('El registro ya no existe.');
  $p->beginTransaction();
  try{
    if(isset($E['del'])) $E['del']($p,$r);
    if(isset($E['baja'])) $p->prepare("UPDATE {$E['t']} SET {$E['baja']}=0 WHERE id=?")->execute([$id]);
    else $p->prepare("DELETE FROM {$E['t']} WHERE id=?")->execute([$id]);
    $p->commit();
  }catch(Exception $x){ $p->rollBack(); throw $x; }
  bit(isset($E['baja'])?'Baja':'Eliminación',$E['t'],$id,(isset($E['baja'])?'Baja de ':'Eliminación de ').$E['t'].' #'.$id);
  return isset($E['baja'])?'Registro dado de baja (quedó inactivo; puedes reactivarlo desde Modificar).':'Registro eliminado.';
}
// ------Botón eliminar / dar de baja con ventana de confirmación propia (assets/app.js). $desc = qué se borra (nombre, folio...)
function btnBorrar($base,$id,$baja,$desc='',$extra=''){
  $que=$desc!==''?'«'.$desc.'»':'este registro';
  $msg=$baja?"¿Dar de baja $que? Quedará inactivo y podrás reactivarlo desde Modificar.":"¿Eliminar $que? Esta acción no se puede deshacer.";
  if($extra!=='') $msg.="\n\n".$extra;
  return '<form method="post" action="'.e($base).'" class="inl" data-confirm="'.e($msg).'" data-confirm-titulo="'.($baja?'Dar de baja':'Eliminar registro').'" data-confirm-boton="🗑️ Sí, '.($baja?'dar de baja':'eliminar').'" data-confirm-tipo="peligro"><input type="hidden" name="csrf" value="'.e(csrf()).'"><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="'.(int)$id.'"><button class="mini rojo">🗑️ '.($baja?'Dar de baja':'Eliminar').'</button></form>';
}

// ---------- tabla con buscador y paginación ----------
// $items: [['c'=>[celdas],'a'=>'html de acciones','k'=>'clase']]
function verTabla($head,$items,$base,$conAcc){
  $q=trim($_GET['q']??''); $pp=20;
  if($q!==''){ $n=norm($q); $items=array_values(array_filter($items,fn($i)=>strpos(norm(implode(' ',$i['c'])),$n)!==false)); }
  $tot=count($items); $pags=max(1,(int)ceil($tot/$pp)); $p=min($pags,max(1,(int)($_GET['p']??1)));
  $vis=array_slice($items,($p-1)*$pp,$pp);
  echo '<div class="panel" id="tabla"><form class="bus" method="get" action="modulo.php#tabla"><input type="hidden" name="m" value="'.e($_GET['m']??'').'"><input type="hidden" name="s" value="'.e($_GET['s']??'').'">'
      .'<input type="search" name="q" value="'.e($q).'" placeholder="🔍 Buscar por cualquier dato..."><button>Buscar</button>'
      .($q!==''?'<a class="mini" href="'.e($base).'#tabla">Limpiar</a>':'').'</form>';
  echo '<p class="cnt">'.$tot.' resultado(s)'.($q!==''?' para «'.e($q).'»':'').'</p>';
  if(!$vis){ echo '<p class="vacio">No hay registros para mostrar.</p></div>'; return; }
  echo '<div class="tw"><table class="t"><thead><tr>';
  foreach($head as $h) echo '<th>'.e($h).'</th>';
  if($conAcc) echo '<th>Acciones</th>';
  echo '</tr></thead><tbody>';
  foreach($vis as $i){
    echo '<tr class="'.e($i['k']??'').'">';
    foreach($i['c'] as $c) echo '<td>'.e($c).'</td>';
    if($conAcc) echo '<td class="ac">'.($i['a']??'').'</td>';
    echo '</tr>';
  }
  echo '</tbody></table></div>';
  if($pags>1){
    $u=$base.($q!==''?'&q='.urlencode($q):'').'&p='; $h='#tabla';
    echo '<div class="pag">'.($p>1?'<a class="mini" href="'.e($u.($p-1)).$h.'">← Anterior</a>':'').'<span>Página '.$p.' de '.$pags.'</span>'.($p<$pags?'<a class="mini" href="'.e($u.($p+1)).$h.'">Siguiente →</a>':'').'</div>';
  }
  echo '</div>';
}
