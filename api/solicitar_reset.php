<?php
// Paso 1 de "¿Olvidaste tu contraseña?": recibe el email y, si pertenece a un empleado,
// genera un token de 30 minutos, lo guarda (hasheado) en empleados y manda el link por mail.
// Siempre responde lo mismo exista o no el email, para no revelar que cuentas hay en el sistema.
header('Content-Type: application/json');
require_once __DIR__ . '/reset_contrasena_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Metodo no permitido']);
    exit;
}

$data  = json_decode(file_get_contents('php://input'), true);
$email = trim($data['email'] ?? '');

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Ingrese un email valido']);
    exit;
}

$respuestaGenerica = [
    'success' => true,
    'mensaje' => 'Si el email está registrado, en unos minutos vas a recibir un enlace para cambiar tu contraseña. Revisá también la carpeta de spam.',
];

try {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT id_empleado, nombre, email, token_vencimiento
         FROM empleados
         WHERE email = ?
         ORDER BY id_empleado
         LIMIT 1"
    );
    $stmt->execute([$email]);
    $emp = $stmt->fetch();

    if (!$emp) {
        echo json_encode($respuestaGenerica);
        exit;
    }

    // Evita mandar un mail tras otro si apretan el boton varias veces.
    if (!empty($emp['token_vencimiento'])) {
        $pedidoEn = strtotime($emp['token_vencimiento']) - RESET_MINUTOS_VIGENCIA * 60;
        if (time() - $pedidoEn < RESET_MINUTOS_REENVIO * 60) {
            echo json_encode($respuestaGenerica);
            exit;
        }
    }

    $token       = bin2hex(random_bytes(32)); // 64 caracteres hex
    $vencimiento = date('Y-m-d H:i:s', time() + RESET_MINUTOS_VIGENCIA * 60);

    $upd = $db->prepare(
        "UPDATE empleados SET token = ?, token_vencimiento = ? WHERE id_empleado = ?"
    );
    $upd->execute([resetHashToken($token), $vencimiento, $emp['id_empleado']]);

    $link = resetUrlBase() . '/restablecer_contrasena.php?token=' . $token;

    if (!resetEnviarMail($emp['email'], $emp['nombre'], $link)) {
        error_log('[reset contrasena] mail() fallo para empleado ' . $emp['id_empleado']);
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo enviar el mail. Intente nuevamente en unos minutos.']);
        exit;
    }

    echo json_encode($respuestaGenerica);
} catch (PDOException $e) {
    error_log('[reset contrasena] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error del servidor. Intente nuevamente.']);
}
