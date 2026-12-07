<?php
// Catalogos para el alta de vehiculos: tipos (con el proximo codigo), empresas y objetivos.
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
require_once '../../api/vehiculos_helper.php';
requireBackofficeApi();

try {
    $db = getDB();
    $tipos = $db->query("SELECT id_tipo, nombre, abreviatura, motorizado FROM tipo_vehiculo ORDER BY nombre")->fetchAll();
    foreach ($tipos as &$t) {
        $t['proximo_codigo'] = vehiculosSiguienteCodigo($db, $t['abreviatura']);
    }
    unset($t);

    echo json_encode([
        'tipos'      => $tipos,
        'empresas'   => $db->query("SELECT id_empresa, nombre FROM empresas ORDER BY nombre")->fetchAll(),
        'objetivos'  => $db->query("SELECT id_objetivo, nombre FROM objetivos ORDER BY nombre")->fetchAll(),
        'tipos_novedad' => $db->query("SELECT id_tipo, nombre FROM tipo_novedad_vehiculo ORDER BY id_tipo")->fetchAll(),
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando catálogos. ¿Se aplicó la migración de vehículos?']);
}
