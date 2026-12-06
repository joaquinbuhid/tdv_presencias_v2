<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../auth.php';
requireBackofficeApi();

require_once '../../config/db.php';
require_once __DIR__ . '/postulantes_ia_helper.php';

function param(string $key): string {
    return trim($_GET[$key] ?? '');
}

function validarFecha(?string $fecha): ?string {
    if (!$fecha) {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $fecha);
    return $dt && $dt->format('Y-m-d') === $fecha ? $fecha : null;
}

$busqueda = param('q');
$experiencia = param('experiencia_seguridad');
$curso = param('curso_habilitante');
$credencial = param('credencial_vigente');
$disponibilidad = param('disponibilidad_horaria');
$parteEmpresa = param('parte_track_seguridad');
$puesto = param('puesto_postula');
$desde = validarFecha(param('desde'));
$hasta = validarFecha(param('hasta'));
$edad_desde = param('edad_desde');
$edad_hasta = param('edad_hasta');
$genero = param('genero');
$monotributista = param('monotributista');
$tieneBaja = param('tiene_baja');
// Puntaje IA: orden=puntaje ordena de mayor a menor; puntaje_min filtra; ia=pendiente|evaluado|sin_puntaje.
$orden = param('orden');
$puntajeMin = param('puntaje_min');
$filtroIa = param('ia');
// solo_ids=1: devuelve solo los ids (para evaluar en lote los que coinciden con los filtros).
$soloIds = param('solo_ids') === '1';

// Paginación: con ?page=N responde {items, total, page, per_page, pages}.
// Sin ?page responde la lista como antes (compatibilidad).
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 0;
$perPage = isset($_GET['per_page']) ? min(200, max(1, (int)$_GET['per_page'])) : 50;

if ($edad_desde !== '' && (!ctype_digit($edad_desde) || (int)$edad_desde < 0)) {
    http_response_code(400);
    echo json_encode(['error' => 'La edad desde debe ser un número entero válido y mayor o igual a 0']);
    exit;
}
if ($edad_hasta !== '' && (!ctype_digit($edad_hasta) || (int)$edad_hasta < 0)) {
    http_response_code(400);
    echo json_encode(['error' => 'La edad hasta debe ser un número entero válido y mayor o igual a 0']);
    exit;
}
if ($edad_desde !== '' && $edad_hasta !== '' && (int)$edad_desde > (int)$edad_hasta) {
    http_response_code(400);
    echo json_encode(['error' => 'La edad desde no puede ser mayor que la edad hasta']);
    exit;
}

// Los postulantes que ya tienen una entrevista registrada no se listan
$where = ["NOT EXISTS (SELECT 1 FROM entrevistas ent WHERE ent.postulante_id = postulantes.id)"];
$params = [];

if ($busqueda !== '') {
    $where[] = "(nombre_completo LIKE ? OR dni LIKE ? OR telefono LIKE ? OR email LIKE ? OR localidad_residencia LIKE ? OR puesto_postula LIKE ?)";
    $like = '%' . $busqueda . '%';
    array_push($params, $like, $like, $like, $like, $like, $like);
}

$enumSiNo = [
    'experiencia_seguridad' => $experiencia,
    'curso_habilitante' => $curso,
    'credencial_vigente' => $credencial,
    'parte_track_seguridad' => $parteEmpresa,
    'monotributista' => $monotributista,
];

foreach ($enumSiNo as $campo => $valor) {
    if ($valor === 'si' || $valor === 'no') {
        $where[] = "{$campo} = ?";
        $params[] = $valor;
    }
}

$disponibles = ['Full Time', 'Turno Diurno', 'Turno Nocturno', 'Rotativos'];
if (in_array($disponibilidad, $disponibles, true)) {
    $where[] = "disponibilidad_horaria = ?";
    $params[] = $disponibilidad;
}

if ($puesto !== '') {
    $where[] = "puesto_postula LIKE ?";
    $params[] = '%' . $puesto . '%';
}

if ($desde) {
    $where[] = "DATE(fecha_registro) >= ?";
    $params[] = $desde;
}

if ($hasta) {
    $where[] = "DATE(fecha_registro) <= ?";
    $params[] = $hasta;
}

if ($edad_desde !== '') {
    $where[] = "TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) >= ?";
    $params[] = (int)$edad_desde;
}

if ($edad_hasta !== '') {
    $where[] = "TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) <= ?";
    $params[] = (int)$edad_hasta;
}

