<?php
// Movimientos (entregas / recepciones) de vehiculos, con filtros opcionales:
// desde, hasta (Y-m-d), id_vehiculo, id_tipo.
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
require_once '../../api/vehiculos_helper.php';
requireBackofficeApi();

$where = [];
$params = [];

$desde = (string)($_GET['desde'] ?? '');
$hasta = (string)($_GET['hasta'] ?? '');
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) { $where[] = 'c.fecha_control >= ?'; $params[] = $desde; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) { $where[] = 'c.fecha_control <= ?'; $params[] = $hasta; }
if (!empty($_GET['id_vehiculo'])) { $where[] = 'c.id_vehiculo = ?'; $params[] = (int)$_GET['id_vehiculo']; }
if (!empty($_GET['id_tipo']))     { $where[] = 'c.id_tipo_novedad = ?'; $params[] = (int)$_GET['id_tipo']; }

$sql = "SELECT c.id_control, c.fecha_control, c.hora_control, c.puntuacion, c.observaciones, c.desperfectos,
               tn.nombre AS tipo_nombre, e.nombre AS vigilador,
               v.codigo_vehiculo, v.marca, v.modelo, v.patente, v.patente_en_tramite,
               (SELECT GROUP_CONCAT(f.id_foto ORDER BY f.id_foto) FROM fotos_control_vehiculo f WHERE f.id_control = c.id_control) AS ids_fotos
        FROM control_vehiculos c
        JOIN tipo_novedad_vehiculo tn ON tn.id_tipo = c.id_tipo_novedad
        JOIN empleados e ON e.id_empleado = c.id_empleado
        JOIN vehiculos v ON v.id_vehiculo = c.id_vehiculo"
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . " ORDER BY c.fecha_control DESC, c.hora_control DESC, c.id_control DESC
        LIMIT 500";

try {
    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['estado'] = vehiculosEstadoGeneral($r['puntuacion'] === null ? null : (int)$r['puntuacion']);
        $r['fotos'] = array_map(
            fn($id) => 'api/ver_foto_vehiculo.php?id=' . (int)$id,
            $r['ids_fotos'] ? explode(',', $r['ids_fotos']) : []
        );
        unset($r['ids_fotos']);
    }
    unset($r);
    echo json_encode($rows);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando movimientos. ¿Se aplicó la migración de vehículos?']);
}
