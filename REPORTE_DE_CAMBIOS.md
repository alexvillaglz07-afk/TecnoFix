# Reporte de cambios: TecnoFix MX

**Fecha:** 30/11/2026
**Respaldo:** antes de modificar nada, los archivos originales se copiaron a `respaldo_original/` (junto a `tecnofix.sql`).
**Comentarios en el código:** cada cambio va marcado con el formato `------Mensaje` (en PHP/JS `// ------…`, en CSS/SQL `/* ------… */`).
Para encontrarlos todos, busca `------` en el proyecto.

---

## 1. Instalación de esta versión

1. Copia la carpeta del proyecto al servidor (htdocs), igual que siempre.
2. **Base de datos:** no hace falta hacer nada. La primera vez que alguien entra a Ventas, Ticket o Dashboard, el sistema agrega solo las 3 columnas nuevas (`lib.php → asegurarEsquema()`).
   Si prefieres hacerlo a mano, o el usuario de MySQL no tiene permiso de `ALTER`, ejecuta **`actualizacion_bd.sql`** una vez en phpMyAdmin.
3. `tecnofix.sql` (instalación desde cero) ya incluye las columnas nuevas.
4. **Gráficas sin internet (opcional):** el Dashboard carga Chart.js 4.4.1 desde cdnjs. Si guardas el archivo `chart.umd.min.js` en `assets/`, se usa el local y las gráficas funcionan sin conexión. Si la librería no carga, el Dashboard muestra las tablas y un aviso.

### Cambios en la base de datos

| Tabla | Columna nueva | Para qué |
|---|---|---|
| `detalleventa` | `descuento DECIMAL(10,2) DEFAULT 0` | Descuento en pesos aplicado a ese producto |
| `detalleventa` | `descuentoPorcentaje DECIMAL(5,2) NULL` | % usado (NULL si fue en pesos) |
| `venta` | `descuentoPorcentaje DECIMAL(5,2) NULL` | % del descuento general (NULL si fue en pesos) |

`venta.descuento` sigue siendo el **total** de descuentos (por producto y general), así que el **Corte de caja** y los reportes que ya existían siguen cuadrando sin cambios.

---

## 2. Descuento por porcentaje en ventas

**Archivos:** `ventas.php`, `ticket.php`, `assets/style.css`

- **Por producto:** cada renglón de *Nueva venta* tiene una columna **Descuento** con selector **$ / %**. Si hay descuento, el subtotal del renglón aparece tachado junto al importe nuevo.
- **General:** el campo *Descuento general* también tiene selector **$ Pesos / % Porcentaje**. El porcentaje se aplica al total **después** de restar los descuentos por producto.
- Se muestran por separado *Descuento en productos*, *Descuento general* y *Total*.
- **Validaciones del servidor:** el porcentaje no puede pasar de 100 % y un descuento en pesos no puede ser mayor al importe. El servidor recalcula todo y no confía en lo que manda el navegador.
- Si el mismo artículo se agrega en dos renglones, la existencia se valida con la **suma** de ambos.
- **Modificar venta (admin):** se puede cambiar el descuento general en $ o en %. Los descuentos por producto se conservan.
- **Consultar ventas / Ver detalle:** la columna *Descuento* indica el % cuando lo hay, y el detalle muestra el descuento de cada producto.
- **Bitácora:** el registro de la venta indica el descuento aplicado.

---

## 3. Reporte de seguimiento por estatus (con botoncitos)

**Archivos:** `reporte_estatus.php` (nuevo), `menu_data.php`, `modulo.php`, `assets/style.css`
**Ubicación:** Órdenes de servicio → **Reporte por estatus**

- **Botones por estatus** con el número de órdenes de cada uno: *Todas*, *🔓 Abiertas*, *⏰ Atrasadas* y uno por cada estado de la tabla `estadoorden` (Recibido, En diagnóstico, …). Al presionar uno se filtra la tabla.
- **Filtros:** fechas de recepción y técnico. Los botones conservan los filtros.
- **Técnico:** por defecto ve solo **sus** órdenes, con la casilla *Solo mis órdenes* para ver todas.
- **Tabla:** folio, cliente, teléfono, equipo, técnico, estado, recepción, fecha prometida, **días en el estado actual** y costo. Las atrasadas se resaltan.
- Incluye buscador rápido dentro de la tabla, exportación **⬇️ Excel (CSV)** con los filtros aplicados e impresión.
- El admin tiene acceso directo a **🔄 Estado** desde cada fila.

> *Atrasada* = orden abierta, que todavía no está lista, cuya fecha prometida ya pasó.

---

## 4. Dashboard por rol

**Archivos:** `dashboard.php` (nuevo, motor), `dashboard_config.php` (nuevo, configuración), `plantilla.php`, `menu.php`, `assets/style.css`
**Ubicación:** menú lateral **📊 Dashboard** y primer mosaico del inicio.

Cada rol entra directamente a **su** vista:

