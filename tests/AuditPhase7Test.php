<?php

declare(strict_types=1);

/** Auditoría estática y de lectura de Fase 7; no crea eventos ni modifica datos. */
$root=dirname(__DIR__); $_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_URI']='/BienesInformaticos1/admin/auditoria';
require_once $root.'/app/vendor/autoload.php'; require_once $root.'/app/config/bee_config.php'; require_once $root.'/app/core/settings.php'; require_once $root.'/app/functions/bee_core_functions.php'; require_once $root.'/app/classes/Autoloader.php'; Autoloader::init();
$failures=[]; $assert=static function(bool $ok,string $message)use(&$failures):void{if(!$ok)$failures[]=$message;};
$controller=(string)file_get_contents($root.'/app/controllers/adminController.php'); $model=(string)file_get_contents($root.'/app/models/AuditLogModel.php'); $view=(string)file_get_contents($root.'/templates/views/admin/auditoriaView.twig'); $js=(string)file_get_contents($root.'/assets/js/admin/auditoria.js');
$assert(str_contains($controller,"requirePermission('auditoria-consultar')"),'La ruta no comprueba el permiso de consulta.'); $assert(str_contains($controller,'auditoria_detalle'),'Falta el endpoint de detalle.'); $assert(str_contains($controller,'http_response_code(403)'),'El detalle no responde denegación explícita.');
$assert(str_contains($model,'ORDER BY a.occurred_at_utc DESC, a.id_auditoria DESC'),'El orden estable no está garantizado.'); $assert(str_contains($model,'LIMIT :limit OFFSET :offset'),'La paginación no está parametrizada.'); $assert(!str_contains($view,'Aplicar filtros'),'La interfaz conserva un botón Aplicar filtros.'); $assert(str_contains($view,'Ver cambios'),'Falta el control contextual de cambios.'); $assert(str_contains($js,'textContent'),'El detalle no protege valores como texto.');
$pdo=Db::connect(true); $before=(int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn(); try{$page=AuditLogModel::search(['q'=>'__fase7_sin_resultados__'],1,25);$assert(($page['total']??-1)===0,'La búsqueda de control no quedó vacía.');}catch(Throwable $e){$failures[]='Falló la consulta de lectura: '.$e->getMessage();}$after=(int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();$assert($before===$after,'La validación alteró audit_log.');
if($failures){fwrite(STDERR,implode(PHP_EOL,$failures).PHP_EOL);exit(1);}fwrite(STDOUT,"AuditPhase7Test: OK (seguridad, paginación y lectura verificados sin mutaciones).\n");
