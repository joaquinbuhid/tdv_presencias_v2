<?php
// Alta / edicion de vehiculos. El codigo (TDV-MOT-001, TDV-CAM-001...) se genera al crear
// y no cambia despues; por eso el tipo de vehiculo no se puede modificar al editar.
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
require_once '../../api/vehiculos_helper.php';
requireBackofficeApi();

function responder(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(['error' => 'Método no permitido'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) responder(['error' => 'JSON inválido'], 400);

$id = (int)($data['id'] ?? 0);

$texto = function (string $k, int $max) use ($data): ?string {
    $v = trim((string)($data[$k] ?? ''));
    return $v === '' ? null : mb_substr($v, 0, $max);
};
$entero = function (string $k) use ($data): ?int {
    return isset($data[$k]) && $data[$k] !== '' && $data[$k] !== null ? (int)$data[$k] : null;
};
$fecha = function (string $k) use ($data): ?string {
    $v = trim((string)($data[$k] ?? ''));
    if ($v === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) responder(['error' => "Fecha inválida: $v"], 400);
    return $v;
};

$campos = [
    'marca'              => $texto('marca', 60),
    'modelo'             => $texto('modelo', 60),
    'descripcion'        => $texto('descripcion', 2000),
    'patente'            => ($p = $texto('patente', 15)) !== null ? strtoupper(str_replace(' ', '', $p)) : null,
    'patente_en_tramite' => !empty($data['patente_en_tramite']) ? 1 : 0,
    'empresa_id'         => $entero('empresa_id'),
    'objetivo_id'        => $entero('objetivo_id'),
    'color'              => $texto('color', 30),
    'fecha_venc_seguro'  => $fecha('fecha_venc_seguro'),
    'fecha_venc_patente' => $fecha('fecha_venc_patente'),
    'fecha_venc_VTV'     => $fecha('fecha_venc_VTV'),
    'activo'             => isset($data['activo']) ? ((int)$data['activo'] ? 1 : 0) : 1,
];

if (!$campos['marca'] && !$campos['modelo']) {
    responder(['error' => 'Indique al menos la marca o el modelo.'], 400);
}

try {
    $db = getDB();

    // Tipo del vehiculo: al crear viene en el pedido; al editar es el ya guardado (no se cambia).
    if ($id) {
        $stmt = $db->prepare(
            "SELECT t.id_tipo, t.abreviatura, t.motorizado
             FROM vehiculos v JOIN tipo_vehiculo t ON t.id_tipo = v.tipo_vehiculo
             WHERE v.id_vehiculo = ?"
        );
        $stmt->execute([$id]);
    } else {
        $stmt = $db->prepare("SELECT id_tipo, abreviatura, motorizado FROM tipo_vehiculo WHERE id_tipo = ?");
        $stmt->execute([$entero('tipo_vehiculo')]);
    }
    $tipo = $stmt->fetch();
    if (!$tipo) {
        responder(['error' => $id ? 'Vehículo no encontrado' : 'Seleccione el tipo de vehículo.'], $id ? 404 : 400);
    }

    // Sin motor (bicicleta): no lleva patente ni VTV.
    if (!(int)$tipo['motorizado']) {
        $campos['patente'] = null;
        $campos['patente_en_tramite'] = 0;
        $campos['fecha_venc_patente'] = null;
        $campos['fecha_venc_VTV'] = null;
    } elseif ($campos['patente_en_tramite']) {
        // Patente en tramite: todavia no hay numero.
        $campos['patente'] = null;
        $campos['fecha_venc_patente'] = null;
    }

    if ($campos['patente'] !== null) {
        $stmt = $db->prepare("SELECT codigo_vehiculo FROM vehiculos WHERE patente = ? AND id_vehiculo <> ?");
        $stmt->execute([$campos['patente'], $id]);
        if ($otro = $stmt->fetchColumn()) {
            responder(['error' => "La patente {$campos['patente']} ya está cargada en $otro."], 409);
        }
    }

    if ($id) {
        $sets = implode(', ', array_map(fn($c) => "$c = ?", array_keys($campos)));
        $stmt = $db->prepare("UPDATE vehiculos SET $sets WHERE id_vehiculo = ?");
        $stmt->execute(array_merge(array_values($campos), [$id]));
        $stmt = $db->prepare("SELECT codigo_vehiculo FROM vehiculos WHERE id_vehiculo = ?");
        $stmt->execute([$id]);
        $codigo = $stmt->fetchColumn();
        responder(['success' => true, 'id' => $id, 'codigo' => $codigo, 'accion' => 'actualizado']);
    }

    $tipoId = (int)$tipo['id_tipo'];
    $abrev  = $tipo['abreviatura'];

    $cols = implode(', ', array_keys($campos));
    $ph   = implode(', ', array_fill(0, count($campos), '?'));
    $ins  = $db->prepare("INSERT INTO vehiculos (codigo_vehiculo, tipo_vehiculo, $cols) VALUES (?, ?, $ph)");

    // El indice unico de codigo_vehiculo evita duplicados si dos personas cargan a la vez: se reintenta.
    for ($intento = 0; $intento < 3; $intento++) {
        $codigo = vehiculosSiguienteCodigo($db, $abrev);
        try {
            $ins->execute(array_merge([$codigo, $tipoId], array_values($campos)));
            responder(['success' => true, 'id' => (int)$db->lastInsertId(), 'codigo' => $codigo, 'accion' => 'creado']);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;
        }
    }
    responder(['error' => 'No se pudo generar el código. Intente nuevamente.'], 409);
} catch (PDOException $e) {
    responder(['error' => 'Error guardando el vehículo'], 500);
}
