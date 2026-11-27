-- Optimización preparada para la matriz de usuarios, roles y permisos.
-- Este archivo es deliberadamente NO EJECUTABLE de forma automática.
-- Revisar los resultados del preflight y aplicar manualmente los ALTER TABLE
-- únicamente cuando no existan duplicados ni registros huérfanos.

-- PRECHECK: slugs que impedirían índices únicos.
SELECT slug, COUNT(*) AS total
FROM bee_roles
GROUP BY slug
HAVING COUNT(*) > 1;

SELECT slug, COUNT(*) AS total
FROM bee_permisos
GROUP BY slug
HAVING COUNT(*) > 1;

-- PRECHECK: relaciones duplicadas y referencias huérfanas.
SELECT id_role, id_permiso, COUNT(*) AS total
FROM bee_roles_permisos
GROUP BY id_role, id_permiso
HAVING COUNT(*) > 1;

SELECT rp.id_role, rp.id_permiso
FROM bee_roles_permisos rp
LEFT JOIN bee_roles r ON r.id = rp.id_role
LEFT JOIN bee_permisos p ON p.id = rp.id_permiso
WHERE r.id IS NULL OR p.id IS NULL;

-- PRECHECK: confirmar los índices existentes antes de aplicar cambios.
SHOW INDEX FROM bee_roles;
SHOW INDEX FROM bee_permisos;
SHOW INDEX FROM bee_roles_permisos;

-- APLICACIÓN MANUAL (descomentar después de validar los prechecks):
-- ALTER TABLE bee_roles
--   ADD UNIQUE KEY uq_bee_roles_slug (slug);
-- ALTER TABLE bee_permisos
--   ADD UNIQUE KEY uq_bee_permisos_slug (slug);
-- ALTER TABLE bee_roles_permisos
--   ADD UNIQUE KEY uq_bee_roles_permisos_role_permission (id_role, id_permiso),
--   ADD KEY idx_bee_roles_permisos_permission_role (id_permiso, id_role);

-- REVERSIÓN MANUAL, si fuese necesario:
-- ALTER TABLE bee_roles DROP INDEX uq_bee_roles_slug;
-- ALTER TABLE bee_permisos DROP INDEX uq_bee_permisos_slug;
-- ALTER TABLE bee_roles_permisos
--   DROP INDEX uq_bee_roles_permisos_role_permission,
--   DROP INDEX idx_bee_roles_permisos_permission_role;
