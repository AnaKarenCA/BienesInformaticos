<?php

/**
 * Registro centralizado de eventos de auditoría.
 *
 * El servicio no inicia, confirma ni revierte una transacción que le haya
 * entregado el llamador. Si recibe una conexión propia, administra su ciclo
 * transaccional completo.
 */
class AuditLogger
{
  private static array $macSchemaAvailability = [];
  private const RESULTADOS = ['SUCCESS', 'FAILED', 'DENIED'];
  private const ACCIONES = [
    'LOGIN', 'LOGOUT', 'LOGIN_FAILED', 'LOGIN_SESSION_CONFLICT', 'LOGIN_REPLACED', 'LOGIN_CANCELLED', 'SESSION_REVOKED', 'SESSION_REJECTED', 'PROFILE_SECURITY_FAILED', 'INSERT', 'UPDATE', 'ACTIVATE', 'DEACTIVATE',
    'CREATE_TRANSFER', 'SUBMIT_FOR_REVIEW', 'APPROVE', 'REQUEST_CHANGES', 'RESUBMIT',
    'REJECT', 'COMPLETE', 'UPLOAD', 'REPLACE', 'VALIDATE', 'REJECT_EVIDENCE',
    'CHANGE_PERMISSION',
    // Códigos específicos. Los genéricos anteriores permanecen para los
    // registros históricos y para integraciones aún no migradas.
    'CREATE_ASSET', 'UPDATE_ASSET', 'CHANGE_ASSET_LOCATION',
    'CREATE_CUSTODY', 'CHANGE_CUSTODY',
    'UPDATE_TRANSFER', 'UPDATE_DOCUMENT_DATA',
    'UPLOAD_DOCUMENT', 'UPLOAD_DOCUMENT_BATCH', 'REPLACE_DOCUMENT',
    'GENERATE_DOCUMENT_VERSION', 'UPLOAD_EVIDENCE', 'REPLACE_EVIDENCE',
    'VALIDATE_TRANSFER_DOCUMENT', 'VALIDATE_EVIDENCE',
     'REGISTER_TRANSFER_DELIVERY', 'REGISTER_TRANSFER_RECEIPT', 'CANCEL_TRANSFER',
    'CREATE_TRANSFER_REVERSAL', 'REGISTER_ADMINISTRATIVE_CONSTANCY'
  ];

  /** Catálogo estable para filtros; no depende de los eventos existentes. */
  public static function actions(): array { return self::ACCIONES; }

  /**
   * Acciones que la interfaz puede ofrecer hoy: son emitidas por flujos
   * vigentes. Se excluyen códigos históricos, genéricos redundantes y etapas
   * reservadas que no cuentan con un emisor en la aplicación.
   */
  public static function filterActions(): array
  {
    return [
      'LOGIN', 'LOGOUT', 'LOGIN_FAILED', 'LOGIN_SESSION_CONFLICT', 'LOGIN_REPLACED', 'LOGIN_CANCELLED', 'SESSION_REVOKED', 'SESSION_REJECTED', 'PROFILE_SECURITY_FAILED',
      'INSERT', 'UPDATE', 'ACTIVATE', 'DEACTIVATE',
      'CHANGE_PERMISSION',
      'CREATE_ASSET', 'UPDATE_ASSET', 'CHANGE_ASSET_LOCATION',
      'CREATE_CUSTODY', 'CHANGE_CUSTODY',
      'CREATE_TRANSFER', 'UPDATE_TRANSFER', 'UPDATE_DOCUMENT_DATA',
      'REJECT', 'COMPLETE',
      'UPLOAD_DOCUMENT', 'REPLACE_DOCUMENT', 'GENERATE_DOCUMENT_VERSION',
      'UPLOAD_EVIDENCE', 'REPLACE_EVIDENCE',
       'VALIDATE_TRANSFER_DOCUMENT', 'VALIDATE_EVIDENCE', 'REJECT_EVIDENCE', 'CANCEL_TRANSFER',
      'REGISTER_ADMINISTRATIVE_CONSTANCY',
    ];
  }

