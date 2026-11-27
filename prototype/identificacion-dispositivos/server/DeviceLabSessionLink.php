<?php
/** Desafío de un solo uso: la MAC jamás participa como autenticación. */
final class DeviceLabSessionLink
{
  public static function create(PDO $pdo, string $sessionIdHash): array
  {
    if (!preg_match('/^[a-f0-9]{64}$/', $sessionIdHash)) throw new InvalidArgumentException('Sesión de laboratorio inválida.');
    $id = self::uuid(); $nonce = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('INSERT INTO lab_desafio_sesion_dispositivo (id_desafio,session_id_hash,nonce_hash,expira_en_utc) VALUES (:id,:session,:nonce,DATE_ADD(UTC_TIMESTAMP(6), INTERVAL 2 MINUTE))');
    $stmt->execute(['id' => $id, 'session' => $sessionIdHash, 'nonce' => hash('sha256', $nonce)]);
    return ['challenge_id' => $id, 'challenge_nonce' => $nonce, 'expires_in_seconds' => 120];
  }
  public static function complete(PDO $pdo, string $id, string $nonce, int $deviceId): void
  {
    $stmt = $pdo->prepare('UPDATE lab_desafio_sesion_dispositivo SET respondido_en_utc=UTC_TIMESTAMP(6), id_dispositivo=:device WHERE id_desafio=:id AND nonce_hash=:nonce AND respondido_en_utc IS NULL AND expira_en_utc>=UTC_TIMESTAMP(6)');
    $stmt->execute(['device' => $deviceId, 'id' => $id, 'nonce' => hash('sha256', $nonce)]);
    if ($stmt->rowCount() !== 1) throw new RuntimeException('Desafío vencido, reutilizado o inválido.');
  }
  private static function uuid(): string { $b = random_bytes(16); $b[6] = chr((ord($b[6]) & 0x0f) | 0x40); $b[8] = chr((ord($b[8]) & 0x3f) | 0x80); return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4)); }
}
