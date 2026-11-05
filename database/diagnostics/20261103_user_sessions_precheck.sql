-- Sólo lectura: validar requisitos antes de aplicar la migración de sesiones.
SELECT DATABASE() AS database_name;
SELECT COUNT(*) AS bee_users_count FROM bee_users;
SELECT COUNT(*) AS active_users_with_legacy_token
FROM bee_users
WHERE activo = 1 AND auth_token IS NOT NULL;
SELECT COUNT(*) AS existing_session_table
FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name = 'bee_user_sessions';
