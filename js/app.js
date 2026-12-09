/* ============================================================
   TDV - Dashboard principal
   ============================================================ */

const MAX_LOC_WAIT_MS      = 20000; // Esperar hasta 20 segundos si no se llega a la precisión buscada
const TARGET_ACCURACY_M    = 50;    // Precisión objetivo: 50 metros
const LECTURA_VIGENCIA_MS  = 30000; // Lecturas del GPS precalentado que se aceptan al marcar
const PRECISION_MUY_BAJA_M = 500;   // Por encima de esto, la señal se considera muy débil...
const AVISO_SENAL_DEBIL_MS = 25000; // ...si sigue así después de este tiempo buscando
const PRECISION_MAX_MARCA_M = 150;  // Peor precisión aceptada para mandar la marca (igual que en el servidor)
const API_BASE             = window.TDV_API_BASE || '';

// ---- Inicialización ----------------------------------------

document.addEventListener('DOMContentLoaded', () => {
    obtenerDispositivoId(); // deja la cookie lista también para otros envíos (reportes)
    iniciarGps();
    Promise.all([cargarTipos(), cargarEstado()]).then(() => sugerirTipo('inicio'));

    document.getElementById('formNovedad').addEventListener('submit', onSubmit);
    // Si el usuario elige un tipo a mano, ya no se lo cambia al refrescar.
    document.getElementById('tipoNovedad').addEventListener('change', () => { tipoAuto = null; });
});

// ---- Refresco del estado -----------------------------------
// Los registros y la marca sugerida se cargan al abrir la página. Si la pestaña quedó
// abierta de fondo (horas o días), al volver se recargan; también después de una marca
// rechazada, para que la pantalla no contradiga al servidor.

let marcando = false;

function refrescarEstado() {
    if (marcando) return Promise.resolve();
    return Promise.all([cargarEstado(), sugerirTipo('refresco')]);
}

// ---- Marca sugerida -----------------------------------------
// Con una entrada abierta se sugiere Salida; si no, Entrada.
// modo 'inicio' / 'refresco': se preselecciona si el selector está vacío o tiene la
// sugerencia anterior (no la elegida por el usuario).
// modo 'marcado' (después de una marca exitosa): no se preselecciona, porque un segundo
// toque del botón registraba la marca contraria (Salida y enseguida Entrada).

let tipoAuto = null; // valor del selector puesto por la sugerencia, null si lo eligió el usuario

async function sugerirTipo(modo) {
    const sel = document.getElementById('tipoNovedad');
    let hint = document.getElementById('tipoHint');
    if (!hint) {
        hint = document.createElement('p');
        hint.id = 'tipoHint';
        hint.style.cssText = 'font-size:.9rem;color:var(--text-muted);margin-top:.45rem;';
        sel.insertAdjacentElement('afterend', hint);
    }

    let turno;
    try {
        turno = await apiGet(API_BASE + 'api/get_turno_abierto.php');
    } catch (e) {
        hint.textContent = '';
        return;
    }

    const sugerido = turno.abierta ? 'Salida' : 'Entrada';
    const opt = [...sel.options].find(o => o.textContent === sugerido);
    if (modo === 'marcado') {
        tipoAuto = null;
    } else if (opt && (!sel.value || sel.value === tipoAuto)) {
        sel.value = opt.value;
        tipoAuto = opt.value;
    }

    if (turno.abierta) {
        hint.textContent = `Tenés una entrada abierta desde ${turno.desde}. Al terminar el turno marcá la Salida.`;
    } else if (turno.vencida) {
        hint.textContent = `Tu última entrada fue ${turno.vencida} y quedó sin Salida: avisale a tu supervisor para que la corrija. Para empezar un turno nuevo, marcá la Entrada.`;
    } else if (modo === 'marcado') {
        hint.textContent = 'Tu turno quedó cerrado. No hace falta marcar nada más.';
    } else {
        hint.textContent = 'No tenés un turno abierto. Para empezar, marcá la Entrada.';
    }
}

// ---- Tipos de novedad --------------------------------------

async function cargarTipos() {
    try {
        const tipos = await apiGet(API_BASE + 'api/get_tipos.php');
        const sel   = document.getElementById('tipoNovedad');
        tipos.forEach(t => {
            const opt = document.createElement('option');
            opt.value       = t.id_tipo;
            opt.textContent = t.nombre;
            if (t.descripcion) opt.title = t.descripcion;
            sel.appendChild(opt);
        });
    } catch (e) {
        mostrarError('No se pudieron cargar los tipos de novedad.');
    }
}

// ---- Estado del día ----------------------------------------

