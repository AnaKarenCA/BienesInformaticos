-- Registro centralizado de sesiones autenticadas por usuario.
-- Migración aditiva e idempotente. No modifica ni elimina datos patrimoniales.
CREATE TABLE IF NOT EXISTS bee_user_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  public_id CHAR(64) NOT NULL,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  auth_generation CHAR(64) NOT NULL,
  session_id_hash CHAR(64) NULL,
  created_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  last_access_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  expires_at DATETIME(6) NOT NULL,
  revoked_at DATETIME(6) NULL,
  revoke_reason VARCHAR(120) NULL,
  replaced_by_session_id BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bee_user_sessions_public_id (public_id),
  UNIQUE KEY uq_bee_user_sessions_token_hash (token_hash),
  KEY idx_bee_user_sessions_user_active (user_id, revoked_at, expires_at),
  KEY idx_bee_user_sessions_last_access (user_id, last_access_at),
  CONSTRAINT fk_bee_user_sessions_user FOREIGN KEY (user_id) REFERENCES bee_users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bee_user_sessions_replaced_by FOREIGN KEY (replaced_by_session_id) REFERENCES bee_user_sessions(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
