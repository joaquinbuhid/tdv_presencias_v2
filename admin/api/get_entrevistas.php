<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../auth.php';
requireBackofficeApi();

require_once '../../config/db.php';

try {
    $db = getDB();
    // Estado: pendientes (entrevistados), convocados o contratados.
    // Compatibilidad: ?contratadas=1 equivale a contratados, ?contratadas=0 a pendientes.
    $estado = $_GET['estado'] ?? '';
    if ($estado === '' && isset($_GET['contratadas'])) {
        $estado = $_GET['contratadas'] === '1' ? 'contratados' : ($_GET['contratadas'] === '0' ? 'pendientes' : '');
    }
    $filtrosEstado = [
        'pendientes'  => 'e.contratado = 0 AND e.convocado = 0',
        'convocados'  => 'e.contratado = 0 AND e.convocado = 1',
        'contratados' => 'e.contratado = 1',
    ];
    if (!isset($filtrosEstado[$estado])) {
        $estado = 'pendientes';
    }
    // Búsqueda opcional: nombre, DNI (con o sin puntos), email, teléfono,
    // localidad, puesto, domicilio, vehículo, familiares, estado civil,
    // tipo de licencia de conducir, comentario, entrevistador y fecha (dd/mm o dd/mm/aaaa).
    // Cada palabra tiene que aparecer en alguno de esos campos, así
    // "perez juan" encuentra "Juan Pérez".
    // Solo se usan columnas de texto con LIKE: la fecha se compara con
    // DAY/MONTH/YEAR para no mezclar collations en servidores MySQL.
    $q = trim($_GET['q'] ?? '');
    $where = $filtrosEstado[$estado];
    $params = [];
    if ($q !== '') {
        $camposBusqueda = [
            'e.nombre_completo', 'e.dni', 'e.email', 'e.telefono', 'e.localidad_residencia',
            'e.puesto_postula', 'e.domicilio', 'e.vehiculo', 'e.familiares',
            'e.estado_civil', 'e.tipo_licencia', 'e.valoracion_texto', 'emp.nombre',
        ];
        $terminos = array_slice(preg_split('/\s+/', $q), 0, 6);
        foreach ($terminos as $termino) {
            $like = '%' . $termino . '%';
            $condiciones = [];
            foreach ($camposBusqueda as $campo) {
                $condiciones[] = "{$campo} LIKE ?";
                $params[] = $like;
            }
            // DNI sin puntos: "30.123.456" encuentra "30123456" y al revés.
            if (preg_match('/^[\d.]+$/', $termino)) {
                $condiciones[] = "REPLACE(e.dni, '.', '') LIKE ?";
                $params[] = '%' . str_replace('.', '', $termino) . '%';
            }
            // Fecha de la entrevista: dd/mm o dd/mm/aaaa (también con guiones).
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})(?:[/-](\d{2}|\d{4}))?$#', $termino, $m)) {
                $cond = 'DAY(e.fecha_entrevista) = ? AND MONTH(e.fecha_entrevista) = ?';
                $params[] = (int)$m[1];
                $params[] = (int)$m[2];
                if (!empty($m[3])) {
                    $anio = (int)$m[3];
                    if ($anio < 100) $anio += 2000;
                    $cond .= ' AND YEAR(e.fecha_entrevista) = ?';
                    $params[] = $anio;
                }
                $condiciones[] = "({$cond})";
            }
            $where .= ' AND (' . implode(' OR ', $condiciones) . ')';
        }
    }

    // Paginación: con ?page=N responde {items, total, page, per_page, pages}.
    // Sin ?page responde la lista como antes (compatibilidad).
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 0;
    $perPage = isset($_GET['per_page']) ? min(200, max(1, (int)$_GET['per_page'])) : 50;

    $sql = "SELECT e.*, emp.nombre AS entrevistador,
                   DATE_FORMAT(e.fecha_entrevista, '%d/%m/%Y %H:%i') AS fecha_fmt
            FROM entrevistas e
            LEFT JOIN empleados emp ON emp.id_empleado = e.empleado_id
            WHERE {$where}
            ORDER BY e.puntaje_total DESC, e.fecha_entrevista DESC, e.id_entrevista DESC";

    if ($page > 0) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM entrevistas e
                              LEFT JOIN empleados emp ON emp.id_empleado = e.empleado_id
                              WHERE {$where}");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $stmt = $db->prepare($sql . " LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);
        echo json_encode([
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
        ]);
        exit;
    }

    $stmt = $db->prepare($sql . " LIMIT 300");
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    error_log('get_entrevistas.php: ' . $e->getMessage());
    http_response_code(500);
    // El detalle solo lo ven usuarios del backoffice (requireBackofficeApi) y sirve para diagnosticar.
    echo json_encode(['error' => 'Error consultando entrevistas: ' . $e->getMessage()]);
}
