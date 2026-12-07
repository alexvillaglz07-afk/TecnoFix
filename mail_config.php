<?php
// Configuración del correo de salida (SMTP).
// ------Este archivo se sube a GitHub SIN datos reales. Tus credenciales van en mail_config.local.php
// ------(ese archivo está en .gitignore y nunca se sube). Copia mail_config.local.example.php como mail_config.local.php y llénalo.
//
// Con Gmail:  1) Activa la verificación en 2 pasos en tu cuenta de Google.
//             2) Crea una "Contraseña de aplicación" (myaccount.google.com/apppasswords).
//             3) Pon en mail_config.local.php tu correo y esa contraseña de 16 letras (NO tu contraseña normal).
if (is_file(__DIR__ . '/mail_config.local.php')) { require __DIR__ . '/mail_config.local.php'; }

// Valores por defecto (vacíos): si no hay mail_config.local.php, el sistema funciona y solo avisa que el correo no está configurado
defined('MAIL_HOST')      || define('MAIL_HOST', 'smtp.gmail.com');
defined('MAIL_PORT')      || define('MAIL_PORT', 587);
defined('MAIL_SEGURIDAD') || define('MAIL_SEGURIDAD', 'tls');
defined('MAIL_USER')      || define('MAIL_USER', '');
defined('MAIL_PASS')      || define('MAIL_PASS', '');
defined('MAIL_NOMBRE')    || define('MAIL_NOMBRE', 'TecnoFix MX');
