<?php
/**
 * Evaluación de CVs de postulantes con IA (API de Anthropic / Claude).
 *
 * La IA lee el CV y puntúa cada criterio de 0 a 10 con la evidencia que encontró.
 * El puntaje final (0-100) lo calcula PHP con los pesos de IA_CRITERIOS, así los pesos
 * se cambian acá sin tocar el prompt y el cálculo es siempre el mismo.
 */
require_once __DIR__ . '/../../config/ia.php';

/** clave => [nombre, peso (prioridad 1 a 5)] */
const IA_CRITERIOS = [
    'curso_habilitante' => ['Curso habilitante', 5],
    'estabilidad'       => ['Estabilidad laboral', 4],
    'estudios'          => ['Estudios y capacitación', 3],
    'licencia'          => ['Licencia de conducir', 3],
    'referencias'       => ['Referencias comprobables', 3],
    'experiencia'       => ['Experiencia en seguridad', 2],
    'credencial'        => ['Credencial vigente', 2],
];

/**
 * Puntos extra (no obligatorios): se suman al total sin bajar a quien no los tiene.
 * clave => [nombre, puntos máximos sobre 100]
 */
const IA_BONUS = [
    'militar' => ['Formación militar', 20],
];

const IA_MAX_BYTES_PDF    = 32 * 1024 * 1024; // límite de la API para PDF
const IA_MAX_BYTES_IMAGEN = 5 * 1024 * 1024;  // límite de la API por imagen

class IaEvaluacionException extends RuntimeException
{
    /** @var string estado que se guarda: sin_cv | no_soportado | error */
    public $estado;

    public function __construct(string $mensaje, string $estado = 'error')
    {
        parent::__construct($mensaje);
        $this->estado = $estado;
    }
}

/**
 * Puntaje final 0-100: promedio ponderado de los puntajes 0-10 de cada criterio.
 * Un criterio que falta cuenta como 0.
 */
function iaCalcularPuntaje(array $criterios): int
{
    $suma = 0;
    $pesoTotal = 0;
    foreach (IA_CRITERIOS as $clave => [, $peso]) {
        $p = isset($criterios[$clave]['puntaje']) ? (float)$criterios[$clave]['puntaje'] : 0;
        $p = max(0, min(10, $p));
        $suma += $p * $peso;
        $pesoTotal += $peso * 10;
    }
    $total = $suma / $pesoTotal * 100;
    foreach (IA_BONUS as $clave => [, $puntos]) {
        $p = isset($criterios[$clave]['puntaje']) ? (float)$criterios[$clave]['puntaje'] : 0;
        $total += max(0, min(10, $p)) / 10 * $puntos;
    }
    return (int)round(min(100, $total));
}

