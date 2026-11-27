-- Permisos independientes de navegación para la matriz.
-- Aplicar manualmente después de revisar el precheck; no elimina ni renombra
-- permisos funcionales existentes.

-- PRECHECK
SELECT slug, COUNT(*) AS total
FROM bee_permisos
WHERE slug IN (
  'menu-inicio', 'menu-inventario', 'menu-identificar-bien',
  'menu-documentos-traspasos'
)
GROUP BY slug
HAVING COUNT(*) > 1;

-- CREACIÓN IDEMPOTENTE
INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT p.nombre, p.slug, p.descripcion, NOW()
FROM (
  SELECT 'Mostrar Inicio' AS nombre, 'menu-inicio' AS slug, 'Mostrar la opción Inicio en el menú principal.' AS descripcion
  UNION ALL SELECT 'Mostrar Inventario', 'menu-inventario', 'Mostrar la sección Inventario y sus entradas de navegación.'
  UNION ALL SELECT 'Mostrar Identificar bien', 'menu-identificar-bien', 'Mostrar la entrada Identificar bien dentro de Inventario.'
  UNION ALL SELECT 'Mostrar Documentos y traspasos', 'menu-documentos-traspasos', 'Mostrar el grupo Documentos y traspasos en el menú principal.'
) p
WHERE NOT EXISTS (SELECT 1 FROM bee_permisos existing WHERE existing.slug = p.slug);

-- Conserva la navegación que ya tenían los perfiles mediante sus permisos de
-- consulta. Las asignaciones son idempotentes y no conceden operaciones CRUD.
INSERT INTO bee_roles_permisos (id_role, id_permiso)
SELECT DISTINCT r.id, nav.id
FROM bee_roles r
 JOIN bee_permisos nav ON nav.slug IN ('menu-inicio', 'menu-inventario', 'menu-identificar-bien', 'menu-documentos-traspasos')
JOIN bee_permisos source ON (
  (nav.slug = 'menu-inicio' AND source.slug = 'inicio-consultar') OR
  (nav.slug IN ('menu-inventario', 'menu-identificar-bien') AND source.slug = 'bienes-consultar') OR
  (nav.slug = 'menu-documentos-traspasos' AND source.slug IN ('resguardos-consultar', 'traspasos-consultar', 'documentos-consultar'))
)
JOIN bee_roles_permisos source_rp ON source_rp.id_role = r.id AND source_rp.id_permiso = source.id
WHERE NOT EXISTS (
  SELECT 1 FROM bee_roles_permisos existing
  WHERE existing.id_role = r.id AND existing.id_permiso = nav.id
);

-- REVERSIÓN MANUAL (solo si se decide retirar esta separación):
-- DELETE rp FROM bee_roles_permisos rp
-- JOIN bee_permisos p ON p.id = rp.id_permiso
-- WHERE p.slug IN ('menu-inicio', 'menu-inventario', 'menu-identificar-bien', 'menu-documentos-traspasos');
-- DELETE FROM bee_permisos
-- WHERE slug IN ('menu-inicio', 'menu-inventario', 'menu-identificar-bien', 'menu-documentos-traspasos');
