<?php
// Funciones compartidas por la recuperacion de contrasena.
// El token en claro solo viaja en el link del mail; en empleados.token se guarda su hash SHA-256,
// asi alguien que lea la base no puede usar los tokens vigentes.
// Las fechas se calculan en PHP (zona America/Argentina/Buenos_Aires, ver config/db.php)
// para no depender de la zona horaria del servidor MySQL.

require_once __DIR__ . '/../config/db.php';

const RESET_MINUTOS_VIGENCIA = 30;
const RESET_MINUTOS_REENVIO  = 2;   // no reenviar otro mail si se pidio hace menos de esto
const RESET_MIN_LARGO_CLAVE  = 6;   // igual que en api/registro.php

function resetHashToken(string $token): string {
    return hash('sha256', $token);
}

function resetTokenValidoFormato(string $token): bool {
    return (bool)preg_match('/^[a-f0-9]{64}$/', $token);
}

// Devuelve el empleado dueño del token si existe y no vencio; si no, null.
function resetBuscarEmpleadoPorToken(PDO $db, string $token): ?array {
    if (!resetTokenValidoFormato($token)) {
        return null;
    }
    $stmt = $db->prepare(
        "SELECT id_empleado, nombre, email
         FROM empleados
         WHERE token = ? AND token_vencimiento > ?
         LIMIT 1"
    );
    $stmt->execute([resetHashToken($token), date('Y-m-d H:i:s')]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// URL base del sistema para armar el link del mail.
// Si esta definida APP_URL (config/db.local.php) se usa esa; es lo recomendado en produccion,
// porque el encabezado Host lo manda el navegador y podria venir adulterado.
function resetUrlBase(): string {
    if (defined('APP_URL') && APP_URL) {
        return rtrim(APP_URL, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['SERVER_NAME'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $port = (int)($_SERVER['SERVER_PORT'] ?? 0);
    if ($port && !in_array($port, [80, 443], true) && empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $host .= ':' . $port;
    }
    // Este archivo vive en /api, la raiz del sistema es un nivel arriba.
    $dir = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/x.php'))), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function resetEnviarMail(string $email, string $nombre, string $link): bool {
    $nombreSeguro = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
    $linkSeguro   = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
    $minutos      = RESET_MINUTOS_VIGENCIA;

    $asunto = '=?UTF-8?B?' . base64_encode('TDV — Recuperar contraseña') . '?=';

    $cuerpo = <<<HTML
<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:0;background:#f4f6f8;font-family:Arial,Helvetica,sans-serif;color:#2c3e50;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f8;padding:24px 0;">
    <tr><td align="center">
      <table width="520" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:8px;padding:28px;">
        <tr><td>
          <h2 style="margin:0 0 16px;color:#1a2b3c;">TDV Seguridad</h2>
          <p>Hola {$nombreSeguro},</p>
          <p>Recibimos un pedido para cambiar la contraseña de tu cuenta en el Sistema de Asistencias.</p>
          <p style="text-align:center;margin:28px 0;">
            <a href="{$linkSeguro}" style="background:#2e86c1;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:bold;display:inline-block;">Cambiar mi contraseña</a>
          </p>
          <p>El enlace vence en <strong>{$minutos} minutos</strong> y se puede usar una sola vez.</p>
          <p style="font-size:13px;color:#7f8c8d;">Si el botón no funciona, copiá y pegá esta dirección en el navegador:<br>
            <span style="word-break:break-all;">{$linkSeguro}</span></p>
          <p style="font-size:13px;color:#7f8c8d;">Si no pediste este cambio, ignorá este mail: tu contraseña actual sigue funcionando.</p>
        </td></tr>
      </table>
      <p style="font-size:12px;color:#95a5a6;">Este es un mail automático, por favor no lo respondas.</p>
    </td></tr>
  </table>
</body>
</html>
HTML;

    // Mismos encabezados que admin/api/enviar_mail_destinatario.php
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: TDV SRL - TRACK SEGURIDAD <noresponder@tdvsrl.com>\r\n";
    $headers .= "Reply-To: noresponder@tdvsrl.com\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    return @mail($email, $asunto, $cuerpo, $headers);
}
