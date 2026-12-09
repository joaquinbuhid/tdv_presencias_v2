-- ============================================================
-- TDV Presencias v2 - Esquema base nueva
-- ============================================================

CREATE TABLE IF NOT EXISTS empresas (
  id_empresa int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(50) DEFAULT NULL,
  PRIMARY KEY (id_empresa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS objetivos (
  id_objetivo int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(100) DEFAULT NULL,
  descripcion text DEFAULT NULL,
  coord_lat decimal(10,8) DEFAULT NULL,
  coord_long decimal(11,8) DEFAULT NULL,
  rad_metros int(11) DEFAULT NULL,
  supervisor_id int(11) DEFAULT NULL,
  PRIMARY KEY (id_objetivo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tipo_novedad (
  id_tipo int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(40) NOT NULL,
  descripcion text DEFAULT NULL,
  PRIMARY KEY (id_tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS empleados (
  id_empleado int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(100) NOT NULL,
  fecha_nac date NOT NULL,
  est_civil varchar(50) NOT NULL,
  empresa_id int(11) DEFAULT NULL,
  domicilio text NOT NULL,
  CUIL varchar(20) NOT NULL,
  DNI varchar(20) DEFAULT NULL,
  telefono varchar(20) NOT NULL,
  nro_legajo varchar(20) DEFAULT NULL,
  nro_credencial varchar(20) DEFAULT NULL,
  fecha_venc_cred date DEFAULT NULL,
  activo tinyint(1) NOT NULL DEFAULT 1,
  objetivo_id int(11) DEFAULT NULL,
  hora_entrada time DEFAULT NULL,
  hora_salida time DEFAULT NULL,
  pendiente tinyint(1) NOT NULL DEFAULT 0,
  email varchar(100) NOT NULL,
  contrasena varchar(250) NOT NULL,
  fecha_alta date DEFAULT (curdate()),
  tipo int(11) DEFAULT NULL,
  url_leg text DEFAULT NULL,
  nacionalidad varchar(100) DEFAULT NULL,
  PRIMARY KEY (id_empleado),
  KEY idx_empleados_email (email),
  KEY idx_empleados_cuil (CUIL),
  KEY idx_empleados_dni (DNI),
  KEY idx_empleados_tipo (tipo),
  KEY idx_empleados_objetivo (objetivo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos_empresas (
  id_movimiento_emp int(11) NOT NULL AUTO_INCREMENT,
  empresa_ant_id int(11) DEFAULT NULL,
  empresa_nuevo_id int(11) DEFAULT NULL,
  fecha date NOT NULL,
  empleado_id int(11) NOT NULL,
  id_usuario int(11) DEFAULT NULL,
  PRIMARY KEY (id_movimiento_emp),
  KEY idx_mov_emp_usuario (id_usuario),
  CONSTRAINT fk_mov_emp_usuario FOREIGN KEY (id_usuario) REFERENCES empleados (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos_objetivos (
  id_movimiento_obj int(11) NOT NULL AUTO_INCREMENT,
  objetivo_ant_id int(11) DEFAULT NULL,
  objetivo_nuevo_id int(11) DEFAULT NULL,
  fecha date NOT NULL,
  empleado_id int(11) NOT NULL,
  id_usuario int(11) DEFAULT NULL,
  PRIMARY KEY (id_movimiento_obj),
  KEY idx_mov_obj_usuario (id_usuario),
  CONSTRAINT fk_mov_obj_usuario FOREIGN KEY (id_usuario) REFERENCES empleados (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS novedades (
  id_novedad int(11) NOT NULL AUTO_INCREMENT,
  fecha date NOT NULL,
  hora time NOT NULL,
  tipo_novedad int(11) NOT NULL,
  observaciones text DEFAULT NULL,
  empleado_id int(11) NOT NULL,
  ip_dispositivo varchar(50) DEFAULT NULL,
  dispositivo_id varchar(64) DEFAULT NULL,
  modelo_disp varchar(100) DEFAULT NULL,
  user_agent varchar(255) DEFAULT NULL,
  coord_lat decimal(10,8) DEFAULT NULL,
  coord_long decimal(11,8) DEFAULT NULL,
  objetivo_id int(11) DEFAULT NULL,
  precision_m int(11) DEFAULT NULL,
  PRIMARY KEY (id_novedad),
  KEY idx_novedades_empleado_fecha (empleado_id, fecha),
  KEY idx_novedades_tipo (tipo_novedad),
  KEY idx_novedades_objetivo (objetivo_id),
  KEY idx_novedades_dispositivo (dispositivo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Intentos de marca rechazados por ubicación (fuera del radio o GPS impreciso).
-- Sirve para ver de dónde salen las distancias que informa la app y auditar rechazos.
CREATE TABLE IF NOT EXISTS marcas_rechazadas (
  id_rechazo int(11) NOT NULL AUTO_INCREMENT,
  fecha_hora datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  empleado_id int(11) NOT NULL,
  objetivo_id int(11) DEFAULT NULL,
  tipo_novedad int(11) DEFAULT NULL,
  motivo varchar(20) NOT NULL,              -- 'fuera_radio' | 'gps_impreciso'
  coord_lat decimal(10,8) DEFAULT NULL,
  coord_long decimal(11,8) DEFAULT NULL,
  precision_m int(11) DEFAULT NULL,
  distancia_m int(11) DEFAULT NULL,
  radio_m int(11) DEFAULT NULL,
  ip_dispositivo varchar(50) DEFAULT NULL,
  dispositivo_id varchar(64) DEFAULT NULL,
  modelo_disp varchar(100) DEFAULT NULL,
  user_agent varchar(255) DEFAULT NULL,
  PRIMARY KEY (id_rechazo),
  KEY idx_rechazos_empleado_fecha (empleado_id, fecha_hora),
  KEY idx_rechazos_objetivo (objetivo_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS postulantes (
  id int(11) NOT NULL AUTO_INCREMENT,
  nombre_completo varchar(255) NOT NULL,
  dni varchar(20) NOT NULL,
  fecha_nacimiento date NOT NULL,
  telefono varchar(50) NOT NULL,
  email varchar(255) NOT NULL,
  localidad_residencia varchar(255) NOT NULL,
  experiencia_seguridad enum('si','no') NOT NULL,
  curso_habilitante enum('si','no') NOT NULL,
  credencial_vigente enum('si','no') NOT NULL,
  disponibilidad_horaria enum('Full Time','Turno Diurno','Turno Nocturno','Rotativos') NOT NULL,
  puesto_postula varchar(255) NOT NULL,
  parte_track_seguridad enum('si','no') NOT NULL,
  archivo_adjunto varchar(255) DEFAULT NULL,
  genero varchar(50) DEFAULT NULL,
  monotributista enum('si','no') NOT NULL,
  baja_adjunta varchar(255) DEFAULT NULL,
  url_baja text DEFAULT NULL,
  es_monotributista int(11) NOT NULL,
  fecha_registro timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id),
  KEY idx_postulantes_fecha (fecha_registro),
  UNIQUE KEY uq_postulantes_dni (dni),
  KEY idx_postulantes_puesto (puesto_postula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Postulantes: puntaje de mérito calculado por IA a partir del CV.
-- Tabla aparte para no tocar `postulantes` (compartida con el formulario público).
CREATE TABLE IF NOT EXISTS postulantes_evaluacion_ia (
  postulante_id int(11) NOT NULL,
  estado varchar(20) NOT NULL,
  puntaje tinyint(3) unsigned DEFAULT NULL,
  resumen text DEFAULT NULL,
  detalle longtext DEFAULT NULL,
  error varchar(500) DEFAULT NULL,
  modelo varchar(100) DEFAULT NULL,
  evaluado_por_id int(11) DEFAULT NULL,
  evaluado_por varchar(255) DEFAULT NULL,
  evaluado_en datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (postulante_id),
  KEY idx_postulantes_eval_puntaje (puntaje)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS entrevistas (
  id_entrevista int(11) NOT NULL AUTO_INCREMENT,
  postulante_id int(11) DEFAULT NULL,
  empleado_id int(11) DEFAULT NULL,
  fecha_entrevista datetime NOT NULL DEFAULT current_timestamp(),
  -- Snapshot de los datos del postulante al momento de la entrevista
  nombre_completo varchar(255) DEFAULT NULL,
  dni varchar(20) DEFAULT NULL,
  fecha_nacimiento date DEFAULT NULL,
  telefono varchar(50) DEFAULT NULL,
  email varchar(255) DEFAULT NULL,
  localidad_residencia varchar(255) DEFAULT NULL,
  puesto_postula varchar(255) DEFAULT NULL,
  disponibilidad_horaria varchar(50) DEFAULT NULL,
  experiencia_seguridad varchar(10) DEFAULT NULL,
  curso_habilitante varchar(10) DEFAULT NULL,
  credencial_vigente varchar(10) DEFAULT NULL,
  parte_track_seguridad varchar(10) DEFAULT NULL,
  monotributista varchar(10) DEFAULT NULL,
  genero varchar(50) DEFAULT NULL,
  -- Datos cargados durante la entrevista
  peso decimal(5,1) DEFAULT NULL,
  altura decimal(5,1) DEFAULT NULL,
  relacion_peso_altura tinyint(4) DEFAULT NULL,
  apariencia_vestimenta tinyint(4) DEFAULT NULL,
  modulacion_habla tinyint(4) DEFAULT NULL,
  estado_civil varchar(50) DEFAULT NULL,
  hijos int(11) DEFAULT NULL,
  domicilio varchar(255) DEFAULT NULL,
  tiene_vehiculo enum('si','no') DEFAULT NULL,
  vehiculo varchar(255) DEFAULT NULL,
  fecha_ultimo_trabajo date DEFAULT NULL,
  punto_ultimo_trabajo tinyint(4) NOT NULL DEFAULT 0,
  tiene_familiares enum('si','no') DEFAULT NULL,
  familiares varchar(255) DEFAULT NULL,
  curso_vigilador_verificado enum('si','no') DEFAULT NULL,
  titulo_secundario enum('si','no') DEFAULT NULL,
  convocado tinyint(1) NOT NULL DEFAULT 0,
  contratado tinyint(1) NOT NULL DEFAULT 0,
  valoracion_personal tinyint(4) DEFAULT NULL,
  valoracion_texto text DEFAULT NULL,
  puntaje_sin_valoracion int(11) DEFAULT NULL,
  puntaje_total int(11) DEFAULT NULL,
  fecha_registro timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (id_entrevista),
  KEY idx_entrevistas_postulante (postulante_id),
  KEY idx_entrevistas_empleado (empleado_id),
  KEY idx_entrevistas_fecha (fecha_entrevista),
  CONSTRAINT fk_entrevistas_postulante FOREIGN KEY (postulante_id) REFERENCES postulantes (id) ON DELETE SET NULL,
  CONSTRAINT fk_entrevistas_empleado FOREIGN KEY (empleado_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Vehiculos (entrega / recepcion) ----
-- Checklist: 2 = Bien, 1 = Regular, 0 = Mal, NULL = No aplica. puntuacion de 0 a 100.
CREATE TABLE IF NOT EXISTS tipo_vehiculo (
  id_tipo int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(40) NOT NULL,
  abreviatura varchar(5) NOT NULL,
  descripcion text DEFAULT NULL,
  motorizado tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo),
  UNIQUE KEY uq_tipo_vehiculo_abrev (abreviatura)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion)
SELECT 'Camioneta', 'CAM', 'Camioneta'
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'CAM');

INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion)
SELECT 'Moto', 'MOT', 'Motocicleta'
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'MOT');

-- Sin motor: no lleva patente ni VTV.
INSERT INTO tipo_vehiculo (nombre, abreviatura, descripcion, motorizado)
SELECT 'Bicicleta', 'BIC', 'Bicicleta', 0
WHERE NOT EXISTS (SELECT 1 FROM tipo_vehiculo WHERE abreviatura = 'BIC');

CREATE TABLE IF NOT EXISTS vehiculos (
  id_vehiculo int(11) NOT NULL AUTO_INCREMENT,
  codigo_vehiculo varchar(20) NOT NULL,
  tipo_vehiculo int(11) NOT NULL,
  marca varchar(60) DEFAULT NULL,
  modelo varchar(60) DEFAULT NULL,
  descripcion text DEFAULT NULL,
  patente varchar(15) DEFAULT NULL,
  patente_en_tramite tinyint(1) NOT NULL DEFAULT 0,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tipo_novedad (nombre, descripcion)
SELECT 'Entrada', 'Registro de inicio de turno'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad WHERE nombre = 'Entrada');

INSERT INTO tipo_novedad (nombre, descripcion)
SELECT 'Salida', 'Registro de fin de turno'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad WHERE nombre = 'Salida');

INSERT INTO tipo_novedad (nombre, descripcion)
SELECT 'Novedad', 'Situacion especial durante el turno'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad WHERE nombre = 'Novedad');

INSERT INTO tipo_novedad (nombre, descripcion)
SELECT 'Incidente', 'Reporte de incidente o irregularidad'
WHERE NOT EXISTS (SELECT 1 FROM tipo_novedad WHERE nombre = 'Incidente');

-- Roles usados por el sistema en empleados.tipo:
-- 1 = vigilador, 2 = supervisor, 3 = oficinista, 4 = administrador.
-- Admin inicial de desarrollo. Usuario: admin@tdv.local / clave: password
-- Cambiar o eliminar antes de produccion.
INSERT INTO empleados
  (nombre, fecha_nac, est_civil, domicilio, CUIL, telefono, email, contrasena, activo, pendiente, tipo)
SELECT
  'Administrador Sistema', '1900-01-01', 'No informado', 'No informado', '00000000000', '0000000000',
  'admin@tdv.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 0, 4
WHERE NOT EXISTS (SELECT 1 FROM empleados WHERE email = 'admin@tdv.local');

-- ============================================================
-- Inventario de dispositivos y tickets de soporte
-- ============================================================

CREATE TABLE IF NOT EXISTS tipos_dispositivo (
  id_tipo_disp int(11) NOT NULL AUTO_INCREMENT,
  nombre varchar(60) NOT NULL,
  PRIMARY KEY (id_tipo_disp),
  UNIQUE KEY uq_tipos_dispositivo_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dispositivos (
  id_disp int(11) NOT NULL AUTO_INCREMENT,
  nombre_disp varchar(100) NOT NULL,
  usuario_disp varchar(100) DEFAULT NULL,
  clave_disp varchar(255) DEFAULT NULL,
  id_empleado int(11) DEFAULT NULL,
  observaciones_disp text DEFAULT NULL,
  id_tipo_disp int(11) NOT NULL,
  mother_disp varchar(150) DEFAULT NULL,
  micro_disp varchar(150) DEFAULT NULL,
  ram varchar(100) DEFAULT NULL,
  fuente varchar(100) DEFAULT NULL,
  PRIMARY KEY (id_disp),
  KEY idx_dispositivos_empleado (id_empleado),
  KEY idx_dispositivos_tipo (id_tipo_disp),
  CONSTRAINT fk_dispositivos_empleado FOREIGN KEY (id_empleado) REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_dispositivos_tipo FOREIGN KEY (id_tipo_disp) REFERENCES tipos_dispositivo (id_tipo_disp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tickets (
  id_ticket int(11) NOT NULL AUTO_INCREMENT,
  fecha_hora_creacion datetime NOT NULL DEFAULT current_timestamp(),
  fecha_hora_resuelto datetime DEFAULT NULL,
  id_dispositivo int(11) NOT NULL,
  resuelto_por int(11) DEFAULT NULL,
  pedido_por int(11) DEFAULT NULL,
  problema text NOT NULL,
  solucion text DEFAULT NULL,
  PRIMARY KEY (id_ticket),
  KEY idx_tickets_dispositivo (id_dispositivo),
  KEY idx_tickets_resuelto (fecha_hora_resuelto),
  KEY idx_tickets_pedido_por (pedido_por),
  KEY idx_tickets_resuelto_por (resuelto_por),
  CONSTRAINT fk_tickets_dispositivo FOREIGN KEY (id_dispositivo) REFERENCES dispositivos (id_disp),
  CONSTRAINT fk_tickets_pedido_por FOREIGN KEY (pedido_por) REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_tickets_resuelto_por FOREIGN KEY (resuelto_por) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO tipos_dispositivo (nombre) VALUES
  ('PC'), ('Notebook'), ('Celular'), ('Tablet'), ('Impresora'), ('Router'), ('Monitor'), ('Otro');

-- Retenciones: ingresos y sus facturas (admin/retenciones.php)
CREATE TABLE IF NOT EXISTS retenciones_ingresos (
  id            int unsigned  NOT NULL AUTO_INCREMENT,
  fecha         date          NOT NULL,
  periodo       varchar(20)   NOT NULL,              -- mes en letras: 'Noviembre'
  monto         decimal(14,2) NOT NULL,
  creado_por_id int           DEFAULT NULL,          -- empleado que registró el ingreso
  creado_por    varchar(100)  DEFAULT NULL,          -- nombre al momento de registrarlo
  creado_en     datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado_en  datetime      DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_ret_ingresos_fecha (eliminado_en, fecha),
  CONSTRAINT fk_ret_ingresos_creado_por FOREIGN KEY (creado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS retenciones_facturas (
  id               int unsigned  NOT NULL AUTO_INCREMENT,
  id_ingreso       int unsigned  NOT NULL,
  numero           varchar(50)   NOT NULL,
  objetivo         varchar(150)  NOT NULL,
  observaciones    text          DEFAULT NULL,
  adjunto_nombre   varchar(255)  DEFAULT NULL,       -- nombre original del archivo
  adjunto_disco    varchar(80)   DEFAULT NULL,       -- AAAA/MM/aleatorio.ext
  adjunto_mime     varchar(120)  DEFAULT NULL,
  adjunto_tamanio  int unsigned  DEFAULT NULL,
  creado_por_id    int           DEFAULT NULL,       -- empleado que cargó la factura
  creado_por       varchar(100)  DEFAULT NULL,       -- nombre al momento de cargarla
  creado_en        datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado_en     datetime      DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_ret_facturas_ingreso (id_ingreso, eliminado_en),
  CONSTRAINT fk_ret_facturas_ingreso FOREIGN KEY (id_ingreso) REFERENCES retenciones_ingresos (id) ON DELETE CASCADE,
  CONSTRAINT fk_ret_facturas_creado_por FOREIGN KEY (creado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pagos a vigiladores (admin/pagos.php)
CREATE TABLE IF NOT EXISTS pagos_listas (
  id             int unsigned NOT NULL AUTO_INCREMENT,
  nombre         varchar(120) NOT NULL,
  creado_por_id  int          DEFAULT NULL,
  creado_por     varchar(100) DEFAULT NULL,
  creado_en      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado_en   datetime     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_pagos_listas (eliminado_en, creado_en),
  CONSTRAINT fk_pagos_listas_creado_por FOREIGN KEY (creado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos_items (
  id             int unsigned  NOT NULL AUTO_INCREMENT,
  id_lista       int unsigned  NOT NULL,
  nombre         varchar(150)  NOT NULL,              -- nombre completo del vigilador
  monto          decimal(14,2) DEFAULT NULL,          -- NULL = todavía sin cargar
  observaciones  varchar(500)  DEFAULT NULL,
  banco          varchar(80)   DEFAULT NULL,          -- NULL = sin banco asignado
  -- Paso 1: quién agregó el nombre
  creado_por_id  int           DEFAULT NULL,
  creado_por     varchar(100)  DEFAULT NULL,
  creado_en      datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Paso 2: quién cargó el monto (último cambio)
  monto_por_id   int           DEFAULT NULL,
  monto_por      varchar(100)  DEFAULT NULL,
  monto_en       datetime      DEFAULT NULL,
  -- Paso 3: quién asignó el banco (último cambio)
  banco_por_id   int           DEFAULT NULL,
  banco_por      varchar(100)  DEFAULT NULL,
  banco_en       datetime      DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_pagos_items_lista (id_lista),
  CONSTRAINT fk_pagos_items_lista FOREIGN KEY (id_lista) REFERENCES pagos_listas (id) ON DELETE CASCADE,
  CONSTRAINT fk_pagos_items_creado_por FOREIGN KEY (creado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_pagos_items_monto_por  FOREIGN KEY (monto_por_id)  REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_pagos_items_banco_por  FOREIGN KEY (banco_por_id)  REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Descuentos a vigiladores (admin/descuentos.php)
CREATE TABLE IF NOT EXISTS descuentos_listas (
  id             int unsigned NOT NULL AUTO_INCREMENT,
  nombre         varchar(120) NOT NULL,
  estado         varchar(10)  NOT NULL DEFAULT 'carga',   -- 'carga' | 'revision'
  creado_por_id  int          DEFAULT NULL,
  creado_por     varchar(100) DEFAULT NULL,
  creado_en      datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  revision_por_id int         DEFAULT NULL,               -- quién la pasó a revisión
  revision_por   varchar(100) DEFAULT NULL,
  revision_en    datetime     DEFAULT NULL,
  eliminado_en   datetime     DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_desc_listas (eliminado_en, creado_en),
  CONSTRAINT fk_desc_listas_creado_por  FOREIGN KEY (creado_por_id)   REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_desc_listas_revision_por FOREIGN KEY (revision_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS descuentos_items (
  id                int unsigned  NOT NULL AUTO_INCREMENT,
  id_lista          int unsigned  NOT NULL,
  nombre            varchar(150)  NOT NULL,             -- vigilador (nombre a mano)
  empresa           varchar(30)   DEFAULT NULL,         -- Track Seguridad | TDV SRL | CCM | Limpieza
  adelantos         decimal(14,2) DEFAULT NULL,
  ropa_medico       decimal(14,2) DEFAULT NULL,         -- Desc. Ropa/médico
  otros             decimal(14,2) DEFAULT NULL,
  creado_por_id     int           DEFAULT NULL,
  creado_por        varchar(100)  DEFAULT NULL,
  creado_en         datetime      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_por_id int          DEFAULT NULL,         -- último cambio
  actualizado_por   varchar(100)  DEFAULT NULL,
  actualizado_en    datetime      DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_desc_items_lista (id_lista),
  CONSTRAINT fk_desc_items_lista FOREIGN KEY (id_lista) REFERENCES descuentos_listas (id) ON DELETE CASCADE,
  CONSTRAINT fk_desc_items_creado_por FOREIGN KEY (creado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL,
  CONSTRAINT fk_desc_items_actualizado_por FOREIGN KEY (actualizado_por_id) REFERENCES empleados (id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Historial de cada cambio (alta, edición y baja de filas)
CREATE TABLE IF NOT EXISTS descuentos_historial (
  id               int unsigned NOT NULL AUTO_INCREMENT,
  id_lista         int unsigned NOT NULL,
  id_item          int unsigned DEFAULT NULL,          -- sin FK: se conserva aunque se borre la fila
  vigilador        varchar(150) NOT NULL,
  accion           varchar(20)  NOT NULL,              -- 'alta' | 'cambio' | 'baja' | 'etapa'
  campo            varchar(20)  DEFAULT NULL,          -- nombre | adelantos | ropa_medico | otros
  valor_anterior   varchar(150) DEFAULT NULL,
  valor_nuevo      varchar(150) DEFAULT NULL,
  usuario_id       int          DEFAULT NULL,
  usuario          varchar(100) DEFAULT NULL,
  fecha            datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_desc_hist_lista (id_lista, fecha),
  KEY idx_desc_hist_item (id_item),
  CONSTRAINT fk_desc_hist_lista FOREIGN KEY (id_lista) REFERENCES descuentos_listas (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
