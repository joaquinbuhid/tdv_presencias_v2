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
    <title>TDV - Convocados</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css?v=20261020">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        .page-shell { max-width: 1200px; margin: 0 auto; padding: 1.2rem 1rem 2rem; }
        .page-head { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
        .page-title { font-size:1.25rem; color:var(--primary); margin:0; }
        .panel { background:var(--card); border-radius:10px; box-shadow:var(--shadow); padding:1rem; margin-bottom:1rem; }
        .section-title { font-size:1rem; color:var(--primary); margin:.2rem 0 1rem; font-weight:700; }

        .detail-box { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:.7rem; margin-top:1rem; }
        .detail-item { background:var(--bg); border-radius:8px; padding:.65rem .75rem; }
        .detail-label { color:var(--text-muted); font-size:.72rem; font-weight:700; text-transform:uppercase; margin-bottom:.2rem; }
        .detail-value { color:var(--text); font-size:.86rem; word-break:break-word; }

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

        @media (max-width: 900px) {
            .detail-box { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 580px) {
            .detail-box { grid-template-columns:1fr; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<main class="page-shell">
    <div class="page-head">
        <h1 class="page-title">Convocados</h1>
    </div>

    <div class="alert alert-danger"  id="msgError" role="alert"><span>&#9888;</span><span id="msgErrorText"></span></div>
    <div class="alert alert-success" id="msgOk" role="alert"><span>&#9989;</span><span id="msgOkText"></span></div>

    <section class="panel">
        <div class="section-title" style="display:flex; justify-content:space-between; align-items:center;">
            <span>Postulantes entrevistados y convocados</span>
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
                    <tr><td colspan="7" class="empty">Cargando convocados...</td></tr>
                </tbody>
            </table>
        </div>
        <div id="paginadorEntrevistas"></div>
    </section>
</main>

<script src="../js/paginador.js"></script>
<script>
const err = document.getElementById('msgError');
const ok = document.getElementById('msgOk');

document.addEventListener('DOMContentLoaded', () => {
    cargarHistorial();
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
    window.location.href = 'api/export_entrevistas_excel.php?estado=convocados' + (ids.length ? '&ids=' + ids.join(',') : '');
}

async function cargarHistorial(pagina = paginaActual) {
    const tbody = document.getElementById('tbodyEntrevistas');
    const counter = document.getElementById('counterEntrevistas');
    try {
        const res = await fetch('api/get_entrevistas.php?estado=convocados&per_page=' + POR_PAGINA + '&page=' + pagina);
        const resp = await res.json();
        if (!res.ok) throw new Error(resp.error || 'Error al cargar');
        paginaActual = resp.page;
        renderPaginador(document.getElementById('paginadorEntrevistas'), resp, (p) => { cargarHistorial(p); window.scrollTo({ top: document.getElementById('tbodyEntrevistas').closest('section').offsetTop, behavior: 'smooth' }); });
        const data = resp.items;
        counter.textContent = `${resp.total} convocado${resp.total === 1 ? '' : 's'}`;
        if (!data.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty">Todavía no hay postulantes convocados.</td></tr>';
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
                        <button class="btn btn-outline btn-sm" onclick="devolverEntrevista(${Number(it.id_entrevista)})">Devolver</button>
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
        tbody.innerHTML = `<tr><td colspan="7" class="empty" style="color:var(--danger);">${esc(e.message)}</td></tr>`;
    }
}

function toggleDetalle(id) {
    const row = document.getElementById('detalle-' + id);
    if (row) row.classList.toggle('open');
}

async function devolverEntrevista(id) {
    if (!confirm('¿Quitar a este postulante de Convocados? Volverá a la lista de Entrevistas.')) return;
    try {
        const res = await fetch('api/convocar_entrevista.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, convocado: 0 }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar la entrevista.');
        showOk('El postulante volvió a la lista de Entrevistas.');
        seleccion.delete(String(id));
        cargarHistorial();
    } catch (e) {
        showError(e.message);
    }
}

async function contratarEntrevista(id) {
    if (!confirm('¿Marcar a este postulante como contratado? Pasará a la página Contratados.')) return;
    try {
        const res = await fetch('api/contratar_entrevista.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        if (!res.ok || !data.success) throw new Error(data.error || 'No se pudo actualizar la entrevista.');
        showOk('Postulante contratado. Ahora figura en la página Contratados.');
        seleccion.delete(String(id));
        cargarHistorial();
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
