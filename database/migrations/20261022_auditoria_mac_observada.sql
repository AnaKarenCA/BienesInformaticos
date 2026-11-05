-- Fase 8: evidencia técnica complementaria de MAC observada por ARP local.
-- Migración aditiva; no rellena ni modifica eventos históricos.
-- Ejecutar únicamente después de respaldo verificable de bienes_informaticos.

-- MySQL 8.4 no acepta ADD COLUMN IF NOT EXISTS. Cada paso se protege con
-- information_schema para que una ejecución repetida siga siendo segura.
SET @audit_schema = DATABASE();

SET @audit_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@audit_schema AND TABLE_NAME='audit_log' AND COLUMN_NAME='mac_address') = 0,
  'ALTER TABLE audit_log ADD COLUMN mac_address CHAR(17) NULL AFTER ip_address', 'SELECT 1');
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;

SET @audit_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@audit_schema AND TABLE_NAME='audit_log' AND COLUMN_NAME='mac_source') = 0,
  'ALTER TABLE audit_log ADD COLUMN mac_source VARCHAR(80) NULL AFTER mac_address', 'SELECT 1');
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;

SET @audit_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@audit_schema AND TABLE_NAME='audit_log' AND COLUMN_NAME='mac_observed_at_utc') = 0,
  'ALTER TABLE audit_log ADD COLUMN mac_observed_at_utc DATETIME(6) NULL AFTER mac_source', 'SELECT 1');
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;

SET @audit_sql = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@audit_schema AND TABLE_NAME='audit_log' AND COLUMN_NAME='mac_confidence') = 0,
  'ALTER TABLE audit_log ADD COLUMN mac_confidence ENUM(''OBSERVADA_LOCAL'',''NO_DISPONIBLE'',''VERIFICADA_INSTITUCIONAL'') NULL AFTER mac_observed_at_utc', 'SELECT 1');
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;

SET @audit_sql = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@audit_schema AND TABLE_NAME='audit_log' AND INDEX_NAME='idx_audit_mac_observed') = 0,
  'ALTER TABLE audit_log ADD KEY idx_audit_mac_observed (mac_observed_at_utc)', 'SELECT 1');
PREPARE audit_stmt FROM @audit_sql; EXECUTE audit_stmt; DEALLOCATE PREPARE audit_stmt;
