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