async function cargarEstado() {
    const cont = document.getElementById('estadoContent');
    try {
        const registros = await apiGet(API_BASE + 'api/get_estado.php');
        if (registros.length === 0) {
            cont.innerHTML = '<p class="empty-msg">Sin registros hoy.</p>';
            return;
        }
        const ul = document.createElement('ul');
        ul.className = 'estado-list';
        registros.forEach(r => {
            const li   = document.createElement('li');
            const tag  = tagClass(r.tipo_nombre);
            li.innerHTML = `
                <span class="tag ${tag}">${escHtml(r.tipo_nombre)}</span>
                <span>${escHtml(r.observaciones || '—')}</span>
                <span class="estado-hora">${escHtml(r.hora.substr(0,5))} hs</span>
            `;
            ul.appendChild(li);
        });
        cont.innerHTML = '';
        cont.appendChild(ul);
    } catch (e) {
        cont.innerHTML = '<p class="empty-msg" style="color:var(--danger)">Error al cargar registros.</p>';
    }
}

function tagClass(tipo) {
    const t = tipo.toLowerCase();
    if (t.includes('entrada'))   return 'tag-entrada';
    if (t.includes('salida'))    return 'tag-salida';
    if (t.includes('incidente')) return 'tag-incidente';
    if (t.includes('novedad'))   return 'tag-novedad';
    return 'tag-default';
}

// ---- Envío del formulario -----------------------------------

async function onSubmit(e) {
    e.preventDefault();

    ocultarMensajes();

    const tipoId = document.getElementById('tipoNovedad').value;
    if (!tipoId) {
        mostrarError('Seleccione un tipo de novedad.');
        return;
    }

    const btn = document.getElementById('btnRegistrar');
    marcando = true;
    gpsUiLibreDesde = Infinity;
    setBoton(btn, true, 'Obteniendo ubicación...');
    setLocStatus('active', null);
    mostrarProgress(true);

    let posicion;
    try {
        posicion = await obtenerUbicacionPrecisa((elapsed, total, acc) => {
            const pct = Math.min(100, Math.round((elapsed / total) * 100));
            document.getElementById('progressBar').style.width = pct + '%';
            const accTxt = acc !== null ? ` (precisión: ${acc} m)` : '';
            setLocStatus('active', `Obteniendo ubicación...${accTxt}`);
        });
    } catch (err) {
        mostrarProgress(false);
        setLocStatus('error', err.message);
        setBoton(btn, false, 'Confirmar asistencia');
        mostrarError(err.message);
        gpsUiLibreDesde = Date.now() + 8000;
        marcando = false;
        return;
    }

    mostrarProgress(false);
    document.getElementById('progressBar').style.width = '100%';

    // Con una lectura tan imprecisa la distancia al objetivo no es confiable: no se manda.
    const accMarca = Math.round(posicion.coords.accuracy);
    if (accMarca > PRECISION_MAX_MARCA_M) {
        const msg = `La señal del GPS es muy imprecisa (±${accMarca} m) y no se puede verificar que estés en el objetivo. `
            + 'Salí al aire libre, esperá a que la señal se ponga en verde y volvé a marcar.';
        setLocStatus('error', msg);
        setBoton(btn, false, 'Confirmar asistencia');
        mostrarError(msg);
        gpsUiLibreDesde = Date.now() + 8000;
        marcando = false;
        return;
    }

    setLocStatus('ok', `Ubicación obtenida (precisión: ${accMarca} m)`);
    setBoton(btn, true, 'Enviando...');

    const observaciones = document.getElementById('observaciones').value.trim();

    try {
        const selObj  = document.getElementById('objetivoNovedad');
        const payload = {
            tipo_id:      parseInt(tipoId),
            observaciones,
            lat: posicion.coords.latitude,
            lng: posicion.coords.longitude,
            precision: Math.round(posicion.coords.accuracy),
            dispositivo_id: obtenerDispositivoId(),
            modelo_disp:    await obtenerModelo(),
        };
        if (selObj && selObj.value) payload.objetivo_id = parseInt(selObj.value);
        const resp = await apiPost(API_BASE + 'api/registrar_novedad.php', payload);

        mostrarExito(`${resp.mensaje} — ${resp.fecha} ${resp.hora} hs`);
        document.getElementById('observaciones').value = '';
        document.getElementById('tipoNovedad').value   = '';
        setLocStatus('ok', `Registrado a ${resp.distancia} m del objetivo.`);
        await cargarEstado();
        await sugerirTipo('marcado');

    } catch (err) {
        mostrarError(err.message);
        setLocStatus('error', 'No se pudo registrar la novedad.');
        marcando = false;
        refrescarEstado();
    }

    marcando = false;
    setBoton(btn, false, 'Confirmar asistencia');
    // Dejar a la vista el resultado unos segundos antes de volver a mostrar la señal.
    gpsUiLibreDesde = Date.now() + 8000;
}

