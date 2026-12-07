<?php
require_once 'lib.php'; require_once 'plantilla.php';
if(!isset($_SESSION['uid'])){header('Location: login.php');exit;}
$rol=$_SESSION['rol']; require 'menu_data.php';
top('Menú principal'); ?>
<div class="grid"><?php /* ------Mosaico del Dashboard (estadísticas según el rol) */ ?><a class="tile" href="dashboard.php"><span>📊</span>Dashboard</a><?php foreach($menu as $n=>$mm): if(!in_array($rol,$mm[1])) continue; $subs=array_values(array_filter($mm[2],fn($x)=>subOk($x,$rol))); if(!$subs) continue; ?>
<a class="tile" href="modulo.php?m=<?= urlencode($n) ?>&s=<?= urlencode($subs[0]) ?>"><span><?= $mm[0] ?></span><?= e($n) ?></a>
<?php endforeach; ?></div>
<?php bottom();
