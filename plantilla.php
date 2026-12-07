<?php
function top($t){global $menu,$rol;?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>TecnoFix MX - <?= e($t) ?></title><link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__."/assets/style.css") ?>"></head>
<body><div class="app"><nav><div class="brand"><img src="assets/logo.png" alt="TecnoFix MX"></div>
<a href="menu.php">🏠 Inicio</a>
<?php /* ------Acceso directo al Dashboard (cada rol ve sus propias estadísticas) */ ?><a href="dashboard.php">📊 Dashboard</a>
<?php foreach($menu as $n=>$mm): if(!in_array($rol,$mm[1])) continue; ?><details <?= ($_GET['m']??'')===$n?'open':'' ?>><summary><?= $mm[0].' '.e($n) ?></summary>
<?php foreach($mm[2] as $s): if(!subOk($s,$rol)) continue; ?><a href="modulo.php?m=<?= urlencode($n) ?>&s=<?= urlencode($s) ?>"><?= e($s) ?></a><?php endforeach; ?></details><?php endforeach; ?>
<?php /* ------Confirmación al cerrar sesión */ ?><a class="salir" href="logout.php" data-confirm="¿Cerrar tu sesión en TecnoFix?" data-confirm-titulo="Cerrar sesión" data-confirm-boton="🚪 Sí, salir">🚪 Cerrar sesión</a></nav>
<main><header class="top"><h1><?= e($t) ?></h1><div>👋 <?= e($_SESSION['nombre']) ?> <span class="rol">(<?= e($rol) ?>)</span></div></header>
<?php }
// ------Se carga assets/app.js en todas las pantallas internas (ventanas de confirmación)
function bottom(){echo '</main></div><script src="assets/app.js?v='.filemtime(__DIR__.'/assets/app.js').'"></script></body></html>';}
