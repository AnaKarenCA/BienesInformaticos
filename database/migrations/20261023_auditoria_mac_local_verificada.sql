-- Amplía únicamente la clasificación de confianza de nuevos eventos de auditoría.
-- No actualiza, elimina ni recalcula registros históricos. Reejecutable en MySQL 8.4.
SET @audit_schema = DATABASE();
SET @audit_sql = IF(
  (SELECT COLUMN_TYPE FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @audit_schema AND TABLE_NAME = 'audit_log' AND COLUMN_NAME = 'mac_confidence') LIKE '%LOCAL_VERIFICADA%',
  'SELECT 1',
  'ALTER TABLE audit_log MODIFY COLUMN mac_confidence ENUM(''OBSERVADA_LOCAL'',''LOCAL_VERIFICADA'',''NO_DISPONIBLE'',''VERIFICADA_INSTITUCIONAL'') NULL'
);
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;