| Vista | Quién la ve | Contenido |
|---|---|---|
| 🛠️ **Técnico** | Cada técnico, solo sus datos | Equipos reparados, asignados, en proceso, atrasados, **tiempo promedio de reparación** y reparaciones cobradas. Gráficas: reparados en el tiempo, órdenes por estado, tipos de equipo y servicios realizados. Tablas: refacciones usadas y órdenes pendientes |
| 💰 **Cajero** | Cada cajero, solo sus datos | Ventas realizadas, total vendido, ticket promedio, piezas, descuentos otorgados, devoluciones y equipos recibidos. Gráficas: vendido en el tiempo, productos más vendidos y ventas por hora. Tabla: últimas ventas |
| 🏢 **General** | Solo administrador | Ventas, reparaciones, ganancia aprox., equipos recibidos/reparados, órdenes abiertas y atrasadas, stock bajo. Gráficas: ingresos en el tiempo (ventas y reparaciones), órdenes abiertas por estado, ranking de técnicos, ventas por cajero, productos y servicios más vendidos. Tablas: stock bajo y órdenes atrasadas |

- El **administrador ve todo**: cambia entre las tres vistas y elige de qué técnico o cajero ver las estadísticas.
- **Periodo:** Hoy, 7 días, 30 días, Este mes (predeterminado), Mes anterior, Este año o Personalizado. Los rangos de más de 2 meses se agrupan por mes. Los días o meses sin movimiento aparecen en 0.
- **Tablas y gráficas:** cada bloque con gráfica tiene los botones **📊 Gráfica / 📋 Tabla**. El navegador recuerda la elección.
- Las gráficas usan una paleta validada para el fondo oscuro del sistema y para personas con daltonismo. Muestran tooltip al pasar el mouse y se pueden imprimir.
- *Equipo reparado* = orden que llegó por primera vez a **Listo para entrega** o **Entregado** dentro del periodo (según el historial de estados).

### Cómo ajustar el Dashboard más adelante

Todo se cambia en **`dashboard_config.php`**; `dashboard.php` no necesita tocarse. El archivo trae instrucciones al inicio.

| Quiero… | Hago… |
|---|---|
| Quitar un bloque | Borrar o comentar su entrada en `'widgets'` |
| Cambiar el orden | Mover la entrada |
| Cambiar títulos o nombres de columnas | Editar `'titulo'`, `'kpis'` o `'columnas'` |
| Cambiar el tipo de gráfica | `'grafica'=>'bar'`, `'barh'`, `'line'` o `'doughnut'` |
| Que abra en tabla en vez de gráfica | Agregar `'inicio'=>'tabla'` |
| Hacer un bloque más ancho o angosto | `'ancho'=>2` (completo) o `1` (mitad) |
| Agregar un bloque nuevo | Copiar uno parecido y cambiar `'id'` y `'sql'` (parámetros `:ini`, `:fin`, `:uid` y `{PERIODO:columna}`) |
| Cambiar qué cuenta como "reparado" | Variable `$REPARADO` al inicio del archivo |
| Dar a otro rol acceso a una vista | `'vistas' → 'roles'` |

Si una consulta tiene un error, solo ese bloque muestra un aviso; el resto del Dashboard sigue funcionando.

---

## 5. Ventanas de confirmación

**Archivos:** `assets/app.js` (nuevo), `plantilla.php`, `crud.php`, `modulo.php`, `entidades.php`, `ventas.php`, `assets/style.css`

Se reemplazó el `confirm()` del navegador por una **ventana propia** con el estilo del sistema. Se cierra con *Cancelar*, con **Esc** o haciendo clic fuera. En acciones de borrado el foco empieza en *Cancelar* para evitar confirmar por accidente.

| Dónde | Qué pregunta |
|---|---|
| **Eliminar / dar de baja** cualquier registro (productos, clientes, órdenes, usuarios, servicios, movimientos, refacciones…) | Dice **qué** se va a borrar (nombre y SKU, o folio) y la consecuencia de cada caso |
| Artículos (productos) | "Dejará de aparecer en Nueva venta y en la página pública" |
| Órdenes de servicio | "Se borrarán historial, servicios y códigos; las refacciones regresan al inventario" |
| Refacciones usadas / Movimientos de inventario | Aviso de que la existencia se ajustará |
| Clientes | Aviso de que no se podrá borrar si tiene órdenes o ventas |
| **Registrar venta** | Resumen: cliente, productos, descuentos y TOTAL antes de cobrar |
| **Quitar un artículo** de la venta en curso | "¿Quitar «producto» de esta venta?" |
| **Modificar venta** | Confirma antes de recalcular el total |
| **Cambiar estado** de una orden a un estado final (Entregado / Cancelado) | Avisa que la orden se cierra y se registra la fecha de cierre |
| **Cerrar sesión** | "¿Cerrar tu sesión?" |

La **devolución** de venta conserva su confirmación con contraseña.
Para agregar una confirmación nueva en cualquier formulario o enlace basta con poner `data-confirm="Mensaje"`.

---

## 6. Fecha y hora en el ticket

**Archivos:** `ticket.php`, `config.php`

