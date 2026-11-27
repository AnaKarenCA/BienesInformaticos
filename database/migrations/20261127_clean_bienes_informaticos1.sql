-- Limpieza de la copia de producción bienes_informaticos1.
-- Se ejecuta únicamente contra la copia, nunca contra bienes_informaticos.
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM baja_resguardo;
DELETE FROM revision_bien;
DELETE FROM revision_campana_bien;
DELETE FROM revision_campana;
DELETE FROM movimiento_bien;
DELETE FROM traspaso_documento;
DELETE FROM traspaso_evento;
DELETE FROM traspaso_bien;
DELETE FROM traspaso;
DELETE FROM resguardo;
DELETE FROM codigo_barra;
DELETE FROM componente;
DELETE FROM bien;
DELETE FROM resguardante;
DELETE FROM ubicacion;
DELETE FROM marca;
DELETE FROM modelo;
DELETE FROM color;
DELETE FROM material;
DELETE FROM activo_especifico;
DELETE FROM grupo_activo;
DELETE FROM activo_generico;
DELETE FROM bee_profile_security_attempts;
DELETE FROM bee_user_sessions;
DELETE FROM password_reset_requests;
DELETE FROM audit_log;
DELETE FROM options;
DELETE FROM bee_users WHERE username <> 'bee';
DELETE FROM unidad_administrativa WHERE codigo_ua = 'UA-PF008';

SET FOREIGN_KEY_CHECKS = 1;
