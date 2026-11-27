<?php

use Cocur\Slugify\Slugify;

/**
 * Plantilla general de controladores
 * @version 1.0.5
 *
 * Controlador de admin
 */
class adminController extends Controller implements ControllerInterface 
{
  private array $activeAccount = [];

  function __construct()
  {
    if (defined('METHOD') && METHOD === 'matriz_permisos') Db::startPerformanceSample();
    parent::__construct();
    $user = $this->requireActiveAccount();
    $this->activeAccount = $user;
    $this->addToData('csrf', (new Csrf())->get_token());
    $this->addToData('current_user', $user);
    $this->addToData('flash_html', Flasher::flash());
    if (defined('METHOD') && in_array(METHOD, ['permisos_estado', 'permisos_version'], true)) return;
    $this->addInventoryContext($user);
    $this->addToData('can_manage_role_permissions', ($user['rol'] ?? '') === 'admin' && $this->hasPermission('admin-access', $user));
    $this->addToData('can_generate_documents', $this->hasPermission('documentos-generar', $user));
    $this->addToData('can_export_reports', $this->hasPermission('reportes-exportar', $user));
    foreach (['consultar' => 'usuarios-consultar', 'crear' => 'usuarios-crear', 'actualizar' => 'usuarios-actualizar', 'eliminar' => 'usuarios-eliminar', 'activar' => 'usuarios-activar', 'desactivar' => 'usuarios-desactivar', 'cerrar_sesion' => 'usuarios-cerrar-sesion'] as $action => $permission) $this->addToData('can_users_' . $action, $this->hasPermission($permission, $user));
    $this->addToData('can_view_roles', $this->hasPermission('roles-consultar', $user));
    $this->addToData('can_update_permissions', $this->hasPermission('permisos-actualizar', $user));
    $this->addToData('can_view_audit', $this->hasPermission('auditoria-consultar', $user));
  }
  
  function index()
  {
    // Compatibilidad con marcadores y enlaces antiguos: el panel operativo
    // canónico vive ahora en /inicio; las funciones administrativas siguen
    // disponibles en /admin/{metodo}.
    Redirect::to('inicio');
  }

  function perfil()
  {
    $userId = (int) get_user('id');
    $profile = $userId > 0 ? userModel::profile_by_id($userId) : [];
    if (!$profile || (int) ($profile['activo'] ?? 0) !== 1) {
      Flasher::error('No fue posible cargar la información de tu cuenta.');
      Redirect::to('admin');
    }

    $this->setTitle('Mi perfil');
    $this->setEngine('twig');
    $this->addToData('profile_user', $profile);
    $this->addToData('csrf', (new Csrf())->get_token());
    $this->addToData('flash_html', Flasher::flash());
    $this->setView('perfil');
    $this->render();
  }

  /** Guarda exclusivamente teléfono, correo y contraseña de la sesión actual. */
  function guardar_perfil()
  {
    $passwordRequest = ($_POST['section'] ?? '') === 'password';
    $contactRequest = ($_POST['section'] ?? '') === 'contact' && ($_SERVER['HTTP_X_BI_PROFILE_CONTACT_REQUEST'] ?? '') === '1';
    $passwordResponseCode = 'system_error';
    $contactResponseCode = 'validation_error';
    $profileSecurityAction = null;
    $profileSecurityAttemptRecorded = false;
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $passwordResponseCode = 'validation_error';
        throw new Exception('La solicitud no es válida.');
      }
      if (!Csrf::validate((string) ($_POST['csrf'] ?? ''))) {
        $passwordResponseCode = 'validation_error';
        throw new Exception('La solicitud no es válida o expiró. Recarga la página e inténtalo de nuevo.');
      }

      // Nunca se toma un ID de GET/POST: la cuenta objetivo sale de la sesión validada.
      $user = $this->requireActiveAccount();
      $userId = (int) $user['id'];

