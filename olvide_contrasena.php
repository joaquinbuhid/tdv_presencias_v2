<?php
session_start();
if (isset($_SESSION['empleado_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="mobile-web-app-capable" content="yes">
    <title>TDV — Recuperar contraseña</title>
    <link rel="stylesheet" href="css/style.css?v=2">
    <link rel="icon" href="favicon.ico" type="image/x-icon">
</head>
<body>

<div class="login-wrap">
    <div class="login-card">

        <div class="login-logo">
            <h1>TDV Seguridad</h1>
            <p>Recuperar contraseña</p>
        </div>

        <div class="alert alert-danger"  id="resetError"   role="alert"><span>&#9888;</span><span id="resetErrorMsg"></span></div>
        <div class="alert alert-success" id="resetSuccess" role="alert"><span>&#9989;</span><span id="resetSuccessMsg"></span></div>

        <form id="formOlvide" novalidate>
            <p style="font-size:.9rem;color:var(--text-muted);margin-bottom:1rem;">
                Ingresá el email con el que te registraste y te vamos a enviar un enlace para crear una nueva contraseña.
                El enlace vence en 30 minutos.
            </p>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       autocomplete="email"
                       placeholder="Ingrese su email"
                       required autofocus>
            </div>

            <button type="submit" class="btn btn-primary" id="btnEnviar">
                Enviar enlace
            </button>
        </form>

        <p style="text-align:center;margin-top:1.2rem;font-size:.88rem;">
            <a href="index.php" style="color:var(--accent);">&larr; Volver a ingresar</a>
        </p>
    </div>
</div>

<script>
document.getElementById('formOlvide').addEventListener('submit', async function(e) {
    e.preventDefault();

    const btn     = document.getElementById('btnEnviar');
    const errDiv  = document.getElementById('resetError');
    const errMsg  = document.getElementById('resetErrorMsg');
    const okDiv   = document.getElementById('resetSuccess');
    const okMsg   = document.getElementById('resetSuccessMsg');
    const email   = document.getElementById('email').value.trim();

    errDiv.classList.remove('show');
    okDiv.classList.remove('show');

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errMsg.textContent = 'Ingrese un email válido.';
        errDiv.classList.add('show');
        return;
    }

    btn.disabled    = true;
    btn.textContent = 'Enviando...';

    try {
        const res  = await fetch('api/solicitar_reset.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ email })
        });
        const data = await res.json().catch(() => ({}));

        if (res.ok && data.success) {
            okMsg.textContent = data.mensaje;
            okDiv.classList.add('show');
            btn.textContent = 'Enlace enviado';
            // Se deja deshabilitado un rato para que no lo aprieten varias veces seguidas.
            setTimeout(() => { btn.disabled = false; btn.textContent = 'Reenviar enlace'; }, 60000);
        } else {
            errMsg.textContent = data.error || 'No se pudo procesar el pedido.';
            errDiv.classList.add('show');
            btn.disabled    = false;
            btn.textContent = 'Enviar enlace';
        }
    } catch (err) {
        errMsg.textContent = 'No se pudo conectar al servidor. Intente nuevamente.';
        errDiv.classList.add('show');
        btn.disabled    = false;
        btn.textContent = 'Enviar enlace';
    }
});
</script>

</body>
</html>
