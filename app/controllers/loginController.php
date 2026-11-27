<?php 

class loginController extends Controller implements ControllerInterface 
{
  function __construct()
  {
    // Ejecutar la funcionalidad del Controller padre
    parent::__construct();
  }

  function claim_tab()
  {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) {
      http_response_code(400);
      header('Content-Type: application/json; charset=UTF-8');
      echo json_encode(['ok' => false, 'code' => 'invalid_request'], JSON_UNESCAPED_UNICODE);
      return;
    }

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['ok' => true, 'token' => BeeTabSession::claim()], JSON_UNESCAPED_UNICODE);
  }

  function tab_status()
  {
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('Content-Type: application/json; charset=UTF-8');
    if (!Auth::validate()) {
      http_response_code(401);
      echo json_encode(['ok' => false, 'code' => 'session_expired'], JSON_UNESCAPED_UNICODE);
      return;
    }
    if (!BeeTabSession::isCurrentRequest()) {
      BeeTabSession::reject();
      return;
    }
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
  }

  function index()
  {
    $this->setTitle('Ingresa a tu cuenta');
    $this->setEngine('twig');
    $this->addToData('csrf', (new Csrf())->get_token());
    $this->addToData('flash_html', Flasher::flash());
    $flow = $_SESSION['password_recovery_flow'] ?? null;
    $verified = $_SESSION['password_recovery_verified'] ?? null;
    if (is_array($verified) && (int) ($verified['expires_at'] ?? 0) <= time()) {
      unset($_SESSION['password_recovery_verified'], $_SESSION['password_recovery_flow']);
      $flow = null;
      $verified = null;
    }
    $this->addToData('recovery_step', is_array($verified) ? 'password' : (is_array($flow) ? 'verify' : 'request'));
    $this->addToData('recovery_open', is_array($flow) || is_array($verified));
    $this->addToData('recovery_email_available', PasswordRecoveryService::isMethodConfigured('email'));
    $this->addToData('recovery_whatsapp_available', PasswordRecoveryService::isMethodConfigured('whatsapp'));
    $this->addToData('recovery_ttl_minutes', PasswordRecoveryService::codeTtlMinutes());
    $conflict = $_SESSION['login_conflict'] ?? null;
    if (is_array($conflict) && (int) ($conflict['expires_at'] ?? 0) <= time()) {
      unset($_SESSION['login_conflict'], $_SESSION['pending_login']);
      $conflict = null;
    }
    if (is_array($conflict)) {
      try {
        $last = new DateTimeImmutable((string) ($conflict['last_access_at'] ?? ''), new DateTimeZone('UTC'));
        $conflict['last_access_display'] = $last->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('d/m/Y H:i');
      } catch (Throwable $e) {
        $conflict['last_access_display'] = 'No disponible';
      }
    }
    $this->addToData('login_conflict', $conflict);
    $this->setView('login');
    $this->render();
  }

  function confirm_login()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new RuntimeException('La solicitud de confirmación no es válida.');
      $pending = $_SESSION['pending_login'] ?? null;
      $challenge = (string) ($_POST['challenge'] ?? '');
      if (!is_array($pending) || (int) ($pending['expires_at'] ?? 0) < time() || $challenge === '' || !hash_equals((string) ($pending['challenge_hash'] ?? ''), hash('sha256', $challenge))) throw new RuntimeException('La confirmación expiró. Inicia sesión nuevamente.');
      $user = userModel::by_id((int) ($pending['user_id'] ?? 0));
      if (!$user || (int) ($user['activo'] ?? 0) !== 1) throw new RuntimeException('La cuenta ya no está disponible.');
      unset($_SESSION['pending_login'], $_SESSION['login_conflict']);
      $this->establishAuthenticatedSession($user, true);
    } catch (Throwable $e) {
      Flasher::error($e->getMessage());
      Redirect::to('login');
    }
  }

  function cancel_login()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && Csrf::validate($_POST['csrf'] ?? '')) {
      unset($_SESSION['pending_login'], $_SESSION['login_conflict']);
      $this->auditSafe(['accion' => 'LOGIN_CANCELLED', 'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_users', 'resultado' => 'SUCCESS', 'observaciones' => 'Se canceló el reemplazo de una sesión activa.']);
    } else {
      Flasher::error('La solicitud de cancelación no es válida.');
    }
    Redirect::to('login');
  }

  function recovery_request()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud no es válida. Actualiza la página e inténtalo nuevamente.');
      $method = (string) ($_POST['method'] ?? '');
      $contact = (string) ($method === 'email' ? ($_POST['email'] ?? '') : ($_POST['telefono'] ?? ''));
      $lookupHash = PasswordRecoveryService::requestCode($method, $contact, (string) ($_SERVER['REMOTE_ADDR'] ?? ''));
      $_SESSION['password_recovery_flow'] = ['lookup_hash' => $lookupHash, 'method' => $method];
      unset($_SESSION['password_recovery_verified']);
      Flasher::info('Si los datos proporcionados corresponden a una cuenta activa, recibirás un código de recuperación por el medio seleccionado.');
    } catch (InvalidArgumentException $e) {
      Flasher::error($e->getMessage());
    } catch (RuntimeException $e) {
      Flasher::warn('Este medio de recuperación no está disponible en este momento. Contacta a administración.');
    } catch (Throwable $e) {
      Flasher::error('No fue posible procesar la solicitud. Inténtalo nuevamente más tarde.');
    }
    Redirect::to('login#recuperar-contrasena');
  }

  function recovery_verify()
  {
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud no es válida. Actualiza la página e inténtalo nuevamente.');
      $flow = $_SESSION['password_recovery_flow'] ?? null;
      if (!is_array($flow) || empty($flow['lookup_hash'])) throw new Exception('Inicia nuevamente la solicitud de recuperación.');
      $result = PasswordRecoveryService::verifyCode((string) $flow['lookup_hash'], trim((string) ($_POST['code'] ?? '')));
      if ($result['status'] === 'expired') throw new Exception('El código ha expirado. Solicita uno nuevo.');
      if ($result['status'] !== 'verified') throw new Exception('El código ingresado no es válido.');
      $_SESSION['password_recovery_verified'] = [
        'reset_id' => $result['reset_id'],
        'user_id' => $result['user_id'],
        'expires_at' => $result['expires_at'],
      ];
    } catch (Throwable $e) {
      $expected = [
        'La solicitud no es válida. Actualiza la página e inténtalo nuevamente.',
        'Inicia nuevamente la solicitud de recuperación.',
        'El código ha expirado. Solicita uno nuevo.',
        'El código ingresado no es válido.',
      ];
      Flasher::error(in_array($e->getMessage(), $expected, true) ? $e->getMessage() : 'No fue posible verificar el código. Inténtalo nuevamente.');
    }
    Redirect::to('login#recuperar-contrasena');
  }

  function recovery_reset()
  {
    $success = false;
    try {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new Exception('La solicitud no es válida. Actualiza la página e inténtalo nuevamente.');
      $verified = $_SESSION['password_recovery_verified'] ?? null;
      if (!is_array($verified) || (int) ($verified['expires_at'] ?? 0) <= time()) throw new Exception('La verificación expiró. Solicita un nuevo código.');
      $password = (string) ($_POST['password'] ?? '');
      $confirmation = (string) ($_POST['password_confirm'] ?? '');
      if ($password !== $confirmation) throw new Exception('Las contraseñas no coinciden.');
      if (!PasswordRecoveryService::validateNewPassword($password)) throw new Exception('La contraseña debe tener entre 5 y 20 caracteres e incluir minúscula, mayúscula, número y un carácter especial permitido (!@#$%^&*_-).');
      if (!PasswordRecoveryService::resetPassword((int) $verified['reset_id'], (int) $verified['user_id'], $password)) throw new Exception('La verificación expiró o ya fue utilizada. Solicita un nuevo código.');
      unset($_SESSION['password_recovery_verified'], $_SESSION['password_recovery_flow']);
      Flasher::success('La contraseña se ha restablecido correctamente. Ya puedes iniciar sesión con tu nueva contraseña.');
      $success = true;
    } catch (Throwable $e) {
      $expected = [
        'La solicitud no es válida. Actualiza la página e inténtalo nuevamente.',
        'La verificación expiró. Solicita un nuevo código.',
        'Las contraseñas no coinciden.',
        'La contraseña debe tener entre 5 y 20 caracteres e incluir minúscula, mayúscula, número y un carácter especial permitido (!@#$%^&*_-).',
        'La verificación expiró o ya fue utilizada. Solicita un nuevo código.',
      ];
      Flasher::error(in_array($e->getMessage(), $expected, true) ? $e->getMessage() : 'No fue posible restablecer la contraseña. Inténtalo nuevamente.');
    }
    Redirect::to($success ? 'login' : 'login#recuperar-contrasena');
  }

  function recovery_cancel()
  {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && Csrf::validate($_POST['csrf'] ?? '')) {
      unset($_SESSION['password_recovery_verified'], $_SESSION['password_recovery_flow']);
    } else {
      Flasher::error('La solicitud no es válida. Actualiza la página e inténtalo nuevamente.');
    }
    Redirect::to('login');
  }

  function registro()
  {
    Redirect::to('login');
  }

  function post_login()
  {
    // Se conserva sólo el identificador de cuenta introducido. Nunca se
    // conserva la contraseña ni se trata este dato como una autenticación.
    $usuarioIntentado = '';

    try {
      if (!Csrf::validate($_POST['csrf']) || !check_posted_data(['usuario','csrf','password'], $_POST)) {
        throw new Exception(get_bee_message(0));
      }
  
      // Data pasada del formulario
      $usuario  = sanitize_input($_POST['usuario']);
      $usuarioIntentado = trim((string) $usuario);
      $password = sanitize_input($_POST['password']);
  
      // Información del usuario loggeado, simplemente se puede reemplazar aquí con un query a la base de datos
      // para cargar la información del usuario si es existente
  
      // Sesiones no persistentes con variables de sesión normales
      if (persistent_session() === false) {
        // Credenciales dummy de usuario, solo son usadas si BEE_COOKIES es false | settings.php
        $user = 
        [
          'id'       => 123,
          'name'     => 'Bee Default', 
          'email'    => 'hellow@joystick.com.mx', 
          'avatar'   => 'myavatar.jpg', 
          'tel'      => '11223344', 
          'color'    => '#112233',
          'username' => 'bee', // puedes cambiar este dato a lo que gustes si usarás este sistema de login (es relativamente seguro dependiendo el tipo de sistema)
          'password' => '$2y$10$xHEI5cJ3q7rBJaL.M9qBRe909ahHvIZVTfRRxlLqfnWwAYwWQE/Wu' // 123456 por defecto, puedes generar una nueva en bee/password
        ];
    
        // Verificar información del usuario
        if ($usuario !== $user['username'] || !password_verify($password.AUTH_SALT, $user['password'])) {
          throw new Exception('Las credenciales no son correctas.');
        }
  
      } else {
        // Verificar información del usuario
        if (!$user = Model::list(BEE_USERS_TABLE, ['username' => $usuario], 1)) {
          throw new Exception('Las credenciales no son correctas.');
        }

        if (!password_verify($password . AUTH_SALT, $user['password'])) {
          throw new Exception('Las credenciales no son correctas.');
        }

        if ((int) ($user['activo'] ?? 0) !== 1) {
          throw new Exception('Tu cuenta se encuentra inactiva.');
        }

      }

      if (UserSessionManager::available()) {
        $active = UserSessionManager::activeForUser((int) $user['id']);
        if ($active) {
          $challenge = bin2hex(random_bytes(32));
          $_SESSION['pending_login'] = [
            'challenge_hash' => hash('sha256', $challenge),
            'challenge' => $challenge,
            'user_id' => (int) $user['id'],
            'expires_at' => time() + 300,
          ];
          $_SESSION['login_conflict'] = [
            'username' => (string) ($user['username'] ?? ''),
            'display_name' => self::auditActor($user)['snapshot'] ?? (string) ($user['username'] ?? ''),
            'last_access_at' => (string) ($active['last_access_at'] ?? ''),
            'expires_at' => time() + 300,
            'challenge' => $challenge,
          ];
          $this->auditSafe(['accion' => 'LOGIN_SESSION_CONFLICT', 'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_users', 'id_registro' => (int) $user['id'], 'resultado' => 'FAILED', 'observaciones' => 'Se detectó una sesión vigente para la cuenta; se solicitó confirmación.']);
          Redirect::to('login');
        }
      }

      $replacingSession = Auth::validate();
      if ($replacingSession) {
        if (persistent_session()) UserSessionManager::revokeCurrent('identity_changed');
        Auth::logout();
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
      }

      $this->establishAuthenticatedSession($user, false);

    } catch (Throwable $e) {
      $evento = [
        'accion' => 'LOGIN_FAILED', 'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_users',
        'resultado' => 'FAILED', 'observaciones' => 'Intento de inicio de sesión no exitoso.',
      ];

      // El valor identifica el objetivo del intento, no al actor autenticado:
      // el inicio de sesión falló y no existe una sesión que pueda atribuirse
      // de forma válida a esa cuenta.
      if ($usuarioIntentado !== '') {
        $evento['_usuario_actor'] = self::auditAttemptedActor($usuarioIntentado);
      }

      $this->auditSafe($evento);
      Flasher::error($e->getMessage());
      Redirect::to('login');
    }
  }

  private function auditSafe(array $evento): void
  {
    try { AuditLogger::record($evento); }
    catch (Throwable $auditError) {
      if (function_exists('logger')) logger('No fue posible registrar auditoría de autenticación: ' . $auditError->getMessage(), 'error');
    }
  }

  private function establishAuthenticatedSession(array $user, bool $replaced): void
  {
    if (!session_regenerate_id(true)) throw new RuntimeException('No fue posible establecer una sesión segura.');
    $activation = null;
    if (UserSessionManager::available()) {
      $activation = UserSessionManager::activate((int) $user['id']);
    } elseif (persistent_session()) {
      // Compatibilidad temporal mientras la migración aún no se ha aplicado.
      // El control centralizado queda habilitado al existir la tabla nueva.
      BeeSession::new_session((int) $user['id']);
    }
    BeeTabSession::claim();
    $user = Model::list(BEE_USERS_TABLE, ['id' => $user['id']], 1) ?: $user;
    Auth::login($user['id'], $user);
    $this->auditSafe([
      'accion' => $replaced ? 'LOGIN_REPLACED' : 'LOGIN',
      'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_users',
      'id_registro' => (int) $user['id'], '_usuario_actor' => self::auditActor($user),
      'observaciones' => $replaced ? 'Se reemplazó una sesión anterior de la misma cuenta.' : 'Inicio de sesión exitoso.',
    ]);
    if ($replaced && $activation) $this->auditSafe(['accion' => 'SESSION_REVOKED', 'modulo' => 'autenticacion', 'tabla_seccion' => 'bee_user_sessions', 'id_registro' => (int) $activation['id'], 'observaciones' => 'Se revocaron sesiones anteriores de la cuenta durante el reemplazo.']);
    $this->renderTabHandoff('inicio');
  }

  private function renderTabHandoff(string $destination): void
  {
    $rawTabToken = (string) BeeTabSession::currentToken();
    $tabTokenJs = json_encode($rawTabToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($tabTokenJs === false) $tabTokenJs = '""';
    $destinationJs = json_encode(URL . ltrim($destination, '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if ($destinationJs === false) $destinationJs = '"' . URL . '"';
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="Cache-Control" content="no-store"><title>Accediendo…</title></head><body>'
      . '<p>Accediendo…</p><script>try{sessionStorage.setItem("bee.active-tab-token",' . $tabTokenJs . ')}catch(e){}window.location.replace(' . $destinationJs . ');</script><noscript><p>Activa JavaScript para continuar.</p></noscript></body></html>';
    exit;
  }

  /**
   * Devuelve el actor de un inicio de sesión ya validado, antes de que la
   * sesión recién creada esté disponible para el resolvedor de auditoría.
   *
   * @param array<string,mixed> $user
   * @return array{id:int|null,snapshot:string|null}
   */
  private static function auditActor(array $user): array
  {
    $nombre = trim(implode(' ', array_filter([
      trim((string) ($user['nombre'] ?? $user['name'] ?? '')),
      trim((string) ($user['apellido_paterno'] ?? '')),
      trim((string) ($user['apellido_materno'] ?? '')),
    ], static fn (string $parte): bool => $parte !== '')));

    if ($nombre === '') {
      $nombre = trim((string) ($user['username'] ?? ''));
    }

    return [
      'id' => !empty($user['id']) ? (int) $user['id'] : null,
      'snapshot' => $nombre !== '' ? $nombre : null,
    ];
  }

  /**
   * Etiqueta un identificador objetivo en un intento fallido sin asignarle un
   * id de usuario ni convertirlo en una sesión autenticada.
   *
   * @return array{id:null,snapshot:string}
   */
  private static function auditAttemptedActor(string $username): array
  {
    return [
      'id' => null,
      'snapshot' => 'Intento para: ' . $username,
    ];
  }

  function post_registro()
  {
    Flasher::error('La creación de cuentas está disponible únicamente desde Administración > Todos los usuarios.');
    Redirect::to('login');
  }
}
