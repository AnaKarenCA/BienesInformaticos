-- Registro de intentos de operaciones sensibles del perfil.
-- No almacena contraseñas, hashes ni valores introducidos por el usuario.
CREATE TABLE IF NOT EXISTS bee_profile_security_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  action VARCHAR(40) NOT NULL,
  session_fingerprint CHAR(64) NOT NULL,
  ip_fingerprint CHAR(64) NOT NULL,
  succeeded TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (id),
  KEY idx_profile_security_user_action_time (user_id, action, created_at),
  KEY idx_profile_security_session_action_time (session_fingerprint, action, created_at),
  KEY idx_profile_security_ip_action_time (ip_fingerprint, action, created_at),
  CONSTRAINT fk_profile_security_user FOREIGN KEY (user_id) REFERENCES bee_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
