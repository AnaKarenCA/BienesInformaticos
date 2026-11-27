ALTER TABLE ubicacion
  ADD COLUMN municipio_activo TINYINT(1) NOT NULL DEFAULT 1
  COMMENT 'Estado independiente del municipio; no modifica el estado de sus localidades';

CREATE INDEX idx_ubicacion_municipio_estado ON ubicacion (municipio, municipio_activo);
