<?php
// Paso 2 de "¿Olvidaste tu contraseña?": vuelve a validar el token (que exista y no haya vencido),
// guarda la nueva contrasena y borra el token para que el link no se pueda reutilizar.
header('Content-Type: application/json');
require_once __DIR__ . '/reset_contrasena_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo no permitido']);
    exit;
}

$data       = json_decode(file_get_contents('php://input'), true);
$token      = (string)($data['token'] ?? '');
$contrasena = (string)($data['contrasena'] ?? '');
$confirmar  = (string)($data['confirmar'] ?? '');

if ($contrasena === '' || $confirmar === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Complete ambos campos']);
    exit;
}
if (strlen($contrasena) < RESET_MIN_LARGO_CLAVE) {
    http_response_code(400);
    echo json_encode(['error' => 'La contraseña debe tener al menos ' . RESET_MIN_LARGO_CLAVE . ' caracteres']);
    exit;
}
if ($contrasena !== $confirmar) {
    http_response_code(400);
    echo json_encode(['error' => 'Las contraseñas no coinciden']);
    exit;
}

try {
    $db  = getDB();
    $emp = resetBuscarEmpleadoPorToken($db, $token);

    if (!$emp) {
        http_response_code(400);
        echo json_encode(['error' => 'El enlace no es válido o ya venció. Pedí uno nuevo.', 'token_invalido' => true]);
        exit;
    }

    // La condicion sobre el token evita que dos envios simultaneos usen el mismo link.
    $upd = $db->prepare(
        "UPDATE empleados
         SET contrasena = ?, token = NULL, token_vencimiento = NULL
         WHERE id_empleado = ? AND token = ?"
    );
    $upd->execute([password_hash($contrasena, PASSWORD_DEFAULT), $emp['id_empleado'], resetHashToken($token)]);

    if ($upd->rowCount() !== 1) {
        http_response_code(400);
        echo json_encode(['error' => 'El enlace ya fue usado. Pedí uno nuevo.', 'token_invalido' => true]);
        exit;
    }

    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    error_log('[reset contrasena] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error del servidor. Intente nuevamente.']);
}
