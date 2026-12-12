<?php
require_once __DIR__ . '/auth.php';
requireBackofficePage();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TDV - Vehículos</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/admin.css?v=20261020">
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <style>
        .data-table { width:100%;border-collapse:collapse;font-size:.88rem; }
        .data-table th { background:var(--primary);color:#fff;padding:.65rem .9rem;text-align:left;font-weight:600;white-space:nowrap; }
        .data-table td { padding:.65rem .9rem;border-bottom:1px solid var(--bg);vertical-align:middle; }
        .data-table tr.clickable { cursor:pointer; }
        .data-table tr:hover td { background:#f7f9fc; }
        .data-table .muted { color:var(--text-muted);font-size:.8rem; }
        .obs-cell { max-width:320px;white-space:pre-line; }

        .section-header { display:flex;align-items:center;justify-content:space-between;gap:.8rem;flex-wrap:wrap;margin-bottom:.8rem; }
        .section-title { font-size:1rem;font-weight:700;color:var(--primary); }

        .filtros { display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end;margin-bottom:1rem; }
        .filtros label { font-size:.78rem;margin-bottom:.2rem;color:var(--text-muted); }
        .filtros input, .filtros select { padding:.45rem .6rem;font-size:.88rem;border-width:1.5px;width:auto; }

        .pill { border-radius:20px;padding:.15rem .65rem;font-size:.78rem;font-weight:700;white-space:nowrap;display:inline-block; }
        .pill-entrega   { background:#ebf5fb;color:#1a5276; }
        .pill-recepcion { background:#f4ecf7;color:#6c3483; }
        .pill-bueno   { background:#eafaf1;color:#1e8449; }
        .pill-regular { background:#fef9e7;color:#9a7d0a; }
        .pill-malo    { background:#fdecea;color:#c0392b; }
        .pill-nd      { background:#f0f2f5;color:var(--text-muted); }
        .pill-baja    { background:#f0f2f5;color:var(--text-muted); }
        .pill-tramite { background:#fef5e7;color:#b9770e; }

        .venc-ok   { color:var(--text); }
        .venc-prox { color:#b9770e;font-weight:700; }
        .venc-mal  { color:#c0392b;font-weight:700; }

        .url-qr { font-family:monospace;font-size:.78rem;word-break:break-all; }
        .btn-copy { background:none;border:1px solid var(--border);border-radius:6px;padding:.15rem .5rem;font-size:.75rem;cursor:pointer;margin-left:.3rem; }

        .modal-overlay { display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:1000;align-items:center;justify-content:center;padding:1rem; }
        .modal-overlay.open { display:flex; }
        .modal { background:#fff;border-radius:var(--radius);box-shadow:0 8px 40px rgba(0,0,0,.25);width:100%;max-width:640px;max-height:90vh;overflow-y:auto;padding:1.8rem; }
        .modal-header { display:flex;align-items:center;justify-content:space-between;margin-bottom:1.2rem; }
        .modal-title { font-size:1.1rem;font-weight:700;color:var(--primary); }
        .modal-close { background:none;border:none;font-size:1.4rem;cursor:pointer;color:var(--text-muted); }
        .modal .form-group { margin-bottom:1rem; }
        .modal label { font-size:.88rem; }
        .modal input, .modal select, .modal textarea { padding:.6rem .8rem;font-size:.95rem; }
        .modal input[type="date"] { width:100%;border:2px solid var(--border);border-radius:10px;outline:none;font-family:inherit;color:var(--text); }
        .form-row { display:grid;grid-template-columns:1fr 1fr;gap:0 1rem; }
        .form-row-3 { display:grid;grid-template-columns:1fr 1fr 1fr;gap:0 1rem; }
        .codigo-preview { font-family:monospace;font-size:1.05rem;font-weight:700;background:var(--bg);border-radius:8px;padding:.55rem .8rem; }
        .field-hint { font-size:.75rem;color:var(--text-muted);margin-top:.25rem; }

        .det-grid { display:grid;grid-template-columns:1fr 1fr;gap:.3rem 1rem;font-size:.9rem;margin-bottom:1rem; }
        .det-grid .k { color:var(--text-muted); }
        .check-list { list-style:none;padding:0;margin:0 0 1rem;columns:2;column-gap:1.2rem;font-size:.88rem; }
        .check-list li { display:flex;justify-content:space-between;gap:.5rem;padding:.3rem 0;border-bottom:1px solid var(--bg);break-inside:avoid; }
        .det-text { background:var(--bg);border-radius:8px;padding:.6rem .8rem;font-size:.9rem;white-space:pre-line;margin-bottom:1rem; }
        .det-fotos { display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.5rem; }
        .det-fotos a { display:block;aspect-ratio:1;border-radius:8px;overflow:hidden;background:var(--bg); }
        .det-fotos img { width:100%;height:100%;object-fit:cover; }
        .det-sub { font-weight:700;font-size:.9rem;margin:.8rem 0 .4rem;color:var(--primary); }

        .mini-fotos { display:flex;gap:.3rem;flex-wrap:wrap;max-width:190px; }
        .mini-fotos img {
            width:44px;height:44px;object-fit:cover;border-radius:6px;cursor:zoom-in;
            border:1px solid var(--border);background:var(--bg);display:block;
        }
        .mini-fotos .mas {
            width:44px;height:44px;border-radius:6px;background:var(--bg);display:flex;
            align-items:center;justify-content:center;font-size:.8rem;font-weight:700;cursor:pointer;
        }
        .det-fotos img { cursor:zoom-in; }

        /* Visor de fotos (pop-up) */
        .lightbox {
            display:none;position:fixed;inset:0;background:rgba(0,0,0,.9);z-index:2000;
            align-items:center;justify-content:center;
        }
        .lightbox.open { display:flex; }
        .lightbox img { max-width:92vw;max-height:84vh;border-radius:8px;box-shadow:0 8px 40px rgba(0,0,0,.5); }
        .lb-btn {
            position:absolute;background:rgba(255,255,255,.15);color:#fff;border:none;cursor:pointer;
            border-radius:50%;width:48px;height:48px;font-size:1.6rem;line-height:1;
        }
        .lb-btn:hover { background:rgba(255,255,255,.3); }
        .lb-cerrar { top:16px;right:16px; }
        .lb-prev { left:16px;top:50%;transform:translateY(-50%); }
        .lb-next { right:16px;top:50%;transform:translateY(-50%); }
        .lb-pie { position:absolute;bottom:16px;left:0;right:0;text-align:center;color:#fff;font-size:.9rem; }
        .lb-pie a { color:#fff;margin-left:.8rem; }

        @media (max-width:700px) {
            .form-row, .form-row-3, .det-grid { grid-template-columns:1fr; }
            .check-list { columns:1; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/nav.php'; ?>

<div style="max-width:1300px;margin:0 auto;padding:1.2rem 1rem 2rem;">

    <div class="alert alert-danger"  id="pageError"   role="alert"><span>&#9888;</span><span id="pageErrorMsg"></span></div>
    <div class="alert alert-success" id="pageSuccess" role="alert"><span>&#9989;</span><span id="pageSuccessMsg"></span></div>
    
    <!-- VEHICULOS -->
    <div class="card" style="overflow-x:auto;">
        <div class="section-header">
            <span class="section-title">&#x1F4CB; Vehículos registrados</span>
            <button class="btn btn-primary btn-sm" onclick="abrirModalVehiculo(0)">+ Registrar vehículo</button>
            <button class="btn btn-outline btn-sm" onclick="copiarTodasUrls()">Copiar URLs para QR</button>
        </div>
        <div id="tablaVeh"></div>
    </div>

    <!-- MOVIMIENTOS -->
    <div class="card" style="overflow-x:auto;">
        <div class="section-header">
            <span class="section-title">&#x1F697; Movimientos de vehículos</span>
        </div>

        <div class="filtros">
            <div><label for="fDesde">Desde</label><input type="date" id="fDesde"></div>
            <div><label for="fHasta">Hasta</label><input type="date" id="fHasta"></div>
            <div><label for="fVehiculo">Vehículo</label>
                <select id="fVehiculo"><option value="">Todos</option></select></div>
            <div><label for="fTipo">Tipo</label>
                <select id="fTipo"><option value="">Entregas y recepciones</option></select></div>
            <button class="btn btn-outline btn-sm" onclick="limpiarFiltros()">Limpiar</button>
        </div>

        <div id="tablaMov">
            <div style="padding:2rem;text-align:center;color:var(--text-muted);">
                <div class="spinner spinner-dark" style="margin:0 auto .8rem;"></div>Cargando...
            </div>
        </div>
    </div>

</div>

<!-- MODAL alta / edicion de vehiculo -->
<div class="modal-overlay" id="modalVehiculo">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="mvTitulo">Registrar vehículo</span>
            <button class="modal-close" onclick="cerrarModal('modalVehiculo')">&#x2715;</button>
        </div>
        <div class="alert alert-danger" id="mvError" role="alert"><span>&#9888;</span><span id="mvErrorMsg"></span></div>

        <form id="formVehiculo" novalidate>
            <input type="hidden" id="vId" value="0">
            <div class="form-row">
                <div class="form-group">
                    <label for="vTipo">Tipo de vehículo <span style="color:var(--danger)">*</span></label>
                    <select id="vTipo"><option value="">— Seleccione —</option></select>
                </div>
                <div class="form-group">
                    <label>Código</label>
                    <div class="codigo-preview" id="vCodigo">—</div>
                    <p class="field-hint" id="vCodigoHint">Se asigna automáticamente al guardar.</p>
                </div>
            </div>
            <div class="form-row-3">
                <div class="form-group"><label for="vMarca">Marca</label><input type="text" id="vMarca" maxlength="60" placeholder="Ej: Honda"></div>
                <div class="form-group"><label for="vModelo">Modelo</label><input type="text" id="vModelo" maxlength="60" placeholder="Ej: CG 150"></div>
                <div class="form-group"><label for="vColor">Color</label><input type="text" id="vColor" maxlength="30"></div>
            </div>
            <div class="form-row">
                <div class="form-group" id="vPatenteWrap">
                    <label for="vPatente">Patente</label>
                    <input type="text" id="vPatente" maxlength="15" placeholder="Ej: A123BCD" style="text-transform:uppercase;">
                    <label style="display:flex;gap:.45rem;align-items:center;font-weight:400;font-size:.85rem;margin:.4rem 0 0;">
                        <input type="checkbox" id="vEnTramite" style="width:auto;"> Patente en trámite
                    </label>
                </div>
                <div class="form-group"><label for="vEmpresa">Empresa</label><select id="vEmpresa"><option value="">—</option></select></div>
            </div>
            <div class="form-group">
                <label for="vObjetivo">Objetivo</label>
                <select id="vObjetivo"><option value="">—</option></select>
            </div>
            <div class="form-group">
                <label for="vDescripcion">Descripción</label>
                <textarea id="vDescripcion" rows="2" style="min-height:60px;"></textarea>
            </div>
            <div class="form-row-3">
                <div class="form-group"><label for="vVencSeguro">Venc. seguro</label><input type="date" id="vVencSeguro"></div>
                <div class="form-group" id="vVencPatenteWrap"><label for="vVencPatente">Venc. patente</label><input type="date" id="vVencPatente"></div>
                <div class="form-group" id="vVencVTVWrap"><label for="vVencVTV">Venc. VTV</label><input type="date" id="vVencVTV"></div>
            </div>
            <div class="form-group" id="vActivoWrap" style="display:none;">
                <label style="display:flex;gap:.5rem;align-items:center;font-weight:600;">
                    <input type="checkbox" id="vActivo" style="width:auto;"> Activo (si se desmarca, deja de aparecer para los vigiladores)
                </label>
            </div>
            <div style="display:flex;gap:.8rem;justify-content:flex-end;margin-top:1rem;">
                <button type="button" class="btn btn-outline btn-sm" onclick="cerrarModal('modalVehiculo')">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnGuardarVeh" style="min-width:120px;">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL detalle de movimiento -->
<div class="modal-overlay" id="modalDetalle">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title" id="mdTitulo">Movimiento</span>
            <button class="modal-close" onclick="cerrarModal('modalDetalle')">&#x2715;</button>
        </div>
        <div id="mdCuerpo"></div>
    </div>
</div>

<!-- Visor de fotos -->
<div class="lightbox" id="lightbox" onclick="if (event.target === this) cerrarVisor()">
    <button class="lb-btn lb-cerrar" onclick="cerrarVisor()" aria-label="Cerrar">&#x2715;</button>
    <button class="lb-btn lb-prev" id="lbPrev" onclick="moverVisor(-1)" aria-label="Anterior">&#x2039;</button>
    <img id="lbImg" alt="">
    <button class="lb-btn lb-next" id="lbNext" onclick="moverVisor(1)" aria-label="Siguiente">&#x203A;</button>
    <div class="lb-pie" id="lbPie"></div>
</div>

<script>
let vehiculos = [];
let catalogos = null;

document.addEventListener('DOMContentLoaded', async () => {
    ['fDesde', 'fHasta', 'fVehiculo', 'fTipo'].forEach(id =>
        document.getElementById(id).addEventListener('change', cargarMovimientos));
    document.getElementById('formVehiculo').addEventListener('submit', guardarVehiculo);
    document.getElementById('vTipo').addEventListener('change', () => { actualizarCodigoPreview(); actualizarCamposTipo(); });
    document.getElementById('vEnTramite').addEventListener('change', actualizarCamposTipo);
    document.getElementById('tablaMov').addEventListener('click', e => {
        const f = e.target.closest('[data-foto-control]');
        if (f) return abrirVisor(fotosPorControl[f.dataset.fotoControl] || [], Number(f.dataset.fotoI));
        const tr = e.target.closest('tr[data-id]');
        if (tr) verDetalle(Number(tr.dataset.id));
    });
    document.getElementById('tablaVeh').addEventListener('click', e => {
        const ed = e.target.closest('[data-editar]');
        if (ed) return abrirModalVehiculo(Number(ed.dataset.editar));
        const cp = e.target.closest('[data-copiar]');
        if (cp) copiar(cp.dataset.copiar, 'URL copiada.');
    });
    document.querySelectorAll('.modal-overlay').forEach(m =>
        m.addEventListener('click', e => { if (e.target === m) m.classList.remove('open'); }));

    try {
        await cargarCatalogos();
    } catch (e) {
        mostrarError(e.message);
    }
    cargarVehiculos();
    cargarMovimientos();
});

// ---- Catalogos --------------------------------------------
async function cargarCatalogos() {
    catalogos = await apiFetch('api/get_vehiculos_catalogos.php');
    llenarSelect('vTipo', catalogos.tipos, 'id_tipo', t => t.nombre, '— Seleccione —');
    llenarSelect('vEmpresa', catalogos.empresas, 'id_empresa', x => x.nombre, '—');
    llenarSelect('vObjetivo', catalogos.objetivos, 'id_objetivo', x => x.nombre, '—');
    llenarSelect('fTipo', catalogos.tipos_novedad, 'id_tipo', x => x.nombre, 'Entregas y recepciones');
}

function llenarSelect(id, lista, campoId, texto, vacio) {
    const sel = document.getElementById(id);
    sel.innerHTML = `<option value="">${esc(vacio)}</option>` +
        lista.map(x => `<option value="${Number(x[campoId])}">${esc(texto(x))}</option>`).join('');
}

// ---- Movimientos ------------------------------------------
async function cargarMovimientos() {
    const wrap = document.getElementById('tablaMov');
    const qs = new URLSearchParams();
    const map = { desde: 'fDesde', hasta: 'fHasta', id_vehiculo: 'fVehiculo', id_tipo: 'fTipo' };
    Object.entries(map).forEach(([k, id]) => { const v = document.getElementById(id).value; if (v) qs.set(k, v); });

    try {
        const list = await apiFetch('api/get_controles_vehiculos.php?' + qs.toString());
        if (!list.length) {
            wrap.innerHTML = '<p style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin movimientos registrados.</p>';
            return;
        }
        wrap.innerHTML = `
            <table class="data-table">
                <thead><tr>
                    <th>Tipo</th><th>Fecha y hora</th><th>Vigilador</th><th>Vehículo</th>
                    <th>Estado general</th><th>Observaciones</th><th>Fotos</th>
                </tr></thead>
                <tbody>${list.map(filaMovimiento).join('')}</tbody>
            </table>
            ${list.length >= 500 ? '<p class="field-hint" style="margin-top:.6rem;">Se muestran los últimos 500. Use los filtros para acotar.</p>' : ''}`;
    } catch (e) {
        wrap.innerHTML = `<p style="color:var(--danger);padding:1rem;">${esc(e.message)}</p>`;
    }
}

function filaMovimiento(m) {
    const obs = [m.observaciones, m.desperfectos ? 'Desperfectos: ' + m.desperfectos : ''].filter(Boolean).join('\n');
    return `<tr class="clickable" data-id="${Number(m.id_control)}" title="Ver detalle y fotos">
        <td>${pillTipo(m.tipo_nombre)}</td>
        <td style="white-space:nowrap;">${fechaCorta(m.fecha_control)} <span class="muted">${esc(m.hora_control.substr(0,5))} hs</span></td>
        <td>${esc(m.vigilador)}</td>
        <td><strong>${esc(m.codigo_vehiculo)}</strong><br><span class="muted">${esc([m.marca, m.modelo].filter(Boolean).join(' '))}${Number(m.patente_en_tramite) ? ' · Patente en trámite' : (m.patente ? ' · ' + esc(m.patente) : '')}</span></td>
        <td>${pillEstado(m.estado, m.puntuacion)}</td>
        <td class="obs-cell">${obs ? esc(obs) : '<span class="muted">—</span>'}</td>
        <td>${miniaturas(m)}</td>
    </tr>`;
}

// Hasta 3 miniaturas por fila; el resto se ve en el visor.
let fotosPorControl = {};
function miniaturas(m) {
    fotosPorControl[m.id_control] = m.fotos;
    if (!m.fotos.length) return '<span class="muted">—</span>';
    const visibles = m.fotos.slice(0, 3).map((u, i) =>
        `<img src="${esc(u)}" alt="Foto ${i + 1}" loading="lazy" data-foto-control="${Number(m.id_control)}" data-foto-i="${i}">`).join('');
    const resto = m.fotos.length > 3
        ? `<span class="mas" data-foto-control="${Number(m.id_control)}" data-foto-i="3">+${m.fotos.length - 3}</span>` : '';
    return `<div class="mini-fotos">${visibles}${resto}</div>`;
}

function limpiarFiltros() {
    ['fDesde', 'fHasta', 'fVehiculo', 'fTipo'].forEach(id => document.getElementById(id).value = '');
    cargarMovimientos();
}

async function verDetalle(id) {
    const cuerpo = document.getElementById('mdCuerpo');
    cuerpo.innerHTML = '<div style="padding:1.5rem;text-align:center;"><div class="spinner spinner-dark" style="margin:0 auto;"></div></div>';
    document.getElementById('mdTitulo').textContent = 'Movimiento';
    document.getElementById('modalDetalle').classList.add('open');
    try {
        const d = await apiFetch('api/get_control_vehiculo.php?id=' + id);
        const v = d.vehiculo;
        document.getElementById('mdTitulo').innerHTML = `${pillTipo(d.tipo_nombre)} ${esc(v.codigo)}`;
        const etiqueta = val => val === null ? '<span class="pill pill-nd">No aplica</span>'
            : val === 2 ? '<span class="pill pill-bueno">Bien</span>'
            : val === 1 ? '<span class="pill pill-regular">Regular</span>'
            : '<span class="pill pill-malo">Mal</span>';
        cuerpo.innerHTML = `
            <div class="det-grid">
                <div><span class="k">Fecha y hora:</span> ${fechaCorta(d.fecha)} ${esc(d.hora.substr(0,5))} hs</div>
                <div><span class="k">Vigilador:</span> ${esc(d.vigilador)}</div>
                <div><span class="k">Vehículo:</span> ${esc(v.tipo)} ${esc([v.marca, v.modelo].filter(Boolean).join(' '))}</div>
                <div><span class="k">Patente:</span> ${htmlPatente(v)}</div>
                <div><span class="k">Estado general:</span> ${pillEstado(d.estado, d.puntaje)}</div>
            </div>
            <div class="det-sub">Checklist</div>
            <ul class="check-list">${d.checklist.map(i => `<li><span>${esc(i.texto)}</span>${etiqueta(i.valor)}</li>`).join('')}</ul>
            ${d.desperfectos ? `<div class="det-sub">Desperfectos</div><div class="det-text">${esc(d.desperfectos)}</div>` : ''}
            ${d.observaciones ? `<div class="det-sub">Observaciones</div><div class="det-text">${esc(d.observaciones)}</div>` : ''}
            <div class="det-sub">Fotos</div>
            ${d.fotos.length
                ? `<div class="det-fotos">${d.fotos.map((u, i) => `<a href="#" data-det-foto="${i}"><img src="${esc(u)}" alt="" loading="lazy"></a>`).join('')}</div>`
                : '<p class="field-hint">Sin fotos.</p>'}`;
        cuerpo.querySelectorAll('[data-det-foto]').forEach(a => a.addEventListener('click', ev => {
            ev.preventDefault();
            abrirVisor(d.fotos, Number(a.dataset.detFoto));
        }));
    } catch (e) {
        cuerpo.innerHTML = `<p style="color:var(--danger);">${esc(e.message)}</p>`;
    }
}

// ---- Visor de fotos ---------------------------------------
let visorFotos = [];
let visorI = 0;

function abrirVisor(fotos, i) {
    if (!fotos.length) return;
    visorFotos = fotos;
    visorI = Math.max(0, Math.min(i, fotos.length - 1));
    mostrarFotoVisor();
    document.getElementById('lightbox').classList.add('open');
}

function mostrarFotoVisor() {
    const u = visorFotos[visorI];
    document.getElementById('lbImg').src = u;
    document.getElementById('lbPie').innerHTML =
        `Foto ${visorI + 1} de ${visorFotos.length}<a href="${esc(u)}&descargar=1">Descargar</a>`;
    const varias = visorFotos.length > 1;
    document.getElementById('lbPrev').style.display = varias ? '' : 'none';
    document.getElementById('lbNext').style.display = varias ? '' : 'none';
}

function moverVisor(paso) {
    visorI = (visorI + paso + visorFotos.length) % visorFotos.length;
    mostrarFotoVisor();
}

function cerrarVisor() {
    document.getElementById('lightbox').classList.remove('open');
    document.getElementById('lbImg').src = '';
}

document.addEventListener('keydown', e => {
    if (!document.getElementById('lightbox').classList.contains('open')) return;
    if (e.key === 'Escape') cerrarVisor();
    if (e.key === 'ArrowLeft') moverVisor(-1);
    if (e.key === 'ArrowRight') moverVisor(1);
});

// ---- Vehiculos --------------------------------------------
function urlQR(codigo) {
    return new URL('../vehiculos.php?v=' + encodeURIComponent(codigo), location.href).href;
}

async function cargarVehiculos() {
    const wrap = document.getElementById('tablaVeh');
    try {
        vehiculos = await apiFetch('api/get_vehiculos.php');
    } catch (e) {
        wrap.innerHTML = `<p style="color:var(--danger);padding:1rem;">${esc(e.message)}</p>`;
        return;
    }
    const selF = document.getElementById('fVehiculo');
    const actual = selF.value;
    selF.innerHTML = '<option value="">Todos</option>' +
        vehiculos.map(v => `<option value="${Number(v.id_vehiculo)}">${esc(v.codigo_vehiculo)}</option>`).join('');
    selF.value = actual;

    if (!vehiculos.length) {
        wrap.innerHTML = '<p style="text-align:center;color:var(--text-muted);padding:1.5rem;">Todavía no hay vehículos. Use "Registrar vehículo" para cargar el primero.</p>';
        return;
    }
    wrap.innerHTML = `
        <table class="data-table">
            <thead><tr>
                <th>Código</th><th>Vehículo</th><th>Patente</th><th>Empresa / objetivo</th>
                <th>Venc. seguro</th><th>Venc. patente</th><th>Venc. VTV</th>
                <th>Último movimiento</th><th>QR</th>
            </tr></thead>
            <tbody>${vehiculos.map(v => `
                <tr${Number(v.activo) ? '' : ' style="opacity:.55;"'}>
                    <td style="white-space:nowrap;"><strong>${esc(v.codigo_vehiculo)}</strong>${Number(v.activo) ? '' : ' <span class="pill pill-baja">Baja</span>'}
                        <br><button class="btn-copy" style="margin:.3rem 0 0;" data-editar="${Number(v.id_vehiculo)}">&#9998; Editar</button></td>
                    <td>${esc(v.tipo_nombre)}<br><span class="muted">${esc([v.marca, v.modelo, v.color].filter(Boolean).join(' · '))}</span></td>
                    <td style="white-space:nowrap;">${htmlPatente(v)}</td>
                    <td>${esc(v.empresa_nombre || '—')}<br><span class="muted">${esc(v.objetivo_nombre || '')}</span></td>
                    <td>${venc(v.fecha_venc_seguro)}</td>
                    <td>${venc(v.fecha_venc_patente)}</td>
                    <td>${venc(v.fecha_venc_VTV)}</td>
                    <td>${v.ult_tipo ? `${pillTipo(v.ult_tipo)}<br><span class="muted">${fechaCorta(v.ult_fecha)} ${esc(v.ult_hora.substr(0,5))}</span>` : '<span class="muted">—</span>'}</td>
                    <td style="white-space:nowrap;"><button class="btn-copy" style="margin:0;" title="${esc(urlQR(v.codigo_vehiculo))}" data-copiar="${esc(urlQR(v.codigo_vehiculo))}">&#x1F517; Copiar URL</button></td>
                </tr>`).join('')}
            </tbody>
        </table>`;
}

function venc(f) {
    if (!f) return '<span class="muted">—</span>';
    const hoy = new Date(); hoy.setHours(0, 0, 0, 0);
    const dias = Math.round((new Date(f + 'T00:00:00') - hoy) / 86400000);
    const cls = dias < 0 ? 'venc-mal' : (dias <= 30 ? 'venc-prox' : 'venc-ok');
    const tip = dias < 0 ? 'Vencido' : (dias <= 30 ? `Vence en ${dias} día(s)` : '');
    return `<span class="${cls}" title="${tip}">${fechaCorta(f)}</span>`;
}

function copiarTodasUrls() {
    const activos = vehiculos.filter(v => Number(v.activo));
    if (!activos.length) return mostrarError('No hay vehículos activos.');
    const texto = activos.map(v => `${v.codigo_vehiculo}\t${urlQR(v.codigo_vehiculo)}`).join('\n');
    copiar(texto, `Se copiaron ${activos.length} URL(s) (código + URL, separados por tabulación).`);
}

async function copiar(texto, msg) {
    try {
        await navigator.clipboard.writeText(texto);
        mostrarExito(msg);
    } catch (e) {
        window.prompt('Copie el texto:', texto);
    }
}

// ---- Alta / edicion ---------------------------------------
function abrirModalVehiculo(id) {
    if (!catalogos) return mostrarError('No se pudieron cargar los catálogos. Verifique que la migración de vehículos esté aplicada.');
    document.getElementById('mvError').classList.remove('show');
    document.getElementById('formVehiculo').reset();
    document.getElementById('vId').value = id;
    const selTipo = document.getElementById('vTipo');
    selTipo.disabled = !!id;
    document.getElementById('vActivoWrap').style.display = id ? '' : 'none';
    document.getElementById('vActivo').checked = true;

    if (id) {
        const v = vehiculos.find(x => Number(x.id_vehiculo) === id);
        if (!v) return;
        document.getElementById('mvTitulo').textContent = 'Editar vehículo';
        selTipo.value = v.tipo_vehiculo;
        document.getElementById('vCodigo').textContent = v.codigo_vehiculo;
        document.getElementById('vCodigoHint').textContent = 'El código y el tipo no se modifican (el QR ya impreso sigue funcionando).';
        document.getElementById('vMarca').value = v.marca || '';
        document.getElementById('vModelo').value = v.modelo || '';
        document.getElementById('vColor').value = v.color || '';
        document.getElementById('vPatente').value = v.patente || '';
        document.getElementById('vEnTramite').checked = !!Number(v.patente_en_tramite);
        document.getElementById('vEmpresa').value = v.empresa_id || '';
        document.getElementById('vObjetivo').value = v.objetivo_id || '';
        document.getElementById('vDescripcion').value = v.descripcion || '';
        document.getElementById('vVencSeguro').value = v.fecha_venc_seguro || '';
        document.getElementById('vVencPatente').value = v.fecha_venc_patente || '';
        document.getElementById('vVencVTV').value = v.fecha_venc_VTV || '';
        document.getElementById('vActivo').checked = !!Number(v.activo);
    } else {
        document.getElementById('mvTitulo').textContent = 'Registrar vehículo';
        document.getElementById('vCodigoHint').textContent = 'Se asigna automáticamente al guardar.';
        actualizarCodigoPreview();
    }
    actualizarCamposTipo();
    document.getElementById('modalVehiculo').classList.add('open');
}

// Bicicletas (sin motor): sin patente ni VTV. Patente en tramite: sin numero ni vencimiento.
function actualizarCamposTipo() {
    const t = catalogos.tipos.find(x => String(x.id_tipo) === document.getElementById('vTipo').value);
    const motor = !t || Number(t.motorizado) === 1;
    const enTramite = document.getElementById('vEnTramite').checked;
    document.getElementById('vPatenteWrap').style.display = motor ? '' : 'none';
    document.getElementById('vVencVTVWrap').style.display = motor ? '' : 'none';
    document.getElementById('vVencPatenteWrap').style.display = motor && !enTramite ? '' : 'none';
    const pat = document.getElementById('vPatente');
    pat.disabled = enTramite;
    if (enTramite) pat.value = '';
    pat.placeholder = enTramite ? 'En trámite' : 'Ej: A123BCD';
}

// Texto de patente para tablas y detalle.
function htmlPatente(x) {
    if (x.motorizado !== undefined && Number(x.motorizado) === 0) return '<span class="muted">No lleva</span>';
    if (Number(x.patente_en_tramite)) return '<span class="pill pill-tramite">En trámite</span>';
    return esc(x.patente || '—');
}

function actualizarCodigoPreview() {
    if (Number(document.getElementById('vId').value)) return;
    const t = catalogos.tipos.find(x => String(x.id_tipo) === document.getElementById('vTipo').value);
    document.getElementById('vCodigo').textContent = t ? t.proximo_codigo : '—';
}

async function guardarVehiculo(e) {
    e.preventDefault();
    const err = document.getElementById('mvError');
    err.classList.remove('show');
    const id = Number(document.getElementById('vId').value);
    const val = x => document.getElementById(x).value.trim();

    if (!id && !val('vTipo')) return errorModal('Seleccione el tipo de vehículo.');
    if (!val('vMarca') && !val('vModelo')) return errorModal('Indique al menos la marca o el modelo.');

    const btn = document.getElementById('btnGuardarVeh');
    btn.disabled = true; btn.textContent = 'Guardando...';
    try {
        const r = await apiFetch('api/guardar_vehiculo.php', 'POST', {
            id,
            tipo_vehiculo: val('vTipo'),
            marca: val('vMarca'), modelo: val('vModelo'), color: val('vColor'),
            patente: val('vPatente'),
            patente_en_tramite: document.getElementById('vEnTramite').checked ? 1 : 0,
            empresa_id: val('vEmpresa'), objetivo_id: val('vObjetivo'),
            descripcion: val('vDescripcion'),
            fecha_venc_seguro: val('vVencSeguro'), fecha_venc_patente: val('vVencPatente'), fecha_venc_VTV: val('vVencVTV'),
            activo: document.getElementById('vActivo').checked ? 1 : 0,
        });
        cerrarModal('modalVehiculo');
        mostrarExito(r.accion === 'creado'
            ? `Vehículo ${r.codigo} registrado. URL del QR: ${urlQR(r.codigo)}`
            : `Vehículo ${r.codigo} actualizado.`);
        await cargarCatalogos();   // refresca el proximo codigo
        cargarVehiculos();
    } catch (ex) {
        errorModal(ex.message);
    }
    btn.disabled = false; btn.textContent = 'Guardar';
}

function errorModal(msg) {
    document.getElementById('mvErrorMsg').textContent = msg;
    document.getElementById('mvError').classList.add('show');
}

// ---- Utilidades -------------------------------------------
function cerrarModal(id) { document.getElementById(id).classList.remove('open'); }

function pillTipo(nombre) {
    const n = String(nombre || '').toLowerCase();
    const cls = n.startsWith('entrega') ? 'pill-entrega' : 'pill-recepcion';
    return `<span class="pill ${cls}">${esc(nombre)}</span>`;
}

function pillEstado(estado, puntaje) {
    const cls = { 'Bueno': 'pill-bueno', 'Regular': 'pill-regular', 'Malo': 'pill-malo' }[estado] || 'pill-nd';
    return `<span class="pill ${cls}">${esc(estado)}${puntaje !== null && puntaje !== undefined ? ' · ' + Number(puntaje) + '/100' : ''}</span>`;
}

function fechaCorta(f) {
    if (!f) return '';
    const [y, m, d] = String(f).split('-');
    return `${d}/${m}/${y}`;
}

function mostrarExito(msg) {
    const d = document.getElementById('pageSuccess');
    document.getElementById('pageSuccessMsg').textContent = msg;
    d.classList.add('show');
    setTimeout(() => d.classList.remove('show'), 8000);
}
function mostrarError(msg) {
    const d = document.getElementById('pageError');
    document.getElementById('pageErrorMsg').textContent = msg;
    d.classList.add('show');
    setTimeout(() => d.classList.remove('show'), 8000);
}

async function apiFetch(url, method = 'GET', data = null) {
    const opts = { method, headers: { 'Content-Type': 'application/json' } };
    if (data) opts.body = JSON.stringify(data);
    const res = await fetch(url, opts);
    const raw = await res.text();
    let json;
    try { json = raw ? JSON.parse(raw) : {}; } catch (e) { throw new Error('La API devolvió una respuesta inválida.'); }
    if (!res.ok) throw new Error(json.error || 'Error del servidor');
    return json;
}

function esc(s) {
    if (s === null || s === undefined) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}
</script>
</body>
</html>
