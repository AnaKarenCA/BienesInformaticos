-- Normaliza las relaciones de seguridad y retira tablas demo de Bee Framework.
-- Respaldo previo requerido:
-- database/backups/bienes_informaticos_pre_relaciones_demo_20261112.sql

-- Las aplicaciones existentes usan el slug del rol; se conserva para evitar
-- cambios funcionales, pero ahora queda referenciado y validado por MySQL.
ALTER TABLE bee_roles
  MODIFY slug VARCHAR(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  ADD UNIQUE KEY uq_bee_roles_slug (slug);

ALTER TABLE bee_permisos
  MODIFY slug VARCHAR(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  ADD UNIQUE KEY uq_bee_permisos_slug (slug);

ALTER TABLE bee_users
  MODIFY rol VARCHAR(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL DEFAULT 'consultor',
  ADD KEY idx_bee_users_rol (rol),
  ADD CONSTRAINT fk_bee_users_rol
    FOREIGN KEY (rol) REFERENCES bee_roles (slug)
    ON UPDATE CASCADE
    ON DELETE RESTRICT;

ALTER TABLE bee_roles_permisos
  ADD UNIQUE KEY uq_bee_roles_permisos (id_role, id_permiso),
  ADD CONSTRAINT fk_bee_roles_permisos_role
    FOREIGN KEY (id_role) REFERENCES bee_roles (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  ADD CONSTRAINT fk_bee_roles_permisos_permission
    FOREIGN KEY (id_permiso) REFERENCES bee_permisos (id)
    ON UPDATE CASCADE
    ON DELETE CASCADE;

ALTER TABLE password_reset_requests
  ADD CONSTRAINT fk_password_reset_user
    FOREIGN KEY (user_id) REFERENCES bee_users (id)
    ON UPDATE CASCADE
    ON DELETE SET NULL;

-- Tablas y endpoints de demostración que no pertenecen al inventario.
DROP TABLE IF EXISTS pruebas;
DROP TABLE IF EXISTS posts;
