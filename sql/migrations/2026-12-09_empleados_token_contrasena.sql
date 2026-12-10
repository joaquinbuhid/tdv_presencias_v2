-- Recuperacion de contrasena ("¿Olvidaste tu contraseña?").
-- empleados.token: hash SHA-256 del token enviado por mail (el token en claro solo viaja en el link).
-- empleados.token_vencimiento: fecha y hora en que vence el token (30 minutos despues de pedirlo).
-- Al cambiar la contrasena ambos campos vuelven a NULL.
-- Ejecutar una sola vez sobre la base de produccion (admin/migraciones.php).

ALTER TABLE empleados
  ADD COLUMN token varchar(64) DEFAULT NULL,
  ADD COLUMN token_vencimiento datetime DEFAULT NULL,
  ADD KEY idx_empleados_token (token);
