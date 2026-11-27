-- Guarda explícitamente el destino de la campaña para mostrarlo en los listados.
SET @has_id_unidad := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'revision_campana' AND COLUMN_NAME = 'id_unidad');
SET @sql := IF(@has_id_unidad = 0, 'ALTER TABLE revision_campana ADD COLUMN id_unidad INT NULL AFTER alcance', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_id_resguardante := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'revision_campana' AND COLUMN_NAME = 'id_resguardante');
SET @sql := IF(@has_id_resguardante = 0, 'ALTER TABLE revision_campana ADD COLUMN id_resguardante INT NULL AFTER id_unidad', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_key_unidad := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'revision_campana' AND INDEX_NAME = 'idx_revision_campana_unidad');
SET @sql := IF(@has_key_unidad = 0, 'ALTER TABLE revision_campana ADD KEY idx_revision_campana_unidad (id_unidad)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
SET @has_key_resguardante := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'revision_campana' AND INDEX_NAME = 'idx_revision_campana_resguardante');
SET @sql := IF(@has_key_resguardante = 0, 'ALTER TABLE revision_campana ADD KEY idx_revision_campana_resguardante (id_resguardante)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
