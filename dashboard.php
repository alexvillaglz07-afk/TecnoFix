<?php
// ------DASHBOARD: estadísticas según el rol de quien entra.
// ------  · Técnico: solo sus propios números (equipos reparados, en proceso, tiempos...)
// ------  · Cajero: solo sus propias ventas (total, ticket promedio, productos...)
// ------  · Administrador: vista general del negocio + puede ver la vista de cualquier técnico o cajero
// ------Qué bloques aparecen y sus consultas están en dashboard_config.php (para ajustes futuros no hace falta tocar este archivo).
require_once 'lib.php'; require_once 'plantilla.php'; require_once 'crud.php';
if(!isset($_SESSION['uid'])){header('Location: login.php');exit;}
$rol=$_SESSION['rol']; $uidYo=(int)$_SESSION['uid']; $esAdmin=($rol==='administrador');
require 'menu_data.php';
asegurarEsquema();
$CFG=require 'dashboard_config.php';
$p=db();

// ------Vistas permitidas para este rol
$vistas=array_filter($CFG['vistas'],fn($v)=>in_array($rol,$v['roles']));
if(!$vistas){ top('Dashboard'); echo '<div class="panel">Tu rol no tiene un dashboard configurado.</div>'; bottom(); exit; }
$vista=$_GET['vista']??($CFG['inicio'][$rol]??array_key_first($vistas));
if(!isset($vistas[$vista])) $vista=array_key_first($vistas);
$V=$vistas[$vista];

// ------Usuario que se está viendo: técnico/cajero = él mismo; administrador = el que elija
$usuarios=[]; $uid=0;
if(!empty($V['rolUsuario'])){
  $roles="'".implode("','",array_map(fn($r)=>preg_replace('/\W/','',$r),$V['rolUsuario']))."'";
  if($esAdmin){
    $usuarios=opts('UsuarioInterno','CONCAT(nombre,IF(activo=1,"","  (inactivo)"))',"rol IN ($roles)",'activo DESC, l');
    $uid=(int)($_GET['u']??0);
    if(!isset($usuarios[$uid])) $uid=(int)(in_array($rol,$V['rolUsuario'])&&isset($usuarios[$uidYo])?$uidYo:array_key_first($usuarios));
  }else $uid=$uidYo;
}

// ------Rango de fechas: atajos + personalizado. :fin es exclusivo (día siguiente a las 00:00)
$hoy=date('Y-m-d'); $rng=$_GET['r']??'mes';
$atajos=['hoy'=>'Hoy','7d'=>'7 días','30d'=>'30 días','mes'=>'Este mes','mesant'=>'Mes anterior','anio'=>'Este año','pers'=>'Personalizado'];
switch($rng){
  case 'hoy':    $d1=$d2=$hoy; break;
  case '7d':     $d1=date('Y-m-d',strtotime('-6 days')); $d2=$hoy; break;
  case '30d':    $d1=date('Y-m-d',strtotime('-29 days')); $d2=$hoy; break;
  case 'mesant': $d1=date('Y-m-01',strtotime('first day of last month')); $d2=date('Y-m-t',strtotime('first day of last month')); break;
  case 'anio':   $d1=date('Y-01-01'); $d2=$hoy; break;
  case 'pers':
    $f=fn($x,$def)=>(preg_match('/^\d{4}-\d{2}-\d{2}$/',(string)$x)&&strtotime($x))?$x:$def;
    $d1=$f($_GET['desde']??'',date('Y-m-01')); $d2=$f($_GET['hasta']??'',$hoy); if($d1>$d2) [$d1,$d2]=[$d2,$d1]; break;
  default:       $rng='mes'; $d1=date('Y-m-01'); $d2=$hoy;
}
$ini=$d1.' 00:00:00'; $fin=date('Y-m-d',strtotime($d2.' +1 day')).' 00:00:00';
$porMes=(strtotime($d2)-strtotime($d1))/86400>62;   // ------Rangos largos se agrupan por mes; cortos, por día

