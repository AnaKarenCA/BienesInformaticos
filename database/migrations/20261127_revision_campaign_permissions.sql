-- Permisos granulares para operar campañas de revisión desde la matriz.
INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT 'Crear campañas de revisión', 'revisiones-campanas-crear', 'Crear campañas y asignar sus bienes participantes.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM bee_permisos WHERE slug = 'revisiones-campanas-crear');

INSERT INTO bee_permisos (nombre, slug, descripcion, creado)
SELECT 'Cancelar campañas de revisión', 'revisiones-campanas-cancelar', 'Cancelar campañas de revisión vigentes.', NOW()
WHERE NOT EXISTS (SELECT 1 FROM bee_permisos WHERE slug = 'revisiones-campanas-cancelar');
