-- Bicicletas y patente en tramite.
-- tipo_vehiculo.motorizado: 0 = sin motor (bicicleta). Los vehiculos sin motor no llevan
-- patente ni VTV, y en su checklist encendido, tablero, aceite y tanque quedan como No aplica.
-- vehiculos.patente_en_tramite: 1 = todavia no tiene patente asignada (patente queda en NULL).
-- Ejecutar una sola vez sobre la base de produccion (admin/migraciones.php).

ALTER TABLE tipo_vehiculo
  ADD COLUMN motorizado tinyint(1) NOT NULL DEFAULT 1;

INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion, motorizado)
SELECT 'Bicicleta', 'BIC', 'Bicicleta', 0
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'BIC');

ALTER TABLE vehiculos
  ADD COLUMN patente_en_tramite tinyint(1) NOT NULL DEFAULT 0
