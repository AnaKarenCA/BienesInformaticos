<?php

declare(strict_types=1);

/** Prueba de Fase 4: custodia real dentro de una transacción revertida. */
$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/BienesInformaticos1/tests/audit-phase4';
require_once $root . '/app/vendor/autoload.php';
require_once $root . '/app/config/bee_config.php';
require_once $root . '/app/core/settings.php';
require_once $root . '/app/functions/bee_core_functions.php';
require_once $root . '/app/classes/Autoloader.php';
Autoloader::init();

$failures = [];
$assert = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
foreach ([
  ['app/controllers/bienesController.php', "'modulo' => 'bienes'"],
  ['app/controllers/catalogosController.php', "'modulo' => 'catalogos'"],
  ['app/models/ResguardoModel.php', "'modulo' => 'resguardos'"],
] as [$file, $needle]) $assert(str_contains((string) file_get_contents($root . '/' . $file), $needle), "Instrumentación ausente: {$needle}.");

$pdo = Db::connect(true);
$candidate = $pdo->query("SELECT b.id_bien, rg.id_resguardante, p.id_unidad,
  (SELECT p2.id_resguardante FROM resguardante p2 WHERE p2.id_unidad = p.id_unidad AND p2.activo = 1 AND p2.id_resguardante <> p.id_resguardante LIMIT 1) AS destino
  FROM bien b JOIN resguardo rg ON rg.id_bien=b.id_bien AND rg.activo=1 JOIN resguardante p ON p.id_resguardante=rg.id_resguardante
  WHERE EXISTS (SELECT 1 FROM resguardante p3 WHERE p3.id_unidad=p.id_unidad AND p3.activo=1 AND p3.id_resguardante<>p.id_resguardante) LIMIT 1")->fetch();
$assert((bool) $candidate, 'No existe una custodia con dos resguardantes de la misma UA para prueba reversible.');
if ($candidate) {
  $pdo->beginTransaction();
  try {
    $antes = (int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $resultado = ResguardoModel::cambiarCustodia((int) $candidate['id_bien'], (int) $candidate['destino'], ['fecha_asignacion' => date('Y-m-d')], 'Prueba Fase 4', null, null, ['id' => 1, 'nombre' => 'Prueba auditoria'], $pdo);
    $despues = (int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE operation_id = 'resguardo-mov-" . (int) $resultado['id_movimiento'] . "'")->fetchColumn();
    $assert($resultado['changed'] === true && $despues === 1, 'La custodia no produjo exactamente un evento de auditoría dentro de la transacción.');
    $pdo->rollBack();
    $final = (int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $assert($antes === $final, 'Rollback: persistió auditoría de custodia de prueba.');
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $failures[] = 'Excepción en prueba de custodia: ' . $e->getMessage();
  }
}

if ($failures) { fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL); exit(1); }
fwrite(STDOUT, "AuditPhase4Test: OK (custodia auditada y cambios revertidos).\n");
