<?php

declare(strict_types=1);

/** Verificación reversible de la integración documental de Fase 5. */
$root = dirname(__DIR__);
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/BienesInformaticos1/tests/audit-phase5';
require_once $root . '/app/vendor/autoload.php';
require_once $root . '/app/classes/AuditLogger.php';
require_once $root . '/app/config/bee_config.php';
require_once $root . '/app/core/settings.php';
require_once $root . '/app/functions/bee_core_functions.php';
require_once $root . '/app/classes/Autoloader.php';
Autoloader::init();

$failures = [];
$assert = static function (bool $ok, string $message) use (&$failures): void { if (!$ok) $failures[] = $message; };
$source = (string) file_get_contents($root . '/app/models/TraspasoModel.php');
// El sistema utiliza acciones específicas para distinguir documentos,
// evidencias y validaciones. Los nombres históricos genéricos se conservan
// en AuditLogger por compatibilidad, pero no son los que debe emitir el modelo.
foreach (['CREATE_TRANSFER', 'VALIDATE_TRANSFER_DOCUMENT', 'REJECT_EVIDENCE', 'UPLOAD_DOCUMENT', 'REPLACE_DOCUMENT', 'COMPLETE'] as $action) {
  $assert(str_contains($source, "'{$action}'"), "Acción Fase 5 ausente en TraspasoModel: {$action}.");
  $assert(in_array($action, AuditLogger::actions(), true), "Acción Fase 5 ausente en AuditLogger: {$action}.");
}
$assert(str_contains($source, "private static function audit"), 'El modelo no centraliza la auditoría de traspasos.');
$assert(str_contains((string) file_get_contents($root . '/app/classes/TraspasoDocumentService.php'), '$operationId'), 'La generación documental no enlaza operation_id.');

$pdo = Db::connect(true);
$candidate = $pdo->query("SELECT b.id_bien, b.id_unidad, rg.id_resguardo, rg.id_resguardante AS origen,
  (SELECT r2.id_resguardante FROM resguardante r2 WHERE r2.id_unidad=b.id_unidad AND r2.activo=1 AND r2.id_resguardante<>rg.id_resguardante ORDER BY r2.id_resguardante LIMIT 1) AS destino,
  (SELECT r2.csp FROM resguardante r2 WHERE r2.id_unidad=b.id_unidad AND r2.activo=1 AND r2.id_resguardante<>rg.id_resguardante ORDER BY r2.id_resguardante LIMIT 1) AS destino_csp
  FROM bien b JOIN resguardo rg ON rg.id_bien=b.id_bien AND rg.activo=1
  WHERE b.activo=1 AND NOT EXISTS (SELECT 1 FROM traspaso_bien x JOIN traspaso t ON t.id_traspaso=x.id_traspaso WHERE x.id_bien=b.id_bien AND t.estado IN ('PENDIENTE_VALIDACION','VALIDADO') AND t.fecha_cancelacion IS NULL)
  HAVING destino IS NOT NULL LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$assert((bool) $candidate, 'No hay un bien reversible con dos resguardantes activos en la misma UA.');
if ($candidate) {
  $pdo->beginTransaction();
  try {
    $beforeTransfers = (int) $pdo->query('SELECT COUNT(*) FROM traspaso')->fetchColumn();
    $beforeAudit = (int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
    $id = TraspasoModel::crear([
      'tipo' => 'MISMA_UNIDAD',
      'id_unidad_origen' => (int) $candidate['id_unidad'],
      'id_unidad_destino' => (int) $candidate['id_unidad'],
      'id_resguardante_origen' => (int) $candidate['origen'],
      'id_resguardante_destino' => (int) $candidate['destino'],
      'motivo' => 'Prueba reversible de auditoría Fase 5',
      'observaciones' => 'No debe persistir.',
      'ubicaciones' => [],
    ], [(int) $candidate['id_bien']], 1, $pdo);
    $audit = (int) $pdo->query("SELECT COUNT(*) FROM audit_log WHERE accion='CREATE_TRANSFER' AND id_registro=" . (int) $id . " AND operation_id='traspaso-" . (int) $id . "'")->fetchColumn();
    $assert($audit === 1, 'La creación de traspaso no produjo un único CREATE_TRANSFER.');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM traspaso')->fetchColumn() === $beforeTransfers + 1, 'La prueba no insertó el expediente esperado dentro de la transacción.');
    $pdo->rollBack();
    $assert((int) $pdo->query('SELECT COUNT(*) FROM traspaso')->fetchColumn() === $beforeTransfers, 'Rollback: persistió el traspaso de prueba.');
    $assert((int) $pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn() === $beforeAudit, 'Rollback: persistió el CREATE_TRANSFER.');
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $failures[] = 'Excepción en prueba reversible de traspaso: ' . $e->getMessage();
  }
}

if ($failures) { fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL); exit(1); }
fwrite(STDOUT, "AuditPhase5Test: OK (traspaso y auditoría documental verificados y revertidos).\n");