// ------Formatos de los valores
function dfmt($v,$f){
  if($v===null||$v==='') return '—';
  switch($f){
    case 'din':  return '$'.number_format((float)$v,2);
    case 'num':  return number_format((float)$v,0);
    case 'dias': return number_format((float)$v,1).' días';
    case 'pct':  return number_format((float)$v,1).'%';
    case 'fecha':$t=strtotime((string)$v); return $t?date('d/m/Y',$t):(string)$v;
    default:     return (string)$v;
  }
}
$meses=['','ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
$etqPeriodo=function($k)use($porMes,$meses){ if($porMes){ [$y,$m]=explode('-',$k); return $meses[(int)$m].' '.$y; } return date('d/m',strtotime($k)); };

// ------Ejecuta la consulta de un widget con los parámetros que use (:ini, :fin, :uid)
function correr($sql,$par){
  $usa=[]; foreach($par as $k=>$v) if(strpos($sql,':'.$k)!==false) $usa[$k]=$v;
  $st=db()->prepare($sql,[PDO::ATTR_EMULATE_PREPARES=>true]);   // permite repetir :uid, :ini, :fin en la misma consulta
  $st->execute($usa); return $st->fetchAll(PDO::FETCH_ASSOC);
}
$grupo=$porMes?"DATE_FORMAT(\\1,'%Y-%m')":"DATE_FORMAT(\\1,'%Y-%m-%d')";
$par=['ini'=>$ini,'fin'=>$fin,'uid'=>$uid];

// ------Arma los datos de cada widget de la vista
$bloques=[];
foreach($CFG['widgets'] as $w){
  if(($w['vista']??'')!==$vista) continue;
  $b=$w+['ancho'=>1,'nota'=>'','error'=>'','filas'=>[]];
  try{
    $sql=preg_replace('/\{PERIODO:([\w.]+)\}/',$grupo,$w['sql']);
    $b['filas']=correr($sql,$par);
  }catch(Exception $x){ $b['error']='No se pudo calcular este bloque. Revisa su consulta en dashboard_config.php.'; }
  // ------Gráficas en el tiempo: se rellenan con 0 los días/meses sin movimiento
  if(!$b['error'] && isset($w['columnas']) && array_key_first($w['columnas'])==='periodo'){
    $idx=[]; foreach($b['filas'] as $f) $idx[$f['periodo']]=$f;
    $llenas=[]; $t=strtotime($d1); $tf=strtotime($d2);
    while($t<=$tf){ $k=$porMes?date('Y-m',$t):date('Y-m-d',$t);
      if(!isset($llenas[$k])){ $f=$idx[$k]??array_fill_keys(array_keys($w['columnas']),0); $f['periodo']=$k; $llenas[$k]=$f; }
      $t=$porMes?strtotime(date('Y-m-01',$t).' +1 month'):strtotime('+1 day',$t); }
    foreach($llenas as &$f) $f['periodo']=$etqPeriodo($f['periodo']); unset($f);
    $b['filas']=array_values($llenas);
  }
  $bloques[]=$b;
}

// ------Datos para las gráficas (se dibujan con Chart.js en el navegador)
$graf=[];
foreach($bloques as $b){
  if($b['tipo']!=='grafica'||$b['error']||!$b['filas']) continue;
  $cols=$b['columnas']; $x=array_key_first($cols); $filas=$b['filas'];
  if($b['grafica']==='doughnut' && count($filas)>8){ // ------Más de 8 categorías: el resto se junta en "Otros"
    $s0=$b['series'][0]; $resto=array_slice($filas,7); $filas=array_slice($filas,0,7);
    $filas[]=[$x=>'Otros',$s0=>array_sum(array_column($resto,$s0))];
  }
  $graf[$b['id']]=['tipo'=>$b['grafica'],'labels'=>array_map(fn($f)=>(string)$f[$x],$filas),
    'series'=>array_map(fn($s)=>['nombre'=>$cols[$s][0],'formato'=>$cols[$s][1],'datos'=>array_map(fn($f)=>(float)($f[$s]??0),$filas)],$b['series'])];
}

$q0=['vista'=>$vista,'u'=>$uid?:null,'r'=>$rng]+($rng==='pers'?['desde'=>$d1,'hasta'=>$d2]:[]);
$link=fn($c)=>'dashboard.php?'.http_build_query(array_filter(array_merge($q0,$c),fn($v)=>$v!==null&&$v!==''));
$nombreU=$uid?(string)(correr('SELECT nombre FROM UsuarioInterno WHERE id=:uid',['uid'=>$uid])[0]['nombre']??''):'';
top('Dashboard');
?>
<?php /* ------Barra de filtros: vista, usuario (solo admin), periodo */ ?>
<div class="panel noimp dashf">
<?php if(count($vistas)>1): ?><div class="chips" role="group" aria-label="Vista"><?php foreach($vistas as $k=>$v): ?><a class="chip<?= $k===$vista?' on':'' ?>" href="<?= e($link(['vista'=>$k,'u'=>null])) ?>"><span><?= e($v['titulo']) ?></span></a><?php endforeach; ?></div><?php endif; ?>
<form class="bus" method="get" action="dashboard.php">
<input type="hidden" name="vista" value="<?= e($vista) ?>">
<?php if($esAdmin && $usuarios): ?><label><?= $vista==='tecnico'?'Técnico':'Usuario' ?> <select name="u" style="width:auto" onchange="this.form.submit()"><?php foreach($usuarios as $k=>$l): ?><option value="<?= $k ?>"<?= $k==$uid?' selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></label><?php endif; ?>
<label>Periodo <select name="r" style="width:auto" id="dr"><?php foreach($atajos as $k=>$l): ?><option value="<?= $k ?>"<?= $k===$rng?' selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
<span id="dpers"<?= $rng==='pers'?'':' hidden' ?>><label>Desde <input type="date" name="desde" value="<?= e($d1) ?>" style="width:auto"></label> <label>Hasta <input type="date" name="hasta" value="<?= e($d2) ?>" style="width:auto"></label></span>
<button>Ver</button><button type="button" onclick="print()">🖨️ Imprimir</button></form>
</div>
<?php if($esAdmin && !empty($V['rolUsuario']) && !$usuarios): ?><div class="flash no">No hay usuarios con el rol <?= e(implode(' / ',$V['rolUsuario'])) ?>.</div><?php endif; ?>
<h2 class="dasht"><?= e($V['titulo']) ?><?= $nombreU?' · '.e($nombreU):'' ?> <small><?= $d1===$d2?e(date('d/m/Y',strtotime($d1))):e(date('d/m/Y',strtotime($d1))).' al '.e(date('d/m/Y',strtotime($d2))) ?></small></h2>

<div class="dash">
<?php foreach($bloques as $b): ?>
<section class="panel w<?= (int)$b['ancho'] ?>" id="w_<?= e($b['id']) ?>">
<div class="wh"><h3><?= e($b['titulo']) ?></h3>
<?php if($b['tipo']==='grafica' && !$b['error'] && $b['filas']): /* ------Botones para cambiar entre gráfica y tabla */ ?>
<div class="vt noimp" role="group" aria-label="Ver como"><button type="button" class="mini" data-w="<?= e($b['id']) ?>" data-v="g">📊 Gráfica</button><button type="button" class="mini" data-w="<?= e($b['id']) ?>" data-v="t">📋 Tabla</button></div><?php endif; ?></div>
<?php if($b['nota']): ?><p class="cnt"><?= e($b['nota']) ?></p><?php endif; ?>
<?php if($b['error']): ?><p class="flash no"><?= e($b['error']) ?></p>
<?php elseif($b['tipo']==='kpi'): $f=$b['filas'][0]??[]; ?>
<div class="kpis"><?php foreach($b['kpis'] as $c=>[$lab,$fmt,$ico]): ?><div class="kpi"><span><?= $ico ?> <?= e($lab) ?></span><b><?= e(dfmt($f[$c]??null,$fmt)) ?></b></div><?php endforeach; ?></div>
<?php elseif(!$b['filas']): ?><p class="vacio">Sin datos en este periodo.</p>
<?php else: ?>
<?php if($b['tipo']==='grafica'): ?><div class="gw" data-g="<?= e($b['id']) ?>"<?= $b['grafica']==='barh'?' style="height:'.max(180,34*count($b['filas'])+50).'px"':'' ?>><canvas aria-label="<?= e($b['titulo']) ?>" role="img"></canvas></div><?php endif; ?>
<div class="tw" data-t="<?= e($b['id']) ?>"<?= $b['tipo']==='grafica'&&($b['inicio']??'grafica')!=='tabla'?' hidden':'' ?>><table class="t"><thead><tr><?php foreach($b['columnas'] as [$lab,$fmt]): ?><th class="<?= in_array($fmt,['num','din','dias','pct'])?'num':'' ?>"><?= e($lab) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach($b['filas'] as $f): ?><tr><?php foreach($b['columnas'] as $c=>[$lab,$fmt]): ?><td class="<?= in_array($fmt,['num','din','dias','pct'])?'num':'' ?>"><?= e(dfmt($f[$c]??null,$fmt)) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</section>
<?php endforeach; ?>
</div>
<p class="cnt">La ganancia es aproximada (usa el costo actual de cada artículo). "Equipos reparados" = órdenes que llegaron a Listo para entrega o Entregado dentro del periodo.</p>

<?php /* ------Chart.js: si existe assets/chart.umd.min.js se usa local (funciona sin internet); si no, desde el CDN. Sin Chart.js se muestran las tablas. */ ?>
<script src="<?= file_exists(__DIR__.'/assets/chart.umd.min.js')?'assets/chart.umd.min.js':'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js' ?>"></script>
<script>
document.getElementById('dr').onchange=function(){document.getElementById('dpers').hidden=this.value!=='pers';if(this.value!=='pers')this.form.submit();};
const GRAF=<?= json_encode($graf,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const INICIO=<?= json_encode(array_column(array_filter($bloques,fn($b)=>$b['tipo']==='grafica'),'inicio','id')) ?>;
// ------Colores de las series (paleta validada para fondo oscuro y daltonismo). Orden fijo: la serie 1 siempre es azul.
const PALETA=['#3987e5','#d95926','#199e70','#c98500','#d55181','#0ca30c','#9085e9','#e66767'];
const fmt=(v,f)=>f==='din'?'$'+v.toLocaleString('es-MX',{minimumFractionDigits:2,maximumFractionDigits:2}):f==='dias'?v.toFixed(1)+' días':v.toLocaleString('es-MX');
const guarda=(k,v)=>{try{localStorage.setItem(k,v)}catch(e){}},lee=k=>{try{return localStorage.getItem(k)}catch(e){return null}};
const hechas={};
function dibuja(id){
  if(hechas[id]||!window.Chart)return;const G=GRAF[id],box=document.querySelector('[data-g="'+id+'"]');if(!G||!box)return;
  const dona=G.tipo==='doughnut',horiz=G.tipo==='barh',linea=G.tipo==='line',fmt0=G.series[0].formato;
  Chart.defaults.color='#b9c8e6';Chart.defaults.font.family='"Segoe UI",Arial,sans-serif';Chart.defaults.borderColor='#1b3b7a';
  hechas[id]=new Chart(box.querySelector('canvas'),{
    type:dona?'doughnut':(linea?'line':'bar'),
    data:{labels:G.labels,datasets:G.series.map((s,i)=>({label:s.nombre,data:s.datos,
      backgroundColor:dona?G.labels.map((_,k)=>PALETA[k%8]):PALETA[i],borderColor:dona?'#0d1b3a':PALETA[i],
      borderWidth:dona?2:(linea?2:0),borderRadius:dona?0:4,maxBarThickness:28,pointRadius:linea?4:0,pointHoverRadius:6,tension:.25,fill:false}))},
    options:{responsive:true,maintainAspectRatio:false,indexAxis:horiz?'y':'x',cutout:dona?'58%':undefined,
      interaction:{mode:linea?'index':'nearest',intersect:!linea},
      plugins:{legend:{display:dona||G.series.length>1,position:'bottom',labels:{boxWidth:12,boxHeight:12}},
        tooltip:{callbacks:{label:c=>' '+(dona?c.label:c.dataset.label)+': '+fmt(c.parsed&&typeof c.parsed==='object'?(horiz?c.parsed.x:c.parsed.y):c.parsed,G.series[c.datasetIndex].formato)}}},
      scales:dona?{}:{[horiz?'x':'y']:{beginAtZero:true,grid:{color:'#1b3b7a55'},ticks:{precision:0,callback:v=>fmt(v,fmt0)}},
        [horiz?'y':'x']:{grid:{display:false},ticks:{autoSkip:true,maxRotation:0}}}}
  });
}
// ------Cambiar entre gráfica y tabla (se recuerda la elección en este navegador)
function ver(id,v){const g=document.querySelector('[data-g="'+id+'"]'),t=document.querySelector('[data-t="'+id+'"]');if(!g||!t)return;
  if(!window.Chart)v='t';g.hidden=v!=='g';t.hidden=v!=='t';
  document.querySelectorAll('[data-w="'+id+'"]').forEach(b=>b.classList.toggle('sel',b.dataset.v===v));if(v==='g')dibuja(id);}
document.querySelectorAll('.vt button').forEach(b=>b.onclick=()=>{ver(b.dataset.w,b.dataset.v);guarda('tfDash_'+b.dataset.w,b.dataset.v);});
Object.keys(GRAF).forEach(id=>ver(id,lee('tfDash_'+id)||(INICIO[id]==='tabla'?'t':'g')));
if(!window.Chart&&Object.keys(GRAF).length){const n=document.createElement('p');n.className='flash no noimp';n.textContent='No se pudo cargar la librería de gráficas (¿sin internet?). Se muestran las tablas.';document.querySelector('.dash').before(n);}
</script>
<?php bottom();
