<?php
require 'config.php';
const MAX_INTENTOS = 3; const ESPERA = 30;
$_SESSION['intentos'] ??= 0; $_SESSION['bloqueoHasta'] ??= 0;
$msg = ''; $tipo = 'err';
$resta = max(0, $_SESSION['bloqueoHasta'] - time());
if ($resta == 0 && $_SESSION['bloqueoHasta'] > 0) { $_SESSION['intentos'] = 0; $_SESSION['bloqueoHasta'] = 0; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resta == 0) {
  $u = trim($_POST['usuario'] ?? ''); $p = $_POST['clave'] ?? '';
  $st = db()->prepare('SELECT * FROM UsuarioInterno WHERE nombreUsuario=? AND activo=1');
  $st->execute([$u]); $row = $st->fetch(PDO::FETCH_ASSOC);
  if ($row && password_verify($p, $row['hashContrasena'])) {
    session_regenerate_id(true);
    $_SESSION = ['uid' => $row['id'], 'nombre' => $row['nombre'], 'rol' => $row['rol']];
    header('Location: menu.php'); exit;
  }
  $_SESSION['intentos']++;
  if ($_SESSION['intentos'] >= MAX_INTENTOS) {
    $_SESSION['bloqueoHasta'] = time() + ESPERA; $resta = ESPERA;
  } else {
    $msg = 'Usuario o contraseña incorrectos. Intento '.$_SESSION['intentos'].' de '.MAX_INTENTOS.'.';
  }
}
if ($resta > 0) { $tipo = 'warn'; $msg = 'Se agotaron los 3 intentos. Podrás volver a intentarlo en <b id="seg">'.$resta.'</b> segundos.'; }
?>
<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>TecnoFix MX - Acceso</title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login"><form class="card" method="post" autocomplete="off">
<img src="assets/logo.png" alt="TecnoFix MX"><p>Soluciones que conectan · Tecnología que transforma</p>
<label for="usuario">Usuario</label><input id="usuario" name="usuario" required <?= $resta ? 'disabled' : 'autofocus' ?>>
<label for="clave">Contraseña</label><input id="clave" name="clave" type="password" required <?= $resta ? 'disabled' : '' ?>>
<button id="btn" <?= $resta ? 'disabled' : '' ?>>Iniciar sesión</button>
<?php if ($msg): ?><div class="msg <?= $tipo ?>"><?= $msg ?></div><?php endif; ?>
<div class="pie">Sistema de gestión de reparaciones · I. Zaragoza 108C · 733 109 5818</div></form>
<?php if ($resta > 0): ?><script>
let s=<?= $resta ?>;const t=setInterval(()=>{s--;document.getElementById('seg').textContent=s;
if(s<=0){clearInterval(t);location.href='login.php';}},1000);</script><?php endif; ?>
</body></html>
