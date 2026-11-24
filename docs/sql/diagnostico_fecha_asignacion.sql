-- Ejecutar en la base de datos destino antes/después de la migración.
SELECT COUNT(*) AS bienes_con_resguardo_vigente
FROM bien b
JOIN resguardo r ON r.id_bien = b.id_bien AND r.activo = 1;

SELECT COUNT(*) AS resguardos_vigentes_sin_fecha
FROM resguardo
WHERE activo = 1 AND fecha_asignacion IS NULL;

SELECT COUNT(*) AS bienes_con_legado_null_y_resguardo_con_fecha
FROM bien b
JOIN resguardo r ON r.id_bien = b.id_bien AND r.activo = 1
WHERE b.fecha_asignacion IS NULL AND r.fecha_asignacion IS NOT NULL;

SELECT b.id_bien, b.clave_interna, r.id_resguardo,
       b.fecha_asignacion AS fecha_legada,
       r.fecha_asignacion AS fecha_resguardo
FROM bien b
JOIN resguardo r ON r.id_bien = b.id_bien AND r.activo = 1
WHERE r.fecha_asignacion IS NULL
ORDER BY b.id_bien;