function iaPrompt(): string
{
    return <<<TXT
Sos asistente de Recursos Humanos de TDV SRL, empresa de seguridad privada de Argentina.
Vas a leer el CV de un postulante y
puntuar cada criterio de 0 a 10 según la guía. Usá solo lo que figura en los documentos y en
los datos del formulario: no inventes ni supongas. En "evidencia" explicá en una oración qué
encontraste (o que no figura).

NO tengas en cuenta, NO menciones y NO dejes que influyan en ningún puntaje: edad o fecha de
nacimiento, género, estado civil, hijos, nacionalidad u origen, religión, salud, aspecto físico
ni la foto.

GUÍA DE PUNTAJES

experiencia — Experiencia en seguridad privada / vigilancia. La empresa toma gente sin
experiencia: no tenerla no es negativo, solo no suma.
  0 sin experiencia · 3 menos de 1 año · 5 de 1 a 2 años · 8 de 3 a 5 años · 10 más de 5 años.
  Experiencia afín (policía, fuerzas armadas o de seguridad, control de acceso, portería,
  sereno) cuenta como la mitad del tiempo.

curso_habilitante — Curso habilitante de vigilador.
  10 figura en el CV o en los documentos · 6 el CV no lo menciona pero lo declaró en el
  formulario · 0 no figura en ningún lado.

credencial — Credencial de vigilador vigente. No es obligatoria (la empresa la tramita) y la
empresa la corrobora después, así que alcanza con que se mencione: no hace falta número,
fecha ni constancia.
  10 se menciona en el CV, en los documentos o la declaró en el formulario · 0 no figura.

estabilidad — Estabilidad laboral: solo cuánto duró en cada empleo. NO busques ni evalúes
cómo se fue de cada trabajo (renuncia, despido, etc.): eso la empresa lo controla con el
documento de baja que pide aparte.
  10 todos los empleos duraron 1 año o más
  8 hay más empleos de 1 año o más que empleos de meses
  5 sin historial laboral para evaluar, o tantos empleos largos como cortos
  2 la mayoría de los empleos duraron menos de 1 año
  Si las fechas están incompletas, estimá con lo que haya y aclaralo en la evidencia.

estudios — Estudios formales y capacitación (incluye estudios en curso).
  0 no figura · 3 secundario incompleto · 6 secundario completo · 8 secundario completo y
  además cursos, capacitaciones o estudios terciarios/universitarios en curso · 10 terciario o
  universitario completo, o varias capacitaciones útiles (primeros auxilios, RCP, matafuegos,
  CCTV, etc.).

licencia — Licencia de conducir. Casi nunca se pone en el CV: si trabajó de chofer,
conductor, remisero, repartidor en vehículo, camionero o en otro puesto que exige manejar,
se da por hecho que tiene licencia aunque no la mencione.
  10 licencia profesional, o trabajó de chofer/conductor · 8 licencia particular o sin
  especificar la categoría · 0 no figura ni hay trabajos de manejo.

referencias — Referencias laborales comprobables.
  10 dos o más con nombre y teléfono o email · 6 una con datos de contacto · 3 "a pedido" o
  sin datos de contacto · 0 no figuran.

militar — PUNTOS EXTRA, no es requisito: no tenerlo no resta. Formación o carrera militar.
  10 militar en actividad o retirado de las Fuerzas Armadas (Ejército, Armada, Fuerza
  Aérea), o egresado de un liceo militar, naval o aeronáutico
  8 hizo el servicio militar, cursó parte de un liceo militar o una escuela de suboficiales
  u oficiales, o es o fue de Gendarmería o Prefectura
  0 no figura. (La policía y otras fuerzas ya cuentan en "experiencia".)

OTROS CAMPOS
resumen: 2 oraciones con lo más relevante del perfil para el puesto.
alertas: inconsistencias (el CV contradice al formulario, fechas que no cierran), partes
ilegibles o documentos que no son un CV. Lista vacía si no hay.
Si el archivo no es un CV o no se puede leer, marcalo en es_un_cv / cv_legible y poné 0 en
todos los criterios.

RESPUESTA: respondé SIEMPRE llamando a la herramienta registrar_evaluacion, una sola vez, sin
texto aparte.
TXT;
}

function iaHerramienta(): array
{
    $criterio = [
        'type' => 'object',
        'properties' => [
            'puntaje'   => ['type' => 'integer', 'minimum' => 0, 'maximum' => 10],
            'evidencia' => ['type' => 'string'],
        ],
        'required' => ['puntaje', 'evidencia'],
    ];
    $props = [];
    foreach (array_keys(IA_CRITERIOS + IA_BONUS) as $clave) {
        $props[$clave] = $criterio;
    }
    return [
        'name' => 'registrar_evaluacion',
        'description' => 'Registra la evaluación del CV del postulante.',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'es_un_cv'   => ['type' => 'boolean'],
                'cv_legible' => ['type' => 'boolean'],
                'anios_experiencia_seguridad' => ['type' => ['number', 'null']],
                'criterios'  => [
                    'type' => 'object',
                    'properties' => $props,
                    'required' => array_keys(IA_CRITERIOS + IA_BONUS),
                ],
                'resumen' => ['type' => 'string'],
                'alertas' => ['type' => 'array', 'items' => ['type' => 'string']],
            ],
            'required' => ['es_un_cv', 'cv_legible', 'criterios', 'resumen', 'alertas'],
        ],
    ];
}

function iaNombreArchivo(string $ruta): string
{
    return basename(str_replace('\\', '/', $ruta));
}

