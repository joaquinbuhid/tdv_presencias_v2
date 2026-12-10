<?php
session_start();

// Pagina a la que volver despues de ingresar (ej: al escanear el QR de un vehiculo
// sin sesion iniciada). Solo se aceptan paginas internas conocidas.
$next = (string)($_GET['next'] ?? '');
if (!preg_match('/^vehiculos\.php(\?v=TDV-[A-Z]{2,5}-\d{1,6})?$/', $next)) {
    $next = '';
}

// Si ya tiene sesión, ir al dashboard
if (isset($_SESSION['empleado_id'])) {
    if (!empty($_SESSION['es_oficinista'])) {
        header('Location: admin/postulantes.php');
    } elseif (!empty($_SESSION['es_admin'])) {
        header('Location: admin/dashboard.php');
    } elseif (!empty($_SESSION['es_supervisor'])) {
        header('Location: supervisor/dashboard.php');
    } else {
        header('Location: ' . ($next ?: 'dashboard.php'));
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>TDV — Ingresar</title>
    <link rel="stylesheet" href="css/style.css?v=3">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <div class="login-logo">
            <h1>TDV Seguridad</h1>
            <p>Sistema de Asistencias</p>
        </div>

        <div class="alert alert-danger" id="loginError" role="alert">
            <span>&#9888;</span>
            <span id="loginErrorMsg"></span>
        </div>

        <form id="loginForm" novalidate>
            <div class="form-group">
                <label for="usuario">Email</label>
                <input type="email" id="usuario" name="usuario"
                       autocomplete="username"
                       placeholder="Ingrese su email"
                       required autofocus>
            </div>

            <div class="form-group">
                <label for="contrasena">Contraseña</label>
                <div class="password-wrap">
                    <input type="password" id="contrasena" name="contrasena"
                           autocomplete="current-password"
                           placeholder="Ingrese su contraseña"
                           required>
                    <button type="button" class="btn-ver-clave" id="btnVerClave"
                            aria-label="Mostrar contraseña" title="Mostrar contraseña"
                            aria-pressed="false" aria-controls="contrasena">
                        <svg id="iconoOjo" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg id="iconoOjoTachado" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" id="btnLogin">
                Ingresar
            </button>
        </form>

        <p style="text-align:center;margin-top:1rem;font-size:.88rem;">
            <a href="olvide_contrasena.php" style="color:var(--accent);">¿Olvidaste tu contraseña?</a>
        </p>

        <p style="text-align:center;margin-top:.6rem;font-size:.88rem;color:var(--text-muted);">
            ¿Primera vez? <a href="registro.php" style="color:var(--accent);">Solicitar cuenta</a>
        </p>
        <p class="app-footer" style="margin-top:.8rem;">
            Versión 1.0 &mdash; <?= date('Y') ?>
        </p>
    </div>
</div>

<script>
// Mostrar / ocultar contraseña
document.getElementById('btnVerClave').addEventListener('click', function() {
    const input   = document.getElementById('contrasena');
    const mostrar = input.type === 'password';
    input.type = mostrar ? 'text' : 'password';
    document.getElementById('iconoOjo').style.display        = mostrar ? 'none' : '';
    document.getElementById('iconoOjoTachado').style.display = mostrar ? '' : 'none';
    const texto = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
    this.setAttribute('aria-label', texto);
    this.setAttribute('title', texto);
    this.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
    input.focus();
});

document.getElementById('loginForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn      = document.getElementById('btnLogin');
    const errDiv   = document.getElementById('loginError');
    const errMsg   = document.getElementById('loginErrorMsg');
    const usuario  = document.getElementById('usuario').value.trim();
    const clave    = document.getElementById('contrasena').value;

    errDiv.classList.remove('show');

    if (!usuario || !clave) {
        errMsg.textContent = 'Por favor complete todos los campos.';
        errDiv.classList.add('show');
        return;
    }

    btn.disabled    = true;
    btn.textContent = 'Verificando...';

    try {
        const res  = await fetch('api/login.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ usuario, contrasena: clave })
        });
        const raw = await res.text();
        let data = {};
        try {
            data = raw ? JSON.parse(raw) : {};
        } catch (parseErr) {
            if (res.ok) {
                window.location.reload();
                return;
            }
            throw parseErr;
        }

        if (res.ok && data.success) {
            btn.textContent = 'Accediendo...';
            const NEXT = <?= json_encode($next) ?>;
            window.location.href = data.es_oficinista
                ? 'admin/postulantes.php'
                : (data.es_admin ? 'admin/dashboard.php' : (data.es_supervisor ? 'supervisor/dashboard.php' : (NEXT || 'dashboard.php')));
        } else {
            errMsg.textContent = data.error || 'Error al iniciar sesión.';
            errDiv.classList.add('show');
            btn.disabled    = false;
            btn.textContent = 'Ingresar';
        }
    } catch (err) {
        errMsg.textContent = 'No se pudo conectar al servidor. Intente nuevamente.';
        errDiv.classList.add('show');
        btn.disabled    = false;
        btn.textContent = 'Ingresar';
    }
});
</script>

<!-- HELP DROPDOWN -->
<div class="help-dropdown-wrap" id="helpWrap">
    <div class="help-dropdown-panel" id="helpPanel">
        <div class="help-dropdown-inner">
            <div class="help-dropdown-title">&#x2753; ¿Cómo ingresar?</div>

            <div class="help-step">
                <div class="help-step-num">1</div>
                <div class="help-step-text">
                    Si es la <strong>primera vez</strong> que ingresa, presione en <strong>"Solicitar cuenta"</strong> (el enlace debajo del botón Ingresar).
                </div>
            </div>

            <div class="help-step">
                <div class="help-step-num">2</div>
                <div class="help-step-text">
                    Rellene todos los datos solicitados. Genere su <strong>usuario y contraseña</strong>. El usuario puede ser cualquiera (por ejemplo: <strong>nombreapellido</strong>). La contraseña también puede ser del formato que prefiera.
                </div>
            </div>

            <div class="help-step">
                <div class="help-step-num">3</div>
                <div class="help-step-text">
                    Al terminar presione en <strong>"Solicitar cuenta"</strong>.
                </div>
            </div>

            <div class="help-step">
                <div class="help-step-num">4</div>
                <div class="help-step-text">
                    <strong>Espere aproximadamente 20 minutos</strong> a que le habiliten su cuenta.
                </div>
            </div>

            <div class="help-step">
                <div class="help-step-num">5</div>
                <div class="help-step-text">
                    Una vez habilitada, podrá <strong>ingresar con normalidad</strong> usando su usuario y contraseña.
                </div>
            </div>

            <div class="help-note">
                <span>&#x1F4A1; Tip:</span> Si ya tiene cuenta y no puede ingresar, verifique que su usuario y contraseña estén correctos. Si no la recuerda, use <strong>"¿Olvidaste tu contraseña?"</strong> o comuníquese con su supervisor.
            </div>
        </div>
    </div>
    <button class="help-fab" id="helpFab" title="Ayuda" aria-label="Ayuda">?</button>
</div>

<script>
// ---- Help dropdown toggle ----
(function() {
    const fab   = document.getElementById('helpFab');
    const panel = document.getElementById('helpPanel');

    fab.addEventListener('click', function(e) {
        e.stopPropagation();
        const open = panel.classList.toggle('open');
        fab.classList.toggle('active', open);
    });

    document.addEventListener('click', function(e) {
        if (!document.getElementById('helpWrap').contains(e.target)) {
            panel.classList.remove('open');
            fab.classList.remove('active');
        }
    });
})();
</script>

</body>
</html>

