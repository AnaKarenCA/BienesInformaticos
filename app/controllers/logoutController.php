<?php 

class logoutController extends Controller implements ControllerInterface
{
  function __construct()
  {
    // Validar la sesión del usuario
    if (!Auth::validate()) {
      Flasher::new('No hay una sesión iniciada, no podemos cerrarla.', 'danger');
      Redirect::to('login');
    }

    // Ejecutar la funcionalidad del Controller padre
    parent::__construct();
  }

  function index()
  {
    $auditContext = AuditLogger::context();
    $actorId = $auditContext['_usuario_actor']['id'] ?? null;
    // Si las sesiones son persistentes es requerido borrar cookies
    if (persistent_session() === true) {
      if (class_exists('UserSessionManager')) UserSessionManager::revokeCurrent('logout');
      BeeSession::destroy_session();
    }

    // Borrar toda la información de $_SESSION
    Auth::logout();
    $this->auditSafe(array_merge($auditContext, [
      'accion' => 'LOGOUT', 'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_users',
      'id_registro' => $actorId, 'observaciones' => 'Cierre de sesión correcto.',
    ]));
    Redirect::to('login');
  }

  private function auditSafe(array $evento): void
  {
    try { AuditLogger::record($evento); }
    catch (Throwable $auditError) {
      if (function_exists('logger')) logger('No fue posible registrar auditoría de cierre de sesión: ' . $auditError->getMessage(), 'error');
    }
  }
}
