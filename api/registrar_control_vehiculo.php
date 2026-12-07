<?php
// Registra una entrega o recepcion de vehiculo con su checklist y fotos.
// Recibe multipart/form-data:
//   id_vehiculo, id_tipo_novedad, checklist (JSON {campo: 2|1|0|"na"}),
//   observaciones, desperfectos, fotos[] (imagenes).
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';
require_once __DIR__ . '/vehiculos_helper.php';

function responder(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if (!isset($_SESSION['empleado_id'])) {
    responder(['error' => 'Sesión vencida. Vuelva a ingresar.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['error' => 'Método no permitido'], 405);
}

// Si el total supera post_max_size, PHP descarta todo el cuerpo y $_POST llega vacio.
if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    responder(['error' => 'Las fotos pesan demasiado. Envíe menos fotos o de menor tamaño.'], 413);
}

$db = getDB();
$empleadoId = (int)$_SESSION['empleado_id'];
session_write_close();

if (!vehiculosPuedeRegistrar($db, $empleadoId)) {
    responder(['error' => 'Solo los vigiladores del objetivo ' . VEHICULOS_OBJETIVO_HABILITADO . ' pueden registrar vehículos.'], 403);
}

$idVehiculo    = (int)($_POST['id_vehiculo'] ?? 0);
$idTipo        = (int)($_POST['id_tipo_novedad'] ?? 0);
$observaciones = trim((string)($_POST['observaciones'] ?? ''));
$desperfectos  = trim((string)($_POST['desperfectos'] ?? ''));
$checkRecibido = json_decode((string)($_POST['checklist'] ?? ''), true);

if (!$idVehiculo) responder(['error' => 'Seleccione un vehículo.'], 400);
if (!$idTipo)     responder(['error' => 'Indique si es una entrega o una recepción.'], 400);
if (!is_array($checkRecibido)) responder(['error' => 'Complete el checklist.'], 400);

$stmt = $db->prepare(
    "SELECT v.id_vehiculo, v.codigo_vehiculo, t.motorizado
     FROM vehiculos v JOIN tipo_vehiculo t ON t.id_tipo = v.tipo_vehiculo
     WHERE v.id_vehiculo = ? AND v.activo = 1"
);
$stmt->execute([$idVehiculo]);
$vehiculo = $stmt->fetch();
if (!$vehiculo) responder(['error' => 'Vehículo no encontrado o dado de baja.'], 404);

$stmt = $db->prepare("SELECT id_tipo, nombre FROM tipo_novedad_vehiculo WHERE id_tipo = ?");
$stmt->execute([$idTipo]);
$tipo = $stmt->fetch();
if (!$tipo) responder(['error' => 'Tipo de novedad no válido.'], 400);

// ---- Checklist: todos los items son obligatorios ("na" = No aplica) ----
$checklist = vehiculosChecklist();
$soloMotor = (int)$vehiculo['motorizado'] ? [] : array_flip(vehiculosItemsSoloMotor());
$valores = [];
$faltantes = [];
foreach ($checklist as $campo => $texto) {
    if (isset($soloMotor[$campo])) {
        $valores[$campo] = null;   // sin motor: no aplica
        continue;
    }
    if (!array_key_exists($campo, $checkRecibido)) {
        $faltantes[] = $texto;
        continue;
    }
    $v = $checkRecibido[$campo];
    if ($v === 'na' || $v === null) {
        $valores[$campo] = null;
    } elseif (in_array((int)$v, [CHECK_BIEN, CHECK_REGULAR, CHECK_MAL], true) && is_numeric($v)) {
        $valores[$campo] = (int)$v;
    } else {
        $faltantes[] = $texto;
    }
}
if ($faltantes) {
    responder(['error' => 'Falta completar: ' . implode(', ', $faltantes) . '.'], 400);
}
$puntaje = vehiculosCalcularPuntaje($valores);

// ---- Fotos: normalizar $_FILES['fotos'] a una lista ----
$fotos = [];
if (!empty($_FILES['fotos']) && is_array($_FILES['fotos']['name'])) {
    foreach ($_FILES['fotos']['name'] as $i => $nombre) {
        if ((int)$_FILES['fotos']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $fotos[] = [
            'nombre' => (string)$nombre,
            'tmp'    => (string)$_FILES['fotos']['tmp_name'][$i],
            'error'  => (int)$_FILES['fotos']['error'][$i],
            'size'   => (int)$_FILES['fotos']['size'][$i],
        ];
    }
}
if (!$fotos) responder(['error' => 'Agregue al menos una foto del vehículo.'], 400);
if (count($fotos) > VEHICULOS_MAX_FOTOS) {
    responder(['error' => 'Puede subir hasta ' . VEHICULOS_MAX_FOTOS . ' fotos.'], 400);
}

$mimesPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/heic' => 'heic',
    'image/heif' => 'heif',
];
$finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
foreach ($fotos as &$f) {
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
        responder(['error' => "La foto {$f['nombre']} es demasiado grande."], 400);
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp'])) {
        responder(['error' => "No se pudo recibir la foto {$f['nombre']}. Intente nuevamente."], 400);
    }
    if ($f['size'] <= 0 || $f['size'] > VEHICULOS_FOTO_MAX_BYTES) {
        responder(['error' => "La foto {$f['nombre']} supera los 10 MB."], 400);
    }
    $mime = $finfo ? finfo_file($finfo, $f['tmp']) : '';
    if (!isset($mimesPermitidos[$mime])) {
        responder(['error' => "El archivo {$f['nombre']} no es una imagen válida."], 400);
    }
    $f['ext'] = $mimesPermitidos[$mime];
}
unset($f);

// ---- Guardar ----
$subdir  = date('Y') . '/' . date('m');
$destDir = vehiculosFotosBaseDir() . '/' . $subdir;
if (!is_dir($destDir) && !mkdir($destDir, 0755, true)) {
    responder(['error' => 'No se pudo crear la carpeta de fotos en el servidor.'], 500);
}

$fecha = date('Y-m-d');
$hora  = date('H:i:s');
$movidos = [];

try {
    $db->beginTransaction();

    $campos = array_keys($checklist);
    $sql = "INSERT INTO control_vehiculos
              (id_vehiculo, id_tipo_novedad, id_empleado, fecha_control, hora_control, "
         . implode(', ', $campos)
         . ", observaciones, desperfectos, puntuacion, ip_dispositivo)
            VALUES (?, ?, ?, ?, ?, "
         . implode(', ', array_fill(0, count($campos), '?'))
         . ", ?, ?, ?, ?)";
    $params = array_merge(
        [$idVehiculo, $idTipo, $empleadoId, $fecha, $hora],
        array_values($valores),
        [$observaciones ?: null, $desperfectos ?: null, $puntaje, getClientIP()]
    );
    $db->prepare($sql)->execute($params);
    $idControl = (int)$db->lastInsertId();

    $insFoto = $db->prepare("INSERT INTO fotos_control_vehiculo (id_control, url) VALUES (?, ?)");
    foreach ($fotos as $n => $f) {
        $archivo = sprintf('%s-%d-%d-%s.%s',
            $vehiculo['codigo_vehiculo'], $idControl, $n + 1, bin2hex(random_bytes(4)), $f['ext']);
        if (!move_uploaded_file($f['tmp'], $destDir . '/' . $archivo)) {
            throw new RuntimeException('No se pudo guardar la foto ' . $f['nombre']);
        }
        $movidos[] = $destDir . '/' . $archivo;
        $insFoto->execute([$idControl, VEHICULOS_FOTOS_DIR . '/' . $subdir . '/' . $archivo]);
    }

    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    foreach ($movidos as $p) @unlink($p);
    responder(['error' => 'No se pudo registrar el control. Intente nuevamente.'], 500);
}

responder([
    'success'  => true,
    'mensaje'  => "{$tipo['nombre']} de {$vehiculo['codigo_vehiculo']} registrada.",
    'fecha'    => $fecha,
    'hora'     => substr($hora, 0, 5),
    'puntaje'  => $puntaje,
    'estado'   => vehiculosEstadoGeneral($puntaje),
]);
