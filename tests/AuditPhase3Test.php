<?php

declare(strict_types=1);

/** Verificación de Fase 3: sólo usa transacciones que se revierten. */
$root = dirname(__DIR__);
require_once $root . '/app/classes/AuditLogger.php';
if (!defined('AUTH_SALT')) define('AUTH_SALT', 'audit-phase3-test-secret');
$auditPhase3User = ['id' => 1, 'username' => 'phase3-test', 'nombre' => 'Usuario', 'apellido_paterno' => 'Prueba', 'apellido_materno' => ''];
function get_user() { global $auditPhase3User; return $auditPhase3User; }

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=bienes_informaticos;charset=utf8mb4', 'root', '', [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
]);
$failures = [];
$assert = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };

foreach ([
  ['app/controllers/loginController.php', "'accion' => 'LOGIN'"],
  ['app/controllers/loginController.php', "'accion' => 'LOGIN_FAILED'"],
  ['app/controllers/logoutController.php', "'accion' => 'LOGOUT'"],
  ['app/controllers/adminController.php', "'accion' => 'INSERT'"],
  ['app/controllers/adminController.php', "'ACTIVATE' : 'DEACTIVATE'"],
  ['app/controllers/adminController.php', "'accion' => 'CHANGE_PERMISSION'"],
] as [$file, $needle]) {
  $assert(str_contains((string) file_get_contents($root . '/' . $file), $needle), "Instrumentación ausente: {$needle}.");
}

$role = $pdo->query("SELECT id, slug FROM bee_roles WHERE slug <> 'admin' ORDER BY id LIMIT 1")->fetch();
$permission = $pdo->query("SELECT id, slug FROM bee_permisos WHERE slug = 'auditoria-consultar' LIMIT 1")->fetch();
$assert((bool) $role && (bool) $permission, 'No se encontró rol no administrador o permiso de auditoría.');
if ($role && $permission) {
  $pdo->beginTransaction();
  try {
    $delete = $pdo->prepare('DELETE FROM bee_roles_permisos WHERE id_role = :role AND id_permiso = :permission');
    $delete->execute(['role' => $role['id'], 'permission' => $permission['id']]);
    $insert = $pdo->prepare('INSERT INTO bee_roles_permisos (id_role, id_permiso) VALUES (:role, :permission)');
    $insert->execute(['role' => $role['id'], 'permission' => $permission['id']]);
    $auditId = AuditLogger::record([
      'accion' => 'CHANGE_PERMISSION', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_roles_permisos',
      'id_registro' => (string) $role['id'], 'operation_id' => 'phase3-test',
      'observaciones' => 'Prueba transaccional de permiso.',
      'valores_antes' => ['permitido' => false], 'valores_despues' => ['permitido' => true],
    ], $pdo);
    $assert($auditId > 0 && (int) $pdo->query('SELECT COUNT(*) FROM bee_roles_permisos WHERE id_role = ' . (int) $role['id'] . ' AND id_permiso = ' . (int) $permission['id'])->fetchColumn() === 1, 'Cambio de permiso no fue atómico dentro de la transacción.');
    $pdo->rollBack();
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $failures[] = 'Excepción en prueba transaccional: ' . $e->getMessage();
  }
}

if ($failures) { fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL); exit(1); }
fwrite(STDOUT, "AuditPhase3Test: OK (instrumentación y transacción verificadas; cambios revertidos).\n");
