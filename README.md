# TecnoFix MX

Sistema web para una tienda de reparación y venta de equipos: órdenes de servicio, ventas con tickets, inventario, corte de caja, dashboard y consulta pública del estado de reparación.

**Tecnologías:** PHP (PDO), MySQL/MariaDB, JavaScript, CSS, PHPMailer (incluido en `lib/phpmailer`).

## Requisitos

- XAMPP (Apache + PHP 8 + MySQL/MariaDB) o similar.

## Instalación local

1. Copia la carpeta del proyecto a `C:\xampp\htdocs\TecnoFix`.
2. Inicia **Apache** y **MySQL** desde el panel de XAMPP.
3. En phpMyAdmin crea la base de datos `TecnoFix` (cotejamiento `utf8mb4_general_ci`) e importa el esquema de tablas (`tecnofix.sql`).
4. Importa `datos_iniciales.sql` (estados, servicios y artículos básicos) y, opcionalmente, `datos_prueba.sql` (datos de ejemplo en las 15 tablas).
5. Revisa `config.php`: por defecto usa `localhost`, usuario `root` y contraseña vacía (configuración estándar de XAMPP).
6. Si no usaste `datos_prueba.sql`, abre una vez `http://localhost/TecnoFix/instalar_usuarios.php` para crear los usuarios y después **borra ese archivo**.
7. Entra a `http://localhost/TecnoFix/`.

## Usuarios de demostración

Son datos de prueba, no credenciales reales.

| Rol | Usuario | Contraseña |
|---|---|---|
| Administrador | `admin` | `admin123` |
| Cajero | `cajero` | `cajero123` |
| Técnico | `tecnico` | `tecnico123` |

**Consulta pública de una orden** (`index.php`): folio + teléfono, por ejemplo `OS-0003` + `7331234503`.

## Envío de tickets por correo (opcional)

Por seguridad, el repositorio **no incluye credenciales de correo**. Sin configurarlo, todo funciona y solo el botón de enviar ticket avisa que el correo no está configurado.

Para activarlo:

1. Copia `mail_config.local.example.php` como `mail_config.local.php`.
2. Escribe tu correo de Gmail y una **contraseña de aplicación** (se crea en https://myaccount.google.com/apppasswords, requiere verificación en 2 pasos).
3. `mail_config.local.php` está en `.gitignore`, así que nunca se sube a GitHub.

## Estructura

- `index.php` consulta pública · `login.php` / `logout.php` acceso interno
- `dashboard.php`, `ventas.php`, `ticket.php`, `corte.php`, `reporte_estatus.php` módulos
- `crud.php`, `entidades.php`, `modulo.php`, `menu*.php`, `permisos.php`, `lib.php` base del sistema
- `assets/` estilos, JS y logo · `lib/phpmailer/` envío de correo
- `*.sql` scripts de base de datos
- `REPORTE_DE_CAMBIOS.md` historial de cambios