  /** Módulos que realmente emiten cada acción. Las históricas pueden no tener uno único. */
  public static function actionModules(): array
  {
    return [
      'CREATE_ASSET'=>['bienes'], 'UPDATE_ASSET'=>['bienes'], 'CHANGE_ASSET_LOCATION'=>['bienes','traspasos'],
      'CREATE_CUSTODY'=>['resguardos'], 'CHANGE_CUSTODY'=>['resguardos'],
      'CREATE_TRANSFER'=>['traspasos'], 'UPDATE_TRANSFER'=>['traspasos'], 'UPDATE_DOCUMENT_DATA'=>['traspasos'],
      'UPLOAD_DOCUMENT'=>['traspasos'], 'UPLOAD_DOCUMENT_BATCH'=>['traspasos'], 'REPLACE_DOCUMENT'=>['traspasos'],
      'GENERATE_DOCUMENT_VERSION'=>['traspasos'], 'UPLOAD_EVIDENCE'=>['traspasos'], 'REPLACE_EVIDENCE'=>['traspasos'],
      'VALIDATE_TRANSFER_DOCUMENT'=>['traspasos'], 'VALIDATE_EVIDENCE'=>['traspasos'],
       'REGISTER_TRANSFER_DELIVERY'=>['traspasos'], 'REGISTER_TRANSFER_RECEIPT'=>['traspasos'], 'CANCEL_TRANSFER'=>['traspasos'],
      'CREATE_TRANSFER_REVERSAL'=>['traspasos'], 'REGISTER_ADMINISTRATIVE_CONSTANCY'=>['traspasos'],
    ];
  }

