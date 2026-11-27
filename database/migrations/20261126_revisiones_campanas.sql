-- Módulo aditivo de revisiones físicas. No altera bienes, resguardos ni movimientos existentes.
CREATE TABLE IF NOT EXISTS revision_campana (
  id_campana INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(180) NOT NULL,
  alcance ENUM('UNIDAD','RESGUARDANTE','SELECCION') NOT NULL,
  id_unidad INT NULL,
  id_resguardante INT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_limite DATE NOT NULL,
  estado ENUM('BORRADOR','VIGENTE','CERRADA','CANCELADA') NOT NULL DEFAULT 'BORRADOR',
  id_usuario_creador INT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_campana),
  KEY idx_revision_campana_estado_fechas (estado, fecha_inicio, fecha_limite),
  CONSTRAINT fk_revision_campana_usuario FOREIGN KEY (id_usuario_creador) REFERENCES bee_users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS revision_campana_bien (
  id_campana_bien INT NOT NULL AUTO_INCREMENT,
  id_campana INT NOT NULL,
  id_bien INT NOT NULL,
  estado ENUM('PENDIENTE','REVISADO','FUERA_ALCANCE') NOT NULL DEFAULT 'PENDIENTE',
  motivo_fuera_alcance VARCHAR(500) NULL,
  fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_campana_bien),
  UNIQUE KEY uq_revision_campana_bien (id_campana, id_bien),
  KEY idx_revision_campana_bien_estado (id_campana, estado),
  CONSTRAINT fk_revision_campana_bien_campana FOREIGN KEY (id_campana) REFERENCES revision_campana(id_campana) ON DELETE RESTRICT,
  CONSTRAINT fk_revision_campana_bien_bien FOREIGN KEY (id_bien) REFERENCES bien(id_bien) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS revision_bien (
  id_revision INT NOT NULL AUTO_INCREMENT,
  id_bien INT NOT NULL,
  id_campana INT NULL,
  id_usuario_revisor INT NULL,
  fecha_revision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resultado ENUM('CONFORME','CON_OBSERVACIONES','NO_LOCALIZADO') NOT NULL,
  id_estado_uso INT NULL,
  ubicacion_esperada VARCHAR(500) NULL,
  resguardante_esperado VARCHAR(305) NULL,
  ubicacion_verificada VARCHAR(500) NULL,
  observaciones VARCHAR(1500) NULL,
  anulada TINYINT(1) NOT NULL DEFAULT 0,
  motivo_anulacion VARCHAR(500) NULL,
  id_usuario_anula INT NULL,
  fecha_anulacion DATETIME NULL,
  PRIMARY KEY (id_revision),
  KEY idx_revision_bien_fecha (id_bien, fecha_revision),
  KEY idx_revision_campana_bien (id_campana, id_bien),
  CONSTRAINT fk_revision_bien_bien FOREIGN KEY (id_bien) REFERENCES bien(id_bien) ON DELETE RESTRICT,
  CONSTRAINT fk_revision_bien_campana FOREIGN KEY (id_campana) REFERENCES revision_campana(id_campana) ON DELETE RESTRICT,
  CONSTRAINT fk_revision_bien_revisor FOREIGN KEY (id_usuario_revisor) REFERENCES bee_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_revision_bien_anula FOREIGN KEY (id_usuario_anula) REFERENCES bee_users(id) ON DELETE SET NULL,
  CONSTRAINT fk_revision_bien_estado FOREIGN KEY (id_estado_uso) REFERENCES estado_uso(id_estado_uso) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT p.nombre, p.slug, p.descripcion, NOW() FROM (
  SELECT 'Consultar revisiones' AS nombre, 'revisiones-consultar' AS slug, 'Consultar campañas, revisiones e historial de revisión.' AS descripcion
  UNION ALL SELECT 'Registrar revisiones', 'revisiones-registrar', 'Registrar una revisión física sin modificar automáticamente los datos patrimoniales.'
  UNION ALL SELECT 'Administrar campañas de revisión', 'revisiones-campanas-administrar', 'Crear, cerrar o cancelar campañas de revisión.'
  UNION ALL SELECT 'Anular revisiones', 'revisiones-anular', 'Anular una revisión conservando su historial y motivo.'
  UNION ALL SELECT 'Exportar reportes de revisión', 'revisiones-exportar', 'Exportar el seguimiento de campañas y revisiones.'
) p WHERE NOT EXISTS (SELECT 1 FROM bee_permisos actual WHERE actual.slug = p.slug);

INSERT INTO bee_roles_permisos (id_role, id_permiso)
SELECT r.id, p.id FROM bee_roles r JOIN bee_permisos p
  ON p.slug IN ('revisiones-consultar','revisiones-registrar')
WHERE r.slug = 'capturista'
  AND NOT EXISTS (SELECT 1 FROM bee_roles_permisos rp WHERE rp.id_role = r.id AND rp.id_permiso = p.id);

INSERT INTO bee_roles_permisos (id_role, id_permiso)
SELECT r.id, p.id FROM bee_roles r JOIN bee_permisos p
  ON p.slug = 'revisiones-consultar'
WHERE r.slug = 'consultor'
  AND NOT EXISTS (SELECT 1 FROM bee_roles_permisos rp WHERE rp.id_role = r.id AND rp.id_permiso = p.id);