// ---- GPS precalentado ---------------------------------------
// El GPS se enciende al abrir la página (y se apaga si pasa a segundo plano),
// así al marcar ya tiene señal. Los teléfonos viejos tardan en engancharse.

let gpsWatchId    = null;
let gpsLecturas   = [];   // { pos, t } de los últimos LECTURA_VIGENCIA_MS
let gpsInicio     = 0;
let gpsUiLibreDesde = 0;  // mientras se marca (y un rato después) no se pisa el estado

function iniciarGps() {
    if (!navigator.geolocation || gpsWatchId !== null) return;
    gpsInicio = Date.now();
    if (Date.now() >= gpsUiLibreDesde) setLocStatus('active', 'Buscando señal GPS...');

    gpsWatchId = navigator.geolocation.watchPosition(
        (pos) => {
            guardarLectura(pos);
            mostrarSenalGps();
        },
        (err) => {
            // Sin señal momentánea el watch sigue intentando; solo se corta si no hay permiso.
            if (err.code === 1) {
                detenerGps();
                if (Date.now() >= gpsUiLibreDesde) {
                    setLocStatus('error', 'Permiso de ubicación denegado. Habilite la ubicación en su dispositivo.');
                }
            }
        },
        { enableHighAccuracy: true, maximumAge: 0 }
    );
}

function detenerGps() {
    if (gpsWatchId === null) return;
    navigator.geolocation.clearWatch(gpsWatchId);
    gpsWatchId = null;
}

function guardarLectura(pos) {
    const ahora = Date.now();
    gpsLecturas.push({ pos, t: ahora });
    gpsLecturas = gpsLecturas.filter(l => ahora - l.t <= LECTURA_VIGENCIA_MS);
}

function mejorLecturaReciente() {
    const ahora = Date.now();
    return gpsLecturas
        .filter(l => ahora - l.t <= LECTURA_VIGENCIA_MS)
        .reduce((mejor, l) => (!mejor || l.pos.coords.accuracy < mejor.coords.accuracy) ? l.pos : mejor, null);
}

function mostrarSenalGps() {
    if (Date.now() < gpsUiLibreDesde) return;
    const pos = mejorLecturaReciente();
    if (!pos) return;

    const acc = Math.round(pos.coords.accuracy);
    if (acc <= TARGET_ACCURACY_M) {
        setLocStatus('ok', `Señal GPS lista (±${acc} m). Ya podés marcar.`);
    } else if (acc >= PRECISION_MUY_BAJA_M && Date.now() - gpsInicio > AVISO_SENAL_DEBIL_MS) {
        setLocStatus('error', `Señal GPS muy débil (±${acc} m). Si estás bajo techo salí al aire libre, y revisá que la ubicación del teléfono esté en "alta precisión" y no en ahorro de batería.`);
    } else {
        setLocStatus('active', `Mejorando señal GPS... (±${acc} m). Esperá a que se ponga en verde.`);
    }
}

document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
        detenerGps();
    } else {
        iniciarGps();
        refrescarEstado();
    }
});

// ---- Geolocalización con espera de precisión ---------------
// Arranca con la mejor lectura del precalentado: si ya es buena se usa al instante;
// si no, sigue escuchando hasta MAX_LOC_WAIT_MS y se queda con la mejor.

function obtenerUbicacionPrecisa(onProgress) {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocalización no disponible en este dispositivo.'));
            return;
        }

        let mejorPosicion = mejorLecturaReciente();
        if (mejorPosicion && mejorPosicion.coords.accuracy <= TARGET_ACCURACY_M) {
            resolve(mejorPosicion);
            return;
        }

        let watchId = null;
        let elapsed = 0;
        let timer   = null;

        const tick = setInterval(() => {
            elapsed += 500;
            if (onProgress) {
                const acc = mejorPosicion ? Math.round(mejorPosicion.coords.accuracy) : null;
                onProgress(elapsed, MAX_LOC_WAIT_MS, acc);
            }
        }, 500);

        let ultimoError = null;
        let terminado   = false;

        const finalizar = (pos, error) => {
            if (terminado) return;
            terminado = true;
            clearTimeout(timer);
            clearInterval(tick);
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            if (pos) resolve(pos);
            else reject(new Error(error || 'No se pudo obtener la ubicación. Verifique que el GPS esté activo.'));
        };

        // Se agotó la espera: se usa la mejor lectura del GPS, si hubo alguna.
        // No se recurre a la ubicación por red (wifi/antenas): su error es de cientos de metros
        // o kilómetros y terminaba en rechazos con distancias que no tenían que ver con la realidad.
        const agotado = () => {
            if (mejorPosicion) {
                finalizar(mejorPosicion);
                return;
            }
            finalizar(null, mensajeErrorGps(ultimoError || 3));
        };

        timer = setTimeout(agotado, MAX_LOC_WAIT_MS);

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                guardarLectura(pos);
                if (!mejorPosicion || pos.coords.accuracy < mejorPosicion.coords.accuracy) {
                    mejorPosicion = pos;
                }
                // Resolver antes si ya alcanzamos precisión suficiente
                if (pos.coords.accuracy <= TARGET_ACCURACY_M) {
                    finalizar(mejorPosicion);
                }
            },
            (err) => {
                // Sin permiso no tiene sentido esperar.
                if (err.code === 1) {
                    finalizar(null, mensajeErrorGps(1));
                    return;
                }
                // Si ya hay una lectura (del precalentado o de esta espera), usar esa.
                if (mejorPosicion) {
                    finalizar(mejorPosicion);
                    return;
                }
                // "Ubicación no disponible" suele ser momentáneo (GPS recién encendido):
                // el watch sigue intentando hasta que se agote la espera.
                ultimoError = err.code;
            },
            { enableHighAccuracy: true, maximumAge: 0 }
        );
    });
}

