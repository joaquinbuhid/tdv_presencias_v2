<?php
// Funciones compartidas del modulo de vehiculos (entrega / recepcion).
// Lo usan tanto las APIs del vigilador (api/) como las del backoffice (admin/api/).

// Solo los vigiladores asignados a este objetivo pueden registrar entregas / recepciones.
// La comparacion la hace MySQL con utf8mb4_unicode_ci: no distingue mayusculas ni acentos.
const VEHICULOS_OBJETIVO_HABILITADO = 'El Tipal';

// Carpeta (relativa a la raiz del proyecto) donde se guardan las fotos de los controles.
const VEHICULOS_FOTOS_DIR = 'vehiculos_fotos';
const VEHICULOS_FOTO_MAX_BYTES = 10 * 1024 * 1024;
const VEHICULOS_MAX_FOTOS = 10;

// Valores posibles de cada item del checklist.
const CHECK_BIEN = 2;
const CHECK_REGULAR = 1;
const CHECK_MAL = 0;

/**
 * Items del checklist: columna de control_vehiculos => texto que se muestra.
 * El orden es el del formulario.
 */
function vehiculosChecklist(): array {
    return [
        'encendido'             => 'Encendido',
        'tablero'               => 'Tablero',
        'luz_stop_reversa'      => 'Luz de stop / reversa',
        'luces_alta_baja'       => 'Luces alta / baja',
        'frenos'                => 'Frenos',
        'manubrio'              => 'Manubrio / volante',
        'aceite_motor'          => 'Aceite de motor',
        'espejos'               => 'Espejos',
        'ruedas'                => 'Ruedas',
        'tanque_nafta'          => 'Tanque de nafta',
        'manija_embrague_freno' => 'Manija de embrague / freno',
        'chasis'                => 'Chasis en general',
        'transmision'           => 'Transmisión',
        'herramientas'          => 'Herramientas',
        'plasticos'             => 'Plásticos',
        'ploteo'                => 'Ploteo',
    ];
}

/**
 * Items que solo aplican a vehiculos con motor. En los vehiculos sin motor
 * (tipo_vehiculo.motorizado = 0, ej. bicicletas) se guardan como No aplica.
 */
function vehiculosItemsSoloMotor(): array {
    return ['encendido', 'tablero', 'aceite_motor', 'tanque_nafta'];
}

/**
 * Puntaje de 0 a 100: Bien = 1, Regular = 0.5, Mal = 0. Los "No aplica" (null) no cuentan.
 * Devuelve null si todos los items son "No aplica".
 */
function vehiculosCalcularPuntaje(array $valores): ?int {
    $suma = 0;
    $cant = 0;
    foreach ($valores as $v) {
        if ($v === null) continue;
        $suma += (int)$v;
        $cant++;
    }
    if ($cant === 0) return null;
    return (int)round($suma / ($cant * CHECK_BIEN) * 100);
}

/** Texto del estado general segun el puntaje. */
function vehiculosEstadoGeneral(?int $puntaje): string {
    if ($puntaje === null) return 'Sin datos';
    if ($puntaje >= 85) return 'Bueno';
    if ($puntaje >= 60) return 'Regular';
    return 'Malo';
}

/**
 * Indica si el empleado puede registrar entregas / recepciones:
 * vigilador (tipo 1) activo y asignado al objetivo habilitado.
 */
function vehiculosPuedeRegistrar(PDO $db, int $empleadoId): bool {
    $stmt = $db->prepare(
        "SELECT 1
         FROM empleados e
         JOIN objetivos o ON o.id_objetivo = e.objetivo_id
         WHERE e.id_empleado = ?
           AND e.activo = 1
           AND e.pendiente = 0
           AND COALESCE(e.tipo, 1) = 1
           AND TRIM(o.nombre) = ?"
    );
    $stmt->execute([$empleadoId, VEHICULOS_OBJETIVO_HABILITADO]);
    return (bool)$stmt->fetchColumn();
}

/** Formato del codigo: TDV-MOT-001, TDV-CAM-012, etc. */
function vehiculosFormatearCodigo(string $abreviatura, int $numero): string {
    return sprintf('TDV-%s-%03d', strtoupper($abreviatura), $numero);
}

/** Siguiente codigo libre para un tipo de vehiculo. */
function vehiculosSiguienteCodigo(PDO $db, string $abreviatura): string {
    $prefijo = 'TDV-' . strtoupper($abreviatura) . '-';
    $stmt = $db->prepare(
        "SELECT MAX(CAST(SUBSTRING(codigo_vehiculo, ?) AS UNSIGNED))
         FROM vehiculos
         WHERE codigo_vehiculo LIKE ?"
    );
    $stmt->execute([strlen($prefijo) + 1, $prefijo . '%']);
    $max = (int)$stmt->fetchColumn();
    return vehiculosFormatearCodigo($abreviatura, $max + 1);
}

/** Valida el formato de un codigo recibido (por QR o por parametro). */
function vehiculosCodigoValido(string $codigo): bool {
    return (bool)preg_match('/^TDV-[A-Z]{2,5}-\d{1,6}$/', $codigo);
}

/** Ruta absoluta en disco de la carpeta de fotos. */
function vehiculosFotosBaseDir(): string {
    return dirname(__DIR__) . '/' . VEHICULOS_FOTOS_DIR;
}
