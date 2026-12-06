<?php
// Configuración de la evaluación de CVs con IA (API de Anthropic / Claude).
// Igual que la base: definir en config/db.local.php o como variables de entorno.
//
//   define('ANTHROPIC_API_KEY', 'sk-ant-...');                 // obligatorio
//   define('IA_MODELO', 'claude-sonnet-5-5');                  // opcional
//   define('POSTULANTES_UPLOADS_DIR', '/home/usuario/postulaciones/uploads');  // opcional
//
// POSTULANTES_UPLOADS_DIR: si el formulario de postulación está en el mismo servidor,
// la ruta de su carpeta uploads/ para leer los CV del disco. Si no se define (o el archivo
// no está ahí), el CV se descarga de POSTULANTES_UPLOADS_URL.
require_once __DIR__ . '/db.php';

defined('ANTHROPIC_API_KEY') || define('ANTHROPIC_API_KEY', getenv('ANTHROPIC_API_KEY') ?: '');
defined('IA_MODELO') || define('IA_MODELO', getenv('IA_MODELO') ?: 'claude-sonnet-5-5');
defined('POSTULANTES_UPLOADS_DIR') || define('POSTULANTES_UPLOADS_DIR', getenv('POSTULANTES_UPLOADS_DIR') ?: '');
defined('IA_API_URL') || define('IA_API_URL', getenv('IA_API_URL') ?: 'https://api.anthropic.com/v1/messages');
defined('POSTULANTES_UPLOADS_URL') || define('POSTULANTES_UPLOADS_URL', getenv('POSTULANTES_UPLOADS_URL') ?: 'https://postulaciones.tdvsrl.com/uploads/');