function mensajeErrorGps(code) {
    const msgs = {
        1: 'Permiso de ubicación denegado. Habilite la ubicación en su dispositivo.',
        2: 'No se pudo obtener la ubicación. Verifique que la ubicación del teléfono esté activa y en "alta precisión", y que el navegador tenga permiso de ubicación.',
        3: 'Tiempo de espera agotado al obtener la ubicación. Salí al aire libre y probá de nuevo.'
    };
    return msgs[code] || 'Error al obtener ubicación.';
}

// ---- Utilidades UI -----------------------------------------

function setBoton(btn, disabled, texto) {
    btn.disabled = disabled;
    document.getElementById('btnText').textContent = texto;
    document.getElementById('btnIcon').innerHTML   = disabled
        ? '<span class="spinner" style="width:16px;height:16px;border-width:2px;"></span>'
        : '&#x2705;';
}

function setLocStatus(estado, msg) {
    const el = document.getElementById('locStatus');
    el.className = 'loc-status ' + (estado || '');
    if (msg !== null) {
        const icons = { active: '&#x1F4CD;', ok: '&#9989;', error: '&#9888;' };
        el.innerHTML = `<span>${icons[estado] || '&#x1F4F1;'}</span><span>${escHtml(msg)}</span>`;
    }
}

function mostrarProgress(visible) {
    document.getElementById('progressWrap').style.display = visible ? 'block' : 'none';
    if (!visible) document.getElementById('progressBar').style.width = '0%';
}

function mostrarError(msg) {
    const d = document.getElementById('regError');
    document.getElementById('regErrorMsg').textContent = msg;
    d.classList.add('show');
    d.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function mostrarExito(msg) {
    const d = document.getElementById('regSuccess');
    document.getElementById('regSuccessMsg').textContent = msg;
    d.classList.add('show');
    d.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function ocultarMensajes() {
    document.getElementById('regError').classList.remove('show');
    document.getElementById('regSuccess').classList.remove('show');
}

// ---- Identificación del dispositivo ------------------------
// Código propio de este navegador: se genera una vez y se guarda en localStorage
// y en una cookie (respaldo). No es un ID de hardware: cambia si se borran los datos
// del navegador, en modo incógnito o en otro navegador.

const DISP_CLAVE  = 'tdv_dispositivo_id';
const DISP_COOKIE = 'tdv_disp';

function obtenerDispositivoId() {
    let id = null;
    try { id = localStorage.getItem(DISP_CLAVE); } catch (e) {}
    if (!id) {
        const m = document.cookie.match(new RegExp('(?:^|; )' + DISP_COOKIE + '=([^;]+)'));
        if (m) id = decodeURIComponent(m[1]);
    }
    if (!id || !/^[A-Za-z0-9-]{8,64}$/.test(id)) {
        id = (window.crypto && crypto.randomUUID)
            ? crypto.randomUUID()
            : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 12);
    }
    try { localStorage.setItem(DISP_CLAVE, id); } catch (e) {}
    const segura = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${DISP_COOKIE}=${id}; max-age=${60 * 60 * 24 * 365 * 5}; path=/; SameSite=Lax${segura}`;
    return id;
}

let modeloCache = null;
async function obtenerModelo() {
    if (modeloCache !== null) return modeloCache;
    modeloCache = '';
    try {
        if (navigator.userAgentData && navigator.userAgentData.getHighEntropyValues) {
            const d = await navigator.userAgentData.getHighEntropyValues(['model']);
            modeloCache = (d.model || '').slice(0, 100);
        }
    } catch (e) {}
    return modeloCache;
}

// ---- Utilidades API ----------------------------------------

async function apiGet(url) {
    const res = await fetch(url);
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Error del servidor');
    return data;
}

async function apiPost(url, payload) {
    const res = await fetch(url, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Error del servidor');
    return data;
}

function escHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