/** Lee un adjunto del formulario: del disco si POSTULANTES_UPLOADS_DIR está definido, si no por HTTPS. */
function iaLeerAdjunto(string $ruta): string
{
    $nombre = iaNombreArchivo($ruta);
    if ($nombre === '' || $nombre === '.' || $nombre === '..') {
        throw new IaEvaluacionException('Nombre de archivo inválido.', 'sin_cv');
    }

    if (POSTULANTES_UPLOADS_DIR !== '') {
        $local = rtrim(POSTULANTES_UPLOADS_DIR, '/\\') . DIRECTORY_SEPARATOR . $nombre;
        if (is_file($local)) {
            $bytes = file_get_contents($local);
            if ($bytes !== false) return $bytes;
        }
    }

    // Solo se descarga del sitio de postulaciones (aunque la ruta guardada sea una URL completa).
    if (preg_match('#^https?://#i', $ruta)) {
        $hostRuta = parse_url($ruta, PHP_URL_HOST);
        $hostBase = parse_url(POSTULANTES_UPLOADS_URL, PHP_URL_HOST);
        if (!$hostRuta || strcasecmp($hostRuta, (string)$hostBase) !== 0) {
            throw new IaEvaluacionException('El archivo no está en el sitio de postulaciones.', 'sin_cv');
        }
    }
    $url = rtrim(POSTULANTES_UPLOADS_URL, '/') . '/' . rawurlencode($nombre);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $bytes = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($bytes === false) {
        throw new IaEvaluacionException('No se pudo descargar el CV: ' . $err);
    }
    if ($status === 404) {
        throw new IaEvaluacionException('El archivo del CV no existe en el servidor.', 'sin_cv');
    }
    if ($status !== 200) {
        throw new IaEvaluacionException("No se pudo descargar el CV (HTTP {$status}).");
    }
    return $bytes;
}

/** Texto de un .docx (sin formato). */
function iaDocxATexto(string $bytes): string
{
    if (!class_exists('ZipArchive')) {
        throw new IaEvaluacionException('El servidor no tiene ZipArchive para leer archivos .docx.', 'no_soportado');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'cv');
    file_put_contents($tmp, $bytes);
    $zip = new ZipArchive();
    $xml = false;
    if ($zip->open($tmp) === true) {
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
    }
    @unlink($tmp);
    if ($xml === false) {
        throw new IaEvaluacionException('No se pudo leer el archivo .docx.', 'no_soportado');
    }
    $xml = preg_replace('#</w:p>#', "\n", $xml);
    $xml = preg_replace('#<w:tab/>#', "\t", $xml);
    $xml = preg_replace('#<w:br[^>]*/>#', "\n", $xml);
    $texto = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
    return trim(preg_replace("/\n{3,}/", "\n\n", $texto));
}

/**
 * Tipo real del archivo según sus primeros bytes. La extensión no alcanza: el formulario
 * acepta, por ejemplo, un PNG con nombre .jpg, y la API rechaza la imagen si el tipo no coincide.
 */
