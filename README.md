# TDV Presencias v2

Sistema de presencias adaptado a la estructura nueva de base de datos basada en `empleados`, `objetivos`, `empresas` y `novedades`.

## Configuracion de base de datos

No se versionan credenciales reales. Para configurar el hosting:

1. Copiar `config/db.local.example.php` como `config/db.local.php`.
2. Completar `DB_HOST`, `DB_USER`, `DB_PASS` y `DB_NAME`.
3. Verificar que `config/db.local.php` no se suba al repositorio.

Tambien se pueden usar variables de entorno:

- `DB_HOST`
- `DB_USER`
- `DB_PASS`
- `DB_NAME`

## Roles

El sistema usa `empleados.tipo` para diferenciar roles:

- `1`: vigilador
- `2`: supervisor
- `3`: oficinista
- `4`: administrador

## Base

El archivo `sql/schema.sql` contiene el esquema esperado y datos semilla minimos para `tipo_novedad` y un administrador inicial de desarrollo.

Las migraciones incrementales viven en `sql/migrations/`. Si la base de produccion fue creada con una version anterior del esquema, aplicarlos desde `admin/migraciones.php` (solo administrador real; registra las aplicadas en la tabla `migraciones`) o ejecutarlos a mano en orden.

Cambiar o eliminar el administrador inicial antes de produccion.

## Recuperar contraseña

En el login, el enlace **¿Olvidaste tu contraseña?** lleva a `olvide_contrasena.php`:

1. El empleado ingresa su email (`api/solicitar_reset.php`). Si coincide con un registro de `empleados`, se genera un token, se guarda su hash SHA-256 en `empleados.token` con vencimiento a 30 minutos en `empleados.token_vencimiento`, y se manda el link por mail desde `noresponder@tdvsrl.com` (función `mail()` del hosting). La respuesta es la misma exista o no el email.
2. El link abre `restablecer_contrasena.php?token=...`, que solo muestra el formulario si el token coincide y no venció.
3. `api/restablecer_contrasena.php` vuelve a validar el token, guarda la contraseña con `password_hash` y deja `token` y `token_vencimiento` en NULL (el link sirve una sola vez).

Requiere la migración `2026-12-09_empleados_token_contrasena.sql`. Conviene definir `APP_URL` en `config/db.local.php` para que el link del mail apunte siempre al dominio correcto.

## Postulantes

La tabla `postulantes` es compartida con el formulario publico de postulacion. Los usuarios de backoffice, incluyendo `tipo=3` oficinista, pueden consultar y filtrar esos registros desde `admin/postulantes.php`.

### Puntaje IA (orden de mérito)

En `admin/postulantes.php` cada postulante puede tener un **puntaje de 0 a 100** calculado por IA (Claude, de Anthropic) a partir de su CV. Sirve para ordenar la lista antes de la entrevista.

- **Analizar**: botón **Análisis con IA** en las acciones de cada fila (junto a Ver y Eliminar), **Análisis con IA** en la barra de seleccionados, o **Analizar pendientes con IA** (todos los sin analizar que coinciden con los filtros). Se analizan de a uno y se puede detener.
- **Ordenar / filtrar**: "Ordenar por → Mayor puntaje IA", "Puntaje mínimo" y "Puntaje IA" (con puntaje / sin evaluar / no se pudo evaluar).
- **Detalle** (botón Ver): puntaje de cada criterio (sin mostrar prioridades ni los criterios en 0) con la evidencia que encontró la IA, resumen y alertas (por ejemplo, el CV contradice al formulario).

La IA puntúa cada criterio de 0 a 10 y el total lo calcula PHP con estos pesos (`IA_CRITERIOS` en `admin/api/postulantes_ia_helper.php`; la guía de puntajes está en `iaPrompt()` del mismo archivo):

| Criterio | Prioridad |
|---|---|
| Curso habilitante | 5 |
| Estabilidad laboral (solo la duración de cada empleo; -1 si no adjuntó documento de baja) | 4 |
| Estudios y capacitación | 3 |
| Licencia de conducir (si trabajó de chofer se da por hecha) | 3 |
| Referencias comprobables | 3 |
| Experiencia en seguridad (suma, pero no es requisito) | 2 |
| Credencial vigente (alcanza con mencionarla; la empresa la corrobora) | 2 |

**Puntos extra** (`IA_BONUS`, no obligatorios, no restan a quien no los tiene): **formación militar** hasta +20 (Fuerzas Armadas o liceo militar/naval/aeronáutico +20; servicio militar, liceo incompleto, escuela de suboficiales/oficiales, Gendarmería o Prefectura +16). El total no pasa de 100.