      $section = (string) ($_POST['section'] ?? '');
      if ($section === 'contact') {
        $profileSecurityAction = 'contact_update';
        $beforeProfile = userModel::by_id($userId) ?: [];
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['telefono'] ?? ''));
        if ((string) ($beforeProfile['email'] ?? '') === $email && (string) ($beforeProfile['telefono'] ?? '') === $phone) {
          if ($contactRequest) $this->profileContactJsonResponse('no_changes', 'No se detectaron cambios en los datos de contacto.', 200);
          Flasher::info('No se detectaron cambios en los datos de contacto.');
          Redirect::to('admin/perfil');
        }

        $currentPassword = (string) ($_POST['password_actual'] ?? '');
        if (!$this->profileSecurityAttemptAllowed($userId, 'contact_update')) {
          $this->recordProfileSecurityAttempt($userId, 'contact_update', false);
          $profileSecurityAttemptRecorded = true;
          $this->auditProfileSecurityFailure($userId, 'Se bloqueó un intento de actualización de datos de contacto por exceso de intentos.');
          throw new Exception('Se alcanzó el límite temporal de intentos. Espera 15 minutos e inténtalo de nuevo.');
        }
        if ($currentPassword === '' || !password_verify($currentPassword . AUTH_SALT, (string) ($user['password'] ?? ''))) {
          $this->recordProfileSecurityAttempt($userId, 'contact_update', false);
          $profileSecurityAttemptRecorded = true;
          $this->auditProfileSecurityFailure($userId, 'La contraseña actual no coincidió al actualizar datos de contacto.');
          throw new Exception('La contraseña actual no coincide.');
        }
        $length = function ($value) { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value); };
        if ($email === '' && $phone === '') throw new Exception('Proporciona al menos un medio de contacto: correo electrónico o teléfono.');
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 100)) throw new Exception('Ingresa un correo electrónico válido de hasta 100 caracteres.');
        if ($phone !== '' && !preg_match('/^[0-9]{7,15}$/', $phone)) throw new Exception('El teléfono debe contener únicamente entre 7 y 15 dígitos.');
        if ($email !== '' && userModel::query('SELECT id FROM bee_users WHERE email = :email AND id <> :id LIMIT 1', ['email' => $email, 'id' => $userId])) throw new Exception('Ese correo electrónico ya está registrado en otra cuenta.');
        $changes = ['email' => $email, 'telefono' => $phone];
        $contactResponseCode = 'system_error';
        if (!userModel::update_by_id($userId, $changes)) throw new Exception('No se pudieron guardar los datos de contacto.');
        $afterProfile = userModel::by_id($userId) ?: [];
        $this->auditUpdate('bee_users', (string) $userId, $this->safeUserAuditFields($beforeProfile), $this->safeUserAuditFields($afterProfile), 'Actualización de datos de contacto del perfil.');
        $this->recordProfileSecurityAttempt($userId, 'contact_update', true);
        $profileSecurityAttemptRecorded = true;
        if ($contactRequest) $this->profileContactJsonResponse('success', 'Datos de contacto actualizados correctamente.', 200);
        Flasher::success('Los datos de contacto se actualizaron correctamente.');
      } elseif ($section === 'password') {
        $profileSecurityAction = 'password_change';
        $passwordResponseCode = 'validation_error';
        $currentPassword = (string) ($_POST['password_actual'] ?? '');
        $newPassword = (string) ($_POST['password_nueva'] ?? '');
        $confirmPassword = (string) ($_POST['password_confirmacion'] ?? '');
        $storedHash = (string) ($user['password'] ?? '');

        if (!$this->profileSecurityAttemptAllowed($userId, 'password_change')) {
          $this->recordProfileSecurityAttempt($userId, 'password_change', false);
          $profileSecurityAttemptRecorded = true;
          $this->auditProfileSecurityFailure($userId, 'Se bloqueó un intento de cambio de contraseña por exceso de intentos.');
          throw new Exception('Se alcanzó el límite temporal de intentos. Espera 15 minutos e inténtalo de nuevo.');
        }

        // Reconsultamos la cuenta autenticada en cada petición y verificamos la contraseña antes
        // de considerar cualquier cambio. No se acepta un ID de usuario enviado por el cliente.
        if ($currentPassword === '' || $storedHash === '' || !password_verify($currentPassword . AUTH_SALT, $storedHash)) {
          $this->recordProfileSecurityAttempt($userId, 'password_change', false);
          $profileSecurityAttemptRecorded = true;
          $this->auditProfileSecurityFailure($userId, 'La contraseña actual fue incorrecta al cambiar la contraseña.');
          $passwordResponseCode = 'invalid_current_password';
          throw new Exception('No se pudo cambiar la contraseña porque la contraseña actual es incorrecta.');
        }

        if ($newPassword === '') throw new Exception('Captura una nueva contraseña.');
        if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*_-])[A-Za-z\d!@#$%^&*_-]{5,20}$/', $newPassword)) {
          throw new Exception('La nueva contraseña debe tener de 5 a 20 caracteres, incluir minúscula, mayúscula, número y un símbolo permitido (!@#$%^&*_-), y no contener otros caracteres.');
        }
        if ($confirmPassword === '' || !hash_equals($newPassword, $confirmPassword)) {
          throw new Exception('La confirmación de la nueva contraseña no coincide.');
        }

        // El hash se genera después de todas las verificaciones y usa el mismo esquema del login.
        $passwordResponseCode = 'system_error';
        $newHash = password_hash($newPassword . AUTH_SALT, PASSWORD_BCRYPT);
        if (!is_string($newHash) || $newHash === '') throw new Exception('No se pudo proteger la nueva contraseña.');
        if (!userModel::update_by_id($userId, ['password' => $newHash])) throw new Exception('No se pudo actualizar la contraseña.');

        if (!session_regenerate_id(true)) throw new RuntimeException('No fue posible renovar la sesión de seguridad.');
        $revokedSessions = 0;
        if (class_exists('UserSessionManager') && UserSessionManager::available()) {
          $revokedSessions = UserSessionManager::revokeOtherSessions($userId, 'password_changed');
          UserSessionManager::rebindCurrentSession($userId);
        } elseif (persistent_session()) {
          // Compatibilidad con instalaciones que aún no aplicaron la migración centralizada.
          BeeSession::new_session($userId);
        }

        $this->recordProfileSecurityAttempt($userId, 'password_change', true);
        $profileSecurityAttemptRecorded = true;
        $this->auditSafe(['accion' => 'UPDATE', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_users', 'id_registro' => (string) $userId, 'observaciones' => 'Se actualizaron las credenciales del perfil; no se registraron contraseñas ni hashes. Se renovó la sesión actual y se revocaron ' . $revokedSessions . ' sesiones persistentes adicionales.']);
        $this->profilePasswordJsonResponse('success', 'La contraseña se cambió correctamente y se cerraron las demás sesiones.', 200);
      } else {
        throw new Exception('La sección de perfil solicitada no es válida.');
      }
    } catch (Throwable $e) {
      if ($profileSecurityAction !== null && !$profileSecurityAttemptRecorded && isset($userId) && $userId > 0) {
        try {
          $this->recordProfileSecurityAttempt($userId, $profileSecurityAction, false);
          $this->auditProfileSecurityFailure($userId, 'La operación sensible del perfil no se completó.');
        } catch (Throwable $securityAuditError) {
          if (function_exists('logger')) logger('No fue posible registrar el intento de seguridad del perfil: ' . $securityAuditError->getMessage(), 'error');
        }
      }
      if ($passwordRequest) {
        if ($passwordResponseCode === 'invalid_current_password') {
          $this->profilePasswordJsonResponse('invalid_current_password', 'No se pudo cambiar la contraseña porque la contraseña actual es incorrecta.', 422);
        }
        if ($passwordResponseCode === 'system_error') {
          $this->profilePasswordJsonResponse('system_error', 'No se pudo cambiar la contraseña debido a un error del sistema.', 500);
        }
        $this->profilePasswordJsonResponse('validation_error', $e->getMessage(), 422);
      }
      if ($contactRequest) {
        $message = $contactResponseCode === 'system_error'
          ? 'No fue posible actualizar los datos de contacto. Inténtalo nuevamente.'
          : $e->getMessage();
        $this->profileContactJsonResponse('error', $message, $contactResponseCode === 'system_error' ? 500 : 422);
      }
      Flasher::error($e->getMessage());
    }
    Redirect::to('admin/perfil');
  }

  /** Respuesta acotada para el cambio de contraseña; nunca incluye errores técnicos ni secretos. */
  private function profilePasswordJsonResponse(string $code, string $message, int $status): void
  {
    http_response_code($status);
    header('Cache-Control: no-store, max-age=0');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $code === 'success', 'code' => $code, 'message' => $message]);
    exit;
  }

  /** Respuesta JSON del contacto; no incluye datos técnicos ni secretos. */
  private function profileContactJsonResponse(string $code, string $message, int $status): void
  {
    http_response_code($status);
    header('Cache-Control: no-store, max-age=0');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $code === 'success', 'code' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
  }

  function botones()
  {
    $this->adminOnly();
    $this->setTitle('Botones');
    $this->setView('botones');
    $this->render();
  }

  function cartas()
  {
    $this->adminOnly();
    $this->setTitle('Cartas');
    $this->setView('cartas');
    $this->render();
  }

  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  //////// USUARIOS
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  function usuarios()
  {
    $this->requirePermission('usuarios-consultar');
    $search = trim((string) ($_GET['q'] ?? ''));
    $status = trim((string) ($_GET['activo'] ?? ''));
    $this->setTitle('Usuarios');
    $this->setEngine('twig');
    $this->addToData('users', userModel::all_paginated($search, $status));
    $this->addToData('user_roles', (new BeeRoleManager())->getRoles() ?: []);
    $this->addToData('filters', ['q' => $search, 'activo' => $status]);
    $this->setView('usuarios/usuarios');
    $this->render();
  }

  /** Registro administrativo de auditoría: consulta paginada y de sólo lectura. */
  function auditoria()
  {
    $this->requirePermission('auditoria-consultar');
    $filters = [
      'q' => trim((string)($_GET['q'] ?? '')), 'modulo' => trim((string)($_GET['modulo'] ?? '')), 'accion' => trim((string)($_GET['accion'] ?? '')), 'resultado' => trim((string)($_GET['resultado'] ?? '')),
      'desde' => trim((string)($_GET['desde'] ?? '')), 'hasta' => trim((string)($_GET['hasta'] ?? '')), 'usuario' => trim((string)($_GET['usuario'] ?? '')),
      'tabla' => trim((string)($_GET['tabla'] ?? '')), 'registro' => trim((string)($_GET['registro'] ?? '')),
    ];
    $this->setTitle('Registro de Auditoría del Sistema'); $this->setEngine('twig');
    $audit = AuditLogModel::search($filters, max(1, (int)($_GET['pagina'] ?? 1)));
    $audit = array_merge($audit, RecordPagination::normalizePage((int) $audit['page'], (int) $audit['total']));
    $audit['links'] = RecordPagination::links((int) $audit['page'], (int) $audit['pages']);
    $tableLabels = ['bee_users'=>'Usuarios','bee_roles'=>'Roles','bee_permisos'=>'Permisos','unidad_administrativa'=>'Unidades Administrativas','bien'=>'Bienes','resguardo'=>'Resguardos','resguardante'=>'Resguardantes','traspaso'=>'Traspasos','traspaso_documento'=>'Documentos','movimiento_bien'=>'Movimientos'];
    foreach ($audit['items'] as &$item) {
      $instant = new DateTimeImmutable((string)$item['occurred_at_utc'], new DateTimeZone('UTC'));
      $localInstant = $instant->setTimezone(new DateTimeZone(date_default_timezone_get()));
      $item['fecha_presentacion'] = $localInstant->format('d/m/Y H:i:s');
      $item['fecha_presentacion_fecha'] = $localInstant->format('d/m/Y');
      $item['fecha_presentacion_hora'] = $localInstant->format('H:i:s');
      $item['accion_label'] = AuditLogger::label((string)$item['accion']); $item['modulo_label'] = ucfirst((string)$item['modulo']); $item['resultado_label'] = ['SUCCESS'=>'Exitoso','FAILED'=>'Fallido','DENIED'=>'Denegado'][$item['resultado']] ?? $item['resultado']; $item['tabla_label'] = $tableLabels[$item['tabla_seccion']] ?? (string)$item['tabla_seccion'];
      $item['usuario_label'] = $item['usuario_snapshot'] ? $item['usuario_snapshot'].' (ID: '.(int)$item['id_usuario'].')' : 'No autenticado';
      // Campo complementario: no se infiere una MAC a partir de la IP.
      $item['mac_address'] = trim((string) ($item['mac_address'] ?? '')) ?: null;
      $item['mac_label'] = $item['mac_address'] ?: 'No disponible';
      $beforeValues = json_decode((string)($item['valores_antes'] ?? ''), true); $afterValues = json_decode((string)($item['valores_despues'] ?? ''), true);
      $item['tiene_cambios'] = is_array($beforeValues) && is_array($afterValues) && count($beforeValues) > 0 && count($afterValues) > 0;
      // En estas acciones la fila y la observación describen completamente el
      // hecho auditado; no se ofrece una comparación redundante.
      $sinComparacion = in_array((string)$item['accion'], ['UPDATE_TRANSFER', 'REPLACE_DOCUMENT'], true);
      $item['tiene_detalle'] = !$sinComparacion && ($item['tiene_cambios'] || trim((string)$item['observaciones']) !== '' || !empty($item['operation_id']) || is_array($afterValues));
    } unset($item);
    $this->addToData('audit', $audit);
    $this->addToData('audit_filters', $filters); $this->addToData('audit_actions', AuditLogModel::actions()); $this->addToData('audit_modules', AuditLogModel::modules()); $this->addToData('audit_action_modules', AuditLogger::actionModules());
    $this->addToData('audit_action_labels', array_combine(AuditLogModel::actions(), array_map([AuditLogger::class, 'label'], AuditLogModel::actions())));
    $this->setView('auditoria'); $this->render();
  }

  /** Detalle protegido; nunca modifica ni devuelve contenido binario. */
  function auditoria_detalle()
  {
    $user = $this->requireActiveAccount();
    if (!$this->hasPermission('auditoria-consultar', $user)) { http_response_code(403); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>'No tienes permiso para consultar la auditoría.'], JSON_UNESCAPED_UNICODE); exit; }
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT); $event = $id ? AuditLogModel::find((int)$id) : null;
    if (!$event) { http_response_code(404); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>'No se encontró el evento solicitado.'], JSON_UNESCAPED_UNICODE); exit; }
    // Los eventos históricos se conservan sin completar con consultas ARP
    // posteriores. Sólo se presenta la instantánea que quedó almacenada.
    $event['mac_address'] = trim((string) ($event['mac_address'] ?? '')) ?: null;
    $event['mac_label'] = $event['mac_address'] ?: 'No disponible';
    $event['accion_label'] = AuditLogger::label((string) $event['accion']);
    foreach ($event['relacionados'] as &$related) $related['accion_label'] = AuditLogger::label((string) $related['accion']);
    unset($related);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, private'); echo json_encode(['ok'=>true,'event'=>$event], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); exit;
  }

  /** Diagnóstico actual, disponible sólo para administración; no altera auditoría ni red. */
  function auditoria_mac_diagnostico()
  {
    $user = $this->requireActiveAccount();
    if (!$this->hasPermission('admin-access', $user)) {
      http_response_code(403); header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['ok'=>false, 'message'=>'No tienes permiso para ejecutar diagnósticos técnicos.'], JSON_UNESCAPED_UNICODE); exit;
    }
    $ip = trim((string) ($_GET['ip'] ?? ''));
    if (!class_exists('LocalMacResolver')) require_once __DIR__ . '/../classes/LocalMacResolver.php';
    $diagnostic = LocalMacResolver::diagnose($ip);
    header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store, private');
    echo json_encode(['ok'=>true, 'diagnostic'=>$diagnostic], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); exit;
  }

  /** Lista parcial para los filtros dinámicos de la vista de usuarios. */
  function usuarios_ajax()
  {
    $this->requirePermission('usuarios-consultar');
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'xmlhttprequest') {
      http_response_code(400);
      exit;
    }
    $search = trim((string) ($_GET['q'] ?? ''));
    $status = trim((string) ($_GET['activo'] ?? ''));
    $this->setEngine('twig');
    $this->addToData('users', userModel::all_paginated($search, $status));
    $this->addToData('current_user', get_user());
    $this->addToData('user_roles', (new BeeRoleManager())->getRoles() ?: []);
    $this->addToData('csrf', (new Csrf())->get_token());
    ob_start();
    View::render('usuarios/usuarios-rows', $this->data, 'twig');
    $html = ob_get_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['html' => $html]);
    exit;
  }

  /** Comprueba duplicados de correo y teléfono para validación anticipada del formulario. */
  function validar_duplicados_usuario()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de validación no es válida.');
      $targetId = (int) ($_POST['user_id'] ?? 0);
      $this->requirePermission($targetId > 0 ? 'usuarios-actualizar' : 'usuarios-crear');
      if ($targetId > 0 && !userModel::by_id($targetId)) throw new Exception('El usuario ya no existe.');

      $email = trim((string) sanitize_input($_POST['email'] ?? ''));
      $phone = trim((string) ($_POST['telefono'] ?? ''));
      $duplicates = self::duplicateContactMessages($email, $phone, $targetId ?: null);
      if ($duplicates && $targetId === 0) {
        $message = self::safeUserCreationError(implode(' ', $duplicates));
        Flasher::error($message);
        $this->jsonResponse(true, $message, 200, ['duplicates' => $duplicates, 'notification_html' => Flasher::flash()]);
      }
      $this->jsonResponse(true, '', 200, ['duplicates' => $duplicates]);
    } catch (Throwable $e) {
      if ((int) ($_POST['user_id'] ?? 0) === 0) {
        $message = 'Usuario no agregado, verificar datos';
        Flasher::error($message);
        $this->jsonResponse(false, $message, 422, ['notification_html' => Flasher::flash()]);
      }
      $this->jsonResponse(false, $e->getMessage(), 422);
    }
  }

  /** Limita los mensajes AJAX de alta a textos seguros y entendibles para administración. */
  private static function safeUserCreationError(string $error): string
  {
    $reasons = [];
    if (strpos($error, 'El correo electrónico ya está registrado') !== false) $reasons[] = 'El correo electrónico ya está registrado.';
    if (strpos($error, 'El número de celular ya está registrado') !== false) $reasons[] = 'El número de celular ya está registrado.';
    if (strpos($error, 'El usuario generado ya está registrado') !== false) $reasons[] = 'El usuario generado ya está registrado. Intenta nuevamente.';
    return $reasons ? 'Usuario no agregado, verificar datos. ' . implode(' ', $reasons) : 'Usuario no agregado, verificar datos';
  }

  /** Devuelve mensajes para los datos de contacto que ya pertenecen a otra cuenta. */
  private static function duplicateContactMessages(string $email, string $phone, ?int $excludeId = null): array
  {
    $messages = [];
    $emailSql = 'SELECT id FROM bee_users WHERE email = :email';
    $emailParams = ['email' => $email];
    $phoneSql = 'SELECT id FROM bee_users WHERE telefono = :telefono';
    $phoneParams = ['telefono' => $phone];
    if ($excludeId !== null) {
      $emailSql .= ' AND id <> :exclude_id';
      $phoneSql .= ' AND id <> :exclude_id';
      $emailParams['exclude_id'] = $phoneParams['exclude_id'] = $excludeId;
    }
    $owner = $excludeId !== null ? ' por otro usuario' : '';
    if ($email !== '' && userModel::query($emailSql . ' LIMIT 1', $emailParams)) $messages[] = 'El correo electrónico ya está registrado' . $owner . '.';
    if ($phone !== '' && userModel::query($phoneSql . ' LIMIT 1', $phoneParams)) $messages[] = 'El número de celular ya está registrado' . $owner . '.';
    return $messages;
  }

  function matriz_permisos()
  {
    $this->requireAdministratorRole('roles-consultar');
    $matrix = userModel::permission_matrix();
    $roleOrder = ['admin' => 0, 'capturista' => 1, 'consultor' => 2];
    usort($matrix['roles'], static function ($left, $right) use ($roleOrder) {
      $leftOrder = $roleOrder[$left['slug'] ?? ''] ?? 99;
      $rightOrder = $roleOrder[$right['slug'] ?? ''] ?? 99;
      return $leftOrder === $rightOrder
        ? strcasecmp((string) ($left['nombre'] ?? ''), (string) ($right['nombre'] ?? ''))
        : $leftOrder <=> $rightOrder;
    });
    foreach ($matrix['roles'] as &$matrixRole) {
      $roleManager = $this->roleManagerFor($matrixRole['slug'] ?? null);
      $matrixRole['is_global_admin'] = in_array('admin-access', array_column($roleManager?->getPermissions() ?? [], 'slug'), true);
    }
    unset($matrixRole);
    $operationLabels = [
      'menu-inicio' => 'Ver sección Inicio', 'menu-inventario' => 'Ver sección Inventario', 'menu-identificar-bien' => 'Ver Identificar bien', 'menu-documentos-traspasos' => 'Ver sección Documentos y traspasos',
      'inicio-consultar' => 'Consultar inicio', 'bienes-consultar' => 'Consultar inventario',
      'bienes-crear' => 'Crear bienes', 'bienes-actualizar' => 'Modificar bienes', 'bienes-activar' => 'Activar bienes', 'bienes-desactivar' => 'Desactivar bienes', 'bienes-imprimir' => 'Imprimir bienes',
      'revisiones-consultar' => 'Consultar revisiones', 'revisiones-registrar' => 'Registrar revisiones', 'revisiones-campanas-crear' => 'Crear campañas de revisión', 'revisiones-campanas-cancelar' => 'Cancelar campañas de revisión', 'revisiones-campanas-administrar' => 'Administrar campañas de revisión', 'revisiones-anular' => 'Anular revisiones', 'revisiones-exportar' => 'Exportar reportes de revisión',
      'catalogos-consultar' => 'Consultar catálogos', 'catalogos-crear' => 'Crear catálogos',
      'catalogos-actualizar' => 'Modificar catálogos', 'catalogos-activar' => 'Activar catálogos', 'catalogos-desactivar' => 'Desactivar catálogos',
      'resguardos-consultar' => 'Consultar resguardos', 'movimientos-consultar' => 'Consultar movimientos',
      'traspasos-consultar' => 'Consultar traspasos', 'traspasos-crear' => 'Crear traspasos', 'traspasos-modificar' => 'Modificar traspasos', 'traspasos-cancelar' => 'Cancelar traspasos', 'traspasos-subir-documento' => 'Cargar documentos de traspaso', 'traspasos-autorizar' => 'Autorizar traspasos', 'traspasos-rechazar' => 'Rechazar traspasos', 'traspasos-ejecutar' => 'Ejecutar traspasos', 'traspasos-confirmar-entrega' => 'Confirmar entrega', 'traspasos-confirmar-recepcion' => 'Confirmar recepción', 'traspasos-generar-tarjeta' => 'Generar tarjeta de resguardo', 'traspasos-generar-resguardo' => 'Generar resguardo del equipo', 'traspasos-descargar-documentos' => 'Descargar documentos de traspaso', 'traspasos-regularizar-documentos' => 'Registrar regularización documental',
      'documentos-consultar' => 'Consultar documentos', 'documentos-generar' => 'Generar / descargar documentos PDF',
      'reportes-exportar' => 'Exportar / descargar inventario (PDF, Excel o etiquetas QR)',
      'usuarios-consultar' => 'Consultar usuarios', 'usuarios-crear' => 'Crear usuarios', 'usuarios-actualizar' => 'Modificar usuarios', 'usuarios-eliminar' => 'Eliminar usuarios', 'usuarios-activar' => 'Activar usuarios', 'usuarios-desactivar' => 'Desactivar usuarios', 'usuarios-cerrar-sesion' => 'Cerrar sesión de usuarios',
      'roles-consultar' => 'Consultar roles y permisos', 'permisos-actualizar' => 'Modificar permisos de roles', 'auditoria-consultar' => 'Consultar auditoría del sistema', 'admin-access' => 'Acceso total a Administración',
    ];
    foreach ($matrix['permissions'] as &$permission) {
      $permission['operacion'] = $operationLabels[(string) $permission['slug']] ?? 'Permiso';
      if ((string) $permission['slug'] === 'reportes-exportar') $permission['descripcion'] = 'Exportar inventario en PDF, Excel o etiquetas QR.';
    }
    unset($permission);
    $this->setEngine('twig');
    $this->setTitle('Matriz de permisos');
    $this->addToData('matrix', $matrix);
    $menuSections = [
      'Inicio' => ['access' => ['menu-inicio'], 'context' => 'Navegación y acceso al panel principal', 'permissions' => ['menu-inicio', 'inicio-consultar']],
      'Inventario' => ['access' => ['menu-inventario'], 'context' => 'Navegación, consulta y operaciones del inventario', 'permissions' => ['menu-inventario', 'menu-identificar-bien', 'bienes-consultar', 'bienes-crear', 'bienes-actualizar', 'bienes-activar', 'bienes-desactivar', 'bienes-imprimir', 'reportes-exportar', 'revisiones-consultar', 'revisiones-registrar', 'revisiones-campanas-crear', 'revisiones-campanas-cancelar', 'revisiones-campanas-administrar', 'revisiones-anular', 'revisiones-exportar']],
      'Documentos y traspasos' => ['access' => ['menu-documentos-traspasos'], 'context' => 'Navegación, expedientes, resguardos y documentos', 'permissions' => ['menu-documentos-traspasos', 'traspasos-consultar', 'resguardos-consultar', 'documentos-consultar', 'traspasos-crear', 'traspasos-modificar', 'traspasos-cancelar', 'traspasos-subir-documento', 'traspasos-autorizar', 'traspasos-rechazar', 'traspasos-ejecutar', 'traspasos-confirmar-entrega', 'traspasos-confirmar-recepcion', 'traspasos-generar-tarjeta', 'traspasos-generar-resguardo', 'traspasos-descargar-documentos', 'traspasos-regularizar-documentos', 'documentos-generar']],
      'Catálogos' => ['access' => ['catalogos-consultar'], 'context' => 'Navegación, consulta y operaciones de catálogos', 'permissions' => ['catalogos-consultar', 'catalogos-crear', 'catalogos-actualizar', 'catalogos-activar', 'catalogos-desactivar']],
      'Administración' => ['access' => ['admin-access'], 'context' => 'Navegación y operaciones administrativas', 'permissions' => ['admin-access', 'usuarios-consultar', 'usuarios-crear', 'usuarios-actualizar', 'usuarios-eliminar', 'usuarios-activar', 'usuarios-desactivar', 'usuarios-cerrar-sesion', 'roles-consultar', 'permisos-actualizar', 'auditoria-consultar']],
    ];
    $permissionsBySlug = [];
    foreach ($matrix['permissions'] as $permission) $permissionsBySlug[(string) $permission['slug']] = $permission;
    $mappedSlugs = [];
    foreach ($menuSections as &$section) {
      $section['permission_rows'] = [];
      foreach ($section['permissions'] as $slug) {
        if (isset($permissionsBySlug[$slug])) {
          $section['permission_rows'][] = $permissionsBySlug[$slug];
          $mappedSlugs[] = $slug;
        }
      }
      $groupedRows = [];
      foreach ($section['permission_rows'] as $row) {
        $slug = (string) $row['slug'];
        $row['matriz_nombre'] = $operationLabels[$slug] ?? $row['nombre'];
        $row['permission_ids'] = [(int) $row['id']];
        $row['permission_slugs'] = [$slug];
        $row['es_grupo'] = false;
        $groupedRows[] = $row;
      }
      foreach ($groupedRows as &$displayRow) {
        $displayRow['enabled_by_role'] = [];
        foreach ($matrix['roles'] as $matrixRole) $displayRow['enabled_by_role'][(string) $matrixRole['slug']] = count(array_diff($displayRow['permission_ids'], $matrixRole['permisos_efectivos_ids'])) === 0;
      }
      unset($displayRow);
      $section['permission_rows'] = $groupedRows;
      $section['access_by_role'] = [];
      foreach ($matrix['roles'] as $role) {
        $roleSlugs = [];
        foreach ($matrix['permissions'] as $permission) {
          if (in_array((int) $permission['id'], $role['permisos_efectivos_ids'], true)) $roleSlugs[] = (string) $permission['slug'];
        }
        $section['access_by_role'][$role['slug']] = count(array_diff($section['access'], $roleSlugs)) === 0;
      }
    }
    unset($section);
    $unmappedPermissions = array_values(array_filter($matrix['permissions'], static fn($permission) => !in_array((string) $permission['slug'], $mappedSlugs, true)));
    if ($unmappedPermissions) {
      $menuSections['Permisos sin sección asociada'] = [
        'access' => [], 'context' => 'Registros reales de bee_permisos que no corresponden a una sección identificada del menú.',
        'permission_rows' => $unmappedPermissions, 'access_by_role' => []
      ];
      foreach ($matrix['roles'] as $role) $menuSections['Permisos sin sección asociada']['access_by_role'][$role['slug']] = true;
    }
    $this->addToData('permission_groups', $menuSections);
    $this->setView('usuarios/matriz-permisos');
    $metrics = Db::performanceMetrics();
    header('X-BI-Matrix-PHP-Ms: ' . number_format((float) ($metrics['elapsed_ms'] ?? 0), 3, '.', ''));
    header('X-BI-Matrix-DB-Ms: ' . number_format((float) ($metrics['query_time_ms'] ?? 0), 3, '.', ''));
    header('X-BI-Matrix-DB-Queries: ' . (int) ($metrics['query_count'] ?? 0));
    $this->render();
  }

  function guardar_permisos_rol()
  {
    $this->requireAdministratorRole('permisos-actualizar');
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de permisos no es válida.');
      $roleSlug = trim((string) ($_POST['rol'] ?? ''));
      $permissionSlugs = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($_POST['permiso'] ?? ''))))));
      $enabled = $_POST['habilitado'] ?? null;
      if (!in_array($enabled, ['0', '1', 0, 1], true)) throw new Exception('El estado del permiso no es válido.');
      if ($roleSlug === '' || !$permissionSlugs) throw new Exception('El rol y el permiso seleccionado son obligatorios.');
      if ($roleSlug === 'admin') throw new Exception('Los permisos efectivos de este rol están protegidos y no pueden modificarse.');
      $pdo = Db::connect(true);
      $operationId = self::newAuditOperationId();
      $pdo->beginTransaction();
      $roleRow = $pdo->prepare('SELECT id, nombre, slug FROM bee_roles WHERE slug = :slug FOR UPDATE');
      $roleRow->execute(['slug' => $roleSlug]);
      $roleRow = $roleRow->fetch(PDO::FETCH_ASSOC);
      if (!$roleRow) throw new Exception('El rol seleccionado no existe.');
      $permissionQuery = $pdo->prepare('SELECT id, slug FROM bee_permisos WHERE slug = :slug LIMIT 1');
      $relationQuery = $pdo->prepare('SELECT id FROM bee_roles_permisos WHERE id_role = :role AND id_permiso = :permission FOR UPDATE');
      $insertRelation = $pdo->prepare('INSERT INTO bee_roles_permisos (id_role, id_permiso) VALUES (:role, :permission)');
      $deleteRelation = $pdo->prepare('DELETE FROM bee_roles_permisos WHERE id_role = :role AND id_permiso = :permission');
      foreach ($permissionSlugs as $permissionSlug) {
        $permissionQuery->execute(['slug' => $permissionSlug]);
        $permissionRow = $permissionQuery->fetch(PDO::FETCH_ASSOC);
        if (!$permissionRow) throw new Exception('El permiso seleccionado no existe.');
        if ($permissionSlug === 'admin-access' && (string) $enabled === '1') throw new Exception('El acceso total de Administración está reservado al rol Admin.');
        $relationQuery->execute(['role' => $roleRow['id'], 'permission' => $permissionRow['id']]);
        $exists = (bool) $relationQuery->fetchColumn();
        if ((string) $enabled === '1' && !$exists) {
          $insertRelation->execute(['role' => $roleRow['id'], 'permission' => $permissionRow['id']]);
          AuditLogger::record(['accion' => 'CHANGE_PERMISSION', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_roles_permisos', 'id_registro' => (string) $roleRow['id'], 'operation_id' => $operationId, 'observaciones' => 'Se otorgó el permiso ' . $permissionSlug . ' al rol ' . $roleSlug . '.', 'valores_antes' => ['permitido' => false, 'permiso' => $permissionSlug], 'valores_despues' => ['permitido' => true, 'permiso' => $permissionSlug]], $pdo);
        } elseif ((string) $enabled === '0' && $exists) {
          $deleteRelation->execute(['role' => $roleRow['id'], 'permission' => $permissionRow['id']]);
          AuditLogger::record(['accion' => 'CHANGE_PERMISSION', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_roles_permisos', 'id_registro' => (string) $roleRow['id'], 'operation_id' => $operationId, 'observaciones' => 'Se revocó el permiso ' . $permissionSlug . ' al rol ' . $roleSlug . '.', 'valores_antes' => ['permitido' => true, 'permiso' => $permissionSlug], 'valores_despues' => ['permitido' => false, 'permiso' => $permissionSlug]], $pdo);
        }
      }
      $pdo->commit();
      $this->jsonResponse(true, 'Permiso actualizado.');
    } catch (Throwable $e) {
      if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
      $this->jsonResponse(false, $e->getMessage(), 422);
    }
  }

  /** Devuelve cambios de permisos posteriores a una versión de auditoría. */
  function permisos_version()
  {
    $this->requireAdministratorRole('roles-consultar');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Content-Type: application/json; charset=utf-8');

    try {
      $current = Model::query('SELECT COALESCE(MAX(id_auditoria), 0) AS version FROM audit_log') ?: [];
      $version = (int) ($current[0]['version'] ?? 0);
      $since = max(0, (int) ($_GET['since'] ?? 0));
      $changes = [];

      if ($since > 0 && $version > $since) {
        $rows = Model::query(
          "SELECT a.id_auditoria, a.id_registro, a.valores_despues, r.slug AS role_slug
           FROM audit_log a
           LEFT JOIN bee_roles r ON r.id = CAST(a.id_registro AS UNSIGNED)
           WHERE a.id_auditoria > :since
             AND a.tabla_seccion = 'bee_roles_permisos'
             AND a.accion = 'CHANGE_PERMISSION'
             AND a.resultado = 'SUCCESS'
           ORDER BY a.id_auditoria ASC
           LIMIT 101",
          ['since' => $since]
        ) ?: [];

        $tooManyChanges = count($rows) > 100;
        foreach (array_slice($rows, 0, 100) as $row) {
          $after = json_decode((string) ($row['valores_despues'] ?? ''), true);
          $permission = is_array($after) ? trim((string) ($after['permiso'] ?? '')) : '';
          if (($row['role_slug'] ?? '') === '' || $permission === '') continue;
          $changes[] = [
            'role' => (string) $row['role_slug'],
            'permission' => $permission,
            'enabled' => !empty($after['permitido']),
          ];
        }

        echo json_encode([
          'success' => true,
          'version' => $version,
          'changes' => $changes,
          'resync_required' => $tooManyChanges,
        ], JSON_UNESCAPED_UNICODE);
        return;
      }

      echo json_encode(['success' => true, 'version' => $version, 'changes' => [], 'resync_required' => false], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'message' => 'No fue posible consultar la actualización de permisos.'], JSON_UNESCAPED_UNICODE);
    }
  }

  /** Estado de permisos efectivo del usuario actual para sincronizar la navegación. */
  function permisos_estado()
  {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Content-Type: application/json; charset=utf-8');

    if (!Auth::validate()) {
      http_response_code(401);
      echo json_encode(['success' => false, 'code' => 'session_expired'], JSON_UNESCAPED_UNICODE);
      return;
    }

    try {
      $versionRow = Db::connect(true)->query('SELECT COALESCE(MAX(id_auditoria), 0) AS version FROM audit_log')->fetch(PDO::FETCH_ASSOC) ?: [];
      $version = (int) ($versionRow['version'] ?? 0);
      $since = max(0, (int) ($_GET['since'] ?? 0));
      if ($since > 0 && $version <= $since) {
        echo json_encode(['success' => true, 'version' => $version, 'changed' => false], JSON_UNESCAPED_UNICODE);
        return;
      }

      $user = $this->activeAccount;
      if (!$user || (int) ($user['activo'] ?? 0) !== 1) {
        http_response_code(401);
        echo json_encode(['success' => false, 'code' => 'session_expired'], JSON_UNESCAPED_UNICODE);
        return;
      }

      $roleManager = new BeeRoleManager((string) ($user['rol'] ?? ''));
      $permissionSlugs = array_column($roleManager->getPermissions(), 'slug');
      $hasGlobalAccess = ($user['rol'] ?? '') === 'admin' && in_array('admin-access', $permissionSlugs, true);
      $can = static fn(string $slug): bool => $hasGlobalAccess || in_array($slug, $permissionSlugs, true);
      $navigationPermissionExists = static function (string $slug): bool {
        return (bool) (Model::query('SELECT id FROM bee_permisos WHERE slug = :slug LIMIT 1', ['slug' => $slug]) ?: []);
      };
      $canNavigation = static function (string $navigationSlug, array $fallbackSlugs) use ($can, $navigationPermissionExists): bool {
        if ($can($navigationSlug)) return true;
        if ($navigationPermissionExists($navigationSlug)) return false;
        foreach ($fallbackSlugs as $fallbackSlug) if ($can($fallbackSlug)) return true;
        return false;
      };

      echo json_encode([
        'success' => true,
        'version' => $version,
        'changed' => true,
        'permissions' => [
          'inicio-consultar' => $can('inicio-consultar'),
          'menu-inicio' => $canNavigation('menu-inicio', ['inicio-consultar']),
          'menu-inventario' => $canNavigation('menu-inventario', ['bienes-consultar']),
          'menu-identificar-bien' => $canNavigation('menu-identificar-bien', ['bienes-consultar']),
          'bienes-consultar' => $can('bienes-consultar'),
          'bienes-crear' => $can('bienes-crear'),
          'bienes-actualizar' => $can('bienes-actualizar'),
          'bienes-activar' => $can('bienes-activar'),
          'bienes-desactivar' => $can('bienes-desactivar'),
          'bienes-imprimir' => $can('bienes-imprimir'),
          'reportes-exportar' => $can('reportes-exportar'),
          'menu-documentos-traspasos' => $canNavigation('menu-documentos-traspasos', ['resguardos-consultar', 'traspasos-consultar', 'documentos-consultar']),
          'catalogos-consultar' => $can('catalogos-consultar'),
          'resguardos-consultar' => $can('resguardos-consultar'),
          'movimientos-consultar' => $can('movimientos-consultar'),
          'traspasos-consultar' => $can('traspasos-consultar'),
          'documentos-consultar' => $can('documentos-consultar'),
          'admin-access' => $hasGlobalAccess,
        ],
      ], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'message' => 'No fue posible consultar el estado de permisos.'], JSON_UNESCAPED_UNICODE);
    }
  }

  function crear_rol()
  {
    $this->requireAdministratorRole('permisos-actualizar');
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de creación de rol no es válida.');
      $name = trim((string) ($_POST['nombre'] ?? ''));
      $slugInput = trim((string) ($_POST['slug'] ?? ''));
      if ($name === '' || mb_strlen($name, 'UTF-8') > 100) throw new Exception('El nombre del rol es obligatorio y no puede exceder 100 caracteres.');
      $slugify = new Slugify(['separator' => '_']);
      $slug = $slugify->slugify($slugInput);
      if ($slug === '' || !preg_match('/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/', $slug)) throw new Exception('El slug debe contener minúsculas, números y separadores simples.');
      $manager = new BeeRoleManager();
      $manager->addRole($name, $slug);
      // Un rol nuevo recibe únicamente el acceso base al inicio; no hereda permisos administrativos.
      $newRole = new BeeRoleManager($slug);
      if (!$newRole->allow('inicio-consultar')) throw new Exception('El rol se creó, pero no fue posible asignar el acceso inicial a Inicio.');
      $createdRole = Model::list('bee_roles', ['slug' => $slug], 1) ?: [];
      $this->auditSafe(['accion' => 'INSERT', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_roles', 'id_registro' => (string) ($createdRole['id'] ?? ''), 'observaciones' => 'Se creó el rol ' . $slug . '.', 'valores_despues' => ['nombre' => $name, 'slug' => $slug]]);
      $this->auditSafe(['accion' => 'CHANGE_PERMISSION', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_roles_permisos', 'id_registro' => (string) ($createdRole['id'] ?? ''), 'observaciones' => 'Se asignó el permiso inicio-consultar al rol recién creado.', 'valores_antes' => ['permitido' => false, 'permiso' => 'inicio-consultar'], 'valores_despues' => ['permitido' => true, 'permiso' => 'inicio-consultar']]);
      Flasher::success('Rol creado. Puede asignar el resto de permisos desde la matriz.');
    } catch (Throwable $e) { Flasher::error($e->getMessage()); }
    Redirect::to('admin/matriz-permisos');
  }

  function cambiar_estado_usuario($id = null)
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de estado no es válida.');
      $targetId = (int) $id;
      $target = userModel::by_id($targetId);
      if (!$target || $targetId === (int) get_user('id')) throw new Exception('No es posible cambiar el estado de esta cuenta.');
      $this->requirePermission((int) $target['activo'] === 1 ? 'usuarios-desactivar' : 'usuarios-activar');
      $newState = (int) $target['activo'] === 1 ? 0 : 1;
      if (!userModel::update_by_id($targetId, ['activo' => $newState, 'auth_token' => $newState ? ($target['auth_token'] ?? null) : null])) throw new Exception('No se pudo actualizar el estado.');
      $after = userModel::by_id($targetId) ?: [];
      $this->auditSafe(['accion' => $newState ? 'ACTIVATE' : 'DEACTIVATE', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_users', 'id_registro' => (string) $targetId, 'observaciones' => $newState ? 'Usuario activado.' : 'Usuario desactivado.', 'valores_antes' => ['activo' => (int) $target['activo']], 'valores_despues' => ['activo' => (int) ($after['activo'] ?? $newState)]]);
      Flasher::success($newState ? 'Usuario activado.' : 'Usuario desactivado.');
    } catch (Throwable $e) { Flasher::error($e->getMessage()); }
    Redirect::to('admin/usuarios');
  }

  function actualizar_usuario($id = null)
  {
    $this->requirePermission('usuarios-actualizar');
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de edición no es válida.');
      $targetId = (int) $id;
      $target = userModel::by_id($targetId);
      if (!$target) throw new Exception('El usuario ya no existe.');
      // El nombre de acceso se conserva y no se incluye en los cambios de edición.
      $name = trim((string) ($_POST['nombre'] ?? ''));
      $email = trim((string) ($_POST['email'] ?? ''));
      $role = trim((string) ($_POST['rol'] ?? ''));
      $paternal = trim((string) ($_POST['apellido_paterno'] ?? ''));
      $maternal = trim((string) ($_POST['apellido_materno'] ?? ''));
      $phone = trim((string) ($_POST['telefono'] ?? ''));
      $length = function ($value) { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value); };
      $fullName = trim($name . ' ' . $paternal . ' ' . $maternal);
      if ($name === '' || $paternal === '' || $maternal === '' || $length($name) > 80 || $length($paternal) > 80 || $length($maternal) > 80 || $length($fullName) > 150) throw new Exception('Nombre y apellidos son obligatorios y deben respetar sus límites de longitud.');
      if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 100) throw new Exception('El correo electrónico no es válido o supera 100 caracteres.');
      if ($phone !== '' && !preg_match('/^[0-9]{7,15}$/', $phone)) throw new Exception('El teléfono debe contener únicamente entre 7 y 15 dígitos.');
      $validRoles = array_column((new BeeRoleManager())->getRoles() ?: [], 'slug');
      if ($role === '' || !in_array($role, $validRoles, true)) throw new Exception('El rol seleccionado no existe.');
      if ($targetId === (int) get_user('id') && $role !== (string) ($target['rol'] ?? '')) throw new Exception('No puedes cambiar tu propio rol.');
      $duplicates = self::duplicateContactMessages($email, $phone, $targetId);
      if ($duplicates) throw new Exception(implode(' ', $duplicates));
      if (!userModel::update_by_id($targetId, ['nombre' => $fullName, 'apellido_paterno' => $paternal, 'apellido_materno' => $maternal, 'email' => $email, 'telefono' => $phone, 'rol' => $role])) throw new Exception('No se pudieron guardar los cambios.');
      $after = userModel::by_id($targetId) ?: [];
      $this->auditUpdate('bee_users', (string) $targetId, $this->safeUserAuditFields($target), $this->safeUserAuditFields($after), 'Actualización de datos de usuario.');
      if ($this->isAjaxRequest()) $this->jsonResponse(true, 'La información del usuario se actualizó.');
      Flasher::success('La información del usuario se actualizó.');
    } catch (Throwable $e) {
      if ($this->isAjaxRequest()) $this->jsonResponse(false, $e->getMessage(), 422);
      Flasher::error($e->getMessage());
    }
    Redirect::to('admin/usuarios');
  }

  private static function generateRandomPassword(): string
  {
    $sets = [
      'abcdefghijklmnopqrstuvwxyz',
      'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
      '0123456789',
      '!@#$%^&*_',
    ];
    $allCharacters = implode('', $sets);

    do {
      $characters = [];
      foreach ($sets as $set) {
        $characters[] = $set[random_int(0, strlen($set) - 1)];
      }
      while (count($characters) < 12) {
        $characters[] = $allCharacters[random_int(0, strlen($allCharacters) - 1)];
      }
      for ($index = count($characters) - 1; $index > 0; $index--) {
        $swapIndex = random_int(0, $index);
        [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
      }
      $password = implode('', $characters);
    } while (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*_])[A-Za-z\d!@#$%^&*_]{8,20}$/', $password));

    return $password;
  }

  /** Crea un identificador con nombre, iniciales de apellidos y dos dígitos aleatorios. */
  private static function generateUniqueUsername(string $name, string $paternal, string $maternal): string
  {
    $ascii = static function (string $value): string {
      $converted = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : $value;
      return preg_replace('/[^a-zA-Z0-9]/', '', (string) $converted);
    };
    $firstName = strtolower($ascii($name));
    $initials = strtoupper(substr($ascii($paternal), 0, 1) . substr($ascii($maternal), 0, 1));
    if ($firstName === '' || strlen($initials) !== 2) throw new Exception('No se pudo generar un usuario con el nombre y apellidos capturados.');
    $firstName = substr($firstName, 0, 16);

    for ($attempt = 0; $attempt < 1000; $attempt++) {
      $candidate = $firstName . $initials . str_pad((string) random_int(0, 99), 2, '0', STR_PAD_LEFT);
      if (!userModel::query('SELECT id FROM bee_users WHERE username = :username LIMIT 1', ['username' => $candidate])) return $candidate;
    }
    throw new Exception('El usuario generado ya está registrado. Intenta nuevamente.');
  }

  function post_usuarios()
  {
    try {
      $this->requirePermission('usuarios-crear');
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !check_posted_data(['email', 'nombre', 'apellido_paterno', 'apellido_materno'], $_POST)) {
        throw new Exception('Por favor completa el formulario.');
      }

      if (!Csrf::validate($_POST['csrf'] ?? '')) {
        throw new Exception(get_bee_message(0));
      }

      $email = trim((string) sanitize_input($_POST['email']));
      $name = trim((string) sanitize_input($_POST['nombre']));
      $paternal = trim((string) sanitize_input($_POST['apellido_paterno']));
      $maternal = trim((string) sanitize_input($_POST['apellido_materno']));
      $phone = (string) ($_POST['telefono'] ?? '');
      $fullName = trim($name . ' ' . $paternal . ' ' . $maternal);
      $role = trim((string) sanitize_input($_POST['rol'] ?? '')) ?: 'consultor';
      $errorMessage = '';
      $errors = 0;

      $length = function ($value) { return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value); };
      if ($name === '' || $paternal === '' || $maternal === '' || $length($name) > 80 || $length($paternal) > 80 || $length($maternal) > 80 || $length($fullName) > 150) {
        $errorMessage .= '- Nombre, apellido paterno y apellido materno son obligatorios; cada campo admite hasta 80 caracteres y el nombre completo hasta 150.<br>';
        $errors++;
      }

      if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 100) {
        $errorMessage .= '- El correo electrónico no es válido o supera 100 caracteres.<br>';
        $errors++;
      }

      if (is_temporary_email($email)) {
        $errorMessage .= '- El dominio del correo electrónico no está autorizado.<br>';
        $errors++;
      }

      if ($phone !== '' && !preg_match('/^[0-9]{7,15}$/', $phone)) {
        $errorMessage .= '- El teléfono debe contener únicamente entre 7 y 15 dígitos.<br>';
        $errors++;
      }

      $validRoles = array_column((new BeeRoleManager())->getRoles() ?: [], 'slug');
      if ($role === '' || !in_array($role, $validRoles, true)) {
        $errorMessage .= '- Selecciona un rol existente.<br>';
        $errors++;
      }

      if ($errors > 0) {
        throw new Exception($errorMessage);
      }

      $duplicates = self::duplicateContactMessages($email, $phone);
      if ($duplicates) throw new Exception(implode(' ', $duplicates));

      $username = self::generateUniqueUsername($name, $paternal, $maternal);
      $password = self::generateRandomPassword();
      // La fecha y el estado activo inicial se asignan exclusivamente en servidor.
      $user = [
        'username' => $username,
        'password' => password_hash($password . AUTH_SALT, PASSWORD_BCRYPT),
        'email' => $email,
        'nombre' => $fullName,
        'apellido_paterno' => $paternal,
        'apellido_materno' => $maternal,
        'telefono' => $phone,
        'rol' => $role,
        'activo' => 1,
        'created_at' => now()
      ];

      // Insertando el registro en la base de datos
      if (!$id = userModel::add(userModel::$t1, $user)) {
        unset($password);
        throw new Exception('Hubo un problema al agregar el usuario.');
      }
      $this->auditSafe(['accion' => 'INSERT', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_users', 'id_registro' => (string) $id, 'observaciones' => 'Se creó una cuenta de usuario.', 'valores_despues' => $this->safeUserAuditFields($user)]);

      $safeName = htmlspecialchars($fullName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $safeUsername = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $safePassword = htmlspecialchars($password, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $safeLoginUrl = htmlspecialchars(get_base_url() . 'login', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $emailBody = '<p>Hola, ' . $safeName . ':</p>'
        . '<p>Tu cuenta de acceso al sistema Bienes Informáticos ha sido creada correctamente.</p>'
        . '<p><strong>Usuario:</strong> ' . $safeUsername . '<br>'
        . '<strong>Contraseña temporal:</strong> ' . $safePassword . '</p>'
        . '<p>Te recomendamos mantener estas credenciales seguras y no compartirlas con otras personas.</p>'
        . '<p>Ya puedes <a href="' . $safeLoginUrl . '">iniciar sesión en el sistema</a>.</p>'
        . '<p>Saludos.</p>';
      $emailAlt = "Hola, {$fullName}:\n\nTu cuenta de acceso al sistema Bienes Informáticos ha sido creada correctamente.\n\n"
        . "Usuario: {$username}\nContraseña temporal: {$password}\n\n"
        . "Te recomendamos mantener estas credenciales seguras y no compartirlas con otras personas.\n"
        . 'Ya puedes iniciar sesión en el sistema: ' . get_base_url() . "login\n\nSaludos.";
      $emailSent = false;
      try {
        $emailSent = send_email(get_siteemail(), $email, 'Credenciales de acceso - Bienes Informáticos', $emailBody, $emailAlt) === true;
      } catch (Throwable $mailError) {
        // No incluir datos SMTP ni la contraseña temporal en alertas o logs.
      }
      unset($password, $safePassword, $emailBody, $emailAlt);

      $message = $emailSent
        ? 'Usuario Agregado'
        : 'Usuario Agregado, pero no se pudieron enviar las credenciales por correo.';
      if ($this->isAjaxRequest()) {
        if ($emailSent) Flasher::success($message);
        else Flasher::warn($message);
        $this->jsonResponse(true, $message, 200, ['email_sent' => $emailSent, 'notification_html' => Flasher::flash()]);
      }
      if ($emailSent) Flasher::success($message);
      else Flasher::warn($message);
      Redirect::back();

    } catch (Exception $e) {
      unset($password, $safePassword, $emailBody, $emailAlt);
      $message = self::safeUserCreationError($e->getMessage());
      if ($this->isAjaxRequest()) {
        Flasher::error($message);
        $this->jsonResponse(false, $message, 422, ['notification_html' => Flasher::flash()]);
      }
      Flasher::error($message);
      Redirect::back();
    }
  }

  function borrar_usuario($id = null)
  {
    try {
      $this->requirePermission('usuarios-eliminar');
      if (!Csrf::validate($_GET['_t'])) {
        throw new Exception(get_bee_message(0));
      }

      // Verificar que exista el usuario
      if (!$user = userModel::by_id($id)) {
        throw new Exception('No existe el usuario en la base de datos.');
      }

      // Validar que no sea el propio usuario que está solicitando la petición
      if ($id == get_user('id')) {
        throw new Exception('No puedes realizar esta acción sobre ti mismo.');
      }

      // Borrando el registro de la base de datos
      if (!userModel::remove(userModel::$t1, ['id' => $id], 1)) {
        throw new Exception('Hubo un problema al borrar el usuario.');
      }

      Flasher::success(sprintf('Usuario <b>%s</b> borrado con éxito.', $user['username']));
      Redirect::back();

    } catch (Exception $e) {
      Flasher::error($e->getMessage());
      Redirect::back();
    }
  }

  function destruir_sesion($id = null)
  {
    try {
      $this->requirePermission('usuarios-cerrar-sesion');
      if (!Csrf::validate($_GET['_t'])) {
        throw new Exception(get_bee_message(0));
      }

      // Verificar que exista el usuario
      if (!$user = userModel::by_id($id)) {
        throw new Exception('No existe el usuario en la base de datos.');
      }

      // Validar que no sea el propio usuario que está solicitando la petición
      if ($id == get_user('id')) {
        throw new Exception('No puedes realizar esta acción sobre ti mismo.');
      }

      // Verificar que el usuario tenga una sesión activa
      if (empty($user['auth_token']) || $user['auth_token'] == null) {
        throw new Exception('El usuario no tiene una sesión activa.');
      }

      // Cerrando su sesión
      if (!userModel::update(userModel::$t1, ['id' => $id], ['auth_token' => null])) {
        throw new Exception('Hubo un problema al actualizar el usuario.');
      }

      Flasher::success(sprintf('La sesión de <b>%s</b> ha sido cerrada con éxito.', $user['username']));
      Redirect::back();

    } catch (Exception $e) {
      Flasher::error($e->getMessage());
      Redirect::back();
    }
  }

  function asignar_rol_usuario($id = null)
  {
    $this->requirePermission('usuarios-actualizar');
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud de cambio de perfil no es válida.');
      $targetId = (int) $id;
      $target = userModel::by_id($targetId);
      $role = trim((string) ($_POST['rol'] ?? ''));
      if (!$target || $targetId === (int) get_user('id')) throw new Exception('No es posible cambiar el perfil de esta cuenta.');
      $assignable = ['capturista', 'consultor'];
      if (!in_array($role, $assignable, true)) throw new Exception('El perfil seleccionado no se puede asignar.');
      if ((int) $target['activo'] !== 1 || !userModel::assign_role($targetId, $role)) throw new Exception('Solo se puede cambiar el perfil de una cuenta activa.');
      $after = userModel::by_id($targetId) ?: [];
      $this->auditUpdate('bee_users', (string) $targetId, ['rol' => (string) ($target['rol'] ?? '')], ['rol' => (string) ($after['rol'] ?? $role)], 'Actualización del rol de usuario.');
      if ($this->isAjaxRequest()) $this->jsonResponse(true, 'Rol del usuario actualizado.');
      Flasher::success('El perfil del usuario se actualizó.');
    } catch (Throwable $e) {
      if ($this->isAjaxRequest()) $this->jsonResponse(false, $e->getMessage(), 422);
      Flasher::error($e->getMessage());
    }
    Redirect::to('admin/usuarios');
  }

  /** Campos permitidos para auditoría de cuentas; nunca incluye password ni tokens. */
  private function safeUserAuditFields(array $user): array
  {
    $fields = [];
    foreach (['username', 'nombre', 'apellido_paterno', 'apellido_materno', 'email', 'telefono', 'rol', 'activo'] as $field) {
      if (array_key_exists($field, $user)) $fields[$field] = $user[$field];
    }
    return $fields;
  }

  private function auditUpdate(string $tabla, string $id, array $antes, array $despues, string $observaciones = ''): void
  {
    if (AuditLogger::diff($antes, $despues) === []) return;
    $this->auditSafe(['accion' => 'UPDATE', 'modulo' => 'administracion', 'tabla_seccion' => $tabla, 'id_registro' => $id, 'observaciones' => $observaciones, 'valores_antes' => $antes, 'valores_despues' => $despues]);
  }

  private function auditSafe(array $evento): void
  {
    try { AuditLogger::record($evento); }
    catch (Throwable $auditError) {
      if (function_exists('logger')) logger('No fue posible registrar auditoría administrativa: ' . $auditError->getMessage(), 'error');
      throw new RuntimeException('La operación no pudo confirmarse como auditada. Verifica el registro de auditoría antes de continuar.', 0, $auditError);
    }
  }

  private function profileSecurityTableAvailable(): bool
  {
    try {
      $rows = Model::query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bee_profile_security_attempts' LIMIT 1", []);
      return !empty($rows);
    } catch (Throwable $e) {
      return false;
    }
  }

  private function profileSecurityFingerprints(): array
  {
    return [
      'session' => hash('sha256', 'profile-session|' . session_id()),
      'ip' => hash('sha256', 'profile-ip|' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown')),
    ];
  }

  private function profileSecurityAttemptAllowed(int $userId, string $action): bool
  {
    if (!$this->profileSecurityTableAvailable()) {
      throw new RuntimeException('La protección contra intentos repetidos no está disponible. Aplica la migración de seguridad del perfil.');
    }
    $fingerprints = $this->profileSecurityFingerprints();
    // created_at usa la zona horaria configurada por MySQL; usar la misma referencia
    // evita comparar hora local contra UTC en instalaciones de Laragon.
    $rows = Model::query('SELECT COUNT(*) AS total FROM bee_profile_security_attempts WHERE action = :action AND created_at >= CURRENT_TIMESTAMP(6) - INTERVAL 15 MINUTE AND (user_id = :user_id OR session_fingerprint = :session_fingerprint OR ip_fingerprint = :ip_fingerprint)', [
      'action' => $action,
      'user_id' => $userId,
      'session_fingerprint' => $fingerprints['session'],
      'ip_fingerprint' => $fingerprints['ip'],
    ]);
    return (int) ($rows[0]['total'] ?? 0) < 5;
  }

  private function recordProfileSecurityAttempt(int $userId, string $action, bool $succeeded): void
  {
    if (!$this->profileSecurityTableAvailable()) return;
    $fingerprints = $this->profileSecurityFingerprints();
    Model::query('INSERT INTO bee_profile_security_attempts (user_id, action, session_fingerprint, ip_fingerprint, succeeded) VALUES (:user_id, :action, :session_fingerprint, :ip_fingerprint, :succeeded)', [
      'user_id' => $userId,
      'action' => $action,
      'session_fingerprint' => $fingerprints['session'],
      'ip_fingerprint' => $fingerprints['ip'],
      'succeeded' => $succeeded ? 1 : 0,
    ]);
  }

  private function auditProfileSecurityFailure(int $userId, string $observaciones): void
  {
    $this->auditSafe(['accion' => 'PROFILE_SECURITY_FAILED', 'modulo' => 'administracion', 'tabla_seccion' => 'bee_users', 'id_registro' => (string) $userId, 'resultado' => 'FAILED', 'observaciones' => $observaciones]);
  }

  private static function newAuditOperationId(): string
  {
    try { return bin2hex(random_bytes(16)); }
    catch (Throwable $e) { return uniqid('audit_', true); }
  }

  private function isAjaxRequest(): bool
  {
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
  }

  /** La matriz exige el rol administrador y su permiso administrativo vigente. */
  private function requireAdministratorRole(string $permission): void
  {
    $user = $this->requireActiveAccount();
    if (($user['rol'] ?? '') === 'admin' && $this->hasPermission('admin-access', $user) && $this->hasPermission($permission, $user)) return;
    if ($this->isAjaxRequest()) $this->jsonResponse(false, 'No tienes autorización para administrar roles y permisos.', 403);
    Flasher::error('No tienes autorización para administrar roles y permisos.');
    Redirect::to('admin');
  }

  private function jsonResponse(bool $success, string $message, int $status = 200, array $extra = []): void
  {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
  }

  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  //////// PRODUCTOS
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  ////////////////////////////////////////////////////
  function productos()
  {
    $this->adminOnly();
    // Formulario para agregar nuevo registro
    $form = new BeeFormBuilder('agregar-producto', 'agregar-producto', ['needs-validation'], 'admin/post_productos', true, true);
    
    // Inputs
    $form->addCustomFields(insert_inputs());
    $form->addTextField('nombre', 'Nombre del producto', ['form-control'], 'product-name', true);
    $form->addTextField('sku', 'SKU o número de rastreo', ['form-control'], 'product-sku');
    $form->addTextareaField('descripcion', 'Descripción del producto', 4, 5, ['form-control'], 'product-description');
    $form->addNumberField('precio', 'Precio principal', 1, 999999999, 'any', null, ['form-control'], 'product-price', true);
    $form->addNumberField('precio_comparacion', 'Precio de comparación', 1, 999999999, 'any', null, ['form-control'], 'product-compare-price');

    $form->addFileField('imagen', 'Imagen principal del producto', ['form-control'], 'product-imagen', true);

    $form->addCustomFields('<hr>');

    $form->addCheckboxField('rastrear_stock', 'Seguimiento de stock', 'true', ['form-check-input'], 'trackStock', false);
    $form->addNumberField('stock', 'Unidades disponibles', 1, 999999999, 1, null, ['form-control'], 'stock', false);

    $form->addButton('submit', 'submit', 'Agregar producto', ['btn btn-success'], 'submit-button');

    $this->setTitle('Productos');
    $this->addToData('form'     , $form->getFormHtml());
    $this->addToData('productos', productoModel::all_paginated());
    $this->addToData('slug'     , 'productos');
    $this->setView('productos/productos');
    $this->render();
  }

  function post_productos()
  {
    try {
      $this->adminOnly();
      if (!check_posted_data(['nombre','sku','descripcion','precio','precio_comparacion','stock'], $_POST)) {
        throw new Exception('Por favor completa el formulario.');
      }

      if (!Csrf::validate($_POST['csrf'])) {
        throw new Exception(get_bee_message(0));
      }

      // Definición de variables
      array_map('sanitize_input', $_POST);
      $nombre             = $_POST['nombre'];
      $sku                = $_POST["sku"];
      $descripcion        = $_POST["descripcion"];
      $precio             = (float) $_POST["precio"];
      $precio_comparacion = (float) $_POST["precio_comparacion"];
      $rastrear_stock     = isset($_POST["rastrear_stock"]) ? 1 : 0;
      $stock              = (int) $_POST["stock"];
      $imagen             = $_FILES["imagen"];
      $errorMessage       = '';
      $errors             = 0;

      // Crear slug con base al nombre del producto
      $slugify = new Slugify();
      $slug    = $slugify->slugify($nombre);

      // Verificar que no exista ya un producto con el sku si es que no está vacío
      $sql = 'SELECT * FROM productos WHERE sku = :sku OR nombre = :nombre OR slug = :slug';
      if (productoModel::query($sql, ['sku' => $sku, 'nombre' => $nombre, 'slug' => $slug])) {
        throw new Exception('Ya existe un producto registrado con el mismo SKU o nombre.');
      }

      // Validar longitud del nombre, no mayor a 150 caracteres
      if (strlen($nombre) > 150) {
        $errorMessage .= '- El nombre del producto debe ser menor a 150 caracteres.' . PHP_EOL;
        $errors++;
      }

      // Validar el precio regular del producto
      if ($precio == 0) {
        $errorMessage .= '- Ingresa un precio mayor a 0.' . PHP_EOL;
        $errors++;
      }

      // Validar el precio de comparación si no es igual a 0
      if ($precio_comparacion != 0 && $precio_comparacion < $precio) {
        $errorMessage .= '- El precio de comparación debe ser mayor al precio principal del producto.' . PHP_EOL;
        $errors++;
      }

      // Validación de la imagen
      if ($imagen['error'] !== 0) {
        $errorMessage .= '- Selecciona una imagen de producto válida por favor.' . PHP_EOL;
        $errors++;
      }

      // Procesar imagen
      $tmp_name = $imagen['tmp_name'];
      $filename = $imagen['name'];
      $type     = $imagen['type'];
      $ext      = pathinfo($filename, PATHINFO_EXTENSION);
      $new_name = generate_filename() . '.' . $ext;

      if (!move_uploaded_file($tmp_name, UPLOADS . $new_name)) {
        $errorMessage .= '- Hubo un problema al subir el archivo de imagen.' . PHP_EOL;
        $errors++;
      }

      if ($errors > 0) {
        if (is_file(UPLOADS . $new_name)) {
          unlink(UPLOADS . $new_name);
        }
        throw new Exception($errorMessage);
      }

      // Array de información del producto
      $data =
      [
        'nombre'             => $nombre,
        'slug'               => $slug,
        'sku'                => empty($sku) ? random_password(8, 'numeric') : $sku,
        'descripcion'        => $descripcion,
        'precio'             => $precio,
        'precio_comparacion' => $precio_comparacion,
        'rastrear_stock'     => $rastrear_stock,
        'stock'              => empty($stock) ? 0 : $stock,
        'imagen'             => $new_name,
        'creado'             => now()
      ];

      // Agregar producto a la base de datos
      if (!$id = productoModel::insertOne($data)) {
        throw new Exception('Hubo un error, intenta de nuevo.');
      }

      $producto = productoModel::by_id($id);

      Flasher::success(sprintf('Nuevo producto <b>%s</b> agregado con éxito.', $producto['nombre']));
      Redirect::back();

    } catch (Exception $e) {
      Flasher::error($e->getMessage());
      Redirect::back();
    }
  }
}
