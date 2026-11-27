<?php

declare(strict_types=1);

/** Prueba unitaria sin base de datos del catálogo específico de auditoría. */
require_once dirname(__DIR__) . '/app/classes/AuditLogger.php';

$expected = [
  'CREATE_ASSET','UPDATE_ASSET','CHANGE_ASSET_LOCATION','CREATE_CUSTODY','CHANGE_CUSTODY',
  'UPDATE_TRANSFER','UPDATE_DOCUMENT_DATA','UPLOAD_DOCUMENT','UPLOAD_DOCUMENT_BATCH','REPLACE_DOCUMENT',
  'GENERATE_DOCUMENT_VERSION','UPLOAD_EVIDENCE','REPLACE_EVIDENCE','VALIDATE_TRANSFER_DOCUMENT','VALIDATE_EVIDENCE',
  'REGISTER_TRANSFER_DELIVERY','REGISTER_TRANSFER_RECEIPT','CREATE_TRANSFER_REVERSAL','REGISTER_ADMINISTRATIVE_CONSTANCY',
];
$failures = [];
foreach ($expected as $action) {
  if (!in_array($action, AuditLogger::actions(), true)) $failures[] = "No se registró {$action} en el catálogo.";
  if (AuditLogger::label($action) === 'Acción de auditoría') $failures[] = "No se definió etiqueta para {$action}.";
}
foreach (['LOGIN','INSERT','UPDATE','UPLOAD','VALIDATE','CHANGE_PERMISSION'] as $historic) {
  if (!in_array($historic, AuditLogger::actions(), true)) $failures[] = "Se perdió compatibilidad histórica con {$historic}.";
}
if (!in_array('traspasos', AuditLogger::actionModules()['UPLOAD_DOCUMENT'] ?? [], true)) $failures[] = 'La carga documental no quedó vinculada al módulo de traspasos.';
if ($failures) { fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL); exit(1); }
fwrite(STDOUT, "AuditSpecificActionsTest: OK (catálogo específico e histórico verificados).\n");
