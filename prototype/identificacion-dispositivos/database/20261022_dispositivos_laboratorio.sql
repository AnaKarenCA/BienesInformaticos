-- PROTOTIPO DE LABORATORIO. No ejecutar contra bienes_informaticos productiva.
-- La MAC es complementaria: mac_observada permite NULL y nunca identifica por
-- sí sola al dispositivo o a la persona que lo utiliza.

CREATE TABLE lab_dispositivo_institucional (
  id_dispositivo BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identificador_institucional VARCHAR(80) NOT NULL,
  id_bien_referencia BIGINT UNSIGNED NULL,
  certificado_fingerprint_sha256 CHAR(64) NOT NULL,
  estado_administracion ENUM('ACTIVO','REVOCADO','RETIRADO') NOT NULL DEFAULT 'ACTIVO',
  estado_confianza ENUM('ENROLADO','REVOCADO') NOT NULL DEFAULT 'ENROLADO',
  creado_en_utc DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  actualizado_en_utc DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id_dispositivo),
  UNIQUE KEY uq_lab_dispositivo_identificador (identificador_institucional),
  UNIQUE KEY uq_lab_dispositivo_fingerprint (certificado_fingerprint_sha256)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lab_dispositivo_observacion (
  id_observacion BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_dispositivo BIGINT UNSIGNED NOT NULL,
  request_id CHAR(36) NOT NULL,
  mac_observada CHAR(17) NULL,
  interfaz_nombre VARCHAR(255) NULL,
  interfaz_tipo VARCHAR(80) NULL,
  mac_tipo ENUM('FISICA','LOCALMENTE_ADMINISTRADA','AUSENTE','DESCONOCIDA') NOT NULL,
  fuente VARCHAR(80) NOT NULL DEFAULT 'AGENTE_INSTITUCIONAL_AUTENTICADO',
  observada_en_utc DATETIME(6) NOT NULL,
  recibida_en_utc DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  estado_confianza ENUM('VERIFICADA','SIN_MAC','RECHAZADA') NOT NULL,
  ip_origen VARCHAR(45) NULL,
  PRIMARY KEY (id_observacion),
  UNIQUE KEY uq_lab_observacion_request (request_id),
  KEY idx_lab_observacion_dispositivo_fecha (id_dispositivo, observada_en_utc),
  CONSTRAINT fk_lab_observacion_dispositivo FOREIGN KEY (id_dispositivo)
    REFERENCES lab_dispositivo_institucional(id_dispositivo) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lab_desafio_sesion_dispositivo (
  id_desafio CHAR(36) NOT NULL,
  session_id_hash CHAR(64) NOT NULL,
  nonce_hash CHAR(64) NOT NULL,
  expira_en_utc DATETIME(6) NOT NULL,
  respondido_en_utc DATETIME(6) NULL,
  id_dispositivo BIGINT UNSIGNED NULL,
  PRIMARY KEY (id_desafio),
  UNIQUE KEY uq_lab_desafio_nonce (nonce_hash),
  KEY idx_lab_desafio_sesion (session_id_hash, expira_en_utc),
  CONSTRAINT fk_lab_desafio_dispositivo FOREIGN KEY (id_dispositivo)
    REFERENCES lab_dispositivo_institucional(id_dispositivo) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
