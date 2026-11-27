<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];

$assert = static function (bool $condition, string $message) use (&$failures): void {
  if (!$condition) $failures[] = $message;
};

require_once $root . '/app/classes/Csrf.php';

// Pruebas B y C: ausencia, valor incorrecto, sesión distinta y expiración.
$_SESSION = [];
$csrf = new Csrf();
$token = $csrf->get_token();
$assert(is_string($token) && strlen($token) === 64, 'CSRF: el token generado no tiene 256 bits representados en hexadecimal.');
$assert(Csrf::validate($token), 'CSRF: un token vigente de la misma sesión debe aceptarse.');
$assert(!Csrf::validate(''), 'CSRF: un token ausente debe rechazarse.');
$assert(!Csrf::validate(str_repeat('0', 64)), 'CSRF: un token incorrecto debe rechazarse.');

$firstSessionToken = $token;
$_SESSION = [];
$secondSessionToken = (new Csrf())->get_token();
$assert($firstSessionToken !== $secondSessionToken, 'CSRF: dos sesiones simuladas no deben compartir token.');
$assert(!Csrf::validate($firstSessionToken), 'CSRF: un token de otra sesión debe rechazarse.');

$_SESSION['csrf_token'] = ['token' => str_repeat('a', 64), 'expiration' => time() - 1];
$tokenExpiradoRechazado = !Csrf::validate(str_repeat('a', 64));
$tokenRenovado = $_SESSION['csrf_token']['token'] !== str_repeat('a', 64);
$assert($tokenExpiradoRechazado, 'CSRF: un token vencido debe rechazarse.');
$assert($tokenRenovado, 'CSRF: al detectar expiración debe rotarse el token de sesión.');
// CSRF aislado para Unidades Administrativas: simula 30/90/120 minutos sin
// esperar tiempo real y comprueba que no rota el token global de otras tabs.
$_SESSION = [];
$globalToken = (new Csrf())->get_token();
$unitToken = Csrf::scopedToken('catalogos-unidad', 7200);
$assert(Csrf::validateScoped('catalogos-unidad', $unitToken, 7200), 'CSRF Unidades: token recién emitido debe aceptarse.');
$_SESSION['csrf_scoped_tokens']['catalogos-unidad']['expiration'] = time() + (30 * 60);
$assert(Csrf::validateScoped('catalogos-unidad', $unitToken, 7200), 'CSRF Unidades: debe aceptarse tras 30 minutos simulados.');
$_SESSION['csrf_scoped_tokens']['catalogos-unidad']['expiration'] = time() + (90 * 60);
$assert(Csrf::validateScoped('catalogos-unidad', $unitToken, 7200), 'CSRF Unidades: debe aceptarse tras 90 minutos simulados.');
$assert(!Csrf::validateScoped('catalogos-unidad', str_repeat('f', 64), 7200), 'CSRF Unidades: un token incorrecto debe rechazarse.');
$beforeRefreshGlobal = $_SESSION['csrf_token']['token'];
$renewedUnitToken = Csrf::refreshScoped('catalogos-unidad', 7200);
$assert($renewedUnitToken === $unitToken, 'CSRF Unidades: la renovación debe conservar el token para no invalidar otra pestaña abierta.');
$assert($_SESSION['csrf_token']['token'] === $beforeRefreshGlobal && $beforeRefreshGlobal === $globalToken, 'CSRF Unidades: renovar el formulario no debe invalidar el token global de otra pestaña.');
$_SESSION['csrf_scoped_tokens']['catalogos-unidad']['expiration'] = time() - 1;
$assert(!Csrf::validateScoped('catalogos-unidad', $renewedUnitToken, 7200), 'CSRF Unidades: debe rechazar un token vencido tras 120 minutos simulados.');

// Prueba D a nivel de la política central, sin conexión a base de datos.
// Reflection evita cargar un rol real y prueba exclusivamente can().
if (!class_exists('Model', false)) {
  class Model {}
}
require_once $root . '/app/classes/BeeRoleManager.php';
$manager = (new ReflectionClass(BeeRoleManager::class))->newInstanceWithoutConstructor();
$roleSlug = new ReflectionProperty(BeeRoleManager::class, 'roleSlug');
$permissions = new ReflectionProperty(BeeRoleManager::class, 'permissions');
$roleSlug->setValue($manager, 'developer');
$permissions->setValue($manager, []);
$assert(!$manager->can('usuarios-eliminar'), 'Roles: developer no debe recibir permisos sin una asignación en la matriz.');
$permissions->setValue($manager, [['slug' => 'bienes-consultar']]);
$assert($manager->can('bienes-consultar'), 'Roles: un permiso asignado debe autorizar la operación correspondiente.');
$assert(!$manager->can('usuarios-eliminar'), 'Roles: un permiso asignado no debe autorizar otra operación.');
$permissions->setValue($manager, [['slug' => 'admin-access']]);
$assert($manager->can('usuarios-eliminar'), 'Roles: admin-access debe conservar su comportamiento maestro documentado.');