- Se le indica a la IA que **no** tenga en cuenta edad, género, estado civil, hijos, nacionalidad, religión, salud, aspecto ni la foto. Tampoco se le envían nombre, DNI ni contacto: solo el CV y lo que declaró en el formulario sobre experiencia, curso, credencial, puesto y disponibilidad.
- Formatos: PDF, JPG/PNG y DOCX. El tipo se detecta por el contenido, no por la extensión (un PNG con nombre .jpg se lee igual). Las fotos de más de 5 MB o muy grandes se achican solas a 2000 px (necesita la extensión `gd`). Los `.doc` (Word viejo) quedan como "Formato no soportado".
- Tabla `postulantes_evaluacion_ia` (migración `2026-12-06_postulantes_evaluacion_ia.sql`): puntaje, detalle por criterio, modelo, quién evaluó y cuándo. Sin la migración el listado funciona igual, sin puntaje.
- Configuración (en `config/db.local.php` o variables de entorno, ver `config/ia.php`):
  - `ANTHROPIC_API_KEY` (obligatorio). Se crea en console.anthropic.com; cada CV evaluado tiene un costo por uso.
  - `IA_MODELO` (opcional, por defecto `claude-sonnet-5-5`).
  - `POSTULANTES_UPLOADS_DIR` (opcional): carpeta `uploads/` del formulario si está en el mismo servidor; si no, los CV se descargan de `https://postulaciones.tdvsrl.com/uploads/`.
- PHP necesita las extensiones `curl` y `zip` (para .docx).
- En pantalla los errores se muestran solo como "Error". El motivo queda guardado en `postulantes_evaluacion_ia.error` para revisarlo.

## Retenciones

`admin/retenciones.php` (menú **Administración → Retenciones**). Acceden los usuarios de backoffice (admin y oficinista).

1. Se registra un **ingreso**: fecha, período (mes) y monto. Queda guardado quién lo registró.
2. Con el botón **+** de la fila se agregan una o más **facturas** a ese ingreso: número, objetivo, observaciones y adjunto opcional. Se apilan en la misma fila y queda guardado quién subió cada una.
3. Al tocar una factura se ve el detalle y el adjunto. Eliminar ingresos o facturas es sólo para administradores (borrado lógico).

- Tablas `retenciones_ingresos` y `retenciones_facturas` (migración `2026-11-25_retenciones.sql`), con `creado_por_id` (empleado) y `creado_por` (nombre).
- Adjuntos en `retenciones/AAAA/MM/` con nombre aleatorio. `retenciones/.gitignore` evita que se suban al repo y `retenciones/.htaccess` bloquea el acceso directo; se sirven por `admin/api/ver_retencion.php` con sesión.
- PHP necesita permiso de escritura sobre `retenciones/` y la extensión `fileinfo`. Límite: 20 MB por adjunto.

## Pagos a vigiladores

`admin/pagos.php` (menú **Administración → Pagos vigiladores**). Acceden los usuarios de backoffice (admin y oficinista). Hay una lista por cada pago (ej. "Noviembre 2026"), con historial.

1. **Nombres y montos:** se agregan los nombres a mano (de a uno o pegando varios, uno por línea). Monto y observaciones se completan en la misma tabla y se guardan solos; abajo está el total y cuántos montos faltan.
2. **Separar por banco:** se asigna el banco de cada vigilador (o de varios marcados a la vez). Se muestran agrupados por banco con subtotal y el total general.
3. **Resumen por banco:** tabla Banco | Monto con el total, generada sola.

- Tablas `pagos_listas` y `pagos_items` (migración `2026-11-25_pagos_vigiladores.sql`). Se guarda quién agregó cada nombre, quién cargó cada monto y quién asignó cada banco.
- Exportar a Excel (`admin/api/export_pagos_excel.php`): .xlsx sin formato con hojas Lista, Por banco y Resumen.
- Eliminar listas es sólo para administradores (borrado lógico).

## Descuentos

`admin/descuentos.php` (menú **Administración → Descuentos**). Una lista por período (ej. "Descuentos Noviembre 2026").

1. **Carga:** los usuarios de backoffice arman la tabla **Vigilador | Empresa | Adelantos | Desc. Ropa/médico | Otros | Total** (empresa: Track Seguridad, TDV SRL, CCM o Limpieza; se puede filtrar por empresa), varios a la vez. Cada celda se guarda sola y la pantalla se actualiza cada 8 segundos con lo que cargan los demás. Si dos personas cambian el mismo dato, el segundo recibe un aviso con el valor actual en vez de pisarlo. No se puede repetir un vigilador en la misma lista.
2. **Revisión:** un administrador pasa la lista a revisión; desde ahí sólo los administradores pueden editar (se puede reabrir la carga). El administrador exporta el Excel **Vigilador | Total** (sólo vigiladores con descuento).

- Tablas `descuentos_listas`, `descuentos_items` y `descuentos_historial` (migración `2026-11-25_descuentos.sql`). El historial registra cada alta, cambio (valor anterior y nuevo), baja y cambio de etapa, con usuario y fecha.
- Eliminar listas es sólo para administradores (borrado lógico).