if ($genero !== '') {
    if ($genero === 'vacio') {
        $where[] = "(genero IS NULL OR genero NOT IN ('1', '2'))";
    } else {
        $where[] = "genero = ?";
        $params[] = $genero;
    }
}

if ($tieneBaja !== '') {
    if ($tieneBaja === 'si') {
        $where[] = "(COALESCE(NULLIF(baja_adjunta, ''), url_baja, '') != '')";
    } else if ($tieneBaja === 'no') {
        $where[] = "(COALESCE(NULLIF(baja_adjunta, ''), url_baja, '') = '')";
    }
}

if ($puntajeMin !== '' && (!ctype_digit($puntajeMin) || (int)$puntajeMin > 100)) {
    http_response_code(400);
    echo json_encode(['error' => 'El puntaje mínimo debe ser un número de 0 a 100']);
    exit;
}

if ($desde && $hasta && $desde > $hasta) {
    http_response_code(400);
    echo json_encode(['error' => 'La fecha desde no puede ser mayor que la fecha hasta']);
    exit;
}

try {
    $db = getDB();

    // Sin la migración aplicada el listado funciona igual, sin puntaje.
    $conIa = iaTablaExiste($db);
    $from = "FROM postulantes";
    $selectIa = "NULL AS ia_puntaje, NULL AS ia_estado, NULL AS ia_resumen, NULL AS ia_detalle, NULL AS ia_error, NULL AS ia_evaluado_en";
    if ($conIa) {
        $from .= " LEFT JOIN postulantes_evaluacion_ia ev ON ev.postulante_id = postulantes.id";
        $selectIa = "ev.puntaje AS ia_puntaje, ev.estado AS ia_estado, ev.resumen AS ia_resumen,
                     ev.detalle AS ia_detalle, ev.error AS ia_error,
                     DATE_FORMAT(ev.evaluado_en, '%d/%m/%Y %H:%i') AS ia_evaluado_en";
        if ($puntajeMin !== '') {
            $where[] = "ev.puntaje >= ?";
            $params[] = (int)$puntajeMin;
        }
        if ($filtroIa === 'pendiente') {
            $where[] = "ev.postulante_id IS NULL";
        } else if ($filtroIa === 'evaluado') {
            $where[] = "ev.puntaje IS NOT NULL";
        } else if ($filtroIa === 'sin_puntaje') {
            $where[] = "ev.postulante_id IS NOT NULL AND ev.puntaje IS NULL";
        }
    }
    $whereSql = $where ? " WHERE " . implode(" AND ", $where) : "";

    if ($soloIds) {
        $stmt = $db->prepare("SELECT postulantes.id $from $whereSql ORDER BY postulantes.fecha_registro DESC, postulantes.id DESC LIMIT 1000");
        $stmt->execute($params);
        echo json_encode(['ids' => array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))]);
        exit;
    }

    $sql = "SELECT postulantes.id, nombre_completo, dni, fecha_nacimiento, telefono, email,
                   localidad_residencia, experiencia_seguridad, curso_habilitante,
                   credencial_vigente, disponibilidad_horaria, puesto_postula,
                   parte_track_seguridad, archivo_adjunto,
                   monotributista, COALESCE(NULLIF(baja_adjunta, ''), NULLIF(url_baja, '')) AS baja_adjunta,
                   CASE 
                       WHEN genero = '1' THEN 'Masculino'
                       WHEN genero = '2' THEN 'Femenino'
                       ELSE 'No especificado'
                   END AS genero,
                   TIMESTAMPDIFF(YEAR, fecha_nacimiento, CURDATE()) AS edad,
                   DATE_FORMAT(fecha_registro, '%d/%m/%Y %H:%i') AS fecha_registro_fmt,
                   fecha_registro,
                   $selectIa
            $from $whereSql";

    if ($conIa && $orden === 'puntaje') {
        $sql .= " ORDER BY ev.puntaje IS NULL, ev.puntaje DESC, postulantes.fecha_registro DESC, postulantes.id DESC";
    } else {
        $sql .= " ORDER BY postulantes.fecha_registro DESC, postulantes.id DESC";
    }

    if ($page > 0) {
        $countSql = "SELECT COUNT(*) $from $whereSql";
        $stmt = $db->prepare($countSql);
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

    $stmt = $db->prepare($sql . " LIMIT 500");
    $stmt->execute($params);

    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando postulantes']);
}
