-- Agrega a entrevistas si el postulante tiene licencia de conducir y el tipo (texto libre).
-- tiene_licencia: 'si'/'no'. tipo_licencia: solo se guarda cuando tiene_licencia = 'si'.
-- Ejecutar una sola vez sobre la base de produccion (admin/migraciones.php).

ALTER TABLE entrevistas
  ADD COLUMN IF NOT EXISTS tiene_licencia enum('si','no') DEFAULT NULL AFTER titulo_secundario,
  ADD COLUMN IF NOT EXISTS tipo_licencia varchar(100) DEFAULT NULL AFTER tiene_licencia;
