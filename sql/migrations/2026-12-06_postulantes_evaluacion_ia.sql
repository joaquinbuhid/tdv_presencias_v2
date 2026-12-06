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
