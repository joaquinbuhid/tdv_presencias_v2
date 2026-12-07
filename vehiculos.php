<?php
// Entrega / recepcion de vehiculos (vigiladores del objetivo habilitado).
// El QR de cada vehiculo apunta a esta pagina con ?v=CODIGO (ej: vehiculos.php?v=TDV-MOT-001).
session_start();
require_once 'config/db.php';
require_once 'api/vehiculos_helper.php';

$codigoQR = strtoupper(trim((string)($_GET['v'] ?? '')));
if ($codigoQR !== '' && !vehiculosCodigoValido($codigoQR)) {
    $codigoQR = '';
}

if (!isset($_SESSION['empleado_id'])) {
    $next = 'vehiculos.php' . ($codigoQR !== '' ? '?v=' . $codigoQR : '');
    header('Location: index.php?next=' . urlencode($next));
    exit;
}
if (!empty($_SESSION['es_admin'])) {
    header('Location: admin/vehiculos.php');
    exit;
}

$db = getDB();
$empleadoId = (int)$_SESSION['empleado_id'];
$nombre = $_SESSION['nombre_completo'] ?? '';
$puede = vehiculosPuedeRegistrar($db, $empleadoId);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>TDV — Vehículos</title>
    <link rel="stylesheet" href="css/style.css?v=2">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <style>
        .back-link { display:inline-block;margin-bottom:1rem;color:var(--text-muted);text-decoration:none;font-size:.95rem; }
        .row-vehiculo { display:flex;gap:.6rem;align-items:stretch; }
        .row-vehiculo select { flex:1; }
        .btn-qr {
            flex:0 0 auto;width:auto;padding:0 1rem;font-size:1rem;
            background:#fff;border:2px solid var(--primary);color:var(--primary);
        }
        .veh-info {
            background:var(--bg);border-radius:10px;padding:.8rem 1rem;font-size:.95rem;
            line-height:1.5;margin-top:-.6rem;margin-bottom:1.4rem;display:none;
        }
        .veh-info.show { display:block; }
        .veh-info .muted { color:var(--text-muted);font-size:.88rem; }

        .tipo-toggle { display:grid;grid-template-columns:1fr 1fr;gap:.6rem; }
        .tipo-toggle button {
            padding:1rem;border:2px solid var(--border);border-radius:10px;background:#fff;
            font-size:1.05rem;font-weight:700;cursor:pointer;color:var(--text);
        }
        .tipo-toggle button.sel { border-color:var(--primary);background:var(--primary);color:#fff; }

        .check-item { padding:.75rem 0;border-bottom:1px solid var(--bg); }
        .check-item:last-child { border-bottom:none; }
        .check-item .lbl { font-weight:600;margin-bottom:.45rem;font-size:1rem; }
        .check-item.falta .lbl { color:var(--danger); }
        .seg { display:grid;grid-template-columns:repeat(4,1fr);gap:.35rem; }
        .seg button {
            padding:.6rem .2rem;border:2px solid var(--border);border-radius:8px;background:#fff;
            font-size:.88rem;font-weight:600;cursor:pointer;color:var(--text-muted);
        }
        .seg button.sel[data-v="2"]  { background:#eafaf1;border-color:var(--success);color:#1e8449; }
        .seg button.sel[data-v="1"]  { background:#fef9e7;border-color:var(--warning);color:#9a7d0a; }
        .seg button.sel[data-v="0"]  { background:#fdecea;border-color:var(--danger);color:#c0392b; }
        .seg button.sel[data-v="na"] { background:#f0f2f5;border-color:#95a5a6;color:var(--text); }
        .check-actions { display:flex;justify-content:flex-end;margin-bottom:.4rem; }
        .link-btn { background:none;border:none;color:var(--text-muted);text-decoration:underline;cursor:pointer;font-size:.88rem; }

        .puntaje-box {
            display:flex;justify-content:space-between;align-items:center;
            background:var(--bg);border-radius:10px;padding:.8rem 1rem;margin-top:1rem;font-weight:600;
        }
        .pill { border-radius:20px;padding:.2rem .8rem;font-size:.9rem;font-weight:700; }
        .pill-bueno   { background:#eafaf1;color:#1e8449; }
        .pill-regular { background:#fef9e7;color:#9a7d0a; }
        .pill-malo    { background:#fdecea;color:#c0392b; }
        .pill-nd      { background:#f0f2f5;color:var(--text-muted); }

        .fotos-grid { display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-top:.7rem; }
        .foto-thumb { position:relative;aspect-ratio:1;border-radius:8px;overflow:hidden;background:var(--bg); }
        .foto-thumb img { width:100%;height:100%;object-fit:cover;display:block; }
        .foto-thumb .sin-preview { display:flex;align-items:center;justify-content:center;height:100%;font-size:.75rem;color:var(--text-muted);text-align:center;padding:.3rem; }
        .foto-thumb button {
            position:absolute;top:4px;right:4px;width:26px;height:26px;border-radius:50%;
            border:none;background:rgba(0,0,0,.65);color:#fff;font-size:.9rem;cursor:pointer;line-height:1;
        }
        .btn-fotos {
            background:#fff;border:2px dashed var(--border);color:var(--text);font-weight:600;
        }

        .qr-modal {
            display:none;position:fixed;inset:0;background:rgba(0,0,0,.85);z-index:1000;
            flex-direction:column;align-items:center;justify-content:center;padding:1rem;gap:1rem;
        }
        .qr-modal.open { display:flex; }
        .qr-modal video { width:100%;max-width:420px;border-radius:12px;background:#000; }
        .qr-modal p { color:#fff;text-align:center; }
        .qr-modal .btn { max-width:420px; }

        .sin-acceso { text-align:center;padding:2rem 1rem; }
        .sin-acceso .ico { font-size:2.5rem;margin-bottom:.8rem; }
    </style>
</head>
<body>

<header class="app-header">
    <div class="brand"><span>&#x1F6E1;</span> TDV Seguridad</div>
    <div class="header-user">
        <strong><?= htmlspecialchars($nombre) ?></strong>
        <a href="api/logout.php" style="color:rgba(255,255,255,.75);font-size:.95rem;text-decoration:none;">Cerrar sesión</a>
    </div>
</header>

<main class="app-content">
    <a href="dashboard.php" class="back-link">&larr; Volver al panel</a>

<?php if (!$puede): ?>
    <div class="card sin-acceso">
        <div class="ico">&#x1F6AB;</div>
        <p><strong>No tiene acceso a este módulo.</strong></p>
        <p style="color:var(--text-muted);margin-top:.5rem;">
            Solo los vigiladores del objetivo <?= htmlspecialchars(VEHICULOS_OBJETIVO_HABILITADO) ?>
            pueden registrar entregas y recepciones de vehículos.
        </p>
    </div>
<?php else: ?>
    <div class="alert alert-success" id="okMsg" role="alert"><span>&#9989;</span><span id="okText"></span></div>

    <div class="card">
        <div class="card-title">&#x1F697; Entrega / recepción de vehículo</div>

        <div class="alert alert-danger" id="errMsg" role="alert"><span>&#9888;</span><span id="errText"></span></div>

        <form id="formControl" novalidate>
            <div class="form-group">
                <label for="selVehiculo">Vehículo</label>
                <div class="row-vehiculo">
                    <select id="selVehiculo" required>
                        <option value="">— Cargando... —</option>
                    </select>
                    <button type="button" class="btn btn-qr" id="btnQR" title="Escanear QR">&#x1F4F7; QR</button>
                </div>
            </div>
            <div class="veh-info" id="vehInfo"></div>

            <div class="form-group">
                <label>Tipo de novedad</label>
                <div class="tipo-toggle" id="tipoToggle"></div>
            </div>

            <div class="form-group">
                <label>Checklist del vehículo</label>
                <div class="check-actions">
                    <button type="button" class="link-btn" id="btnTodoBien">Marcar todo en "Bien"</button>
                </div>
                <div id="checklist"></div>
                <div class="puntaje-box">
                    <span>Estado general</span>
                    <span id="puntajeTxt" class="pill pill-nd">—</span>
                </div>
            </div>

            <div class="form-group">
                <label for="desperfectos">Desperfectos <span style="font-weight:400;color:var(--text-muted)">(si hay)</span></label>
                <textarea id="desperfectos" placeholder="Ej: espejo izquierdo roto, rayón en el tanque..."></textarea>
            </div>

            <div class="form-group">
                <label for="observaciones">Observaciones <span style="font-weight:400;color:var(--text-muted)">(opcional)</span></label>
                <textarea id="observaciones" placeholder="Ej: tanque por la mitad, entrega sin casco..."></textarea>
            </div>

            <div class="form-group">
                <label>Fotos del vehículo <span style="font-weight:400;color:var(--text-muted)">(al menos 1)</span></label>
                <input type="file" id="inputFotos" accept="image/*" multiple style="display:none;">
                <button type="button" class="btn btn-fotos" id="btnFotos">&#x1F4F8; Agregar fotos</button>
                <div class="fotos-grid" id="fotosGrid"></div>
            </div>

            <button type="submit" class="btn btn-success" id="btnEnviar">
                <span id="btnEnviarTxt">Registrar</span>
            </button>
        </form>
    </div>
<?php endif; ?>
</main>

<?php if ($puede): ?>
<div class="qr-modal" id="qrModal">
    <p>Apunte la cámara al código QR del vehículo</p>
    <video id="qrVideo" playsinline muted></video>
    <p id="qrEstado" style="font-size:.9rem;opacity:.8;"></p>
    <button type="button" class="btn btn-outline" style="background:#fff;" id="btnCerrarQR">Cancelar</button>
</div>

<script>
const CODIGO_QR = <?= json_encode($codigoQR) ?>;
const ETIQUETAS = [
    { v: '2',  t: 'Bien' },
    { v: '1',  t: 'Regular' },
    { v: '0',  t: 'Mal' },
    { v: 'na', t: 'No aplica' },
];

let vehiculos = [];
let checklist = [];
let respuestas = {};
let tipoSel = null;
let fotos = [];          // [{ file, url }]
let maxFotos = 10;
let soloMotor = [];      // items que no aplican a vehiculos sin motor (bicicletas)
let sinMotor = false;    // el vehiculo elegido es una bicicleta

document.addEventListener('DOMContentLoaded', init);

async function init() {
    try {
        const res = await fetch('api/get_vehiculos_form.php');
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Error del servidor');
        vehiculos = data.vehiculos;
        checklist = data.checklist;
        maxFotos  = data.max_fotos;
        soloMotor = data.solo_motor || [];
        renderVehiculos();
        renderTipos(data.tipos);
        renderChecklist();
    } catch (e) {
        mostrarError(e.message || 'No se pudieron cargar los datos.');
        return;
    }

    if (CODIGO_QR) {
        if (!seleccionarPorCodigo(CODIGO_QR)) {
            mostrarError(`El vehículo ${CODIGO_QR} no existe o está dado de baja.`);
        }
    }

    document.getElementById('selVehiculo').addEventListener('change', mostrarInfoVehiculo);
    document.getElementById('btnTodoBien').addEventListener('click', () => {
        checklistVisible().forEach(c => { if (respuestas[c.campo] === undefined) respuestas[c.campo] = '2'; });
        renderChecklist();
    });
    document.getElementById('btnFotos').addEventListener('click', () => document.getElementById('inputFotos').click());
    document.getElementById('inputFotos').addEventListener('change', onFotos);
    document.getElementById('formControl').addEventListener('submit', onSubmit);
    document.getElementById('btnQR').addEventListener('click', abrirQR);
    document.getElementById('btnCerrarQR').addEventListener('click', cerrarQR);
}

// ---- Vehiculos --------------------------------------------
function renderVehiculos() {
    const sel = document.getElementById('selVehiculo');
    sel.innerHTML = '<option value="">— Seleccione —</option>';
    vehiculos.forEach(v => {
        const o = document.createElement('option');
        o.value = v.id_vehiculo;
        o.textContent = `${v.codigo_vehiculo} · ${[v.marca, v.modelo].filter(Boolean).join(' ')}${textoPatente(v) ? ' · ' + textoPatente(v) : ''}`;
        sel.appendChild(o);
    });
}

function seleccionarPorCodigo(codigo) {
    const v = vehiculos.find(x => x.codigo_vehiculo.toUpperCase() === codigo.toUpperCase());
    if (!v) return false;
    document.getElementById('selVehiculo').value = v.id_vehiculo;
    mostrarInfoVehiculo();
    return true;
}

function mostrarInfoVehiculo() {
    const id = document.getElementById('selVehiculo').value;
    const box = document.getElementById('vehInfo');
    const v = vehiculos.find(x => String(x.id_vehiculo) === id);
    aplicarTipoChecklist(v ? Number(v.motorizado) === 0 : false);
    if (!v) { box.classList.remove('show'); return; }
    const ult = v.ult_tipo
        ? `Último movimiento: <strong>${esc(v.ult_tipo)}</strong> el ${fechaCorta(v.ult_fecha)} a las ${esc(v.ult_hora.substr(0,5))} (${esc(v.ult_vigilador || '')})`
        : 'Sin movimientos registrados.';
    box.innerHTML = `
        <strong>${esc(v.codigo_vehiculo)}</strong> — ${esc(v.tipo_nombre)}
        ${[v.marca, v.modelo].filter(Boolean).length ? ' · ' + esc([v.marca, v.modelo].filter(Boolean).join(' ')) : ''}
        ${textoPatente(v) ? ' · ' + esc(Number(v.patente_en_tramite) ? textoPatente(v) : 'Patente ' + textoPatente(v)) : ''}
        ${v.color ? ' · ' + esc(v.color) : ''}
        <div class="muted">${ult}</div>`;
    box.classList.add('show');
}

function textoPatente(v) {
    if (Number(v.motorizado) === 0) return '';
    if (Number(v.patente_en_tramite)) return 'Patente en trámite';
    return v.patente || '';
}

// Bicicletas: los items de motor se ocultan y se envian como "No aplica".
function aplicarTipoChecklist(esSinMotor) {
    if (esSinMotor === sinMotor) return;
    sinMotor = esSinMotor;
    soloMotor.forEach(c => {
        if (sinMotor) respuestas[c] = 'na';
        else delete respuestas[c];
    });
    renderChecklist();
}

function checklistVisible() {
    return sinMotor ? checklist.filter(c => !soloMotor.includes(c.campo)) : checklist;
}

// ---- Tipo de novedad --------------------------------------
function renderTipos(tipos) {
    const cont = document.getElementById('tipoToggle');
    cont.innerHTML = '';
    tipos.forEach(t => {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = t.nombre;
        b.dataset.id = t.id_tipo;
        b.addEventListener('click', () => {
            tipoSel = t.id_tipo;
            cont.querySelectorAll('button').forEach(x => x.classList.toggle('sel', x === b));
        });
        cont.appendChild(b);
    });
}

// ---- Checklist --------------------------------------------
function renderChecklist(marcarFaltantes = false) {
    const cont = document.getElementById('checklist');
    cont.innerHTML = checklistVisible().map(c => `
        <div class="check-item${marcarFaltantes && respuestas[c.campo] === undefined ? ' falta' : ''}">
            <div class="lbl">${esc(c.texto)}</div>
            <div class="seg">
                ${ETIQUETAS.map(e => `<button type="button" data-campo="${c.campo}" data-v="${e.v}"
                    class="${respuestas[c.campo] === e.v ? 'sel' : ''}">${e.t}</button>`).join('')}
            </div>
        </div>`).join('');
    cont.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
        respuestas[b.dataset.campo] = b.dataset.v;
        const item = b.closest('.check-item');
        item.classList.remove('falta');
        item.querySelectorAll('button').forEach(x => x.classList.toggle('sel', x === b));
        actualizarPuntaje();
    }));
    actualizarPuntaje();
}

function actualizarPuntaje() {
    const vals = Object.values(respuestas).filter(v => v !== 'na').map(Number);
    const el = document.getElementById('puntajeTxt');
    if (!vals.length) { el.className = 'pill pill-nd'; el.textContent = '—'; return; }
    const p = Math.round(vals.reduce((a, b) => a + b, 0) / (vals.length * 2) * 100);
    const est = p >= 85 ? ['Bueno', 'pill-bueno'] : (p >= 60 ? ['Regular', 'pill-regular'] : ['Malo', 'pill-malo']);
    el.className = 'pill ' + est[1];
    el.textContent = `${est[0]} · ${p}/100`;
}

// ---- Fotos ------------------------------------------------
async function onFotos(e) {
    const archivos = Array.from(e.target.files || []);
    e.target.value = '';
    for (const f of archivos) {
        if (fotos.length >= maxFotos) {
            mostrarError(`Puede subir hasta ${maxFotos} fotos.`);
            break;
        }
        const file = await comprimir(f);
        fotos.push({ file, url: URL.createObjectURL(file) });
    }
    renderFotos();
}

function renderFotos() {
    const grid = document.getElementById('fotosGrid');
    grid.innerHTML = fotos.map((f, i) => `
        <div class="foto-thumb">
            <img src="${f.url}" alt="" onerror="this.outerHTML='<div class=&quot;sin-preview&quot;>Foto ${i + 1}</div>'">
            <button type="button" data-i="${i}" aria-label="Quitar">&#x2715;</button>
        </div>`).join('');
    grid.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
        const i = Number(b.dataset.i);
        URL.revokeObjectURL(fotos[i].url);
        fotos.splice(i, 1);
        renderFotos();
    }));
    document.getElementById('btnFotos').innerHTML = fotos.length
        ? `&#x1F4F8; Agregar más fotos (${fotos.length}/${maxFotos})`
        : '&#x1F4F8; Agregar fotos';
}

// Reduce las fotos del celular a 1600 px de lado mayor en JPEG, para que suban rápido.
// Si el navegador no puede leer la imagen (ej. HEIC en Android) se envía la original.
async function comprimir(file) {
    const MAX = 1600;
    try {
        const img = await new Promise((resolve, reject) => {
            const i = new Image();
            i.onload = () => resolve(i);
            i.onerror = reject;
            i.src = URL.createObjectURL(file);
        });
        let { width: w, height: h } = img;
        const escala = Math.min(1, MAX / Math.max(w, h));
        w = Math.round(w * escala); h = Math.round(h * escala);
        const canvas = document.createElement('canvas');
        canvas.width = w; canvas.height = h;
        canvas.getContext('2d').drawImage(img, 0, 0, w, h);
        URL.revokeObjectURL(img.src);
        const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', 0.82));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], (file.name || 'foto').replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch (e) {
        return file;
    }
}

// ---- Envio ------------------------------------------------
async function onSubmit(e) {
    e.preventDefault();
    ocultarMensajes();

    const idVehiculo = document.getElementById('selVehiculo').value;
    if (!idVehiculo) return mostrarError('Seleccione un vehículo o escanee su QR.');
    if (!tipoSel) return mostrarError('Indique si es una entrega o una recepción.');
    const faltan = checklistVisible().filter(c => respuestas[c.campo] === undefined);
    if (faltan.length) {
        renderChecklist(true);
        return mostrarError(`Falta completar ${faltan.length} ítem(s) del checklist (marcados en rojo).`);
    }
    if (!fotos.length) return mostrarError('Agregue al menos una foto del vehículo.');

    const fd = new FormData();
    fd.append('id_vehiculo', idVehiculo);
    fd.append('id_tipo_novedad', tipoSel);
    fd.append('checklist', JSON.stringify(respuestas));
    fd.append('observaciones', document.getElementById('observaciones').value.trim());
    fd.append('desperfectos', document.getElementById('desperfectos').value.trim());
    fotos.forEach(f => fd.append('fotos[]', f.file, f.file.name || 'foto.jpg'));

    const btn = document.getElementById('btnEnviar');
    btn.disabled = true;
    document.getElementById('btnEnviarTxt').textContent = 'Enviando...';

    try {
        const res = await fetch('api/registrar_control_vehiculo.php', { method: 'POST', body: fd });
        const raw = await res.text();
        let data = {};
        try { data = JSON.parse(raw); } catch (x) { throw new Error('El servidor devolvió una respuesta inválida.'); }
        if (!res.ok) throw new Error(data.error || 'Error del servidor');

        mostrarOk(`${data.mensaje} — ${data.hora} hs · Estado: ${data.estado}${data.puntaje !== null ? ' (' + data.puntaje + '/100)' : ''}`);
        limpiarFormulario();
        // Refrescar el "ultimo movimiento" de los vehiculos
        try {
            const r = await fetch('api/get_vehiculos_form.php');
            if (r.ok) { vehiculos = (await r.json()).vehiculos; renderVehiculos(); }
        } catch (x) {}
    } catch (err) {
        mostrarError(err.message);
    }

    btn.disabled = false;
    document.getElementById('btnEnviarTxt').textContent = 'Registrar';
}

function limpiarFormulario() {
    document.getElementById('formControl').reset();
    document.getElementById('vehInfo').classList.remove('show');
    respuestas = {};
    sinMotor = false;
    tipoSel = null;
    document.querySelectorAll('#tipoToggle button').forEach(b => b.classList.remove('sel'));
    fotos.forEach(f => URL.revokeObjectURL(f.url));
    fotos = [];
    renderFotos();
    renderChecklist();
    history.replaceState(null, '', 'vehiculos.php');
}

// ---- QR ---------------------------------------------------
let qrStream = null;
let qrActivo = false;

async function abrirQR() {
    ocultarMensajes();
    const modal = document.getElementById('qrModal');
    const video = document.getElementById('qrVideo');
    const estado = document.getElementById('qrEstado');
    estado.textContent = 'Iniciando cámara...';
    modal.classList.add('open');

    try {
        qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
    } catch (e) {
        cerrarQR();
        return mostrarError('No se pudo abrir la cámara. Permita el acceso o elija el vehículo de la lista.');
    }
    video.srcObject = qrStream;
    await video.play();
    estado.textContent = '';
    qrActivo = true;

    let detectar;
    if ('BarcodeDetector' in window) {
        const det = new BarcodeDetector({ formats: ['qr_code'] });
        detectar = async () => {
            const r = await det.detect(video);
            return r.length ? r[0].rawValue : null;
        };
    } else {
        try { await cargarJsQR(); } catch (e) {
            cerrarQR();
            return mostrarError('No se pudo cargar el lector de QR. Elija el vehículo de la lista o use la cámara del celular.');
        }
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        detectar = async () => {
            if (!video.videoWidth) return null;
            canvas.width = video.videoWidth; canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const r = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
            return r ? r.data : null;
        };
    }

    const loop = async () => {
        if (!qrActivo) return;
        let texto = null;
        try { texto = await detectar(); } catch (e) {}
        if (texto) {
            const codigo = extraerCodigo(texto);
            if (codigo && seleccionarPorCodigo(codigo)) {
                cerrarQR();
                return;
            }
            estado.textContent = codigo ? `${codigo} no está registrado o fue dado de baja.` : 'Ese QR no es de un vehículo de TDV.';
        }
        setTimeout(loop, 250);
    };
    loop();
}

function cerrarQR() {
    qrActivo = false;
    if (qrStream) { qrStream.getTracks().forEach(t => t.stop()); qrStream = null; }
    document.getElementById('qrModal').classList.remove('open');
}

function extraerCodigo(texto) {
    try {
        const u = new URL(texto);
        const v = u.searchParams.get('v');
        if (v) return v.toUpperCase();
    } catch (e) {}
    const m = String(texto).toUpperCase().match(/TDV-[A-Z]{2,5}-\d{1,6}/);
    return m ? m[0] : null;
}

function cargarJsQR() {
    if (window.jsQR) return Promise.resolve();
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
}

// ---- Utilidades -------------------------------------------
function mostrarError(msg) {
    document.getElementById('errText').textContent = msg;
    const d = document.getElementById('errMsg');
    d.classList.add('show');
    d.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function mostrarOk(msg) {
    document.getElementById('okText').textContent = msg;
    const d = document.getElementById('okMsg');
    d.classList.add('show');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
function ocultarMensajes() {
    document.getElementById('errMsg').classList.remove('show');
    document.getElementById('okMsg').classList.remove('show');
}
function fechaCorta(f) {
    if (!f) return '';
    const [y, m, d] = f.split('-');
    return `${d}/${m}/${y}`;
}
function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
<?php endif; ?>

</body>
</html>
