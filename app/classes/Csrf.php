<?php 

class Csrf
{
  
  private $length = 32; // longitud de nuestro token
  private $token; // token
  private $token_expiration; // tiempo de expiración
  private $expiration_time = 60 * 120; // 2 horas de expiración
    //private $expiration_time = 60 * 5; // 5 minutos de expiración

  /**
   * Los formularios largos pueden usar un token aislado.  No reemplaza el
   * token histórico de Bee ni la sesión autenticada; así una renovación de
   * este formulario no invalida formularios abiertos en otras pestañas.
   */
  private static function scopeKey(string $scope): string
  {
    return preg_replace('/[^a-z0-9_-]/i', '', $scope) ?: 'default';
  }

  private static function newToken(): string
  {
    if (function_exists('random_bytes')) return bin2hex(random_bytes(32));
    if (function_exists('openssl_random_pseudo_bytes')) return bin2hex(openssl_random_pseudo_bytes(32));
    $token = '';
    for ($i = 0; $i < 32; $i++) $token .= dechex(mt_rand(0, 15));
    return $token;
  }

  /** Obtiene un token por ámbito, con vida útil independiente del token global. */
  public static function scopedToken(string $scope, int $ttl): string
  {
    $scope = self::scopeKey($scope);
    $ttl = max(60, $ttl);
    $actual = $_SESSION['csrf_scoped_tokens'][$scope] ?? null;
    if (!is_array($actual) || empty($actual['token']) || (int) ($actual['expiration'] ?? 0) < time()) {
      $_SESSION['csrf_scoped_tokens'][$scope] = [
        'token' => self::newToken(),
        'expiration' => time() + $ttl
      ];
    }
    return (string) $_SESSION['csrf_scoped_tokens'][$scope]['token'];
  }

  /** Valida y extiende sólo el ámbito indicado, sin extender la autenticación. */
  public static function validateScoped(string $scope, $token, int $ttl): bool
  {
    $scope = self::scopeKey($scope);
    $ttl = max(60, $ttl);
    $actual = $_SESSION['csrf_scoped_tokens'][$scope] ?? null;
    if (!is_array($actual) || empty($actual['token']) || (int) ($actual['expiration'] ?? 0) < time()) return false;
    if (!is_string($token) || $token === '' || !hash_equals((string) $actual['token'], $token)) return false;
    $_SESSION['csrf_scoped_tokens'][$scope]['expiration'] = time() + $ttl;
    return true;
  }

  /**
   * Extiende un ámbito sin cambiar su valor. Así una renovación de una pestaña
   * no invalida el formulario idéntico que el usuario dejó abierto en otra.
   */
  public static function refreshScoped(string $scope, int $ttl): string
  {
    $scope = self::scopeKey($scope);
    $actual = $_SESSION['csrf_scoped_tokens'][$scope] ?? [];
    $_SESSION['csrf_scoped_tokens'][$scope] = [
      'token' => !empty($actual['token']) ? $actual['token'] : self::newToken(),
      'expiration' => time() + max(60, $ttl)
    ];
    return (string) $_SESSION['csrf_scoped_tokens'][$scope]['token'];
  }
  
  // Crear nuestro token si no existe y es el primer ingreso al sitio
  public function __construct()
  {
    if(!isset($_SESSION['csrf_token'])
      || !is_array($_SESSION['csrf_token'])
      || empty($_SESSION['csrf_token']['token'])) {
      $this->generate();
      $_SESSION['csrf_token'] =
      [
        'token'      => $this->token,
        'expiration' => $this->token_expiration
      ];
      
      return $this;
    }

    $this->token            = $_SESSION['csrf_token']['token'];
    $this->token_expiration = $_SESSION['csrf_token']['expiration'];

    return $this;
  }
  
  /**
   * Método para generar un nuevo token
   *
   * @return void
   */
  private function generate()
  {
    if (function_exists('random_bytes')) {
      $this->token = bin2hex(random_bytes($this->length));
    } elseif (function_exists('openssl_random_pseudo_bytes')) {
      $this->token = bin2hex(openssl_random_pseudo_bytes($this->length));
    } else {
      $this->token = '';
      for ($i = 0; $i < $this->length; $i++) {
          $this->token .= dechex(mt_rand(0, 15));
      }
    }

    $this->token_expiration = time() + $this->expiration_time;
    return $this->token;
  }

  /** Renueva explícitamente el token para formularios largos sin cambiar la sesión autenticada. */
  public static function refresh(): string
  {
    $self = new self();
    $self->generate();
    $_SESSION['csrf_token'] = [
      'token' => $self->token,
      'expiration' => $self->token_expiration
    ];
    return $self->token;
  }

  /**
   * Validar el token de la petición con el del sistema
   *
   * @param string $csrf_token
   * @param boolean $validate_expiration
   * @return void
   */
  public static function validate($csrf_token, $validate_expiration = true)
  {
    $self = new self();

    // Validando el tiempo de expiración del token
    if($validate_expiration && $self->token_expiration < time()) {
      $self->generate();
      $_SESSION['csrf_token'] = ['token' => $self->token, 'expiration' => $self->token_expiration];
      return false;
    }

    if(!is_string($csrf_token) || $csrf_token === '' || !hash_equals((string) $self->token, $csrf_token)) {
      return false;
    }

    // La expiración funciona como inactividad: una petición válida extiende
    // la ventana sin cambiar el token ni invalidar formularios en uso.
    $self->extend();
    return true;
  }

  /**
   * Método para obtener el token
   *
   * @return string
   */
  public function get_token()
  {
    // Al renderizar una página después de un periodo inactivo se emite un
    // token nuevo; la validación compara primero contra el token almacenado.
    if ((int) $this->token_expiration < time()) {
      $this->generate();
      $_SESSION['csrf_token'] = ['token' => $this->token, 'expiration' => $this->token_expiration];
    }
    return $this->token;
  }

  private function extend(): void
  {
    $this->token_expiration = time() + $this->expiration_time;
    $_SESSION['csrf_token'] = ['token' => $this->token, 'expiration' => $this->token_expiration];
  }

  /**
   * Método para obtener la expiración del token
   *
   * @return void
   */
  public function get_expiration()
  {
    return $this->token_expiration;
  }
}
