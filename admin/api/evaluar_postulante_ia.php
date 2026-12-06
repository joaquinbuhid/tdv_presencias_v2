<?php
// POST {id}: lee el CV del postulante con IA, guarda el puntaje y lo devuelve.
// La pantalla evalúa varios llamando a este endpoint de a uno (evita timeouts de PHP).
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../auth.php';
requireBackofficeApi();
require_once __DIR__ . '/postulantes_ia_helper.php';

// La llamada a la IA tarda varios segundos: liberar la sesión para no trabar otras pestañas.
$autorSesion = ['empleado_id' => $_SESSION['empleado_id'] ?? null, 'nombre_completo' => $_SESSION['nombre_completo'] ?? null];
session_write_close();
$_SESSION = $autorSesion;
@set_time_limit(200);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo no permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? (int)$data['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Postulante invalido']);
    exit;
}

try {
    $db = getDB();
    if (!iaTablaExiste($db)) {
        http_response_code(500);
        echo json_encode(['error' => 'Falta aplicar la migración 2026-12-06_postulantes_evaluacion_ia.sql (Migraciones).']);
        exit;
    }

    $st = $db->prepare("SELECT id, puesto_postula, experiencia_seguridad, curso_habilitante, credencial_vigente,
                               disponibilidad_horaria, archivo_adjunto,
                               COALESCE(NULLIF(baja_adjunta, ''), NULLIF(url_baja, '')) AS baja_adjunta
                        FROM postulantes WHERE id = ?");
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) {
        http_response_code(404);
        echo json_encode(['error' => 'Postulante no encontrado']);
        exit;
    }

    try {
        $r = iaEvaluarPostulante($p);
        $estado = $r['puntaje'] === null ? 'revisar' : 'ok';
        iaGuardarEvaluacion($db, $id, $estado, $r['puntaje'], $r['resumen'], $r['detalle'], null);
        echo json_encode([
            'success' => true,
            'id' => $id,
            'estado' => $estado,
            'puntaje' => $r['puntaje'],
            'resumen' => $r['resumen'],
            'detalle' => $r['detalle'],
        ], JSON_UNESCAPED_UNICODE);
    } catch (IaEvaluacionException $e) {
        // Se guarda igual, así queda a la vista por qué no tiene puntaje. Un error pasajero
        // (IA caída, sin conexión) no pisa una evaluación anterior que salió bien.
        $previo = $db->prepare("SELECT estado FROM postulantes_evaluacion_ia WHERE postulante_id = ?");
        $previo->execute([$id]);
        $estadoPrevio = $previo->fetchColumn();
        if (!($e->estado === 'error' && in_array($estadoPrevio, ['ok', 'revisar'], true))) {
            iaGuardarEvaluacion($db, $id, $e->estado, null, null, null, $e->getMessage());
        }
        echo json_encode([
            'success' => false,
            'id' => $id,
            'estado' => $e->estado,
            'error' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error guardando la evaluación']);
}
