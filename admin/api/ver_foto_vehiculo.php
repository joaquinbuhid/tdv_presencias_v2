<?php
// Sirve una foto de control de vehiculo solo a usuarios de backoffice.
// La carpeta vehiculos_fotos/ esta bloqueada al acceso directo por .htaccess.
require_once __DIR__ . '/../auth.php';
require_once '../../config/db.php';
require_once '../../api/vehiculos_helper.php';

if (empty($_SESSION['es_admin'])) {
    http_response_code(401);
    exit;
}
session_write_close();

$id = (int)($_GET['id'] ?? 0);
$stmt = getDB()->prepare("SELECT url FROM fotos_control_vehiculo WHERE id_foto = ?");
$stmt->execute([$id]);
$url = (string)$stmt->fetchColumn();

$base = realpath(vehiculosFotosBaseDir());
$ruta = $url !== '' ? realpath(dirname(vehiculosFotosBaseDir()) . '/' . $url) : false;
if (!$base || !$ruta || strpos($ruta, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($ruta)) {
    http_response_code(404);
    exit;
}

$tipos = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
          'webp' => 'image/webp', 'heic' => 'image/heic', 'heif' => 'image/heif'];
$ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));

header('Content-Type: ' . ($tipos[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($ruta));
header('Cache-Control: private, max-age=86400');
header('X-Content-Type-Options: nosniff');
if (isset($_GET['descargar'])) {
    header('Content-Disposition: attachment; filename="' . basename($ruta) . '"');
}
readfile($ruta);
