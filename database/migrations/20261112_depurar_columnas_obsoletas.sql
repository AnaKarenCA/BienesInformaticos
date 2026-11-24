-- Depuración autorizada de columnas obsoletas.
-- Ejecutar únicamente después de respaldar la base y verificar que DATABASE()
-- sea la base de BienesInformaticos1. Los ALTER TABLE hacen commit implícito.
-- Esta migración no elimina bien.fecha_asignacion ni resguardante.notas.

ALTER TABLE activo_especifico
  DROP COLUMN descripcion;

ALTER TABLE activo_generico
  DROP COLUMN descripcion;

ALTER TABLE grupo_activo
  DROP COLUMN descripcion;

ALTER TABLE baja_resguardo
  DROP COLUMN motivo;

ALTER TABLE bien
  DROP COLUMN material,
  DROP COLUMN color;

ALTER TABLE resguardante
  DROP INDEX clave_interna,
  DROP COLUMN clave_interna;

-- Verificación posterior sugerida:
-- SELECT TABLE_NAME, COLUMN_NAME
-- FROM information_schema.COLUMNS
-- WHERE TABLE_SCHEMA = DATABASE()
--   AND ((TABLE_NAME IN ('activo_especifico','activo_generico','grupo_activo') AND COLUMN_NAME='descripcion')
--     OR (TABLE_NAME='baja_resguardo' AND COLUMN_NAME='motivo')
--     OR (TABLE_NAME='bien' AND COLUMN_NAME IN ('material','color'))
--     OR (TABLE_NAME='resguardante' AND COLUMN_NAME='clave_interna'));