  /** Registra un evento y devuelve su id_auditoria. */
  public static function record(array $evento, ?PDO $pdo = null): int
  {
    $accion = strtoupper(trim((string) ($evento['accion'] ?? '')));
    $modulo = trim((string) ($evento['modulo'] ?? ''));
    $tabla = trim((string) ($evento['tabla_seccion'] ?? ''));
    if (!preg_match('/^[A-Z][A-Z0-9_]{1,79}$/', $accion)) throw new InvalidArgumentException('La acción de auditoría no es válida.');
    if (strlen($modulo) < 1 || strlen($modulo) > 80 || !preg_match('/^[A-Za-z0-9_.:-]+$/', $modulo)) throw new InvalidArgumentException('El módulo de auditoría no es válido.');
    if (strlen($tabla) < 1 || strlen($tabla) > 120 || !preg_match('/^[A-Za-z0-9_.:-]+$/', $tabla)) throw new InvalidArgumentException('La entidad de auditoría no es válida.');
    if (!in_array($accion, self::ACCIONES, true)) throw new InvalidArgumentException('La acción de auditoría no está normalizada.');

    $resultado = strtoupper(trim((string) ($evento['resultado'] ?? 'SUCCESS')));
    if (!in_array($resultado, self::RESULTADOS, true)) throw new InvalidArgumentException('El resultado de auditoría no es válido.');

    $antes = array_key_exists('valores_antes', $evento) && is_array($evento['valores_antes']) ? self::redact($evento['valores_antes']) : null;
    $despues = array_key_exists('valores_despues', $evento) && is_array($evento['valores_despues']) ? self::redact($evento['valores_despues']) : null;
    if (in_array($accion, ['UPDATE', 'UPDATE_ASSET', 'UPDATE_TRANSFER', 'UPDATE_DOCUMENT_DATA', 'CHANGE_ASSET_LOCATION', 'CHANGE_CUSTODY'], true) && is_array($antes) && is_array($despues)) {
      $cambios = self::diff($antes, $despues);
      $antes = [];
      $despues = [];
      foreach ($cambios as $campo => $cambio) {
        $antes[$campo] = $cambio['antes'];
        $despues[$campo] = $cambio['despues'];
      }
    }

    $usuario = isset($evento['_usuario_actor']) && is_array($evento['_usuario_actor'])
      ? [
          'id' => isset($evento['_usuario_actor']['id']) && $evento['_usuario_actor']['id'] !== null ? (int) $evento['_usuario_actor']['id'] : null,
          'snapshot' => self::limitar((string) ($evento['_usuario_actor']['snapshot'] ?? ''), 255) ?: null,
        ]
      : self::usuarioActual();
    $sessionHash = array_key_exists('_session_id_hash', $evento) ? $evento['_session_id_hash'] : self::sessionHash();
    $ip = self::ipActual();
    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? self::limitar((string) $_SERVER['HTTP_USER_AGENT'], 500) : null;
    $observaciones = self::redactText((string) ($evento['observaciones'] ?? ''));
    $idRegistro = $evento['id_registro'] ?? null;
    if ($idRegistro !== null) $idRegistro = self::limitar((string) $idRegistro, 120);
    $operationId = $evento['operation_id'] ?? null;
    if ($operationId !== null && !preg_match('/^[A-Za-z0-9_.:-]{1,36}$/', (string) $operationId)) throw new InvalidArgumentException('El identificador de operación no es válido.');

    $conexionPropia = $pdo === null;
    $pdo ??= Db::connect(true);
    $mac = self::macAuditData($pdo, $ip);
    $datos = [
      'occurred_at_utc' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
      'id_usuario' => $usuario['id'],
      'usuario_snapshot' => $usuario['snapshot'],
      'accion' => $accion,
      'modulo' => $modulo,
      'tabla_seccion' => $tabla,
      'id_registro' => $idRegistro,
      'resultado' => $resultado,
      'ip_address' => $ip,
      'user_agent' => $userAgent,
      'session_id_hash' => $sessionHash,
      'operation_id' => $operationId,
      'observaciones' => $observaciones !== '' ? self::limitar($observaciones, 1000) : null,
      'valores_antes' => $antes === null ? null : json_encode($antes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
      'valores_despues' => $despues === null ? null : json_encode($despues, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
      'schema_version' => 1,
    ];
    if ($mac !== null) $datos += $mac;

    if ($conexionPropia && !$pdo->inTransaction()) $pdo->beginTransaction();
    try {
      $columnas = implode(', ', array_keys($datos));
      $placeholders = ':' . implode(', :', array_keys($datos));
      $stmt = $pdo->prepare("INSERT INTO audit_log ({$columnas}) VALUES ({$placeholders})");
      $stmt->execute($datos);
      $id = (int) $pdo->lastInsertId();
      if ($id < 1) throw new RuntimeException('No fue posible obtener el identificador de auditoría.');
      if ($conexionPropia && $pdo->inTransaction()) $pdo->commit();
      return $id;
    } catch (Throwable $e) {
      if ($conexionPropia && $pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }
  }

  /** Captura el actor antes de destruir una sesión (por ejemplo, al cerrar sesión). */
  public static function context(): array
  {
    return ['_usuario_actor' => self::usuarioActual(), '_session_id_hash' => self::sessionHash()];
  }

  /** Devuelve sólo las rutas que cambiaron, sin ordenar listas. */
  public static function diff(array $antes, array $despues): array
  {
    $cambios = [];
    self::diffRec($antes, $despues, '', $cambios);
    return $cambios;
  }

  /** Etiqueta de presentación centralizada para la futura interfaz. */
  public static function label(string $accion): string
  {
    return [
      'LOGIN' => 'Inicio de sesión', 'LOGOUT' => 'Cierre de sesión', 'LOGIN_FAILED' => 'Intento de acceso fallido', 'PROFILE_SECURITY_FAILED' => 'Intento sensible de perfil fallido',
      'INSERT' => 'Creación', 'UPDATE' => 'Actualización', 'ACTIVATE' => 'Activación', 'DEACTIVATE' => 'Desactivación',
      'CREATE_TRANSFER' => 'Creación de traspaso', 'SUBMIT_FOR_REVIEW' => 'Envío a validación', 'APPROVE' => 'Aprobación',
      'REQUEST_CHANGES' => 'Solicitud de cambios', 'RESUBMIT' => 'Reenvío', 'REJECT' => 'Rechazo de oficio', 'COMPLETE' => 'Finalización',
      'UPLOAD' => 'Carga de documento', 'REPLACE' => 'Reemplazo', 'VALIDATE' => 'Validación',
      'REJECT_EVIDENCE' => 'Rechazo de evidencia', 'CHANGE_PERMISSION' => 'Cambio de permisos'
      ,'CREATE_ASSET'=>'Alta de bien', 'UPDATE_ASSET'=>'Actualización de bien', 'CHANGE_ASSET_LOCATION'=>'Cambio de ubicación del bien'
      ,'CREATE_CUSTODY'=>'Alta de custodia', 'CHANGE_CUSTODY'=>'Cambio de custodia'
      ,'UPDATE_TRANSFER'=>'Actualización de traspaso', 'UPDATE_DOCUMENT_DATA'=>'Edición de datos documentales'
      ,'UPLOAD_DOCUMENT'=>'Carga de documento', 'UPLOAD_DOCUMENT_BATCH'=>'Carga múltiple de documentos', 'REPLACE_DOCUMENT'=>'Reemplazo de documento'
      ,'GENERATE_DOCUMENT_VERSION'=>'Generación automática de documento', 'UPLOAD_EVIDENCE'=>'Carga de evidencia', 'REPLACE_EVIDENCE'=>'Reemplazo de evidencia'
      ,'VALIDATE_TRANSFER_DOCUMENT'=>'Validación de documento de traspaso', 'VALIDATE_EVIDENCE'=>'Validación de evidencia'
       ,'REGISTER_TRANSFER_DELIVERY'=>'Registro de entrega', 'REGISTER_TRANSFER_RECEIPT'=>'Registro de recepción', 'CANCEL_TRANSFER'=>'Cancelación de traspaso'
      ,'CREATE_TRANSFER_REVERSAL'=>'Creación de reversión compensatoria', 'REGISTER_ADMINISTRATIVE_CONSTANCY'=>'Registro de constancia administrativa'
    ][strtoupper($accion)] ?? 'Acción de auditoría';
  }

  private static function diffRec($antes, $despues, string $ruta, array &$cambios): void
  {
    $ambosObjetos = is_array($antes) && is_array($despues) && self::esObjeto($antes) && self::esObjeto($despues);
    if ($ambosObjetos) {
      foreach (array_unique(array_merge(array_keys($antes), array_keys($despues))) as $clave) {
        $siguiente = $ruta === '' ? (string) $clave : $ruta . '.' . $clave;
        self::diffRec($antes[$clave] ?? null, $despues[$clave] ?? null, $siguiente, $cambios);
      }
      return;
    }
    if (!self::equivalentes($antes, $despues)) $cambios[$ruta === '' ? '$' : $ruta] = ['antes' => $antes, 'despues' => $despues];
  }

  private static function equivalentes($a, $b): bool
  {
    if (is_array($a) && is_array($b)) return self::normalizarArray($a) === self::normalizarArray($b);
    return gettype($a) === gettype($b) && $a === $b;
  }

  private static function normalizarArray(array $valor): array
  {
    if (!self::esObjeto($valor)) return array_map(static fn($item) => is_array($item) ? self::normalizarArray($item) : $item, $valor);
    ksort($valor);
    foreach ($valor as $clave => $item) if (is_array($item)) $valor[$clave] = self::normalizarArray($item);
    return $valor;
  }

  private static function esObjeto(array $valor): bool
  {
    return array_keys($valor) !== range(0, count($valor) - 1);
  }

  private static function redact($valor)
  {
    if (!is_array($valor)) return $valor;
    $salida = [];
    foreach ($valor as $clave => $item) {
      $nombre = strtolower((string) $clave);
      if (preg_match('/password|passwd|contrase|auth[_-]?token|csrf|session[_-]?token|cookie|api[_-]?key|secret|reset[_-]?token|credential|token/', $nombre)) {
        $salida[$clave] = '[REDACTED]';
      } else {
        $salida[$clave] = is_array($item) ? self::redact($item) : $item;
      }
    }
    return $salida;
  }

  private static function redactText(string $texto): string
  {
    return preg_replace('/(password|passwd|contraseña|auth[_-]?token|csrf[_-]?token|session[_-]?token|cookie|api[_-]?key|secret|reset[_-]?token|credential|token)\s*[:=]\s*[^,;\s]+/iu', '$1=[REDACTED]', $texto) ?? '[REDACTED]';
  }

  private static function usuarioActual(): array
  {
    $usuario = function_exists('get_user') ? get_user() : false;
    if (!is_array($usuario) || empty($usuario['id'])) return ['id' => null, 'snapshot' => null];
    $nombre = trim(implode(' ', array_filter([(string) ($usuario['nombre'] ?? ''), (string) ($usuario['apellido_paterno'] ?? ''), (string) ($usuario['apellido_materno'] ?? '')])));
    return ['id' => (int) $usuario['id'], 'snapshot' => self::limitar($nombre !== '' ? $nombre : (string) ($usuario['username'] ?? ''), 255) ?: null];
  }

  private static function ipActual(): ?string
  {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
  }

  /** La evidencia ARP es opcional: no puede impedir ni alterar la auditoría. */
  private static function macAuditData(PDO $pdo, ?string $ip): ?array
  {
    try {
      $id = spl_object_id($pdo);
      if (!array_key_exists($id, self::$macSchemaAvailability)) {
        $sql = "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'audit_log' AND COLUMN_NAME IN ('mac_address','mac_source','mac_observed_at_utc','mac_confidence')";
        self::$macSchemaAvailability[$id] = (int) $pdo->query($sql)->fetchColumn() === 4;
      }
      if (!self::$macSchemaAvailability[$id]) return null;
      if (!class_exists('LocalMacResolver')) require_once __DIR__ . '/LocalMacResolver.php';
      $diagnostic = LocalMacResolver::diagnose($ip);
      $resolved = $diagnostic['result'];
      return $resolved === null
        ? [
            'mac_address' => null,
            'mac_source' => 'NO_DISPONIBLE',
            'mac_observed_at_utc' => null,
            'mac_confidence' => 'NO_DISPONIBLE',
          ]
        : [
            'mac_address' => $resolved['mac_address'], 'mac_source' => $resolved['mac_source'],
            'mac_observed_at_utc' => $resolved['mac_observed_at_utc'], 'mac_confidence' => $resolved['mac_confidence'],
          ];
    } catch (Throwable $e) {
      if (function_exists('logger')) logger('MAC de auditoría no disponible: ' . $e->getMessage(), 'warning');
      return null;
    }
  }

  private static function sessionHash(): ?string
  {
    if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') return null;
    $secreto = defined('AUTH_SALT') ? (string) AUTH_SALT : null;
    return $secreto !== null && $secreto !== '' ? hash_hmac('sha256', session_id(), $secreto) : hash('sha256', session_id());
  }

  private static function limitar(string $valor, int $maximo): string
  {
    return mb_strlen($valor, 'UTF-8') > $maximo ? mb_substr($valor, 0, $maximo, 'UTF-8') : $valor;
  }
}
