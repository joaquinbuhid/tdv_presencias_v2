<?php
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';
require_once __DIR__ . '/presencias_helper.php';
require_once __DIR__ . '/dispositivo_helper.php';

// Peor precisión de GPS aceptada para validar una marca (mismo valor que en js/app.js).
const PRECISION_MAX_MARCA_M = 150;

if (!isset($_SESSION['empleado_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$data         = json_decode(file_get_contents('php://input'), true);
$tipo_id      = isset($data['tipo_id'])      ? (int)$data['tipo_id']      : 0;
$observaciones = isset($data['observaciones']) ? trim($data['observaciones']) : '';
$lat          = isset($data['lat'])          ? (float)$data['lat']        : null;
$lng          = isset($data['lng'])          ? (float)$data['lng']        : null;
$objetivo_id  = isset($data['objetivo_id'])  ? (int)$data['objetivo_id']  : 0;
// Precisión informada por el GPS, en metros. Si es peor que PRECISION_MAX_MARCA_M la marca se rechaza.
// Si no viene (app vieja en caché), se valida solo por distancia, como antes.
$precision    = isset($data['precision']) && is_numeric($data['precision'])
    ? max(0, min(1000000, (int)round((float)$data['precision'])))
    : null;

if (!$tipo_id || $lat === null || $lng === null || $lat == 0 || $lng == 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos incompletos: se requiere tipo, latitud y longitud']);
    exit;
}

$ip          = getClientIP();
[$dispositivo_id, $modelo_disp, $user_agent] = datosDispositivo($data);
$empleado_id = (int)$_SESSION['empleado_id'];
$fecha       = date('Y-m-d');
$hora        = date('H:i:s');

$db = getDB();

// Verificar que el tipo de novedad existe
$stmt = $db->prepare("SELECT id_tipo, nombre FROM tipo_novedad WHERE id_tipo = ?");
$stmt->execute([$tipo_id]);
$tipo = $stmt->fetch();
if (!$tipo) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de novedad no válido']);
    exit;
}

// --- Verificación: ubicación dentro del radio del objetivo ---
// El vigilador usa su objetivo asignado; el supervisor puede elegir uno de los que supervisa.
if ($objetivo_id && !empty($_SESSION['es_supervisor'])) {
    $stmt = $db->prepare(
        "SELECT id_objetivo, coord_lat, coord_long, rad_metros, nombre AS objetivo_nombre
         FROM objetivos WHERE id_objetivo = ? AND supervisor_id = ?"
    );
    $stmt->execute([$objetivo_id, $empleado_id]);
} else {
    $stmt = $db->prepare(
        "SELECT o.id_objetivo, o.coord_lat, o.coord_long, o.rad_metros, o.nombre AS objetivo_nombre
         FROM empleados v
         JOIN objetivos o ON v.objetivo_id = o.id_objetivo
         WHERE v.id_empleado = ?"
    );
    $stmt->execute([$empleado_id]);
}
$objetivos = $stmt->fetch();

if (!$objetivos) {
    http_response_code(400);
    echo json_encode(['error' => 'No tiene un objetivo asignado. Contacte al administrador']);
    exit;
}

$distancia = haversineMetros($lat, $lng, (float)$objetivos['coord_lat'], (float)$objetivos['coord_long']);
$radio     = (int)$objetivos['rad_metros'];

// Guarda el intento rechazado para poder revisar después de dónde salió la distancia.
// Si la tabla todavía no existe (migración sin aplicar) no frena la respuesta.
$registrarRechazo = function (string $motivo) use ($db, $empleado_id, $objetivos, $tipo_id, $lat, $lng,
                                                   $precision, $distancia, $radio, $ip, $dispositivo_id,
                                                   $modelo_disp, $user_agent) {
    try {
        $db->prepare(
            "INSERT INTO marcas_rechazadas
               (empleado_id, objetivo_id, tipo_novedad, motivo, coord_lat, coord_long, precision_m,
                distancia_m, radio_m, ip_dispositivo, dispositivo_id, modelo_disp, user_agent)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $empleado_id, (int)$objetivos['id_objetivo'], $tipo_id, $motivo, $lat, $lng, $precision,
            (int)round($distancia), $radio, $ip, $dispositivo_id, $modelo_disp, $user_agent,
        ]);
    } catch (PDOException $e) {
        // Sin registro, pero el rechazo se informa igual.
    }
};

// Con una lectura de GPS tan imprecisa la distancia no es confiable (puede marcar lejos
// estando en el puesto, o cerca estando lejos): se pide reintentar con mejor señal.
if ($precision !== null && $precision > PRECISION_MAX_MARCA_M) {
    $registrarRechazo('gps_impreciso');
    http_response_code(422);
    echo json_encode([
        'error'     => "La señal del GPS es muy imprecisa (±{$precision} m) y no se puede verificar que estés en el objetivo. "
            . 'Salí al aire libre, esperá a que la señal se ponga en verde y volvé a marcar.',
        'precision' => $precision,
    ]);
    exit;
}

if ($distancia > $radio) {
    $registrarRechazo('fuera_radio');
    $precTxt = $precision !== null ? " Precisión del GPS: ±{$precision} m." : '';
    http_response_code(403);
    echo json_encode([
        'error'     => "Fuera del área permitida. Se encuentra a " . round($distancia) . " m del objetivo \"{$objetivos['objetivo_nombre']}\" (radio máximo: {$radio} m).{$precTxt}",
        'distancia' => round($distancia),
        'radio'     => $radio,
        'precision' => $precision,
    ]);
    exit;
}

// --- Validar el turno y registrar, en una transacción ---
// Bloquear la fila del empleado serializa dos envíos simultáneos (doble toque, reintento),
// así el segundo ve la marca del primero.
try {
    $db->beginTransaction();
    $db->prepare("SELECT id_empleado FROM empleados WHERE id_empleado = ? FOR UPDATE")->execute([$empleado_id]);

    // Entrada solo si no hay turno abierto; Salida solo si lo hay. Novedad/Incidente sin límite.
    if ($tipo['nombre'] === 'Entrada' || $tipo['nombre'] === 'Salida') {
        $ultima = ultimaMarca($db, $empleado_id);
        $abierta = entradaAbierta($db, $empleado_id, $ultima);
        $reciente = marcaReciente($ultima, new DateTime());
        $error = null;
        if ($reciente && $reciente['tipo'] !== $tipo['nombre']) {
            // Salida y enseguida Entrada (o al revés): segundo toque del botón.
            $error = "Acabás de marcar la {$reciente['tipo']} a las {$reciente['hora']}. "
                . 'No hace falta marcar de nuevo. Si fue un error, avisale a tu supervisor.';
        } elseif ($tipo['nombre'] === 'Entrada' && $abierta) {
            $error = 'Ya tenés una entrada abierta desde ' . describirEntrada($abierta) . '. Si terminaste el turno, marcá la Salida.';
        } elseif ($tipo['nombre'] === 'Salida' && !$abierta) {
            $vencida = entradaVencida($db, $empleado_id, $ultima);
            $error = $vencida
                ? mensajeEntradaVencida($vencida)
                : 'No tenés una entrada abierta. Marcá primero la Entrada; si te olvidaste de marcarla, avisale a tu supervisor.';
        }
        if ($error) {
            $db->rollBack();
            http_response_code(409);
            echo json_encode(['error' => $error]);
            exit;
        }
    }

    insertarNovedad($db, [
        'fecha'          => $fecha,
        'hora'           => $hora,
        'tipo_novedad'   => $tipo_id,
        'observaciones'  => $observaciones,
        'empleado_id'    => $empleado_id,
        'ip_dispositivo' => $ip,
        'coord_lat'      => $lat,
        'coord_long'     => $lng,
        'objetivo_id'    => (int)$objetivos['id_objetivo'],
    ], [
        // Si alguna migración no se aplicó todavía, se registra igual sin esos datos.
        ['dispositivo_id' => $dispositivo_id, 'modelo_disp' => $modelo_disp, 'user_agent' => $user_agent],
        ['precision_m' => $precision],
    ]);
    $db->commit();
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo registrar. Intentá de nuevo.']);
    exit;
}

echo json_encode([
    'success'   => true,
    'mensaje'   => "{$tipo['nombre']} registrada correctamente.",
    'fecha'     => $fecha,
    'hora'      => substr($hora, 0, 5),
    'tipo'      => $tipo['nombre'],
    'distancia' => round($distancia),
]);

