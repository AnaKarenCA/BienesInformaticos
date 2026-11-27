-- Registro de Auditoría del Sistema.
-- Fase 1: infraestructura y permisos únicamente.
-- Esta migración es aditiva e idempotente: no elimina ni recrea tablas existentes.

CREATE TABLE IF NOT EXISTS audit_log (
  id_auditoria BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  occurred_at_utc DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  id_usuario INT NULL,
  usuario_snapshot VARCHAR(255) NULL,
  accion VARCHAR(80) NOT NULL,
  modulo VARCHAR(80) NOT NULL,
  tabla_seccion VARCHAR(120) NOT NULL,
  id_registro VARCHAR(120) NULL,
  resultado ENUM('SUCCESS', 'FAILED', 'DENIED') NOT NULL DEFAULT 'SUCCESS',
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  session_id_hash CHAR(64) NULL,
  operation_id CHAR(36) NULL,
  observaciones VARCHAR(1000) NULL,
  valores_antes JSON NULL,
  valores_despues JSON NULL,
  schema_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id_auditoria),
  KEY idx_audit_fecha (occurred_at_utc),
  KEY idx_audit_usuario (id_usuario, occurred_at_utc),
  KEY idx_audit_accion (accion, occurred_at_utc),
  KEY idx_audit_entidad (tabla_seccion, id_registro),
  KEY idx_audit_resultado (resultado, occurred_at_utc),
  CONSTRAINT fk_audit_usuario
    FOREIGN KEY (id_usuario) REFERENCES bee_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- El permiso se crea una sola vez. No se asigna a roles operativos.
INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT 'Consultar auditoría del sistema', 'auditoria-consultar',
       'Consultar el Registro de Auditoría del Sistema.', NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM bee_permisos WHERE slug = 'auditoria-consultar'
);

-- Se asigna por slug de rol, nunca por una clave numérica fija.
-- Si el rol administrador no existe todavía, la asignación queda pendiente
-- y la migración no crea ni modifica roles.
INSERT INTO bee_roles_permisos (id_role, id_permiso)
SELECT r.id, p.id
FROM bee_roles r
INNER JOIN bee_permisos p ON p.slug = 'auditoria-consultar'
WHERE r.slug = 'admin'
  AND NOT EXISTS (
    SELECT 1
    FROM bee_roles_permisos rp
    WHERE rp.id_role = r.id AND rp.id_permiso = p.id
  );
