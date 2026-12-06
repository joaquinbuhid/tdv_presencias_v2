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
    <title>TDV - Postulantes</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css?v=20261020">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        .page-shell { max-width: 1400px; margin: 0 auto; padding: 1.2rem 1rem 2rem; }
        .page-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .page-title { font-size:1.25rem; color:var(--primary); margin:0; }
        .panel { background:var(--card); border-radius:10px; box-shadow:var(--shadow); padding:1rem; margin-bottom:1rem; }
        .filters {
            display:grid;
            grid-template-columns: 1.5fr repeat(3, minmax(130px, 1fr));
            gap:.75rem;
            align-items:end;
        }
        .filters .form-group { margin-bottom:0; }
        .filters label { font-size:.82rem; color:var(--text-muted); }
        .filters input,
        .filters select { font-size:.95rem; padding:.7rem .8rem; border-radius:8px; }
        .filter-actions { display:flex; gap:.5rem; justify-content:flex-end; align-items:end; flex-wrap:wrap; grid-column:1 / -1; }
        .row-actions { display:flex; gap:.45rem; align-items:center; flex-wrap:nowrap; }
        .col-actions {
            position:sticky; right:0; z-index:1;
            white-space:nowrap; text-align:right;
            box-shadow:-8px 0 10px -8px rgba(0,0,0,.25);
        }
        thead .col-actions { background:var(--primary); }
        tbody .col-actions { background:var(--card); }
        tbody tr:hover .col-actions { background:#fafafa; }

        .table-wrap { overflow-x:auto; background:var(--card); border-radius:10px; box-shadow:var(--shadow); }
        table { width:100%; border-collapse:collapse; min-width:1200px; }
        th {
            background:var(--primary);
            color:#fff;
            text-align:left;
            padding:.75rem .8rem;
            font-size:.82rem;
            white-space:nowrap;
        }
        td {
            padding:.75rem .8rem;
            border-bottom:1px solid var(--border);
            font-size:.86rem;
            vertical-align:top;
        }
        tr:hover td { background:#fafafa; }
        .name { font-weight:700; color:var(--text); }
        .muted { color:var(--text-muted); font-size:.78rem; }
        .pill {
            display:inline-flex;
            align-items:center;
            border-radius:999px;
            padding:.18rem .55rem;
            font-size:.74rem;
            font-weight:700;
            white-space:nowrap;
        }
        .pill-si { background:#eafaf1; color:#1e8449; }
        .pill-no { background:#fdecea; color:#c0392b; }
        .pill-info { background:#ebf5fb; color:#1a5276; }
        .detail-row { display:none; }
        .detail-row.open { display:table-row; }
        .detail-box {
            display:grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap:.7rem;
            padding:.35rem 0;
        }
        .detail-item { background:var(--bg); border-radius:8px; padding:.65rem .75rem; }
        .detail-label { color:var(--text-muted); font-size:.72rem; font-weight:700; text-transform:uppercase; margin-bottom:.2rem; }
        .detail-value { color:var(--text); font-size:.86rem; word-break:break-word; }
        .empty { text-align:center; color:var(--text-muted); padding:2rem; }
        .counter { color:var(--text-muted); font-size:.88rem; }
        .ia-badge { display:inline-flex; align-items:center; justify-content:center; min-width:2.6rem;
            border-radius:8px; padding:.25rem .5rem; font-weight:800; font-size:.9rem; }
        .ia-alto { background:#eafaf1; color:#1e8449; }
        .ia-medio { background:#fef9e7; color:#9a7d0a; }
        .ia-bajo { background:#fdecea; color:#c0392b; }
        .ia-gris { background:var(--bg); color:var(--text-muted); font-size:.72rem; font-weight:700; }
        .ia-box { grid-column:1 / -1; background:var(--bg); border-radius:8px; padding:.8rem .9rem; }
        .ia-head { display:flex; justify-content:flex-start; align-items:center; gap:.8rem; flex-wrap:wrap; margin-bottom:.6rem; }
        .ia-crit { display:grid; grid-template-columns: 210px 120px 1fr; gap:.6rem; align-items:center;
            padding:.35rem 0; border-top:1px solid var(--border); font-size:.83rem; }
        .ia-bar { height:8px; background:#e5e8e8; border-radius:4px; overflow:hidden; }
        .ia-bar span { display:block; height:100%; background:var(--primary); }
        .ia-alertas { margin:.5rem 0 0; padding-left:1.1rem; color:#9a7d0a; font-size:.82rem; }
        .ia-progreso { display:none; align-items:center; gap:.8rem; justify-content:space-between;
            background:#f4ecf7; border:1px solid #d7bde2; color:#5b2c6f; padding:.7rem 1.1rem; border-radius:10px; margin-bottom:1rem; }
        @media (max-width: 900px) {
            .ia-crit { grid-template-columns: 1fr 100px; }
            .ia-crit .ia-evid { grid-column:1 / -1; }
            .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .filter-actions { justify-content:flex-start; }
            .detail-box { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 580px) {
            .filters { grid-template-columns: 1fr; }
            .detail-box { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="page-shell">
    <div class="page-head">
        <h1 class="page-title">Postulantes</h1>
        <span class="counter" id="counter">Cargando...</span>
    </div>

    <section class="panel">
        <form class="filters" id="formFiltros">
            <div class="form-group">
                <label for="q">Busqueda</label>
                <input type="text" id="q" placeholder="Nombre, DNI, email, telefono, localidad o puesto">
            </div>
            <div class="form-group">
                <label for="experiencia_seguridad">Experiencia</label>
                <select id="experiencia_seguridad">
                    <option value="">Todas</option>
                    <option value="si">Si</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="form-group">
                <label for="curso_habilitante">Curso</label>
                <select id="curso_habilitante">
                    <option value="">Todos</option>
                    <option value="si">Si</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="form-group">
                <label for="credencial_vigente">Credencial</label>
                <select id="credencial_vigente">
                    <option value="">Todas</option>
                    <option value="si">Si</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="form-group">
                <label for="disponibilidad_horaria">Disponibilidad</label>
                <select id="disponibilidad_horaria">
                    <option value="">Todas</option>
                    <option>Full Time</option>
                    <option>Turno Diurno</option>
                    <option>Turno Nocturno</option>
                    <option>Rotativos</option>
                </select>
            </div>
            <div class="form-group">
                <label for="genero">Género</label>
                <select id="genero">
                    <option value="">Todos</option>
                    <option value="1">Masculino</option>
                    <option value="2">Femenino</option>
                    <option value="vacio">No especificado</option>
                </select>
            </div>
            <div class="form-group">
                <label for="parte_track_seguridad">Fue parte</label>
                <select id="parte_track_seguridad">
                    <option value="">Todos</option>
                    <option value="si">Si</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="form-group">
                <label for="monotributista">Monotributista</label>
                <select id="monotributista">
                    <option value="">Todos</option>
                    <option value="si">Sí</option>
                    <option value="no">No</option>
                </select>
            </div>
            <div class="form-group">
                <label for="tiene_baja">Documento baja</label>
                <select id="tiene_baja">
                    <option value="">Todos</option>
                    <option value="si">Con baja</option>
                    <option value="no">Sin baja</option>
                </select>
            </div>
            <div class="form-group">
                <label for="puesto_postula">Puesto</label>
                <input type="text" id="puesto_postula" placeholder="Ej: Vigilador">
            </div>
            <div class="form-group">
                <label for="edad_desde">Edad desde</label>
                <input type="number" id="edad_desde" min="0" placeholder="Min">
            </div>
            <div class="form-group">
                <label for="edad_hasta">Edad hasta</label>
                <input type="number" id="edad_hasta" min="0" placeholder="Max">
            </div>
            <div class="form-group">
                <label for="desde">Desde</label>
                <input type="date" id="desde">
            </div>
            <div class="form-group">
                <label for="hasta">Hasta</label>
                <input type="date" id="hasta">
            </div>
            <div class="form-group">
                <label for="ia">Puntaje IA</label>
                <select id="ia">
                    <option value="">Todos</option>
                    <option value="evaluado">Con puntaje</option>
                    <option value="pendiente">Sin evaluar</option>
                    <option value="sin_puntaje">No se pudo evaluar</option>
                </select>
            </div>
            <div class="form-group">
                <label for="puntaje_min">Puntaje mínimo</label>
                <input type="number" id="puntaje_min" min="0" max="100" placeholder="0 a 100">
            </div>
            <div class="form-group">
                <label for="orden">Ordenar por</label>
                <select id="orden">
                    <option value="">Más recientes</option>
                    <option value="puntaje">Mayor puntaje IA</option>
                </select>
            </div>
            <div class="filter-actions">
                <button type="button" class="btn btn-outline btn-sm" id="btnEvaluarPendientes" title="Evalúa con IA los CV de los postulantes sin evaluar que coinciden con los filtros">Analizar pendientes con IA</button>
                <a class="btn btn-primary btn-sm" href="https://postulaciones.tdvsrl.com" target="_blank" rel="noopener">+ Agregar</a>
                <button type="button" class="btn btn-outline btn-sm" id="btnLimpiar">Limpiar</button>
                <button type="button" class="btn btn-outline btn-sm" id="btnExcel">Excel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnBuscar">Filtrar</button>
            </div>
        </form>
    </section>

    <div class="ia-progreso" id="iaProgreso">
        <span id="iaProgresoTexto">Evaluando...</span>
        <button type="button" class="btn btn-outline btn-sm" id="btnIaCancelar">Detener</button>
    </div>

    <div class="panel" id="bulkActionsBar" style="display:none; justify-content:space-between; align-items:center; background:#ebf5fb; border:1px solid #aed6f1; padding:.8rem 1.2rem; margin-bottom:1rem; border-radius:10px;">
        <span style="font-weight:600; color:#1a5276;" id="bulkCountText">0 seleccionados</span>
        <div style="display:flex; gap:.5rem;">
            <button type="button" class="btn btn-primary btn-sm" id="btnBulkIa" style="background:#8e44ad; border-color:#8e44ad;">Análisis con IA</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnBulkEmail" style="background:#3498db; border-color:#3498db;">✉️ Enviar Email</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnBulkExcel" style="background:#27ae60; border-color:#27ae60;">🟢 Exportar Excel</button>
            <button type="button" class="btn btn-danger btn-sm" id="btnBulkDelete">🔴 Eliminar seleccionados</button>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;"><input type="checkbox" id="selectAll"></th>
                    <th>Postulante</th>
                    <th title="Puntaje de mérito calculado por IA a partir del CV (0 a 100)">Puntaje IA</th>
                    <th>Contacto</th>
                    <th>Localidad</th>
                    <th>Puesto</th>
                    <th>Disponibilidad</th>
                    <th>Experiencia</th>
                    <th>Curso</th>
                    <th>Credencial</th>
                    <th>Registro</th>
                    <th class="col-actions">Acciones</th>
                </tr>
            </thead>
            <tbody id="tbody">
                <tr><td colspan="12" class="empty">Cargando postulantes...</td></tr>
            </tbody>
        </table>
    </div>
    <div id="paginador"></div>
</main>

<script src="../js/paginador.js"></script>
<script>
const form = document.getElementById('formFiltros');
// Selección guardada entre páginas.
const seleccion = new Set();
let paginaActual = 1;
const POR_PAGINA = 50;
const tbody = document.getElementById('tbody');
const counter = document.getElementById('counter');
const POSTULANTES_UPLOAD_URL = 'https://postulaciones.tdvsrl.com/uploads/';

document.addEventListener('DOMContentLoaded', () => cargar());
form.addEventListener('submit', (e) => {
    e.preventDefault();
    seleccion.clear();
    cargar(1);
});
document.getElementById('btnLimpiar').addEventListener('click', () => {
    form.reset();
    seleccion.clear();
    cargar(1);
});
document.getElementById('btnExcel').addEventListener('click', () => {
    const query = paramsFiltros().toString();
    window.location.href = 'api/export_postulantes_excel.php' + (query ? '?' + query : '');
});

function valor(id) {
    return document.getElementById(id).value.trim();
}

async function cargar(pagina = paginaActual) {
    tbody.innerHTML = '<tr><td colspan="12" class="empty">Cargando postulantes...</td></tr>';
    counter.textContent = 'Cargando...';
    document.getElementById('selectAll').checked = false;
    actualizarSeleccion();

    const params = paramsFiltros();
    params.set('page', pagina);
    params.set('per_page', POR_PAGINA);

    try {
        const res = await fetch('api/get_postulantes.php?' + params.toString());
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Error al cargar postulantes');
        paginaActual = data.page;
        render(data.items, data.total);
        actualizarSeleccion();
        renderPaginador(document.getElementById('paginador'), data, (p) => {
            cargar(p);
            window.scrollTo({ top: document.querySelector('.table-wrap').offsetTop, behavior: 'smooth' });
        });
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="12" class="empty" style="color:var(--danger);">${esc(e.message)}</td></tr>`;
        counter.textContent = 'Error';
    }
}

function paramsFiltros() {
    const params = new URLSearchParams();
    ['q', 'experiencia_seguridad', 'curso_habilitante', 'credencial_vigente', 'disponibilidad_horaria', 'parte_track_seguridad', 'puesto_postula', 'edad_desde', 'edad_hasta', 'genero', 'desde', 'hasta', 'monotributista', 'tiene_baja', 'ia', 'puntaje_min', 'orden'].forEach(id => {
        const v = valor(id);
        if (v) params.set(id, v);
    });
    return params;
}

function render(items, total = items.length) {
    counter.textContent = `${total} postulante${total === 1 ? '' : 's'}`;
    if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="12" class="empty">No hay postulantes para esos filtros.</td></tr>';
        return;
    }

    tbody.innerHTML = items.map((p) => {
        const adjunto = renderAdjunto(p.archivo_adjunto);
        const genLabel = p.genero && p.genero !== 'No especificado' ? ` - ${esc(p.genero)}` : '';
        return `
            <tr>
                <td style="text-align: center; vertical-align: middle;">
                    <input type="checkbox" class="postulante-select" value="${Number(p.id)}" ${seleccion.has(String(p.id)) ? 'checked' : ''} onclick="toggleSeleccion(this)">
                </td>
                <td>
                    <div class="name">${esc(p.nombre_completo)}</div>
                    <div class="muted">DNI ${esc(p.dni)} - Nac. ${fmtFecha(p.fecha_nacimiento)}${p.edad ? ` (${esc(p.edad)} años)` : ''}${genLabel}</div>
                </td>
                <td id="ia-celda-${Number(p.id)}" style="vertical-align:middle;">${renderIaCelda(p)}</td>
                <td>
                    <div>${esc(p.telefono)}</div>
                    <div class="muted">${esc(p.email)}</div>
                </td>
                <td>${esc(p.localidad_residencia)}</td>
                <td>${esc(p.puesto_postula)}</td>
                <td><span class="pill pill-info">${esc(p.disponibilidad_horaria)}</span></td>
                <td>${pillSiNo(p.experiencia_seguridad)}</td>
                <td>${pillSiNo(p.curso_habilitante)}</td>
                <td>${pillSiNo(p.credencial_vigente)}</td>
                <td>${esc(p.fecha_registro_fmt || '')}</td>
                <td class="col-actions">
                    <div class="row-actions">
                        <button class="btn btn-outline btn-sm" id="ia-btn-${Number(p.id)}" onclick="evaluarUno(${Number(p.id)})">Análisis con IA</button>
                        <button class="btn btn-outline btn-sm" onclick="toggleDetalle(${Number(p.id)})">Ver</button>
                        <button class="btn btn-danger btn-sm" onclick="eliminarPostulante(${Number(p.id)})">Eliminar</button>
                    </div>
                </td>
            </tr>
            <tr class="detail-row" id="detalle-${Number(p.id)}">
                <td colspan="12">
                    <div class="detail-box">
                        <div class="detail-item">
                            <div class="detail-label">Fue parte de Track</div>
                            <div class="detail-value">${pillSiNo(p.parte_track_seguridad)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Monotributista</div>
                            <div class="detail-value">${pillSiNo(p.monotributista)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Archivo adjunto</div>
                            <div class="detail-value">${adjunto}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Documento baja</div>
                            <div class="detail-value">${renderAdjunto(p.baja_adjunta)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">${esc(p.email)}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Telefono</div>
                            <div class="detail-value">${esc(p.telefono)}</div>
                        </div>
                        <div class="ia-box" id="ia-detalle-${Number(p.id)}">${renderIaDetalle(p)}</div>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

// ---------- Puntaje IA ----------
const iaFila = {}; // última fila conocida de cada postulante (para restaurar si falla)
const IA_ESTADOS = {
    sin_cv: 'Sin CV',
    no_soportado: 'Formato no soportado',
    revisar: 'Revisar a mano',
    error: 'Error',
};

function iaDatos(p) {
    let detalle = p.ia_detalle;
    if (typeof detalle === 'string') {
        try { detalle = JSON.parse(detalle); } catch (e) { detalle = null; }
    }
    return {
        puntaje: p.ia_puntaje == null ? null : Number(p.ia_puntaje),
        estado: p.ia_estado || null,
        resumen: p.ia_resumen || '',
        detalle: detalle || null,
        error: p.ia_error || '',
        evaluado_en: p.ia_evaluado_en || '',
    };
}

function claseIa(puntaje) {
    if (puntaje >= 70) return 'ia-alto';
    if (puntaje >= 40) return 'ia-medio';
    return 'ia-bajo';
}

function renderIaCelda(p) {
    const d = iaDatos(p);
    iaFila[p.id] = p;
    if (d.puntaje != null) {
        return `<span class="ia-badge ${claseIa(d.puntaje)}" title="${escAttr(d.resumen)}">${d.puntaje}</span>`;
    }
    if (d.estado) {
        return `<span class="ia-badge ia-gris" >${esc(IA_ESTADOS[d.estado] || d.estado)}</span>`;
    }
    return '<span class="muted">Sin analizar</span>';
}

function renderIaDetalle(p) {
    const d = iaDatos(p);
    const id = Number(p.id);
    const boton = `<button class="btn btn-outline btn-sm" onclick="evaluarUno(${id})">${d.estado ? 'Volver a analizar' : 'Análisis con IA'}</button>`;
    if (!d.estado) {
        return `<div class="ia-head"><div class="detail-label" style="margin:0;">Puntaje IA</div>${boton}</div>
                <div class="muted">Todavía no se evaluó el CV.</div>`;
    }
    if (d.puntaje == null && !d.detalle) {
        return `<div class="ia-head"><div class="detail-label" style="margin:0;">Puntaje IA</div>${boton}</div>
                <div class="muted">${esc(IA_ESTADOS[d.estado] || d.estado)}</div>`;
    }
    // Los criterios en 0 no se muestran. Los puntos extra (formación militar) van primero.
    const crit = (d.detalle && d.detalle.criterios ? Object.values(d.detalle.criterios) : [])
        .filter(c => Number(c.puntaje) > 0);
    crit.sort((a, b) => (b.extra ? 1 : 0) - (a.extra ? 1 : 0) || b.peso - a.peso);
    const filas = crit.map(c => `
        <div class="ia-crit">
            <div><strong>${esc(c.nombre)}</strong></div>
            <div style="display:flex; align-items:center; gap:.4rem;">
                <div class="ia-bar" style="flex:1;"><span style="width:${Number(c.puntaje) * 10}%;"></span></div>
                <strong>${Number(c.puntaje)}/10</strong>
            </div>
            <div class="ia-evid">${esc(c.evidencia)}</div>
        </div>`).join('');
    const alertas = d.detalle && d.detalle.alertas && d.detalle.alertas.length
        ? `<ul class="ia-alertas">${d.detalle.alertas.map(a => `<li>⚠️ ${esc(a)}</li>`).join('')}</ul>` : '';
    const total = d.puntaje != null
        ? `<span class="ia-badge ${claseIa(d.puntaje)}">${d.puntaje}/100</span>`
        : `<span class="ia-badge ia-gris">${esc(IA_ESTADOS[d.estado] || d.estado)}</span>`;
    return `
        <div class="ia-head">
            <div style="display:flex; align-items:center; gap:.6rem;">
                <div class="detail-label" style="margin:0;">Puntaje IA</div>${total}
                <span class="muted">Analizado ${esc(d.evaluado_en)}</span>
            </div>
            ${boton}
        </div>
        ${d.resumen ? `<div style="margin-bottom:.5rem;">${esc(d.resumen)}</div>` : ''}
        ${filas}
        ${alertas}`;
}

let iaCancelado = false;

async function evaluarId(id) {
    const res = await fetch('api/evaluar_postulante_ia.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
    });
    if (res.status === 401) { location.href = '../index.php'; throw new Error('Sesión vencida'); }
    let data;
    try { data = await res.json(); } catch (e) { throw new Error('Respuesta inválida del servidor (HTTP ' + res.status + ')'); }
    if (!res.ok) throw new Error(data.error || 'No se pudo evaluar');
    return data;
}

function aplicarResultado(id, data) {
    // Un error no pisa un análisis anterior que salió bien (el servidor tampoco lo pisa).
    const previo = iaFila[id];
    if (data.estado === 'error' && previo && ['ok', 'revisar'].includes(previo.ia_estado)) {
        const celda = document.getElementById('ia-celda-' + id);
        if (celda) celda.innerHTML = renderIaCelda(previo);
        return;
    }
    const p = {
        id,
        ia_puntaje: data.puntaje ?? null,
        ia_estado: data.estado || 'error',
        ia_resumen: data.resumen || '',
        ia_detalle: data.detalle || null,
        ia_error: data.error || '',
        ia_evaluado_en: new Date().toLocaleString('es-AR', { dateStyle: 'short', timeStyle: 'short' }),
    };
    const celda = document.getElementById('ia-celda-' + id);
    if (celda) celda.innerHTML = renderIaCelda(p);
    const det = document.getElementById('ia-detalle-' + id);
    if (det) det.innerHTML = renderIaDetalle(p);
}

async function evaluarUno(id) {
    const celda = document.getElementById('ia-celda-' + id);
    const btn = document.getElementById('ia-btn-' + id);
    if (btn) { btn.disabled = true; btn.textContent = 'Analizando...'; }
    if (celda) celda.innerHTML = '<span class="muted">Leyendo CV...</span>';
    try {
        const data = await evaluarId(id);
        aplicarResultado(id, data);
        if (data.estado === 'error') alert('Error');
    } catch (e) {
        if (celda) celda.innerHTML = renderIaCelda(iaFila[id] || { id });
        alert('Error');
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Análisis con IA'; }
    }
}

async function evaluarLote(ids) {
    if (!ids.length) { alert('No hay postulantes para evaluar.'); return; }
    if (!confirm(`Se van a evaluar ${ids.length} CV con IA (tarda unos segundos cada uno). ¿Continuar?`)) return;

    const barra = document.getElementById('iaProgreso');
    const texto = document.getElementById('iaProgresoTexto');
    iaCancelado = false;
    barra.style.display = 'flex';
    let ok = 0, fallidos = 0;
    for (let i = 0; i < ids.length && !iaCancelado; i++) {
        texto.textContent = `Analizando ${i + 1} de ${ids.length}... (${ok} con puntaje, ${fallidos} sin puntaje)`;
        const id = Number(ids[i]);
        try {
            const data = await evaluarId(id);
            aplicarResultado(id, data);
            if (data.puntaje != null) ok++; else fallidos++;
        } catch (e) {
            fallidos++;
            if (/ANTHROPIC_API_KEY|migración|Sesión/.test(e.message)) { alert('Error'); break; }
        }
    }
    texto.textContent = `${iaCancelado ? 'Detenido' : 'Listo'}: ${ok} con puntaje, ${fallidos} sin puntaje.`;
    setTimeout(() => { barra.style.display = 'none'; cargar(); }, 2500);
}

document.getElementById('btnIaCancelar').addEventListener('click', () => { iaCancelado = true; });

document.getElementById('btnBulkIa').addEventListener('click', () => evaluarLote(idsSeleccionados()));

document.getElementById('btnEvaluarPendientes').addEventListener('click', async () => {
    const params = paramsFiltros();
    params.set('ia', 'pendiente');
    params.set('solo_ids', '1');
    try {
        const res = await fetch('api/get_postulantes.php?' + params.toString());
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Error buscando pendientes');
        evaluarLote(data.ids || []);
    } catch (e) {
        alert('Error');
    }
});

function toggleDetalle(id) {
    const row = document.getElementById('detalle-' + id);
    if (row) row.classList.toggle('open');
}

async function eliminarPostulante(id) {
    if (!confirm('Eliminar este postulante?')) return;

    try {
        const res = await fetch('api/eliminar_postulante.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'No se pudo eliminar el postulante.');
        }
        seleccion.delete(String(id));
        cargar();
    } catch (e) {
        alert(e.message);
    }
}

function pillSiNo(v) {
    const ok = v === 'si';
    return `<span class="pill ${ok ? 'pill-si' : 'pill-no'}">${ok ? 'Si' : 'No'}</span>`;
}

function renderAdjunto(path) {
    if (!path) return '<span class="muted">Sin archivo</span>';
    const url = archivoUrl(path);
    const texto = esc(nombreArchivo(path));
    return `<a href="${escAttr(url)}" target="_blank" rel="noopener">${texto}</a>`;
}

function archivoUrl(path) {
    if (/^https?:\/\//i.test(path)) return path;
    return POSTULANTES_UPLOAD_URL + encodeURIComponent(nombreArchivo(path));
}

function nombreArchivo(path) {
    return String(path).replace(/\\/g, '/').split('/').pop();
}

function fmtFecha(fecha) {
    if (!fecha) return '-';
    const partes = fecha.split('-');
    return partes.length === 3 ? `${partes[2]}/${partes[1]}/${partes[0]}` : esc(fecha);
}

function esc(s) {
    if (s == null) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function escAttr(s) {
    return esc(s).replace(/'/g, '&#039;');
}

// Toggle select all
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.postulante-select');
    checkboxes.forEach((cb) => {
        cb.checked = this.checked;
        if (cb.checked) seleccion.add(cb.value); else seleccion.delete(cb.value);
    });
    actualizarSeleccion();
});

function toggleSeleccion(cb) {
    if (cb.checked) seleccion.add(cb.value); else seleccion.delete(cb.value);
    actualizarSeleccion();
}

function idsSeleccionados() {
    return Array.from(seleccion);
}

function actualizarSeleccion() {
    const checkboxes = Array.from(document.querySelectorAll('.postulante-select'));
    const marcadosPagina = checkboxes.filter(cb => cb.checked).length;
    const selectAll = document.getElementById('selectAll');

    selectAll.checked = checkboxes.length > 0 && marcadosPagina === checkboxes.length;
    selectAll.indeterminate = marcadosPagina > 0 && marcadosPagina < checkboxes.length;

    const bar = document.getElementById('bulkActionsBar');
    const countText = document.getElementById('bulkCountText');
    const total = seleccion.size;

    if (total > 0) {
        bar.style.display = 'flex';
        countText.textContent = `${total} seleccionado${total === 1 ? '' : 's'}`;
    } else {
        bar.style.display = 'none';
    }
}

// Bulk Excel Export
document.getElementById('btnBulkExcel').addEventListener('click', () => {
    const ids = idsSeleccionados().join(',');
    if (ids) {
        window.location.href = 'api/export_postulantes_excel.php?ids=' + ids;
    }
});

// Bulk Email
document.getElementById('btnBulkEmail').addEventListener('click', () => {
    const ids = idsSeleccionados().join(',');
    if (ids) {
        window.location.href = 'enviar_mails.php?type=postulantes&ids=' + ids;
    }
});

// Bulk Delete
document.getElementById('btnBulkDelete').addEventListener('click', async () => {
    const ids = idsSeleccionados();
    if (ids.length === 0) return;
    
    if (!confirm(`¿Eliminar en lote los ${ids.length} postulantes seleccionados?`)) return;

    try {
        const res = await fetch('api/eliminar_postulantes_lote.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) {
            throw new Error(data.error || 'No se pudieron eliminar los postulantes.');
        }
        document.getElementById('selectAll').checked = false;
        seleccion.clear();
        cargar();
    } catch (e) {
        alert(e.message);
    }
});
</script>
</body>
</html>
