<?php
// Detalle de un movimiento: checklist completo y fotos.
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
require_once '../../api/vehiculos_helper.php';
requireBackofficeApi();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'ID requerido']);
    exit;
}

try {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT c.*, tn.nombre AS tipo_nombre, e.nombre AS vigilador,
                v.codigo_vehiculo, v.marca, v.modelo, v.patente, v.patente_en_tramite,
                t.nombre AS tipo_vehiculo_nombre, t.motorizado
         FROM control_vehiculos c
         JOIN tipo_novedad_vehiculo tn ON tn.id_tipo = c.id_tipo_novedad
         JOIN empleados e ON e.id_empleado = c.id_empleado
         JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo
         JOIN tipo_vehiculo t ON t.id_tipo = v.tipo_vehiculo
         WHERE c.id_control = ?"
    );
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if (!$c) {
        http_response_code(404);
        echo json_encode(['error' => 'Movimiento no encontrado']);
        exit;
    }

    $items = [];
    foreach (vehiculosChecklist() as $campo => $texto) {
        $items[] = ['texto' => $texto, 'valor' => $c[$campo] === null ? null : (int)$c[$campo]];
    }

    $stmt = $db->prepare("SELECT id_foto FROM fotos_control_vehiculo WHERE id_control = ? ORDER BY id_foto");
    $stmt->execute([$id]);
    $fotos = array_map(fn($f) => 'api/ver_foto_vehiculo.php?id=' . (int)$f['id_foto'], $stmt->fetchAll());

    $puntaje = $c['puntuacion'] === null ? null : (int)$c['puntuacion'];
    echo json_encode([
        'id_control'     => (int)$c['id_control'],
        'tipo_nombre'    => $c['tipo_nombre'],
        'fecha'          => $c['fecha_control'],
        'hora'           => $c['hora_control'],
        'vigilador'      => $c['vigilador'],
        'vehiculo'       => [
            'codigo'  => $c['codigo_vehiculo'],
            'tipo'    => $c['tipo_vehiculo_nombre'],
            'marca'   => $c['marca'],
            'modelo'  => $c['modelo'],
            'patente' => $c['patente'],
            'patente_en_tramite' => (int)$c['patente_en_tramite'],
            'motorizado' => (int)$c['motorizado'],
        ],
        'checklist'      => $items,
        'puntaje'        => $puntaje,
        'estado'         => vehiculosEstadoGeneral($puntaje),
        'observaciones'  => $c['observaciones'],
        'desperfectos'   => $c['desperfectos'],
        'fotos'          => $fotos,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando el movimiento']);
}
