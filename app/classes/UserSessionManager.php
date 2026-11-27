<?php

/** Registro centralizado de una sesión persistente por usuario. */
class UserSessionManager
{
  private const TABLE = 'bee_user_sessions';
  private const TOUCH_INTERVAL = 30;
  private static ?bool $availability = null;

  public static function available(): bool
  {
    if (self::$availability !== null) return self::$availability;
    try {
      $rows = Model::query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '" . self::TABLE . "' LIMIT 1", []);
      return self::$availability = !empty($rows);
    } catch (Throwable $e) {
      return self::$availability = false;
    }
  }

  public static function activeForUser(int $userId): ?array
  {
    if ($userId < 1 || !self::available()) return null;
    $rows = Model::query('SELECT id, user_id, last_access_at FROM ' . self::TABLE . ' WHERE user_id = :user_id AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP(6) ORDER BY last_access_at DESC, id DESC LIMIT 1', ['user_id' => $userId]);
    return $rows[0] ?? null;
  }

  public static function activate(int $userId): array
  {
    if ($userId < 1 || !self::available()) throw new RuntimeException('El registro centralizado de sesiones no está disponible. Aplica la migración 20261103_user_sessions.sql.');
    $pdo = Db::connect(true);
    $pdo->beginTransaction();
    try {
      $lock = $pdo->prepare('SELECT id FROM bee_users WHERE id = :id FOR UPDATE');
      $lock->execute(['id' => $userId]);
      if (!$lock->fetch()) throw new RuntimeException('La cuenta no existe.');

      $rawToken = bin2hex(random_bytes(32));
      $publicId = bin2hex(random_bytes(32));
      $generation = bin2hex(random_bytes(32));
      $expiresAt = gmdate('Y-m-d H:i:s', time() + (int) BEE_COOKIE_LIFETIME);
      $sessionHash = hash('sha256', session_id());
      $insert = $pdo->prepare('INSERT INTO ' . self::TABLE . ' (public_id,user_id,token_hash,auth_generation,session_id_hash,expires_at,ip_address,user_agent) VALUES (:public_id,:user_id,:token_hash,:generation,:session_hash,:expires_at,:ip,:agent)');
      $insert->execute([
        'public_id' => $publicId,
        'user_id' => $userId,
        'token_hash' => hash('sha256', $rawToken),
        'generation' => $generation,
        'session_hash' => $sessionHash,
        'expires_at' => $expiresAt,
        'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
        'agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500) ?: null,
      ]);
      $newId = (int) $pdo->lastInsertId();
      // Con prepares nativos de PDO cada marcador nombrado debe ser único,
      // aunque represente el mismo valor. Reutilizar :new_id provoca HY093.
      $revoke = $pdo->prepare('UPDATE ' . self::TABLE . ' SET revoked_at = UTC_TIMESTAMP(6), revoke_reason = :reason, replaced_by_session_id = :replacement_id WHERE user_id = :user_id AND id <> :excluded_id AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP(6)');
      $revoke->execute([
        'reason' => 'replaced_by_new_login',
        'replacement_id' => $newId,
        'user_id' => $userId,
        'excluded_id' => $newId,
      ]);
      $userUpdate = $pdo->prepare('UPDATE bee_users SET auth_token = :auth_token WHERE id = :id');
      $userUpdate->execute(['auth_token' => password_hash($rawToken, PASSWORD_BCRYPT), 'id' => $userId]);
      $pdo->commit();

      if (cookie_exists(BEE_COOKIE_ID) || cookie_exists(BEE_COOKIE_TOKEN)) {
        destroy_cookie(BEE_COOKIE_ID, BEE_COOKIE_PATH, BEE_COOKIE_DOMAIN);
        destroy_cookie(BEE_COOKIE_TOKEN, BEE_COOKIE_PATH, BEE_COOKIE_DOMAIN);
      }
      new_cookie(BEE_COOKIE_ID, $userId, BEE_COOKIE_LIFETIME, BEE_COOKIE_PATH, BEE_COOKIE_DOMAIN);
      new_cookie(BEE_COOKIE_TOKEN, $rawToken, BEE_COOKIE_LIFETIME, BEE_COOKIE_PATH, BEE_COOKIE_DOMAIN);
      return ['id' => $newId, 'public_id' => $publicId, 'token' => $rawToken, 'generation' => $generation];
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }
  }

  public static function validateCurrent(array $user): bool
  {
    if (!self::available()) return false;
    $userId = (int) ($user['id'] ?? 0);
    $token = (string) get_cookie(BEE_COOKIE_TOKEN);
    if ($userId < 1 || $token === '') return false;
    $rows = Model::query('SELECT id,last_access_at FROM ' . self::TABLE . ' WHERE user_id = :user_id AND token_hash = :token_hash AND revoked_at IS NULL AND expires_at > UTC_TIMESTAMP(6) LIMIT 1', ['user_id' => $userId, 'token_hash' => hash('sha256', $token)]);
    if (empty($rows)) return false;
    $lastAccess = strtotime((string) ($rows[0]['last_access_at'] ?? '')) ?: 0;
    if (time() - $lastAccess >= self::TOUCH_INTERVAL) Model::query('UPDATE ' . self::TABLE . ' SET last_access_at = UTC_TIMESTAMP(6) WHERE id = :id AND revoked_at IS NULL', ['id' => (int) $rows[0]['id']]);
    return true;
  }

  public static function revokeCurrent(string $reason = 'logout'): bool
  {
    if (!self::available()) return false;
    $userId = (int) get_cookie(BEE_COOKIE_ID);
    $token = (string) get_cookie(BEE_COOKIE_TOKEN);
    if ($userId < 1 || $token === '') return false;
    Model::query('UPDATE ' . self::TABLE . ' SET revoked_at = UTC_TIMESTAMP(6), revoke_reason = :reason WHERE user_id = :user_id AND token_hash = :token_hash AND revoked_at IS NULL', ['reason' => $reason, 'user_id' => $userId, 'token_hash' => hash('sha256', $token)]);
    return true;
  }

  /** Revoca las sesiones persistentes distintas de la sesión actual. */
  public static function revokeOtherSessions(int $userId, string $reason = 'security_change'): int
  {
    if ($userId < 1 || !self::available()) return 0;

    $currentToken = (string) get_cookie(BEE_COOKIE_TOKEN);
    $sql = 'UPDATE ' . self::TABLE . ' SET revoked_at = UTC_TIMESTAMP(6), revoke_reason = :reason WHERE user_id = :user_id AND revoked_at IS NULL';
    $params = ['reason' => $reason, 'user_id' => $userId];
    if ($currentToken !== '') {
      $sql .= ' AND token_hash <> :current_token_hash';
      $params['current_token_hash'] = hash('sha256', $currentToken);
    }

    $pdo = Db::connect(true);
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement->rowCount();
  }

  /** Actualiza el vínculo de la sesión central con el nuevo session_id de PHP. */
  public static function rebindCurrentSession(int $userId): bool
  {
    if ($userId < 1 || !self::available()) return false;
    $token = (string) get_cookie(BEE_COOKIE_TOKEN);
    if ($token === '') return false;

    $rows = Model::query('UPDATE ' . self::TABLE . ' SET session_id_hash = :session_hash, last_access_at = UTC_TIMESTAMP(6) WHERE user_id = :user_id AND token_hash = :token_hash AND revoked_at IS NULL', [
      'session_hash' => hash('sha256', session_id()),
      'user_id' => $userId,
      'token_hash' => hash('sha256', $token),
    ]);
    return $rows !== false;
  }
}
