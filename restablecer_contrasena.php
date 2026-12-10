<?php
// Pagina a la que lleva el link del mail. Solo muestra el formulario si el token
// coincide con el guardado en empleados y todavia no vencio.
session_start();
require_once __DIR__ . '/api/reset_contrasena_helper.php';

$token  = (string)($_GET['token'] ?? '');
$valido = false;
try {
    $valido = resetBuscarEmpleadoPorToken(getDB(), $token) !== null;
} catch (PDOException $e) {
    error_log('[reset contrasena] ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="referrer" content="no-referrer">
    <title>TDV — Nueva contraseña</title>
    <link rel="stylesheet" href="css/style.css?v=2">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <div class="login-logo">
            <h1>TDV Seguridad</h1>
            <p>Nueva contraseña</p>
        </div>

<?php if (!$valido): ?>
        <div class="alert alert-danger show" role="alert">
            <span>&#9888;</span>
            <span>El enlace no es válido o ya venció (dura 30 minutos y se puede usar una sola vez).</span>
        </div>
        <a href="olvide_contrasena.php" class="btn btn-primary" style="display:block;text-align:center;text-decoration:none;">
            Pedir un enlace nuevo
        </a>
<?php else: ?>
        <div class="alert alert-danger"  id="newError"   role="alert"><span>&#9888;</span><span id="newErrorMsg"></span></div>
        <div class="alert alert-success" id="newSuccess" role="alert"><span>&#9989;</span><span>Tu contraseña se cambió correctamente. Ya podés ingresar con la nueva.</span></div>

        <form id="formNueva" novalidate>
            <div class="form-group">
                <label for="contrasena">Nueva contraseña</label>
                <input type="password" id="contrasena"
                       autocomplete="new-password"
                       placeholder="Mínimo 6 caracteres"
                       minlength="6" required autofocus>
            </div>

            <div class="form-group">
                <label for="confirmar">Repetir contraseña</label>
                <input type="password" id="confirmar"
                       autocomplete="new-password"
                       placeholder="Repita la contraseña"
                       minlength="6" required>
            </div>

            <label style="display:flex;align-items:center;gap:.4rem;font-size:.85rem;margin-bottom:1rem;cursor:pointer;">
                <input type="checkbox" id="verClave"> Mostrar contraseñas
            </label>

            <button type="submit" class="btn btn-primary" id="btnGuardar">
                Guardar contraseña
            </button>
        </form>

        <a href="index.php" class="btn btn-primary" id="btnIrLogin"
           style="display:none;text-align:center;text-decoration:none;">Ir a ingresar</a>
<?php endif; ?>

        <p style="text-align:center;margin-top:1.2rem;font-size:.88rem;">
            <a href="index.php" style="color:var(--accent);">&larr; Volver a ingresar</a>
        </p>
    </div>
</div>

<?php if ($valido): ?>
<script>
const TOKEN = <?= json_encode($token) ?>;

document.getElementById('verClave').addEventListener('change', function() {
    const tipo = this.checked ? 'text' : 'password';
    document.getElementById('contrasena').type = tipo;
    document.getElementById('confirmar').type  = tipo;
});

document.getElementById('formNueva').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn       = document.getElementById('btnGuardar');
    const errDiv    = document.getElementById('newError');
    const errMsg    = document.getElementById('newErrorMsg');
    const contrasena = document.getElementById('contrasena').value;
    const confirmar  = document.getElementById('confirmar').value;

    errDiv.classList.remove('show');

    let error = '';
    if (!contrasena || !confirmar)       error = 'Complete ambos campos.';
    else if (contrasena.length < 6)      error = 'La contraseña debe tener al menos 6 caracteres.';
    else if (contrasena !== confirmar)   error = 'Las contraseñas no coinciden.';
    if (error) {
        errMsg.textContent = error;
        errDiv.classList.add('show');
        return;
    }

    btn.disabled    = true;
    btn.textContent = 'Guardando...';

    try {
        const res  = await fetch('api/restablecer_contrasena.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ token: TOKEN, contrasena, confirmar })
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok && data.success) {
            document.getElementById('formNueva').style.display = 'none';
            document.getElementById('newSuccess').classList.add('show');
            document.getElementById('btnIrLogin').style.display = 'block';
        } else {
            errMsg.textContent = data.error || 'No se pudo cambiar la contraseña.';
            if (data.token_invalido) {
                errMsg.innerHTML = '';
                errMsg.append(data.error + ' ');
                const a = document.createElement('a');
                a.href = 'olvide_contrasena.php';
                a.textContent = 'Pedir enlace nuevo';
                errMsg.append(a);
            }
            errDiv.classList.add('show');
            btn.disabled    = false;
            btn.textContent = 'Guardar contraseña';
        }
    } catch (err) {
        errMsg.textContent = 'No se pudo conectar al servidor. Intente nuevamente.';
        errDiv.classList.add('show');
        btn.disabled    = false;
        btn.textContent = 'Guardar contraseña';
    }
});
</script>
<?php endif; ?>

</body>
</html>