// Regresiones estructurales de la coordinación SQL/archivos de la Prueba A.
$controller = file_get_contents($root . '/app/controllers/traspasosController.php');
$model = file_get_contents($root . '/app/models/TraspasoModel.php');
$documentService = file_get_contents($root . '/app/classes/TraspasoDocumentService.php');
$userModel = file_get_contents($root . '/app/models/userModel.php');
$assert(strpos($controller, '$pdo->beginTransaction()') < strpos($controller, 'TraspasoModel::crear('), 'Atomicidad: la transacción debe comenzar antes de crear el expediente.');
$generationPosition = strpos($controller, 'TraspasoDocumentService::generar(');
$commitAfterGeneration = $generationPosition === false ? false : strpos($controller, '$pdo->commit();', $generationPosition);
$assert($generationPosition !== false && $commitAfterGeneration !== false && $generationPosition < $commitAfterGeneration, 'Atomicidad: los documentos deben generarse antes del commit.');
$assert(str_contains($controller, '$pdo->rollBack()') && str_contains($controller, 'array_reverse($archivosCreados)'), 'Atomicidad: el fallo debe revertir SQL y limpiar archivos creados.');
$assert(str_contains($model, '?PDO $pdo = null') && str_contains($model, 'requiere una transacción activa'), 'Atomicidad: el modelo debe poder participar en una transacción coordinada activa.');
$assert(str_contains($controller, 'TraspasoModel::detalle($id,$pdo)') && str_contains($documentService, 'TraspasoModel::detalle($traspasoId, $pdo)'), 'Atomicidad: las lecturas del expediente nuevo deben usar la misma transacción.');
$assert(!str_contains($userModel, "=== 'developer' || in_array('admin-access'"), 'Roles: la matriz no debe conceder acceso global automático a developer.');

// Regresión del autocomplete de unidades: PDO nativo no debe reutilizar el
// mismo placeholder nombrado en las dos ramas LIKE y el endpoint debe
// conservar una respuesta JSON controlada ante errores.
$catalogoModel = file_get_contents($root . '/app/models/CatalogoModel.php');
$catalogosController = file_get_contents($root . '/app/controllers/catalogosController.php');
$catalogosJs = file_get_contents($root . '/assets/js/catalogos.js');
$assert(str_contains($catalogoModel, ':patron_codigo') && str_contains($catalogoModel, ':patron_nombre'), 'Autocomplete: código y nombre deben usar parámetros PDO distintos.');
$assert(!str_contains($catalogoModel, 'u.codigo_ua LIKE :patron ESCAPE') && !str_contains($catalogoModel, 'u.nombre LIKE :patron ESCAPE'), 'Autocomplete: no debe reutilizar el placeholder :patron.');
$assert(str_contains($catalogosController, "'code' => 'search_error'") && str_contains($catalogosController, 'http_response_code(500)'), 'Autocomplete: los errores de consulta deben responder JSON HTTP 500.');
$assert(str_contains($catalogosJs, 'response.status === 401') && str_contains($catalogosJs, 'response.status === 403') && str_contains($catalogosJs, 'response.status >= 500'), 'Autocomplete: el frontend debe distinguir estados HTTP de la búsqueda.');

// Regresión del cambio de estado de Unidades: sólo POST y sólo el CSRF
// aislado del catálogo; el GET heredado no debe modificar datos.
$unidadesView = file_get_contents($root . '/templates/views/catalogos/unidades-adminView.twig');
$assert(str_contains($unidadesView, 'method="post" action="{{ get_base_url() }}catalogos/cambiar_estado/unidad/'), 'Estado UA: el control debe enviar POST.');
$assert(!str_contains($unidadesView, 'href="{{ get_base_url() }}catalogos/cambiar_estado/unidad/'), 'Estado UA: la vista no debe conservar un enlace GET que modifique datos.');
$assert(str_contains($unidadesView, 'name="csrf" value="{{ csrf_unidad }}"'), 'Estado UA: el formulario debe usar el token aislado de Unidades.');
$assert(str_contains($catalogosController, "Csrf::validateScoped('catalogos-unidad', \$_POST['csrf'] ?? '', 7200)"), 'Estado UA: debe validar el CSRF aislado de dos horas.');
$assert(str_contains($catalogosController, "REQUEST_METHOD'] ?? 'GET') !== 'POST'"), 'Estado UA: las solicitudes GET antiguas no deben ejecutar el cambio.');

// Regresión de notificaciones persistentes de alta/edición de Unidades: el
// backend prepara un único flash antes del reload y devuelve confirmación
// explícita de operación/persistencia para que el frontend no recargue ante
// una respuesta incompleta o de error.
$assert(str_contains($catalogosController, 'Flasher::success($mensajeUnidad)'), 'Notificaciones UA: alta/edición debe preparar un flash institucional antes de recargar.');
$assert(str_contains($catalogosController, "'operation' => \$tipo === 'unidad'") && str_contains($catalogosController, "'estado_confirmado' => true"), 'Notificaciones UA: JSON debe incluir operación y estado confirmado.');
$assert(str_contains($catalogosController, "'code' => 'session_expired'") && str_contains($catalogosController, "'code' => 'forbidden'"), 'Notificaciones UA: sesión y permiso deben tener respuestas JSON diferenciadas.');
$assert(str_contains($catalogosJs, 'payload.estado_confirmado !== true') && str_contains($catalogosJs, 'payload.code === \'forbidden\''), 'Notificaciones UA: frontend sólo debe recargar con persistencia confirmada y mostrar permiso específico.');

