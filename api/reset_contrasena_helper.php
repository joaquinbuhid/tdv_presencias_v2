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
    $venceA       = date('d/m/Y H:i', time() + RESET_MINUTOS_VIGENCIA * 60);
    $anio         = date('Y');

    $asunto = '=?UTF-8?B?' . base64_encode('Recuperar contraseña - TDV SRL - TRACK SEGURIDAD') . '?=';

    // Mismo estilo que el mail de postulacion recibida (postulaciones.tdvsrl.com).
    // El boton lleva tambien estilos en linea porque algunos clientes de mail ignoran <style>.
    $cuerpo = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recuperar contraseña - TDV SRL - TRACK SEGURIDAD</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #0a0a0c;
            margin: 0;
            padding: 0;
            color: #ffffff;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #141417;
            border: 1px solid #2d2d34;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);
        }
        .header {
            background-color: #000000;
            padding: 30px 20px;
            text-align: center;
            border-bottom: 3px solid #f97316;
        }
        .header h1 {
            color: #f97316;
            margin: 0;
            font-size: 24px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .content {
            padding: 30px 20px;
            line-height: 1.6;
            color: #e4e4e7;
        }
        .content h2 {
            color: #ffffff;
            font-size: 20px;
            margin-top: 0;
        }
        .details-box {
            background-color: #1c1c21;
            border: 1px solid #2d2d34;
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .details-box p {
            margin: 8px 0;
            font-size: 15px;
            color: #e4e4e7;
        }
        .details-box strong {
            color: #f97316;
        }
        .btn-wrap {
            text-align: center;
            margin: 28px 0;
        }
        .btn {
            display: inline-block;
            background-color: #f97316;
            color: #000000 !important;
            text-decoration: none;
            font-weight: bold;
            padding: 14px 28px;
            border-radius: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .link-alt {
            font-size: 13px;
            color: #a1a1aa;
            word-break: break-all;
        }
        .link-alt a {
            color: #f97316;
        }
        .footer {
            background-color: #000000;
            padding: 20px;
            text-align: center;
            font-size: 12px;
            color: #71717a;
            border-top: 1px solid #2d2d34;
        }
        .footer a {
            color: #f97316;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TDV SRL - TRACK SEGURIDAD</h1>
        </div>
        <div class="content">
            <h2>¡Hola, {$nombreSeguro}!</h2>
            <p>Recibimos un pedido para cambiar la contraseña de tu cuenta en el Sistema de Asistencias.</p>

            <p>Para crear una contraseña nueva, presioná el siguiente botón:</p>

            <div class="btn-wrap">
                <a href="{$linkSeguro}" class="btn" target="_blank" style="display:inline-block;background-color:#f97316;color:#000000;text-decoration:none;font-weight:bold;padding:14px 28px;border-radius:8px;text-transform:uppercase;letter-spacing:1px;">Cambiar mi contraseña</a>
            </div>

            <div class="details-box">
                <p><strong>Válido por:</strong> {$minutos} minutos</p>
                <p><strong>Vence el:</strong> {$venceA} (Hora de Argentina)</p>
                <p><strong>Uso:</strong> el enlace se puede usar una sola vez</p>
            </div>

            <p class="link-alt">Si el botón no funciona, copiá y pegá esta dirección en el navegador:<br>
                <a href="{$linkSeguro}" target="_blank">{$linkSeguro}</a></p>

            <p>Si no pediste este cambio, ignorá este correo: tu contraseña actual sigue funcionando.</p>
        </div>
        <div class="footer">
            <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
            <p>© {$anio} <a href="http://tdvsrl.com" target="_blank">Track Seguridad S.R.L.</a>. Todos los derechos reservados.</p>
        </div>
    </div>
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