- **Ticket de venta:** renglones **Fecha** (dd/mm/aaaa) y **Hora** (12 h, p. ej. 04:35 p. m.).
- **Ticket de orden:** **Fecha de recepción** y **Hora**.
- Al pie de todos los tickets: **"Emitido: fecha y hora"** del momento en que se imprime o envía.
- Aparece igual en pantalla, impresión, imagen PNG, PDF, correo y texto de WhatsApp.
- El ticket de venta muestra también el **descuento de cada producto** (con su %) y el descuento general.
- **Zona horaria:** se fijó `America/Mexico_City` en `config.php`. Antes PHP podía usar la zona del servidor (en XAMPP suele ser Europa), lo que movía las horas.

---

## 7. Lista de archivos

| Archivo | Estado |
|---|---|
| `dashboard.php`, `dashboard_config.php`, `reporte_estatus.php`, `assets/app.js`, `actualizacion_bd.sql`, `REPORTE_DE_CAMBIOS.md` | **Nuevos** |
| `ventas.php`, `ticket.php`, `modulo.php`, `crud.php`, `entidades.php`, `menu_data.php`, `menu.php`, `plantilla.php`, `lib.php`, `config.php`, `assets/style.css`, `../tecnofix.sql` | Modificados |
| Resto (`corte.php`, `index.php`, `login.php`, …) | Sin cambios |

## 8. Pruebas recomendadas

En este equipo no hay PHP ni MySQL instalados, así que el código **no se ejecutó**. Antes de usarlo en producción, revisa con XAMPP:

1. Entrar como **admin**, ir a Ventas y comprobar que se crearon las columnas (o ejecutar `actualizacion_bd.sql`).
2. Hacer una venta con un producto al 10 %, otro con $20 de descuento y un descuento general del 5 %. Revisar el total en pantalla, en Consultar ventas, en el ticket y en el Corte de caja.
3. Dar de baja un artículo y verificar la ventana de confirmación.
4. Revisar *Órdenes de servicio → Reporte por estatus* con cada botón.
5. Entrar como **tecnico** y como **cajero** al Dashboard: cada uno debe ver solo lo suyo. Como **admin**, cambiar de vista y de usuario.

---

## Permisos por rol (administrador · cajero · técnico)

**Archivos:** `permisos.php` (nuevo, aquí se ajusta todo), `lib.php`, `menu_data.php`, `menu.php`, `plantilla.php`, `modulo.php`, `crud.php`, `reporte_estatus.php`, `ticket.php`, `ventas.php`
**Base:** entrevista, pregunta 16. No requiere cambios en la base de datos.

| Acción | Administrador | Cajero | Técnico |
|---|---|---|---|
| Ver órdenes / pendientes | De **todos** los técnicos | Todas | **Solo las suyas** |
| Registrar clientes, dispositivos y órdenes | Sí | Sí | No |
| Modificar clientes, dispositivos y órdenes | Sí | Sí (queda en bitácora) | No |
| Cambiar estado de una orden | Sí | Sí | **Sí, solo en sus órdenes** |
| Registrar servicios aplicados / refacciones usadas | Sí | No | Sí, solo en sus órdenes |
| Eliminar | Directo (con confirmación) | **Con la contraseña de un administrador** | No |
| Devolución de venta | Con su contraseña | **Con la contraseña de un administrador** | No |
| Ventas y corte de caja | Todo | Ventas; corte solo el suyo | No |
| Catálogo, artículos, inventario, usuarios, bitácora, estados, códigos de consulta* | Sí | No | No |

\*Códigos de consulta también los puede generar el cajero.

- **Técnico:** ve y cambia el estado de sus órdenes en *Seguimiento y estados*, *Reporte por estatus*, *Historial*, *Servicios aplicados*, *Refacciones usadas*, *Dispositivos* (solo los de sus órdenes), y el Dashboard (solo sus números). No ve ni emite tickets: el ticket es el comprobante para el cliente (lleva su teléfono y los costos) y lo emiten el administrador y el cajero. Ya no puede quitar el filtro "Solo mis órdenes".
- **Eliminar con autorización:** al cajero le aparece una ventana que pide la contraseña de un administrador. Si es incorrecta no se elimina; tras 3 intentos fallidos se bloquea 60 segundos. La bitácora guarda quién autorizó y quién lo solicitó, y registra los intentos fallidos.
- **Seguridad en el servidor:** los permisos se validan también al guardar (no solo se ocultan botones), así que manipular un formulario o una URL no los salta.

## Reporte por estatus: nuevo diseño
**Archivos:** `reporte_estatus.php`, `assets/style.css` (sección `.rep`, no afecta otras pantallas)
- Sin emojis; botones de filtros (Aplicar, Limpiar, Exportar CSV, Imprimir) y de acciones (Ticket, Estado) del mismo tamaño y centrados.
- Botones de estatus en cuadrícula con el número grande y un color por estado; el mismo color se usa como punto en la tabla.
- Las órdenes atrasadas se marcan con una etiqueta «Atrasada» y una barra ámbar al inicio de la fila.
- El botón Ticket ya no aparece para el técnico.
