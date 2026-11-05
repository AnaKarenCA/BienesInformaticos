-- El permiso existente "Imprimir bienes" controla la visualización y generación
-- del QR. Requiere además la consulta base del inventario en la aplicación.
INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT 'Imprimir bienes', 'bienes-imprimir',
       'Imprimir la etiqueta/código QR de un bien.', NOW()
WHERE NOT EXISTS (
  SELECT 1 FROM bee_permisos WHERE slug = 'bienes-imprimir'
);

-- Configuración inicial autorizada para los tres roles estándar.
INSERT INTO bee_roles_permisos (id_role, id_permiso)
SELECT r.id, p.id
FROM bee_roles r
JOIN bee_permisos p ON p.slug = 'bienes-imprimir'
WHERE r.slug IN ('admin', 'capturista', 'consultor')
  AND NOT EXISTS (
    SELECT 1 FROM bee_roles_permisos rp
    WHERE rp.id_role = r.id AND rp.id_permiso = p.id
  );
