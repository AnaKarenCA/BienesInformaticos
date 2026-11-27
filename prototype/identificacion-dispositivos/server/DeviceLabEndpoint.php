<?php
/**
 * Referencia para un sitio de laboratorio separado con Apache mTLS obligatorio.
 * Este archivo NO está incluido por Bee ni expone una ruta productiva.
 */
final class DeviceLabEndpoint
{
  public static function receive(PDO $pdo): never
  {
    try {
      self::requirePostMtls();
      $raw = file_get_contents('php://input');
      if (!is_string($raw) || strlen($raw) < 2 || strlen($raw) > 16384) self::fail(400, 'Carga inválida.');
      $envelope = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
      $canonical = $envelope['CanonicalPayload'] ?? null;
      $signature = $envelope['Signature'] ?? null;
      if (!is_string($canonical) || !is_string($signature) || strlen($canonical) > 8192) self::fail(400, 'Firma o carga ausente.');
      $report = json_decode($canonical, true, 8, JSON_THROW_ON_ERROR);
      self::validateReport($report);

      $cert = openssl_x509_read((string) $_SERVER['SSL_CLIENT_CERT']);
      if ($cert === false) self::fail(401, 'Certificado de dispositivo inválido.');
      $fingerprint = strtolower((string) openssl_x509_fingerprint($cert, 'sha256'));
      $publicKey = openssl_pkey_get_public($cert);
      if ($fingerprint === '' || $publicKey === false || openssl_verify($canonical, base64_decode($signature, true) ?: '', $publicKey, OPENSSL_ALGO_SHA256) !== 1) self::fail(401, 'Firma de dispositivo inválida.');

      $pdo->beginTransaction();
      $device = $pdo->prepare('SELECT id_dispositivo FROM lab_dispositivo_institucional WHERE identificador_institucional=:device AND certificado_fingerprint_sha256=:fingerprint AND estado_administracion=:status LIMIT 1 FOR UPDATE');
      $device->execute(['device' => $report['DeviceId'], 'fingerprint' => $fingerprint, 'status' => 'ACTIVO']);
      $row = $device->fetch(PDO::FETCH_ASSOC);
      if (!$row) self::fail(403, 'El dispositivo no está enrolado o fue revocado.');

      $insert = $pdo->prepare('INSERT INTO lab_dispositivo_observacion (id_dispositivo,request_id,mac_observada,interfaz_nombre,interfaz_tipo,mac_tipo,fuente,observada_en_utc,estado_confianza,ip_origen) VALUES (:device,:request,:mac,:interface,:type,:mac_type,:source,:observed,:confidence,:ip)');
      $insert->execute([
        'device' => (int) $row['id_dispositivo'], 'request' => $report['RequestId'], 'mac' => $report['Mac'],
        'interface' => $report['InterfaceName'], 'type' => $report['InterfaceType'], 'mac_type' => $report['MacType'],
        'source' => 'AGENTE_INSTITUCIONAL_AUTENTICADO', 'observed' => self::utc($report['ObservedAtUtc']),
        'confidence' => $report['Mac'] === null ? 'SIN_MAC' : 'VERIFICADA', 'ip' => self::remoteIp(),
      ]);
      if (!empty($report['ChallengeId'])) DeviceLabSessionLink::complete($pdo, (string) $report['ChallengeId'], (string) $report['ChallengeNonce'], (int) $row['id_dispositivo']);
      $pdo->commit();
      self::respond(201, ['ok' => true, 'source' => 'AGENTE_INSTITUCIONAL_AUTENTICADO']);
    } catch (PDOException $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      self::fail($e->getCode() === '23000' ? 409 : 500, 'No fue posible registrar la observación de laboratorio.');
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      self::fail(400, 'Solicitud de dispositivo no válida.');
    }
  }

  private static function requirePostMtls(): void
  {
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($https, ['on', '1'], true)) self::fail(405, 'Se requiere HTTPS y POST.');
    if (($_SERVER['SSL_CLIENT_VERIFY'] ?? '') !== 'SUCCESS' || empty($_SERVER['SSL_CLIENT_CERT'])) self::fail(401, 'Se requiere certificado de dispositivo.');
  }
  private static function validateReport(array &$r): void
  {
    foreach (['DeviceId','RequestId','ObservedAtUtc','MacType'] as $key) if (!isset($r[$key]) || !is_string($r[$key])) self::fail(422, 'Reporte incompleto.');
    if (!preg_match('/^DEV-[A-Za-z0-9-]{8,72}$/', $r['DeviceId']) || !preg_match('/^[0-9a-f-]{36}$/i', $r['RequestId'])) self::fail(422, 'Identificador inválido.');
    $instant = new DateTimeImmutable($r['ObservedAtUtc']);
    if (abs(time() - $instant->getTimestamp()) > 300) self::fail(422, 'La observación está vencida.');
    $r['Mac'] = isset($r['Mac']) && $r['Mac'] !== '' ? strtoupper((string) $r['Mac']) : null;
    if ($r['Mac'] !== null && !preg_match('/^[0-9A-F]{2}(:[0-9A-F]{2}){5}$/', $r['Mac'])) self::fail(422, 'Formato MAC inválido.');
    if (!in_array($r['MacType'], ['FISICA','LOCALMENTE_ADMINISTRADA','AUSENTE','DESCONOCIDA'], true)) self::fail(422, 'Tipo MAC inválido.');
    if (($r['Mac'] === null) !== ($r['MacType'] === 'AUSENTE')) self::fail(422, 'La MAC y su tipo no son coherentes.');
    foreach (['InterfaceName' => 255, 'InterfaceType' => 80, 'ChallengeId' => 36, 'ChallengeNonce' => 128] as $key => $max) if (isset($r[$key]) && (!is_string($r[$key]) || strlen($r[$key]) > $max)) self::fail(422, 'Campo de reporte inválido.');
    if ((empty($r['ChallengeId'])) !== (empty($r['ChallengeNonce']))) self::fail(422, 'Desafío incompleto.');
  }
  private static function utc(string $value): string { return (new DateTimeImmutable($value))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'); }
  private static function remoteIp(): ?string { $ip = $_SERVER['REMOTE_ADDR'] ?? null; return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null; }
  private static function respond(int $status, array $data): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
  private static function fail(int $status, string $message): never { self::respond($status, ['ok' => false, 'message' => $message]); }
}