function iaTipoReal(string $bytes, string $ext): string
{
    $ini = substr($bytes, 0, 16);
    if (strncmp($ini, '%PDF', 4) === 0) return 'pdf';
    if (strncmp($ini, "\x89PNG", 4) === 0) return 'image/png';
    if (strncmp($ini, "\xFF\xD8\xFF", 3) === 0) return 'image/jpeg';
    if (strncmp($ini, 'GIF8', 4) === 0) return 'image/gif';
    if (strncmp($ini, 'RIFF', 4) === 0 && substr($ini, 8, 4) === 'WEBP') return 'image/webp';
    if (strncmp($ini, "PK\x03\x04", 4) === 0) return 'docx';
    if (strncmp($ini, "\xD0\xCF\x11\xE0", 4) === 0) return 'doc';
    if (preg_match('/^\s*<(!doctype|html|\?xml|head|body)/i', $ini)) return 'html';
    // Sin firma conocida: se confía en la extensión.
    $porExt = ['pdf' => 'pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'docx' => 'docx', 'doc' => 'doc'];
    return $porExt[$ext] ?? $ext;
}

/**
 * Deja la imagen lista para la API: si pesa más de 5 MB o es muy grande (fotos de celular),
 * la achica a 2000 px del lado mayor como JPEG. Devuelve [bytes, media_type].
 */
function iaPrepararImagen(string $bytes, string $mime): array
{
    $info = @getimagesizefromstring($bytes);
    $lado = $info ? max($info[0], $info[1]) : 0;
    if (strlen($bytes) <= IA_MAX_BYTES_IMAGEN && $lado > 0 && $lado <= 2500) {
        return [$bytes, $mime];
    }
    if (!function_exists('imagecreatefromstring')) {
        if (strlen($bytes) > IA_MAX_BYTES_IMAGEN) {
            throw new IaEvaluacionException('La imagen supera los 5 MB y el servidor no tiene GD para achicarla.', 'no_soportado');
        }
        return [$bytes, $mime];
    }
    $img = @imagecreatefromstring($bytes);
    if (!$img) {
        throw new IaEvaluacionException('No se pudo abrir la imagen del CV.', 'no_soportado');
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $escala = min(1, 2000 / max($w, $h));
    $nw = max(1, (int)round($w * $escala));
    $nh = max(1, (int)round($h * $escala));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // fondo blanco para PNG transparentes
    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    ob_start();
    imagejpeg($dst, null, 85);
    $out = ob_get_clean();
    imagedestroy($img);
    imagedestroy($dst);
    if (strlen($out) > IA_MAX_BYTES_IMAGEN) {
        throw new IaEvaluacionException('La imagen sigue superando los 5 MB después de achicarla.', 'no_soportado');
    }
    return [$out, 'image/jpeg'];
}

/** Bloques de contenido para la API a partir de un archivo. */
function iaBloquesArchivo(string $ruta, string $bytes, string $titulo): array
{
    $ext = strtolower(pathinfo(iaNombreArchivo($ruta), PATHINFO_EXTENSION));
    $tipo = iaTipoReal($bytes, $ext);
    $intro = ['type' => 'text', 'text' => $titulo . ':'];

    if ($tipo === 'pdf') {
        if (strlen($bytes) > IA_MAX_BYTES_PDF) {
            throw new IaEvaluacionException('El PDF supera los 32 MB.', 'no_soportado');
        }
        return [$intro, [
            'type' => 'document',
            'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode($bytes)],
        ]];
    }
    if (strncmp($tipo, 'image/', 6) === 0) {
        [$bytes, $mime] = iaPrepararImagen($bytes, $tipo);
        return [$intro, [
            'type' => 'image',
            'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => base64_encode($bytes)],
        ]];
    }
    if ($tipo === 'docx') {
        $texto = iaDocxATexto($bytes);
        if (mb_strlen($texto) < 30) {
            throw new IaEvaluacionException('El .docx no tiene texto legible.', 'no_soportado');
        }
        return [$intro, ['type' => 'text', 'text' => mb_substr($texto, 0, 60000)]];
    }
    if ($tipo === 'html' || in_array($ext, ['htm', 'html'], true)) {
        throw new IaEvaluacionException('El archivo no es un CV (el servidor devolvió una página web).');
    }
    throw new IaEvaluacionException(
        $tipo === 'doc'
            ? 'Formato .doc (Word viejo) no soportado: convertirlo a PDF o .docx.'
            : "Formato .{$ext} no soportado.",
        'no_soportado'
    );
}

function iaLlamarApi(array $contenido): array
{
    if (ANTHROPIC_API_KEY === '') {
        throw new IaEvaluacionException('Falta configurar ANTHROPIC_API_KEY en el servidor.');
    }
    $herramienta = iaHerramienta();
    $body = [
        'model' => IA_MODELO,
        'max_tokens' => 2000,
        'system' => iaPrompt(),
        'tools' => [$herramienta],
        // Algunos modelos no aceptan forzar la herramienta (tool_choice "tool"/"any"):
        // se deja en "auto" y el prompt pide usarla. Si contesta en texto, se lee el JSON.
        'tool_choice' => ['type' => 'auto'],
        'messages' => [['role' => 'user', 'content' => $contenido]],
    ];

    $ch = curl_init(IA_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 150,
        CURLOPT_HTTPHEADER     => [
            'content-type: application/json',
            'x-api-key: ' . ANTHROPIC_API_KEY,
            'anthropic-version: 2023-06-01',
        ],
        CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        throw new IaEvaluacionException('No se pudo conectar con la IA: ' . $err);
    }
    $data = json_decode($resp, true);
    if ($status !== 200) {
        $msg = $data['error']['message'] ?? ('HTTP ' . $status);
        throw new IaEvaluacionException('La IA respondió con error: ' . $msg);
    }
    $texto = '';
    foreach ($data['content'] ?? [] as $bloque) {
        if (($bloque['type'] ?? '') === 'tool_use' && ($bloque['name'] ?? '') === $herramienta['name']) {
            return $bloque['input'];
        }
        if (($bloque['type'] ?? '') === 'text') {
            $texto .= $bloque['text'] ?? '';
        }
    }
    // Respaldo: si contestó con el JSON en texto en vez de usar la herramienta.
    $ini = strpos($texto, '{');
    $fin = strrpos($texto, '}');
    if ($ini !== false && $fin > $ini) {
        $json = json_decode(substr($texto, $ini, $fin - $ini + 1), true);
        if (is_array($json) && isset($json['criterios'])) {
            return $json;
        }
    }
    throw new IaEvaluacionException('La IA no devolvió la evaluación.');
}

/**
 * Evalúa un postulante (fila de `postulantes`). Devuelve
 * ['puntaje' => int|null, 'resumen' => string, 'detalle' => array].
 */
function iaEvaluarPostulante(array $p): array
{
    $cv = trim((string)($p['archivo_adjunto'] ?? ''));
    if ($cv === '') {
        throw new IaEvaluacionException('El postulante no adjuntó CV.', 'sin_cv');
    }

    // Datos del formulario: solo los que hacen al puesto (sin nombre, DNI, edad ni género).
    $formulario = "Datos que el postulante declaró en el formulario:\n"
        . '- Puesto al que se postula: ' . ($p['puesto_postula'] ?? '') . "\n"
        . '- Experiencia en seguridad: ' . ($p['experiencia_seguridad'] ?? '') . "\n"
        . '- Curso habilitante: ' . ($p['curso_habilitante'] ?? '') . "\n"
        . '- Credencial vigente: ' . ($p['credencial_vigente'] ?? '') . "\n"
        . '- Disponibilidad horaria: ' . ($p['disponibilidad_horaria'] ?? '');

    $contenido = [['type' => 'text', 'text' => $formulario]];
    $contenido = array_merge($contenido, iaBloquesArchivo($cv, iaLeerAdjunto($cv), 'CV del postulante'));

    // El documento de baja no se manda a la IA: solo importa si lo adjuntó (ver abajo).
    $tieneBaja = trim((string)($p['baja_adjunta'] ?? '')) !== '';

    $res = iaLlamarApi($contenido);

    $criterios = [];
    foreach (IA_CRITERIOS as $clave => [$nombre, $peso]) {
        $c = $res['criterios'][$clave] ?? [];
        $criterios[$clave] = [
            'nombre'    => $nombre,
            'peso'      => $peso,
            'puntaje'   => max(0, min(10, (int)($c['puntaje'] ?? 0))),
            'evidencia' => (string)($c['evidencia'] ?? ''),
        ];
    }
    foreach (IA_BONUS as $clave => [$nombre, $puntos]) {
        $c = $res['criterios'][$clave] ?? [];
        $criterios[$clave] = [
            'nombre'    => $nombre,
            'peso'      => 0,
            'extra'     => $puntos,
            'puntaje'   => max(0, min(10, (int)($c['puntaje'] ?? 0))),
            'evidencia' => (string)($c['evidencia'] ?? ''),
        ];
    }
    // Estabilidad: sin documento de baja adjunto se resta 1 punto (10 -> 9, 8 -> 7).
    if (!$tieneBaja && $criterios['estabilidad']['puntaje'] >= 8) {
        $criterios['estabilidad']['puntaje'] -= 1;
        $criterios['estabilidad']['evidencia'] = rtrim($criterios['estabilidad']['evidencia'])
            . ' No adjuntó documento de baja (-1).';
    }
    $legible = !empty($res['es_un_cv']) && !empty($res['cv_legible']);
    $alertas = array_values(array_filter(array_map('strval', (array)($res['alertas'] ?? []))));
    if (!$legible) {
        array_unshift($alertas, 'El archivo no parece un CV o no se pudo leer: revisarlo a mano.');
    }

    return [
        'puntaje' => $legible ? iaCalcularPuntaje($criterios) : null,
        'resumen' => (string)($res['resumen'] ?? ''),
        'detalle' => [
            'criterios' => $criterios,
            'anios_experiencia_seguridad' => $res['anios_experiencia_seguridad'] ?? null,
            'alertas' => $alertas,
            'legible' => $legible,
        ],
    ];
}

/** Guarda (o reemplaza) la evaluación de un postulante. */
function iaGuardarEvaluacion(PDO $db, int $id, string $estado, ?int $puntaje, ?string $resumen, ?array $detalle, ?string $error): void
{
    $autorId = isset($_SESSION['empleado_id']) ? ((int)$_SESSION['empleado_id'] ?: null) : null;
    $autor = $_SESSION['nombre_completo'] ?? null;
    $st = $db->prepare("REPLACE INTO postulantes_evaluacion_ia
        (postulante_id, estado, puntaje, resumen, detalle, error, modelo, evaluado_por_id, evaluado_por, evaluado_en)
        VALUES (?,?,?,?,?,?,?,?,?,?)");
    $st->execute([
        $id, $estado, $puntaje, $resumen,
        $detalle === null ? null : json_encode($detalle, JSON_UNESCAPED_UNICODE),
        $error === null ? null : mb_substr($error, 0, 500),
        IA_MODELO, $autorId, $autor, date('Y-m-d H:i:s'),
    ]);
}

function iaTablaExiste(PDO $db): bool
{
    static $existe = null;
    if ($existe === null) {
        $st = $db->query("SELECT COUNT(*) FROM information_schema.tables
                          WHERE table_schema = DATABASE() AND table_name = 'postulantes_evaluacion_ia'");
        $existe = (int)$st->fetchColumn() > 0;
    }
    return $existe;
}
