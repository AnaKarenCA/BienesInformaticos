<?php

/**
 * Controla la pestaña que tiene autorización operativa dentro de una sesión.
 * El token no sustituye al identificador de sesión ni a la autenticación.
 */
class BeeTabSession
{
  private const SESSION_KEY = 'bee_active_tab';
  private const TOKEN_PATTERN = '/^[a-f0-9]{64}$/';

  public static function claim(?string $requestedToken = null): string
  {
    $token = is_string($requestedToken) && preg_match(self::TOKEN_PATTERN, $requestedToken)
      ? $requestedToken
      : bin2hex(random_bytes(32));

    $_SESSION[self::SESSION_KEY] = [
      'token' => $token,
      'claimed_at' => time(),
    ];

    return $token;
  }

  public static function requestToken(): ?string
  {
    $header = $_SERVER['HTTP_X_BEE_TAB_TOKEN'] ?? null;
    $token = $header ?? ($_POST['tab_token'] ?? ($_GET['tab_token'] ?? null));
    return is_string($token) && preg_match(self::TOKEN_PATTERN, $token) ? $token : null;
  }

  public static function currentToken(): ?string
  {
    $token = $_SESSION[self::SESSION_KEY]['token'] ?? null;
    return is_string($token) && preg_match(self::TOKEN_PATTERN, $token) ? $token : null;
  }

  public static function isCurrentRequest(): bool
  {
    $active = self::currentToken();
    $requested = self::requestToken();
    if (!is_string($active)) return false;
    // Las lecturas GET deben conservar el historial normal del navegador. Si
    // no llevan token, se validan en cliente mediante tab_status; un token
    // explícitamente enviado que no coincide sí debe rechazarse en servidor.
    if ($requested === null && in_array(strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD', 'OPTIONS'], true)) return true;
    return is_string($requested) && hash_equals($active, $requested);
  }

  public static function reject(): void
  {
    http_response_code(409);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $message = 'Esta pestaña ha dejado de estar activa porque el sistema se abrió en otra pestaña.';
    if (class_exists('AuditLogger') && class_exists('Auth') && Auth::validate()) {
      try {
        $user = get_user();
        AuditLogger::record([
          'accion' => 'SESSION_REJECTED',
          'modulo' => 'autenticacion',
          'tabla_seccion' => 'bee_user_sessions',
          'id_registro' => is_array($user) && !empty($user['id']) ? (int) $user['id'] : null,
          'resultado' => 'DENIED',
          'observaciones' => 'Se rechazó una solicitud de una pestaña o sesión sin autorización vigente.',
        ]);
      } catch (Throwable $e) {
        // El rechazo de autorización no debe depender de la disponibilidad de auditoría.
      }
    }
    $isJson = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
      || str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

    if ($isJson) {
      header('Content-Type: application/json; charset=UTF-8');
      echo json_encode(['ok' => false, 'code' => 'inactive_tab', 'message' => $message], JSON_UNESCAPED_UNICODE);
      return;
    }

    header('Content-Type: text/html; charset=UTF-8');
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sesión en otra pestaña</title>'
      . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f8f9fa;color:#161a1d;font:16px system-ui,sans-serif}.card{max-width:32rem;margin:1rem;padding:2rem;border:1px solid #dee2e6;border-radius:.75rem;background:#fff;box-shadow:0 .5rem 1.5rem #0001;text-align:center}a{display:inline-block;margin-top:1rem;padding:.65rem 1rem;border-radius:.375rem;background:#cb2027;color:#fff;text-decoration:none}</style></head><body><main class="card"><h1>Sesión en otra pestaña</h1><p>'
      . $safeMessage . '</p><a href="' . htmlspecialchars(URL . 'login', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">Ir al inicio de sesión</a></main></body></html>';
  }
}
