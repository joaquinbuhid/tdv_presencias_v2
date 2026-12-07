-- Modulo de vehiculos: alta de vehiculos y registro de entrega / recepcion
-- con checklist de estado y fotos.
-- Ejecutar una sola vez sobre la base de produccion (admin/migraciones.php).
-- Valores del checklist en control_vehiculos: 2 = Bien, 1 = Regular, 0 = Mal, NULL = No aplica.
-- puntuacion: 0 a 100, calculada al registrar (Bien = 1, Regular = 0.5, Mal = 0, sin contar los No aplica).

CREATE TABLE IF NOT EXISTS tipo_vehiculo (
  id_tipo int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(40) NOT NULL,
  abreviatura varchar(5) NOT NULL,
  descripcion text DEFAULT NULL,
  PRIMARY KEY (id_tipo),
  UNIQUE KEY uq_tipo_vehiculo_abrev (abreviatura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion)
SELECT 'Camioneta', 'CAM', 'Camioneta'
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'CAM');

INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion)
SELECT 'Moto', 'MOT', 'Motocicleta'
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'MOT');

CREATE TABLE IF NOT EXISTS vehiculos (
  id_vehiculo int(11) NOT NULL AUTO_INCREMENT,
  codigo_vehiculo varchar(20) NOT NULL,
  tipo_vehiculo int(11) NOT NULL,
  marca varchar(60) DEFAULT NULL,
  modelo varchar(60) DEFAULT NULL,
  descripcion text DEFAULT NULL,
  patente varchar(15) DEFAULT NULL,
  empresa_id int(11) DEFAULT NULL,
  objetivo_id int(11) DEFAULT NULL,
  color varchar(30) DEFAULT NULL,
  fecha_venc_seguro date DEFAULT NULL,
  fecha_venc_patente date DEFAULT NULL,
  fecha_venc_VTV date DEFAULT NULL,
  activo tinyint(1) NOT NULL DEFAULT 1,
  fecha_alta timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_vehiculo),
  UNIQUE KEY uq_vehiculos_codigo (codigo_vehiculo),
  KEY idx_vehiculos_tipo (tipo_vehiculo),
  KEY idx_vehiculos_objetivo (objetivo_id),
  CONSTRAINT fk_vehiculos_tipo FOREIGN KEY (tipo_vehiculo) REFERENCES tipo_vehiculo (id_tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tipo_novedad_vehiculo (
  id_tipo int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(40) NOT NULL,
  descripcion text DEFAULT NULL,
  PRIMARY KEY (id_tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tipo_novedad_vehiculo (nombre, descripcion)
SELECT 'Entrega', 'El vigilador entrega el vehiculo'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad_vehiculo WHERE nombre = 'Entrega');

INSERT INTO tipo_novedad_vehiculo (nombre, descripcion)
SELECT 'Recepción', 'El vigilador recibe el vehiculo'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad_vehiculo WHERE nombre = 'Recepción');

CREATE TABLE IF NOT EXISTS control_vehiculos (
  id_control int(11) NOT NULL AUTO_INCREMENT,
  id_vehiculo int(11) NOT NULL,
  id_tipo_novedad int(11) NOT NULL,
  id_empleado int(11) NOT NULL,
  fecha_control date NOT NULL,
  hora_control time NOT NULL,
  encendido tinyint(1) DEFAULT NULL,
  tablero tinyint(1) DEFAULT NULL,
  luz_stop_reversa tinyint(1) DEFAULT NULL,
  luces_alta_baja tinyint(1) DEFAULT NULL,
  frenos tinyint(1) DEFAULT NULL,
  manubrio tinyint(1) DEFAULT NULL,
  aceite_motor tinyint(1) DEFAULT NULL,
  espejos tinyint(1) DEFAULT NULL,
  ruedas tinyint(1) DEFAULT NULL,
  tanque_nafta tinyint(1) DEFAULT NULL,
  manija_embrague_freno tinyint(1) DEFAULT NULL,
  chasis tinyint(1) DEFAULT NULL,
  transmision tinyint(1) DEFAULT NULL,
  herramientas tinyint(1) DEFAULT NULL,
  plasticos tinyint(1) DEFAULT NULL,
  ploteo tinyint(1) DEFAULT NULL,
  observaciones text DEFAULT NULL,
  desperfectos text DEFAULT NULL,
  puntuacion tinyint(3) UNSIGNED DEFAULT NULL,
  ip_dispositivo varchar(50) DEFAULT NULL,
  fecha_registro timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_control),
  KEY idx_control_vehiculo_fecha (id_vehiculo, fecha_control),
  KEY idx_control_empleado (id_empleado),
  KEY idx_control_fecha (fecha_control, hora_control),
  CONSTRAINT fk_control_vehiculo FOREIGN KEY (id_vehiculo) REFERENCES vehiculos (id_vehiculo),
  CONSTRAINT fk_control_tipo_novedad FOREIGN KEY (id_tipo_novedad) REFERENCES tipo_novedad_vehiculo (id_tipo),
  CONSTRAINT fk_control_empleado FOREIGN KEY (id_empleado) REFERENCES empleados (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS fotos_control_vehiculo (
  id_foto int(11) NOT NULL AUTO_INCREMENT,
  id_control int(11) NOT NULL,
  url varchar(255) NOT NULL,
  PRIMARY KEY (id_foto),
  KEY idx_fotos_control (id_control),
  CONSTRAINT fk_fotos_control FOREIGN KEY (id_control) REFERENCES control_vehiculos (id_control) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
