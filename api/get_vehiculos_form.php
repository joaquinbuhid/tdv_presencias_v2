<?php
// Datos para el formulario de entrega / recepcion del vigilador:
// vehiculos activos, tipos de novedad, items del checklist y ultimo movimiento de cada vehiculo.
session_start();
header('Content-Type: application/json');
require_once '../config/db.php';
require_once __DIR__ . '/vehiculos_helper.php';

if (!isset($_SESSION['empleado_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$db = getDB();
$empleadoId = (int)$_SESSION['empleado_id'];
session_write_close();

if (!vehiculosPuedeRegistrar($db, $empleadoId)) {
    http_response_code(403);
    echo json_encode(['error' => 'Solo los vigiladores del objetivo ' . VEHICULOS_OBJETIVO_HABILITADO . ' pueden registrar vehículos.']);
    exit;
}

try {
    $vehiculos = $db->query(
        "SELECT v.id_vehiculo, v.codigo_vehiculo, v.marca, v.modelo, v.patente, v.patente_en_tramite, v.color,
                t.nombre AS tipo_nombre, t.motorizado,
                ult.fecha_control AS ult_fecha, ult.hora_control AS ult_hora,
                tn.nombre AS ult_tipo, e.nombre AS ult_vigilador
         FROM vehiculos v
         JOIN tipo_vehiculo t ON t.id_tipo = v.tipo_vehiculo
         LEFT JOIN control_vehiculos ult ON ult.id_control = (
             SELECT c.id_control FROM control_vehiculos c
             WHERE c.id_vehiculo = v.id_vehiculo
             ORDER BY c.fecha_control DESC, c.hora_control DESC, c.id_control DESC
             LIMIT 1
         )
         LEFT JOIN tipo_novedad_vehiculo tn ON tn.id_tipo = ult.id_tipo_novedad
         LEFT JOIN empleados e ON e.id_empleado = ult.id_empleado
         WHERE v.activo = 1
         ORDER BY v.codigo_vehiculo"
    )->fetchAll();

    $tipos = $db->query("SELECT id_tipo, nombre FROM tipo_novedad_vehiculo ORDER BY id_tipo")->fetchAll();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando vehículos']);
    exit;
}

$checklist = [];
foreach (vehiculosChecklist() as $campo => $texto) {
    $checklist[] = ['campo' => $campo, 'texto' => $texto];
}

echo json_encode([
    'vehiculos' => $vehiculos,
    'tipos'     => $tipos,
    'checklist' => $checklist,
    'max_fotos' => VEHICULOS_MAX_FOTOS,
    'solo_motor' => vehiculosItemsSoloMotor(),
]);
