<?php

declare(strict_types=1);

/** Verificación de sólo lectura del registro administrativo de auditoría. */
$root = dirname(__DIR__); $_SERVER['HTTP_HOST'] = 'localhost'; $_SERVER['REQUEST_URI'] = '/BienesInformaticos1/admin/auditoria';
require_once $root . '/app/vendor/autoload.php'; require_once $root . '/app/config/bee_config.php'; require_once $root . '/app/core/settings.php'; require_once $root . '/app/functions/bee_core_functions.php'; require_once $root . '/app/classes/Autoloader.php'; Autoloader::init();
$failures=[]; $assert=static function(bool $ok,string $msg)use(&$failures):void{if(!$ok)$failures[]=$msg;};
$assert(str_contains((string)file_get_contents($root.'/app/controllers/adminController.php'), "requirePermission('auditoria-consultar')"), 'La página no exige auditoria-consultar.');
$assert(str_contains((string)file_get_contents($root.'/templates/views/admin/auditoriaView.twig'), 'Ver cambios'), 'La interfaz no incluye comparación contextual.');
$pdo=Db::connect(true); $before=(int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn();
try { $result=AuditLogModel::search(['q'=>'__no_event__','accion'=>'','resultado'=>''],1,25); $assert(is_array($result)&&array_key_exists('items',$result), 'La consulta paginada no devolvió estructura válida.'); $assert(count($result['items'])===0, 'La búsqueda aislada devolvió eventos inesperados.'); } catch(Throwable $e) { $failures[]='Excepción de consulta: '.$e->getMessage(); }
$after=(int)$pdo->query('SELECT COUNT(*) FROM audit_log')->fetchColumn(); $assert($before===$after, 'La consulta modificó audit_log.');
if($failures){fwrite(STDERR,implode(PHP_EOL,$failures).PHP_EOL);exit(1);} fwrite(STDOUT,"AuditPhase6Test: OK (consulta de auditoría paginada y sólo lectura).\n");
