<?php
// Listado de vehiculos con su ultimo movimiento.
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
requireBackofficeApi();

try {
    $db = getDB();
    $rows = $db->query(
        "SELECT v.id_vehiculo, v.codigo_vehiculo, v.tipo_vehiculo, t.nombre AS tipo_nombre,
                v.marca, v.modelo, v.descripcion, v.patente, v.patente_en_tramite, v.color, t.motorizado,
                v.empresa_id, em.nombre AS empresa_nombre,
                v.objetivo_id, o.nombre AS objetivo_nombre,
                v.fecha_venc_seguro, v.fecha_venc_patente, v.fecha_venc_VTV, v.activo,
                tn.nombre AS ult_tipo, ult.fecha_control AS ult_fecha, ult.hora_control AS ult_hora
         FROM vehiculos v
         JOIN tipo_vehiculo t ON t.id_tipo = v.tipo_vehiculo
         LEFT JOIN empresas em ON em.id_empresa = v.empresa_id
         LEFT JOIN objetivos o ON o.id_objetivo = v.objetivo_id
         LEFT JOIN control_vehiculos ult ON ult.id_control = (
             SELECT c.id_control FROM control_vehiculos c
             WHERE c.id_vehiculo = v.id_vehiculo
             ORDER BY c.fecha_control DESC, c.hora_control DESC, c.id_control DESC
             LIMIT 1
         )
         LEFT JOIN tipo_novedad_vehiculo tn ON tn.id_tipo = ult.id_tipo_novedad
         ORDER BY v.activo DESC, v.codigo_vehiculo"
    )->fetchAll();
    echo json_encode($rows);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando vehículos. ¿Se aplicó la migración de vehículos?']);
}
