<?php

declare(strict_types=1);

/** Prueba aislada: toda escritura se revierte antes de terminar. */
$root = dirname(__DIR__);
require_once $root . '/app/classes/AuditLogger.php';
require_once $root . '/app/classes/LocalMacResolver.php';

if (!defined('AUTH_SALT')) define('AUTH_SALT', 'audit-test-secret');
$auditTestUser = ['id' => 1, 'username' => 'audit-test', 'nombre' => 'Usuario', 'apellido_paterno' => 'Prueba', 'apellido_materno' => ''];
function get_user() { global $auditTestUser; return $auditTestUser; }

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=bienes_informaticos;charset=utf8mb4', 'root', '', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'AuditLogger isolated test';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
  if (!$condition) $failures[] = $message;
};

$beforeRows = (int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
$pdo->beginTransaction();
try {
  $insertId = AuditLogger::record([
    'accion' => 'INSERT', 'modulo' => 'test', 'tabla_seccion' => 'audit_logger_test',
    'id_registro' => 'phase2-insert', 'resultado' => 'SUCCESS',
    'observaciones' => 'Prueba controlada',
    'valores_antes' => null,
    'valores_despues' => ['nombre' => 'Prueba', 'password' => 'no-debe-persistir', 'anidado' => ['csrf_token' => 'no-debe-persistir']],
    'operation_id' => 'phase2-op-001'
  ], $pdo);
  $assert($insertId > 0, 'INSERT: no devolvió id_auditoria.');

  $updateId = AuditLogger::record([
    'accion' => 'UPDATE', 'modulo' => 'test', 'tabla_seccion' => 'audit_logger_test',
    'id_registro' => 'phase2-update', 'valores_antes' => ['nombre' => 'A', 'activo' => 1, 'meta' => ['x' => 1, 'y' => 2]],
    'valores_despues' => ['nombre' => 'B', 'activo' => 1, 'meta' => ['y' => 3, 'x' => 1]],
    'operation_id' => 'phase2-op-001'
  ], $pdo);
  $assert($updateId > 0, 'UPDATE: no devolvió id_auditoria.');

  global $auditTestUser;
  $auditTestUser = null;
  AuditLogger::record([
    'accion' => 'LOGIN_FAILED', 'modulo' => 'auth', 'tabla_seccion' => 'bee_users',
    'id_registro' => null, 'resultado' => 'FAILED', 'observaciones' => 'Credenciales incorrectas.'
  ], $pdo);

  $arp = "Interface: 192.168.10.2 --- 0x7\r\n"
    . "  Internet Address      Physical Address      Type\r\n"
    . "  192.168.10.25         a8-41-f4-2b-7c-91     dynamic\r\n";
  $routes = "Network Destination        Netmask          Gateway       Interface  Metric\r\n"
    . "          0.0.0.0          0.0.0.0     192.168.10.1     192.168.10.2     25\r\n"
    . "     192.168.10.0    255.255.255.0         On-link     192.168.10.2    281\r\n";
  LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $arp : $routes);
  $_SERVER['REMOTE_ADDR'] = '192.168.10.25';
  $macId = AuditLogger::record([
    'accion' => 'INSERT', 'modulo' => 'test', 'tabla_seccion' => 'audit_logger_test',
    'id_registro' => 'phase8-mac', 'resultado' => 'SUCCESS',
    'observaciones' => 'Prueba controlada de MAC observada.'
  ], $pdo);
  $macRow = $pdo->query("SELECT ip_address,mac_address,mac_source,mac_observed_at_utc,mac_confidence FROM audit_log WHERE id_auditoria={$macId}")->fetch();
  $assert($macRow && $macRow['ip_address'] === '192.168.10.25', 'MAC: no conservó REMOTE_ADDR.');
  $assert($macRow && $macRow['mac_address'] === 'A8:41:F4:2B:7C:91', 'MAC: no persistió la dirección normalizada completa.');
  $assert($macRow && $macRow['mac_source'] === 'ARP_LOCAL', 'MAC: no registró la fuente.');
  $assert($macRow && $macRow['mac_confidence'] === 'OBSERVADA_LOCAL', 'MAC: no registró la confianza.');
  $assert($macRow && $macRow['mac_observed_at_utc'] !== null, 'MAC: no registró el momento de observación.');

  $localInterfaces = "11|192.168.10.2|192.168.10.1|c0-35-32-87-28-6b|Wi-Fi\r\n";
  LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-NoProfile' ? $localInterfaces : ($args[0] === '-a' ? $arp : $routes));
  $_SERVER['REMOTE_ADDR'] = '192.168.10.2';
  $localId = AuditLogger::record([
    'accion' => 'UPDATE', 'modulo' => 'test', 'tabla_seccion' => 'audit_logger_test',
    'id_registro' => 'phase8-local-mac', 'resultado' => 'SUCCESS',
    'observaciones' => 'Prueba controlada de interfaz local.'
  ], $pdo);
  $localRow = $pdo->query("SELECT ip_address,mac_address,mac_source,mac_observed_at_utc,mac_confidence FROM audit_log WHERE id_auditoria={$localId}")->fetch();
  $assert($localRow && $localRow['ip_address'] === '192.168.10.2', 'Local: no conservó REMOTE_ADDR del servidor.');
  $assert($localRow && $localRow['mac_address'] === 'C0:35:32:87:28:6B', 'Local: no persistió la MAC de la interfaz local.');
  $assert($localRow && $localRow['mac_source'] === 'INTERFAZ_LOCAL_SERVIDOR', 'Local: no registró la fuente local.');
  $assert($localRow && $localRow['mac_confidence'] === 'LOCAL_VERIFICADA', 'Local: no registró la confianza local.');
  $assert($localRow && $localRow['mac_observed_at_utc'] !== null, 'Local: no registró el momento de observación.');
  LocalMacResolver::setRunnerForTests(null);
  $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

  $rowsInTransaction = (int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE tabla_seccion='audit_logger_test' OR modulo='auth'")->fetchColumn();
  $assert($rowsInTransaction === 5, 'Transacción: no se observaron los cinco eventos insertados.');
  $row = $pdo->query("SELECT * FROM audit_log WHERE id_auditoria={$updateId}")->fetch();
  $assert($row && $row['usuario_snapshot'] === 'Usuario Prueba', 'Usuario: snapshot incorrecto en evento autenticado.');
  $assert($row && $row['ip_address'] === '127.0.0.1', 'IP: REMOTE_ADDR no fue registrada.');
  $assert($row && (bool) preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{6}$/', $row['occurred_at_utc']), 'Fecha: no conserva precisión UTC DATETIME(6).');
  $changes = json_decode((string) ($row['valores_despues'] ?? ''), true);
  $assert(isset($changes['nombre'], $changes['meta.y']) && !isset($changes['activo'], $changes['meta.x']), 'UPDATE: no conservó únicamente los campos modificados.');
  $insertRow = $pdo->query("SELECT valores_despues FROM audit_log WHERE id_auditoria={$insertId}")->fetchColumn();
  $assert(!str_contains((string) $insertRow, 'no-debe-persistir'), 'Redacción: se filtró un secreto en JSON.');

  $pdo->rollBack();
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $failures[] = 'Excepción durante prueba aislada: ' . $e->getMessage();
}

$afterRows = (int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
$assert($beforeRows === $afterRows, 'Rollback: quedaron registros de prueba persistentes.');
$assert(AuditLogger::diff(['a' => 1, 'lista' => [1, 2]], ['a' => 2, 'lista' => [1, 2]]) === ['a' => ['antes' => 1, 'despues' => 2]], 'Diff: detectó cambios falsos o no aisló el campo cambiado.');

$thrown = false;
try { AuditLogger::record(['accion' => 'NO_EXISTE', 'modulo' => 'test', 'tabla_seccion' => 'audit_logger_test'], $pdo); }
catch (InvalidArgumentException $e) { $thrown = true; }
$assert($thrown, 'Validación: aceptó una acción no normalizada.');

if ($failures) {
  fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL);
  exit(1);
}
fwrite(STDOUT, "AuditLoggerTest: OK (prueba aislada revertida; audit_log permanece sin datos de prueba).\n");