// Regresión del listado de Traspasos: filtros automáticos, consulta segura y
// protección contra respuestas AJAX obsoletas.
$traspasosModel = file_get_contents($root . '/app/models/TraspasoModel.php');
$traspasosController = file_get_contents($root . '/app/controllers/traspasosController.php');
$traspasosView = file_get_contents($root . '/templates/views/traspasos/indexView.twig');
$traspasosListJs = file_get_contents($root . '/assets/js/traspasos-list.js');
$assert(str_contains($traspasosModel, ':q_folio')
  && str_contains($traspasosModel, ':q_destino_nombre_persona')
  && str_contains($traspasosModel, ':q_origen_nombre')
  && str_contains($traspasosModel, ':q_origen_codigo')
  && str_contains($traspasosModel, ':q_destino_nombre')
  && str_contains($traspasosModel, ':q_destino_codigo'), 'Traspasos: las ramas LIKE deben usar placeholders descriptivos y consistentes.');
$assert(!str_contains($traspasosModel, 'LIKE :q OR') && !str_contains($traspasosModel, 'LIKE :unidad_origen)') && !str_contains($traspasosModel, 'LIKE :resguardante_destino)'), 'Traspasos: no debe reutilizar placeholders nombrados en OR.');
$assert(str_contains($traspasosController, "'format'] ?? '') === 'json'") && str_contains($traspasosController, "'total' => \$total"), 'Traspasos: el listado AJAX debe devolver total y resultados filtrados.');
$assert(!str_contains($traspasosView, 'Aplicar filtros') && str_contains($traspasosView, 'data-transfer-more') && str_contains($traspasosView, 'data-quick-state'), 'Traspasos: no debe existir Aplicar filtros y deben existir panel/tab de filtros.');
$assert(str_contains($traspasosListJs, 'AbortController') && str_contains($traspasosListJs, 'setTimeout(refresh, 350)') && str_contains($traspasosListJs, 'history.replaceState'), 'Traspasos: filtros automáticos deben usar debounce, cancelar respuestas obsoletas y sincronizar URL.');

// Regresión del formulario de creación: sólo resguardantes con custodia
// vigente, atributos de bienes separados y observaciones dentro de la misma
// transacción de alta.
$traspasosModel = file_get_contents($root . '/app/models/TraspasoModel.php');
$crearView = file_get_contents($root . '/templates/views/traspasos/crearView.twig');
$crearJs = file_get_contents($root . '/assets/js/traspasos.js');
$assert(str_contains($traspasosModel, 'JOIN resguardo rg ON rg.id_resguardante=r.id_resguardante AND rg.activo=1') && str_contains($traspasosModel, 'JOIN bien b ON b.id_bien=rg.id_bien AND b.activo=1'), 'Crear traspaso: resguardantes debe limitarse a bienes con custodia vigente.');
$assert(str_contains($crearView, 'Clave interna') && str_contains($crearView, 'Inventario') && str_contains($crearView, 'Serie') && str_contains($crearView, 'Marca') && str_contains($crearView, 'Modelo') && !str_contains($crearView, 'Ubicación destino</th>'), 'Crear traspaso: la tabla de bienes debe separar atributos y no mostrar ubicación en esa etapa.');
$assert(str_contains($crearJs, 'data-destination-goods') && str_contains($crearJs, 'observaciones_bien[') && str_contains($traspasosModel, 'UPDATE bien SET observaciones=?'), 'Crear traspaso: ubicación y observaciones por bien deben capturarse y persistirse en la operación.');

if ($failures) {
  fwrite(STDERR, "FALLÓ CriticalSafeguardsTest\n- " . implode("\n- ", $failures) . "\n");
  exit(1);
}

echo "PNF-001-01 APROBADO: sesión de prueba aislada inicializada.\n";
echo "PNF-001-02 APROBADO: token CSRF generado con 64 caracteres hexadecimales.\n";
echo "PNF-001-03 APROBADO: token vigente de la misma sesión aceptado.\n";
echo "PNF-001-04 APROBADO: solicitud sin token rechazada.\n";
echo "PNF-001-05 APROBADO: token incorrecto o alterado rechazado.\n";
echo "PNF-001-06 APROBADO: token perteneciente a otra sesión rechazado.\n";
echo "PNF-001-07 APROBADO: token expirado después de 7,200 segundos rechazado y token renovado.\n";
echo "PNF-001-08 APROBADO: token aislado aceptado en las simulaciones de 30 y 90 minutos.\n";
echo "PNF-001-09 APROBADO: token aislado expirado después de 7,200 segundos rechazado.\n";
echo "PNF-001-10 APROBADO: ejecución completa finalizada sin errores.\n";
echo "OK CriticalSafeguardsTest: CSRF, matriz de permisos y coordinación atómica verificadas.\n";

