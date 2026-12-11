<?php
require_once __DIR__ . '/auth.php';
requireBackofficePage();
$adminNombre = $_SESSION['nombre_completo'] ?? 'Administrador';
$esAdminReal = esAdminReal();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TDV - Entrevistas</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css?v=20261020">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        .page-shell { max-width: 1200px; margin: 0 auto; padding: 1.2rem 1rem 2rem; }
        .page-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .page-title { font-size:1.25rem; color:var(--primary); margin:0; }
        .panel { background:var(--card); border-radius:10px; box-shadow:var(--shadow); padding:1rem; margin-bottom:1rem; }
        .section-title { font-size:1rem; color:var(--primary); margin:.2rem 0 1rem; font-weight:700; }
        .form-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:0 1rem; }
        .form-grid .full { grid-column:1 / -1; }
        .form-group { margin-bottom:1rem; }
        .form-group label { font-size:.85rem; }
        .form-group input,
        .form-group select,
        .form-group textarea { font-size:.95rem; padding:.7rem .8rem; border-radius:8px; }

        .detail-box { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.7rem; margin-top:1rem; }
        .detail-item { background:var(--bg); border-radius:8px; padding:.65rem .75rem; }
        .detail-label { color:var(--text-muted); font-size:.72rem; font-weight:700; text-transform:uppercase; margin-bottom:.2rem; }
        .detail-value { color:var(--text); font-size:.86rem; word-break:break-word; }

        .puntaje-bar {
            display:flex; gap:1rem; flex-wrap:wrap; align-items:stretch;
            margin-top:.5rem;
        }
        .puntaje-box {
            flex:1; min-width:220px;
            background:var(--bg); border:1px solid var(--border); border-radius:10px;
            padding:.9rem 1rem; text-align:center;
        }
        .puntaje-box .puntaje-label { font-size:.78rem; font-weight:700; text-transform:uppercase; color:var(--text-muted); }
        .puntaje-box .puntaje-valor { font-size:2rem; font-weight:700; color:var(--primary); line-height:1.2; }
        .puntaje-hint { font-size:.78rem; color:var(--text-muted); margin-top:.2rem; }

        .hint-punto { display:none; font-size:.78rem; color:#1e8449; font-weight:600; margin-top:.3rem; }
        .hint-punto.show { display:block; }
        .row-actions { display:flex; gap:.45rem; align-items:center; flex-wrap:nowrap; }

        .table-wrap { overflow-x:auto; background:var(--card); border-radius:10px; box-shadow:var(--shadow); }
        table { width:100%; border-collapse:collapse; min-width:900px; }
        th { background:var(--primary); color:#fff; text-align:left; padding:.75rem .8rem; font-size:.82rem; white-space:nowrap; }
        td { padding:.75rem .8rem; border-bottom:1px solid var(--border); font-size:.86rem; vertical-align:top; }
        tr:hover td { background:#fafafa; }
        .name { font-weight:700; color:var(--text); }
        .muted { color:var(--text-muted); font-size:.78rem; }
        .empty { text-align:center; color:var(--text-muted); padding:2rem; }
        .detail-row { display:none; }
        .detail-row.open { display:table-row; }

        .modal-overlay { display:none; position:fixed; inset:0; z-index:1000; background:rgba(0,0,0,.55); align-items:center; justify-content:center; padding:1rem; }
        .modal-overlay.open { display:flex; }
        .modal { width:100%; max-width:680px; max-height:90vh; overflow:auto; background:#fff; border-radius:10px; box-shadow:0 8px 40px rgba(0,0,0,.25); padding:1.4rem; }
        .modal-header { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1rem; }
        .modal-title { color:var(--primary); font-size:1.1rem; font-weight:700; }
        .modal-close { border:0; background:transparent; color:var(--text-muted); font-size:1.4rem; cursor:pointer; }
        .postulante-list { margin-top:1rem; border:1px solid var(--border); border-radius:8px; max-height:330px; overflow:auto; }
        .postulante-item { display:flex; align-items:center; justify-content:space-between; gap:1rem; padding:.8rem; border-bottom:1px solid var(--border); }
        .postulante-item:last-child { border-bottom:0; }
        .postulante-item small { color:var(--text-muted); display:block; margin-top:.2rem; }

        @media (max-width: 900px) {
            .form-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); }
            .detail-box { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 580px) {
            .form-grid { grid-template-columns:1fr; }
            .detail-box { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="page-shell">
    <div class="page-head">
        <h1 class="page-title">Entrevistas</h1>
    </div>

    <div class="alert alert-danger"  id="msgError" role="alert"><span>&#9888;</span><span id="msgErrorText"></span></div>
    <div class="alert alert-success" id="msgOk" role="alert"><span>&#9989;</span><span id="msgOkText"></span></div>

    <!-- PASO 1: POSTULANTE -->
    <section class="panel">
        <div class="section-title">1. Postulante</div>
        <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
            <button type="button" class="btn btn-primary btn-sm" id="btnBuscarPostulante">Buscar postulante</button>
            <span class="muted" id="postulanteElegido">Todavía no se eligió ningún postulante.</span>
        </div>
        <div class="detail-box" id="datosPostulante" style="display:none;"></div>
    </section>

    <!-- PASO 2: ENTREVISTA -->
    <section class="panel">
        <div class="section-title">2. Datos de la entrevista</div>
        <form id="formEntrevista" novalidate>
            <input type="hidden" id="postulante_id" value="">
            <input type="hidden" id="entrevista_id" value="">

            <div class="form-grid">
                <div class="form-group">
                    <label for="peso">Peso (kg)</label>
                    <input type="number" id="peso" min="0" step="0.1" placeholder="Ej: 78.5">
                </div>
                <div class="form-group">
                    <label for="altura">Altura (cm)</label>
                    <input type="number" id="altura" min="0" step="0.1" placeholder="Ej: 175">
                </div>
                <div class="form-group">
                    <label for="relacion_peso_altura">Relación peso/altura <span style="color:var(--danger)">*</span></label>
                    <select id="relacion_peso_altura" class="puntaje-input" required>
                        <option value="">Puntaje 1 a 5</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="apariencia_vestimenta">Apariencia / vestimenta <span style="color:var(--danger)">*</span></label>
                    <select id="apariencia_vestimenta" class="puntaje-input" required>
                        <option value="">Puntaje 1 a 5</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="modulacion_habla">Modulación y habla <span style="color:var(--danger)">*</span></label>
                    <select id="modulacion_habla" class="puntaje-input" required>
                        <option value="">Puntaje 1 a 5</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="estado_civil">Estado civil</label>
                    <select id="estado_civil">
                        <option value="">Seleccione</option>
                        <option>Soltero/a</option>
                        <option>Casado/a</option>
                        <option>Divorciado/a</option>
                        <option>Viudo/a</option>
                        <option>Union convivencial</option>
                        <option>No informado</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="hijos">Hijos</label>
                    <input type="number" id="hijos" min="0" step="1" placeholder="0">
                </div>
                <div class="form-group">
                    <label for="fecha_ultimo_trabajo">Último trabajo en relación de dependencia</label>
                    <input type="date" id="fecha_ultimo_trabajo" class="puntaje-input">
                    <div class="hint-punto" id="hintPuntoTrabajo">+1 punto: hace más de 6 meses sin relación de dependencia</div>
                </div>
                <div class="form-group">
                    <label for="tiene_vehiculo">Vehículo</label>
                    <select id="tiene_vehiculo" class="puntaje-input">
                        <option value="">Seleccione</option>
                        <option value="si">Si</option>
                        <option value="no">No</option>
                    </select>
                    <div class="hint-punto" id="hintPuntoVehiculo">+1 punto: tiene vehículo</div>
                </div>
                <div class="form-group" id="grupoVehiculo" style="display:none;">
                    <label for="vehiculo">¿Qué vehículo?</label>
                    <input type="text" id="vehiculo" placeholder="Ej: Auto Fiat Cronos / Moto">
                </div>
                <div class="form-group">
                    <label for="tiene_familiares">Familiares trabajando en la empresa</label>
                    <select id="tiene_familiares" class="puntaje-input">
                        <option value="">Seleccione</option>
                        <option value="si">Si</option>
                        <option value="no">No</option>
                    </select>
                    <div class="hint-punto" id="hintPuntoFamiliares">-1 punto: tiene familiares en la empresa</div>
                </div>
                <div class="form-group" id="grupoFamiliares" style="display:none;">
                    <label for="familiares">¿Quién/es?</label>
                    <input type="text" id="familiares" placeholder="Ej: Hermano - Juan Pérez">
                </div>
                <div class="form-group">
                    <label for="curso_vigilador_verificado">¿Tiene curso de vigilador provincial? (verificado) <span style="color:var(--danger)">*</span></label>
                    <select id="curso_vigilador_verificado" required>
                        <option value="">Seleccione</option>
                        <option value="si">Si</option>
                        <option value="no">No</option>
                    </select>
                    <div class="hint-punto" id="hintCursoDeclarado" style="color:var(--danger);">⚠ En la postulación declaró que SÍ tiene curso</div>
                </div>
                <div class="form-group">
                    <label for="titulo_secundario">¿Tiene título secundario? <span style="color:var(--danger)">*</span></label>
                    <select id="titulo_secundario" required>
                        <option value="">Seleccione</option>
                        <option value="si">Si</option>
                        <option value="no">No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tiene_licencia">¿Tiene licencia de conducir?</label>
                    <select id="tiene_licencia">
                        <option value="">Seleccione</option>
                        <option value="si">Si</option>
                        <option value="no">No</option>
                    </select>
                </div>
                <div class="form-group" id="grupoLicencia" style="display:none;">
                    <label for="tipo_licencia">Tipo de licencia</label>
                    <input type="text" id="tipo_licencia" placeholder="Ej: B1 / A2 / Profesional">
                </div>
                <div class="form-group full">
                    <label for="domicilio">Domicilio</label>
                    <input type="text" id="domicilio" placeholder="Calle, número, localidad">
                </div>
                <div class="form-group">
                    <label for="valoracion_personal">Valoración personal <span style="color:var(--danger)">*</span></label>
                    <select id="valoracion_personal" class="puntaje-input" required>
                        <option value="">Puntaje 1 a 5</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                        <option value="5">5</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label for="valoracion_texto">Comentario de la valoración</label>
                    <textarea id="valoracion_texto" rows="2" placeholder="Observaciones del entrevistador..."></textarea>
                </div>
            </div>

            <div class="puntaje-bar">
                <div class="puntaje-box">
                    <div class="puntaje-label">Puntaje sin valoración personal</div>
                    <div class="puntaje-valor" id="puntajeBase">0</div>
                    <div class="puntaje-hint">Peso/altura + apariencia + habla + punto por tiempo sin empleo + punto por vehículo - punto por familiares en la empresa</div>
                </div>
                <div class="puntaje-box">
                    <div class="puntaje-label">Puntaje con valoración personal</div>
                    <div class="puntaje-valor" id="puntajeTotal">0</div>
                    <div class="puntaje-hint">Puntaje anterior + valoración personal</div>
                </div>
            </div>

            <div style="display:flex; gap:.8rem; justify-content:flex-end; margin-top:1.2rem; flex-wrap:wrap;">
                <button type="button" class="btn btn-outline" id="btnLimpiar">Limpiar</button>
                <button type="submit" class="btn btn-primary" id="btnGuardar" style="width:auto; min-width:180px;">Guardar entrevista</button>
            </div>
        </form>
    </section>

    <!-- BUSCADOR DE ENTREVISTAS -->
    <section class="panel">
        <div class="section-title">Buscar entrevista</div>
        <div class="form-group" style="margin-bottom:0;">
            <label for="buscarEntrevista">Buscar por nombre, DNI, teléfono, email, localidad, domicilio, tipo de licencia, entrevistador, fecha u otros datos</label>
            <input type="search" id="buscarEntrevista" placeholder="Ej: Pérez, 30123456, Quilmes, 05/12/2026..." autocomplete="off">
            <div class="muted" id="estadoBusquedaEntrevista" style="margin-top:.4rem;"></div>
        </div>
    </section>

    <!-- HISTORIAL -->
    <section class="panel">
        <div class="section-title" style="display:flex; justify-content:space-between; align-items:center;">
            <span>Entrevistas registradas</span>
            <span style="display:flex; align-items:center; gap:.6rem;">
                <span class="muted" id="counterEntrevistas"></span>
                <span class="muted" id="counterSeleccion"></span>
                <button type="button" class="btn btn-success btn-sm" id="btnExportarExcel" style="width:auto;">🟢 Exportar Excel</button>
            </span>
        </div>
        <div class="table-wrap" style="box-shadow:none;">
            <table>
                <thead>
                    <tr>
                        <th style="width:40px; text-align:center;"><input type="checkbox" id="selectAllEntrevistas" title="Seleccionar todas"></th>
                        <th>Postulante</th>
                        <th>Fecha</th>
                        <th>Entrevistador</th>
                        <th>P. sin valoración</th>
                        <th>P. total</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="tbodyEntrevistas">
                    <tr><td colspan="7" class="empty">Cargando entrevistas...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="paginadorEntrevistas"></div>
    </section>
</main>

<!-- MODAL POSTULANTES -->
<div class="modal-overlay" id="modalPostulantes" role="dialog" aria-modal="true" aria-labelledby="tituloPostulantes">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="tituloPostulantes">Seleccionar postulante</span>
            <button type="button" class="modal-close" id="btnCerrarPostulantes" aria-label="Cerrar">&#x2715;</button>
        </div>
        <div class="form-group">
            <label for="buscarPostulante">Buscar por nombre, DNI, email o teléfono</label>
            <input type="search" id="buscarPostulante" placeholder="Escribí para buscar..." autocomplete="off">
        </div>
        <div class="postulante-list" id="listaPostulantes"><div style="padding:1rem;color:var(--text-muted);">Cargando postulantes...</div></div>
    </div>
</div>

<script src="../js/paginador.js"></script>
<script>
let postulantes = [];
let postulanteActual = null;
let entrevistasData = [];
let cursoDeclarado = ''; // lo que el postulante declaró en la postulación ('si'/'no')

const modalPostulantes = document.getElementById('modalPostulantes');
const listaPostulantes = document.getElementById('listaPostulantes');
const buscarPostulante = document.getElementById('buscarPostulante');
const form = document.getElementById('formEntrevista');
const err = document.getElementById('msgError');
const ok = document.getElementById('msgOk');

document.addEventListener('DOMContentLoaded', () => {
    cargarEntrevistas();

    document.getElementById('btnBuscarPostulante').addEventListener('click', abrirModalPostulantes);
    document.getElementById('btnCerrarPostulantes').addEventListener('click', () => modalPostulantes.classList.remove('open'));
    buscarPostulante.addEventListener('input', programarBusquedaPostulantes);
    document.getElementById('buscarEntrevista').addEventListener('input', programarBusquedaEntrevistas);

    document.getElementById('tiene_vehiculo').addEventListener('change', toggleVehiculo);
    document.getElementById('tiene_familiares').addEventListener('change', toggleFamiliares);
    document.getElementById('tiene_licencia').addEventListener('change', toggleLicencia);
    document.getElementById('curso_vigilador_verificado').addEventListener('change', actualizarHintCurso);
    document.querySelectorAll('.puntaje-input').forEach(el => el.addEventListener('input', actualizarPuntajes));

    document.getElementById('btnLimpiar').addEventListener('click', limpiarFormulario);
    form.addEventListener('submit', onGuardar);

    document.getElementById('selectAllEntrevistas').addEventListener('change', function () {
        document.querySelectorAll('.entrevista-select').forEach((cb) => {
            cb.checked = this.checked;
            if (cb.checked) seleccion.add(cb.value); else seleccion.delete(cb.value);
        });
        actualizarSeleccionEntrevistas();
    });
    document.getElementById('btnExportarExcel').addEventListener('click', exportarExcel);
});

// ---- Selección y exportación ------------------------------
// La selección se guarda acá para no perderla al cambiar de página.
const seleccion = new Set();
let paginaActual = 1;
const POR_PAGINA = 50;

function idsSeleccionados() {
    return Array.from(seleccion);
}

function toggleSeleccion(cb) {
    if (cb.checked) seleccion.add(cb.value); else seleccion.delete(cb.value);
    actualizarSeleccionEntrevistas();
}

function actualizarSeleccionEntrevistas() {
    const todos = Array.from(document.querySelectorAll('.entrevista-select'));
    const marcadosPagina = todos.filter((cb) => cb.checked).length;
    const ids = idsSeleccionados();
    const selectAll = document.getElementById('selectAllEntrevistas');
    selectAll.checked = todos.length > 0 && marcadosPagina === todos.length;
    selectAll.indeterminate = marcadosPagina > 0 && marcadosPagina < todos.length;
    document.getElementById('counterSeleccion').textContent = ids.length
        ? `· ${ids.length} seleccionada${ids.length === 1 ? '' : 's'}`
        : '';
    document.getElementById('btnExportarExcel').textContent = ids.length
        ? `🟢 Exportar seleccionadas (${ids.length})`
        : '🟢 Exportar Excel';
}

function exportarExcel() {
    const ids = idsSeleccionados();
    // contratadas=0: nunca incluir contratados en el Excel de esta pantalla.
    window.location.href = 'api/export_entrevistas_excel.php?estado=pendientes' + (ids.length ? '&ids=' + ids.join(',') : '');
}

// ---- Modal postulantes ------------------------------------
function abrirModalPostulantes() {
    modalPostulantes.classList.add('open');
    buscarPostulante.focus();
    buscarPostulantesServidor();
}

// Busca en el servidor (toda la base), no solo en los primeros registros.
const MAX_RESULTADOS_POSTULANTES = 30;
let busquedaPostulantesTimer = null;
let busquedaPostulantesId = 0;

function programarBusquedaPostulantes() {
    clearTimeout(busquedaPostulantesTimer);
    busquedaPostulantesTimer = setTimeout(buscarPostulantesServidor, 300);
}

async function buscarPostulantesServidor() {
    const q = buscarPostulante.value.trim();
    const id = ++busquedaPostulantesId;
    listaPostulantes.innerHTML = '<div style="padding:1rem;color:var(--text-muted);">Buscando...</div>';
    try {
        const res = await fetch('api/get_postulantes.php?page=1&per_page=' + MAX_RESULTADOS_POSTULANTES + (q ? '&q=' + encodeURIComponent(q) : ''));
        const resp = await res.json();
        if (id !== busquedaPostulantesId) return; // llegó una búsqueda más nueva
        if (!res.ok) throw new Error(resp.error || 'No se pudieron cargar los postulantes.');
        postulantes = resp.items;
        renderPostulantes(resp.total);
    } catch (error) {
        if (id !== busquedaPostulantesId) return;
        listaPostulantes.innerHTML = `<div style="padding:1rem;color:var(--danger);">${esc(error.message)}</div>`;
    }
}

function renderPostulantes(total) {
    if (!postulantes.length) {
        listaPostulantes.innerHTML = '<div style="padding:1rem;color:var(--text-muted);">No se encontraron postulantes.</div>';
        return;
    }
    const aviso = total > postulantes.length
        ? `<div style="padding:.6rem 1rem;color:var(--text-muted);font-size:.82rem;">Mostrando ${postulantes.length} de ${total}. Escribí nombre o DNI para encontrar a otro.</div>`
        : '';
    listaPostulantes.innerHTML = postulantes.map((p) => `
        <div class="postulante-item">
            <div><strong>${esc(p.nombre_completo)}</strong><small>DNI ${esc(p.dni)} · ${esc(p.email)} · ${esc(p.telefono)}</small></div>
            <button type="button" class="btn btn-primary btn-sm" data-postulante-id="${Number(p.id)}">Elegir</button>
        </div>`).join('') + aviso;
    listaPostulantes.querySelectorAll('[data-postulante-id]').forEach((button) => {
        button.addEventListener('click', () => importarPostulante(Number(button.dataset.postulanteId)));
    });
}

function importarPostulante(id) {
    const p = postulantes.find((item) => Number(item.id) === id);
    if (!p) return;
    postulanteActual = p;
    cursoDeclarado = p.curso_habilitante || '';
    actualizarHintCurso();
    document.getElementById('postulante_id').value = p.id;
    document.getElementById('postulanteElegido').textContent = `${p.nombre_completo} (DNI ${p.dni})`;

    const box = document.getElementById('datosPostulante');
    box.style.display = 'grid';
    box.innerHTML = [
        ['Nombre', p.nombre_completo],
        ['DNI', p.dni],
        ['Fecha de nacimiento', fmtFecha(p.fecha_nacimiento) + (p.edad ? ` (${esc(p.edad)} años)` : '')],
        ['Género', p.genero],
        ['Teléfono', p.telefono],
        ['Email', p.email],
        ['Localidad', p.localidad_residencia],
        ['Puesto', p.puesto_postula],
        ['Disponibilidad', p.disponibilidad_horaria],
        ['Experiencia en seguridad', siNo(p.experiencia_seguridad)],
        ['Curso habilitante', siNo(p.curso_habilitante)],
        ['Credencial vigente', siNo(p.credencial_vigente)],
        ['Fue parte de Track', siNo(p.parte_track_seguridad)],
        ['Monotributista', siNo(p.monotributista)],
    ].map(([label, value]) => `
        <div class="detail-item">
            <div class="detail-label">${esc(label)}</div>
            <div class="detail-value">${esc(value) || '-'}</div>
        </div>`).join('');

    modalPostulantes.classList.remove('open');
}

// ---- Formulario -------------------------------------------
function toggleVehiculo() {
    const tiene = document.getElementById('tiene_vehiculo').value === 'si';
    document.getElementById('grupoVehiculo').style.display = tiene ? '' : 'none';
    if (!tiene) document.getElementById('vehiculo').value = '';
}

function toggleLicencia() {
    const tiene = document.getElementById('tiene_licencia').value === 'si';
    document.getElementById('grupoLicencia').style.display = tiene ? '' : 'none';
    if (!tiene) document.getElementById('tipo_licencia').value = '';
}

function toggleFamiliares() {
    const tiene = document.getElementById('tiene_familiares').value === 'si';
    document.getElementById('grupoFamiliares').style.display = tiene ? '' : 'none';
    if (!tiene) document.getElementById('familiares').value = '';
}

// Avisa si el postulante declaró tener curso pero el entrevistador marcó que no.
function actualizarHintCurso() {
    const verificado = document.getElementById('curso_vigilador_verificado').value;
    document.getElementById('hintCursoDeclarado').classList.toggle('show', cursoDeclarado === 'si' && verificado === 'no');
}

function puntoTrabajo() {
    const fecha = document.getElementById('fecha_ultimo_trabajo').value;
    if (!fecha) return 0;
    const limite = new Date();
    limite.setMonth(limite.getMonth() - 6);
    return new Date(fecha + 'T00:00:00') < limite ? 1 : 0;
}

function puntoVehiculo() {
    return document.getElementById('tiene_vehiculo').value === 'si' ? 1 : 0;
}

function puntoFamiliares() {
    return document.getElementById('tiene_familiares').value === 'si' ? 1 : 0;
}

function puntaje(id) {
    const v = parseInt(document.getElementById(id).value, 10);
    return (v >= 1 && v <= 5) ? v : 0;
}

function actualizarPuntajes() {
    const extra = puntoTrabajo();
    const extraVehiculo = puntoVehiculo();
    const menosFamiliares = puntoFamiliares();
    document.getElementById('hintPuntoTrabajo').classList.toggle('show', extra === 1);
    document.getElementById('hintPuntoVehiculo').classList.toggle('show', extraVehiculo === 1);
    document.getElementById('hintPuntoFamiliares').classList.toggle('show', menosFamiliares === 1);
    const base = puntaje('relacion_peso_altura') + puntaje('apariencia_vestimenta') + puntaje('modulacion_habla') + extra + extraVehiculo - menosFamiliares;
    document.getElementById('puntajeBase').textContent = base;
    document.getElementById('puntajeTotal').textContent = base + puntaje('valoracion_personal');
}

function limpiarFormulario() {
    form.reset();
    postulanteActual = null;
    cursoDeclarado = '';
    actualizarHintCurso();
    document.getElementById('postulante_id').value = '';
    document.getElementById('entrevista_id').value = '';
    document.getElementById('postulanteElegido').textContent = 'Todavía no se eligió ningún postulante.';
    document.getElementById('datosPostulante').style.display = 'none';
    document.getElementById('grupoVehiculo').style.display = 'none';
    document.getElementById('grupoLicencia').style.display = 'none';
    document.getElementById('grupoFamiliares').style.display = 'none';
    document.getElementById('btnBuscarPostulante').disabled = false;
    document.getElementById('btnGuardar').textContent = 'Guardar entrevista';
    actualizarPuntajes();
}

async function onGuardar(e) {
    e.preventDefault();
    err.classList.remove('show');
    ok.classList.remove('show');

    const entrevistaId = parseInt(document.getElementById('entrevista_id').value, 10) || 0;
    const postulanteId = parseInt(document.getElementById('postulante_id').value, 10) || 0;
    if (!entrevistaId && !postulanteId) {
        showError('Primero elegí un postulante con el botón "Buscar postulante".');
        return;
    }

    const payload = {
        entrevista_id: entrevistaId,
        postulante_id: postulanteId,
        peso: field('peso'),
        altura: field('altura'),
        relacion_peso_altura: field('relacion_peso_altura'),
        apariencia_vestimenta: field('apariencia_vestimenta'),
        modulacion_habla: field('modulacion_habla'),
        estado_civil: field('estado_civil'),
        hijos: field('hijos'),
        domicilio: field('domicilio'),
        tiene_vehiculo: field('tiene_vehiculo'),
        vehiculo: field('vehiculo'),
        tiene_familiares: field('tiene_familiares'),
        familiares: field('familiares'),
        curso_vigilador_verificado: field('curso_vigilador_verificado'),
        titulo_secundario: field('titulo_secundario'),
        tiene_licencia: field('tiene_licencia'),
        tipo_licencia: field('tipo_licencia'),
        fecha_ultimo_trabajo: field('fecha_ultimo_trabajo'),
        valoracion_personal: field('valoracion_personal'),
        valoracion_texto: field('valoracion_texto'),
    };

    for (const campo of ['relacion_peso_altura', 'apariencia_vestimenta', 'modulacion_habla', 'valoracion_personal']) {
        if (!payload[campo]) {
            showError('Completá todos los puntajes (1 a 5).');
            return;
        }
    }
    if (!payload.curso_vigilador_verificado) {
        showError('Indicá si el postulante tiene curso de vigilador provincial.');
        return;
    }
    if (!payload.titulo_secundario) {
        showError('Indicá si el postulante tiene título secundario.');
        return;
    }
    if (payload.tiene_vehiculo === 'si' && !payload.vehiculo) {
        showError('Indicá qué vehículo tiene el postulante.');
        return;
    }
    if (payload.tiene_familiares === 'si' && !payload.familiares) {
        showError('Indicá qué familiares trabajan en la empresa.');
        return;
    }

    const btn = document.getElementById('btnGuardar');
    btn.disabled = true;
    btn.textContent = entrevistaId ? 'Actualizando...' : 'Guardando...';

    try {
        const res = await fetch('api/guardar_entrevista.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'No se pudo guardar la entrevista.');
        }
        showOk(`${data.actualizada ? 'Entrevista actualizada' : 'Entrevista guardada'}. Puntaje sin valoración: ${data.puntaje_sin_valoracion} · Puntaje total: ${data.puntaje_total}`);
        limpiarFormulario();
        cargarEntrevistas();
    } catch (error) {
        showError(error.message);
    }

    btn.disabled = false;
    btn.textContent = parseInt(document.getElementById('entrevista_id').value, 10) ? 'Actualizar entrevista' : 'Guardar entrevista';
}

// ---- Buscador de entrevistas ------------------------------
// Busca en el servidor (toda la base) y filtra la tabla de abajo.
let busquedaEntrevistasTimer = null;
let cargaEntrevistasId = 0;

function textoBusquedaEntrevista() {
    return document.getElementById('buscarEntrevista').value.trim();
}

function programarBusquedaEntrevistas() {
    clearTimeout(busquedaEntrevistasTimer);
    busquedaEntrevistasTimer = setTimeout(() => cargarEntrevistas(1), 300);
}

// ---- Historial --------------------------------------------
async function cargarEntrevistas(pagina = paginaActual) {
    const tbody = document.getElementById('tbodyEntrevistas');
    const counter = document.getElementById('counterEntrevistas');
    const estadoBusqueda = document.getElementById('estadoBusquedaEntrevista');
    const q = textoBusquedaEntrevista();
    const id = ++cargaEntrevistasId;
    if (q) estadoBusqueda.textContent = 'Buscando...';
    try {
        const res = await fetch('api/get_entrevistas.php?estado=pendientes&per_page=' + POR_PAGINA + '&page=' + pagina + (q ? '&q=' + encodeURIComponent(q) : ''));
        const resp = await res.json();
        if (id !== cargaEntrevistasId) return; // llegó una búsqueda más nueva
        if (!res.ok) throw new Error(resp.error || 'Error al cargar');
        estadoBusqueda.textContent = q
            ? `${resp.total} resultado${resp.total === 1 ? '' : 's'} para "${q}" en la tabla de abajo.`
            : '';
        paginaActual = resp.page;
        renderPaginador(document.getElementById('paginadorEntrevistas'), resp, (p) => { cargarEntrevistas(p); window.scrollTo({ top: document.getElementById('tbodyEntrevistas').closest('section').offsetTop, behavior: 'smooth' }); });
        const data = resp.items;
        entrevistasData = data;
        counter.textContent = `${resp.total} entrevista${resp.total === 1 ? '' : 's'}`;
        if (!data.length) {
            tbody.innerHTML = q
                ? '<tr><td colspan="7" class="empty">No se encontraron entrevistas con esa búsqueda.</td></tr>'
                : '<tr><td colspan="7" class="empty">Todavía no hay entrevistas registradas.</td></tr>';
            actualizarSeleccionEntrevistas();
            return;
        }
        tbody.innerHTML = data.map((it) => `
            <tr>
                <td style="text-align:center;">
                    <input type="checkbox" class="entrevista-select" value="${Number(it.id_entrevista)}" ${seleccion.has(String(it.id_entrevista)) ? 'checked' : ''} onchange="toggleSeleccion(this)">
                </td>
                <td>
                    <div class="name">${esc(it.nombre_completo)}</div>
                    <div class="muted">DNI ${esc(it.dni)} · ${esc(it.puesto_postula || '')}</div>
                </td>
                <td>${esc(it.fecha_fmt)}</td>
                <td>${esc(it.entrevistador || '-')}</td>
                <td><strong>${esc(it.puntaje_sin_valoracion)}</strong></td>
                <td><strong>${esc(it.puntaje_total)}</strong></td>
                <td style="white-space:nowrap;">
                    <div class="row-actions">
                        <button class="btn btn-outline btn-sm" onclick="toggleDetalle(${Number(it.id_entrevista)})">Ver</button>
                        <button class="btn btn-outline btn-sm" onclick="editarEntrevista(${Number(it.id_entrevista)})">Editar</button>
                        <button class="btn btn-outline btn-sm" title="Convocar" aria-label="Convocar" onclick="convocarEntrevista(${Number(it.id_entrevista)})">&#10004;</button>
                        <button class="btn btn-success btn-sm" onclick="contratarEntrevista(${Number(it.id_entrevista)})">Contratar</button>
                    </div>
                </td>
            </tr>
            <tr class="detail-row" id="detalle-${Number(it.id_entrevista)}">
                <td colspan="7">
                    <div class="detail-box">
                        ${detalle('Peso', it.peso ? it.peso + ' kg' : '')}
                        ${detalle('Altura', it.altura ? it.altura + ' cm' : '')}
                        ${detalle('Relación peso/altura', it.relacion_peso_altura)}
                        ${detalle('Apariencia/vestimenta', it.apariencia_vestimenta)}
                        ${detalle('Modulación y habla', it.modulacion_habla)}
                        ${detalle('Estado civil', it.estado_civil)}
                        ${detalle('Hijos', it.hijos)}
                        ${detalle('Domicilio', it.domicilio)}
                        ${detalle('Vehículo', it.tiene_vehiculo === 'si' ? (it.vehiculo || 'Si') : siNo(it.tiene_vehiculo))}
                        ${detalle('Familiares en la empresa', it.tiene_familiares === 'si' ? (it.familiares || 'Si') : siNo(it.tiene_familiares))}
                        ${detalle('Curso vigilador declarado', siNo(it.curso_habilitante))}
                        ${detalle('Curso vigilador provincial verificado', siNo(it.curso_vigilador_verificado))}
                        ${detalle('Título secundario', siNo(it.titulo_secundario))}
                        ${detalle('Licencia de conducir', it.tiene_licencia === 'si' ? (it.tipo_licencia || 'Si') : siNo(it.tiene_licencia))}
                        ${detalle('Último trabajo en rel. dep.', fmtFecha(it.fecha_ultimo_trabajo))}
                        ${detalle('Punto +6 meses', it.punto_ultimo_trabajo == 1 ? 'Si (+1)' : 'No')}
                        ${detalle('Punto vehículo', it.tiene_vehiculo === 'si' ? 'Si (+1)' : 'No')}
                        ${detalle('Punto familiares', it.tiene_familiares === 'si' ? 'Si (-1)' : 'No')}
                        ${detalle('Valoración personal', it.valoracion_personal)}
                        ${detalle('Comentario', it.valoracion_texto)}
                        ${detalle('Teléfono', it.telefono)}
                        ${detalle('Email', it.email)}
                        ${detalle('Localidad', it.localidad_residencia)}
                    </div>
                </td>
            </tr>`).join('');
        actualizarSeleccionEntrevistas();
    } catch (e) {
        if (id !== cargaEntrevistasId) return;
        estadoBusqueda.textContent = '';
        counter.textContent = '';
        document.getElementById('paginadorEntrevistas').innerHTML = '';
        tbody.innerHTML = `<tr><td colspan="7" class="empty" style="color:var(--danger);">${esc(e.message)}</td></tr>`;
    }
}

function toggleDetalle(id) {
    const row = document.getElementById('detalle-' + id);
    if (row) row.classList.toggle('open');
}

function editarEntrevista(id) {
    const it = entrevistasData.find((item) => Number(item.id_entrevista) === id);
    if (!it) return;

    err.classList.remove('show');
    ok.classList.remove('show');
    form.reset();

    document.getElementById('entrevista_id').value = it.id_entrevista;
    document.getElementById('postulante_id').value = it.postulante_id || '';
    document.getElementById('postulanteElegido').textContent = `Editando entrevista de ${it.nombre_completo} (DNI ${it.dni})`;
    document.getElementById('btnBuscarPostulante').disabled = true;

    const box = document.getElementById('datosPostulante');
    box.style.display = 'grid';
    box.innerHTML = [
        ['Nombre', it.nombre_completo],
        ['DNI', it.dni],
        ['Fecha de nacimiento', fmtFecha(it.fecha_nacimiento)],
        ['Género', generoLabel(it.genero)],
        ['Teléfono', it.telefono],
        ['Email', it.email],
        ['Localidad', it.localidad_residencia],
        ['Puesto', it.puesto_postula],
        ['Disponibilidad', it.disponibilidad_horaria],
        ['Experiencia en seguridad', siNo(it.experiencia_seguridad)],
        ['Curso habilitante', siNo(it.curso_habilitante)],
        ['Credencial vigente', siNo(it.credencial_vigente)],
        ['Fue parte de Track', siNo(it.parte_track_seguridad)],
        ['Monotributista', siNo(it.monotributista)],
    ].map(([label, value]) => `
        <div class="detail-item">
            <div class="detail-label">${esc(label)}</div>
            <div class="detail-value">${esc(value) || '-'}</div>
        </div>`).join('');

    set('peso', it.peso);
    set('altura', it.altura);
    set('relacion_peso_altura', it.relacion_peso_altura);
    set('apariencia_vestimenta', it.apariencia_vestimenta);
    set('modulacion_habla', it.modulacion_habla);
    set('estado_civil', it.estado_civil);
    set('hijos', it.hijos);
    set('fecha_ultimo_trabajo', it.fecha_ultimo_trabajo);
    set('tiene_vehiculo', it.tiene_vehiculo);
    toggleVehiculo();
    set('vehiculo', it.vehiculo);
    set('tiene_familiares', it.tiene_familiares);
    toggleFamiliares();
    set('familiares', it.familiares);
    set('curso_vigilador_verificado', it.curso_vigilador_verificado);
    set('titulo_secundario', it.titulo_secundario);
    set('tiene_licencia', it.tiene_licencia);
    toggleLicencia();
    set('tipo_licencia', it.tipo_licencia);
    cursoDeclarado = it.curso_habilitante || '';
    actualizarHintCurso();
    set('domicilio', it.domicilio);
    set('valoracion_personal', it.valoracion_personal);
    set('valoracion_texto', it.valoracion_texto);
    actualizarPuntajes();

    document.getElementById('btnGuardar').textContent = 'Actualizar entrevista';
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

async function contratarEntrevista(id) {
    if (!confirm('¿Marcar esta entrevista como contratada? Pasará a la página Contratados.')) return;
    try {
        const res = await fetch('api/contratar_entrevista.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar la entrevista.');
        showOk('Entrevista marcada como contratada. Ahora figura en la página Contratados.');
        seleccion.delete(String(id));
        cargarEntrevistas();
    } catch (e) {
        showError(e.message);
    }
}

async function convocarEntrevista(id) {
    if (!confirm('¿Marcar a este postulante como convocado? Pasará a la página Convocados.')) return;
    try {
        const res = await fetch('api/convocar_entrevista.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar la entrevista.');
        showOk('Postulante convocado. Ahora figura en la página Convocados.');
        seleccion.delete(String(id));
        cargarEntrevistas();
    } catch (e) {
        showError(e.message);
    }
}

function detalle(label, value) {
    return `
        <div class="detail-item">
            <div class="detail-label">${esc(label)}</div>
            <div class="detail-value">${esc(value) || '-'}</div>
        </div>`;
}

// ---- Utilidades -------------------------------------------
function field(id) {
    return document.getElementById(id).value.trim();
}

function set(id, v) {
    document.getElementById(id).value = v ?? '';
}

function generoLabel(g) {
    if (g === '1') return 'Masculino';
    if (g === '2') return 'Femenino';
    return g || '';
}

function siNo(v) {
    return v === 'si' ? 'Si' : (v === 'no' ? 'No' : '');
}

function fmtFecha(fecha) {
    if (!fecha) return '';
    const partes = String(fecha).split('-');
    return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : String(fecha);
}

function esc(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showError(msg) {
    document.getElementById('msgErrorText').textContent = msg;
    err.classList.add('show');
    ok.classList.remove('show');
    err.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function showOk(msg) {
    document.getElementById('msgOkText').textContent = msg;
    ok.classList.add('show');
    err.classList.remove('show');
    ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
</script>
</body>
</html>
