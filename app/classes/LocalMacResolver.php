<?php

/**
 * Consulta pasiva y acotada de la caché ARP local de Windows.
 * No acepta IPs del cliente, no hace ping ni escaneo y nunca es autenticación.
 */
class LocalMacResolver
{
  private const ARP_PATH = 'C:\\Windows\\System32\\arp.exe';
  private const ROUTE_PATH = 'C:\\Windows\\System32\\route.exe';
  private const IPCONFIG_PATH = 'C:\\Windows\\System32\\ipconfig.exe';
  private const POWERSHELL_PATH = 'C:\\Windows\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
  private const MAX_SECONDS = 1;
  // PowerShell puede tardar más que arp.exe al cargar los cmdlets de red.
  private const LOCAL_INTERFACE_MAX_SECONDS = 8;
  private const IPCONFIG_MAX_SECONDS = 3;
  // Script fijo: no concatena datos de HTTP ni parámetros del usuario.
  private const LOCAL_INTERFACE_SCRIPT = 'Get-NetIPConfiguration | Where-Object { $_.NetAdapter.Status -eq \'Up\' -and $_.IPv4Address } | ForEach-Object { $ips = ($_.IPv4Address | ForEach-Object { $_.IPAddress }) -join \',\'; $gateway = if ($_.IPv4DefaultGateway) { $_.IPv4DefaultGateway.NextHop } else { \'\' }; Write-Output ($_.InterfaceIndex.ToString() + \'|\' + $ips + \'|\' + $gateway + \'|\' + $_.NetAdapter.MacAddress + \'|\' + $_.InterfaceAlias) }';
  private static array $requestCache = [];
  private static array $diagnosticCache = [];
  private static $runnerForTests = null;

  /** @return array{mac_address:string,mac_source:string,mac_observed_at_utc:string,mac_confidence:string,interface_address:string}|null */
  public static function resolve(?string $remoteAddress): ?array
  {
    return self::diagnose($remoteAddress)['result'];
  }

  /**
   * Diagnóstico acotado para administración. Nunca realiza descubrimiento de red
   * ni devuelve la salida cruda de comandos del sistema.
   *
   * @return array{ip_address:?string,status:string,reason:string,message:string,result:?array}
   */
  public static function diagnose(?string $remoteAddress): array
  {
    if (!is_string($remoteAddress) || !filter_var($remoteAddress, FILTER_VALIDATE_IP)) {
      return self::diagnostic(null, 'IP_INVALIDA', 'La dirección de origen no es una IP válida.');
    }
    if (str_starts_with($remoteAddress, '127.') || $remoteAddress === '::1') {
      return self::$diagnosticCache[$remoteAddress] ??= self::localInterfaceDiagnostic($remoteAddress, true);
    }
    if (!filter_var($remoteAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $remoteAddress === '0.0.0.0') {
      return self::diagnostic($remoteAddress, 'IP_INVALIDA', 'La dirección de origen no es una IPv4 atribuible.');
    }
    if (array_key_exists($remoteAddress, self::$diagnosticCache)) return self::$diagnosticCache[$remoteAddress];
    try {
      $routes = self::runFixed(self::ROUTE_PATH, ['print', '-4']);
      if ($routes === null) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'COMANDO_RUTA_NO_DISPONIBLE', 'No fue posible consultar las rutas IPv4 del servidor.');
      if (self::isLocalInterfaceIp($routes, $remoteAddress)) return self::$diagnosticCache[$remoteAddress] = self::localInterfaceDiagnostic($remoteAddress, false);
      $arp = self::runFixed(self::ARP_PATH, ['-a']);
      if ($arp === null) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'COMANDO_ARP_NO_DISPONIBLE', 'No fue posible consultar la caché ARP local del servidor.');
      $matches = self::entriesForIp($arp, $remoteAddress);
      if ($matches === []) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'ARP_SIN_ENTRADA', 'No existe una entrada ARP verificable para esta IP en este momento.');
      if (count($matches) !== 1) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'ARP_AMBIGUA', 'La IP aparece en más de una interfaz ARP y no se puede atribuir una MAC.');
      if (self::isGateway($routes, $remoteAddress)) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'IP_GATEWAY', 'La IP corresponde a una puerta de enlace, no a un cliente atribuible.');
      $entry = $matches[0];
      // Una entrada ARP sólo es atribuible al cliente si la tabla de rutas
      // confirma que su IP está directamente conectada por la misma interfaz.
      // Esto evita atribuir al cliente la MAC de un router, proxy ARP u otra NIC.
      $routeStatus = self::directRouteStatus($routes, $remoteAddress, $entry['interface']);
      if ($routeStatus !== null) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, $routeStatus, self::routeMessage($routeStatus));
      $mac = self::normalizeMac($entry['mac']);
      if ($mac === null || !self::validUnicast($mac)) return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'MAC_INVALIDA', 'La entrada ARP no contiene una MAC unicast válida.');
      $result = [
        'mac_address' => $mac,
        'mac_source' => 'ARP_LOCAL',
        'mac_observed_at_utc' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
        'mac_confidence' => 'OBSERVADA_LOCAL',
        'interface_address' => $entry['interface'],
      ];
      self::$requestCache[$remoteAddress] = $result;
      return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'RESUELTA', 'La IP, ruta e interfaz coinciden con una entrada ARP local.', $result);
    } catch (Throwable $e) {
      if (function_exists('logger')) logger('Consulta ARP de auditoría no disponible: ' . $e->getMessage(), 'warning');
      return self::$diagnosticCache[$remoteAddress] = self::diagnostic($remoteAddress, 'ERROR_ANALISIS', 'La salida local de red no pudo analizarse de forma segura.');
    }
  }

  public static function setRunnerForTests(?callable $runner): void { self::$runnerForTests = $runner; self::$requestCache = []; self::$diagnosticCache = []; }

  private static function diagnostic(?string $ip, string $reason, string $message, ?array $result = null): array
  {
    return ['ip_address' => $ip, 'status' => $result === null ? 'NO_DISPONIBLE' : 'RESUELTA', 'reason' => $reason, 'message' => $message, 'result' => $result];
  }

  private static function eligibleIp(?string $ip): bool
  {
    return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !str_starts_with($ip, '127.') && $ip !== '0.0.0.0';
  }
  private static function runFixed(string $path, array $arguments, int $maxSeconds = self::MAX_SECONDS): ?string
  {
    if (self::$runnerForTests !== null) return (self::$runnerForTests)($path, $arguments);
    if (PHP_OS_FAMILY !== 'Windows' || !is_file($path) || !function_exists('proc_open')) return null;
    $process = proc_open(array_merge([$path], $arguments), [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, null, null, ['bypass_shell' => true]);
    if (!is_resource($process)) return null;
    fclose($pipes[0]); stream_set_blocking($pipes[1], false); stream_set_blocking($pipes[2], false);
    $stdout = ''; $stderr = ''; $start = microtime(true);
    do {
      $stdout .= stream_get_contents($pipes[1]); $stderr .= stream_get_contents($pipes[2]);
      $status = proc_get_status($process);
      if (!$status['running']) break;
      if ((microtime(true) - $start) > $maxSeconds) { proc_terminate($process); break; }
      usleep(10000);
    } while (true);
    $stdout .= stream_get_contents($pipes[1]); $stderr .= stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    proc_close($process);
    // proc_close puede devolver -1 después de proc_get_status en Windows;
    // sólo aceptamos una salida sin error y que no haya agotado el límite.
    return $stderr === '' && (microtime(true) - $start) <= $maxSeconds + 0.1 ? $stdout : null;
  }

  /** Resuelve sólo una interfaz local verificable; no consulta ARP. */
  private static function localInterfaceDiagnostic(string $remoteAddress, bool $fromLoopback): array
  {
    $output = self::runFixed(self::POWERSHELL_PATH, ['-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-Command', self::LOCAL_INTERFACE_SCRIPT], self::LOCAL_INTERFACE_MAX_SECONDS);
    // Algunos entornos de Laragon ejecutan PHP sin acceso a CIM/WMI. ipconfig
    // sigue siendo una fuente local del sistema y sólo se usa como respaldo.
    $interfaces = $output === null ? self::localInterfacesFromIpconfig(self::runFixed(self::IPCONFIG_PATH, ['/all'], self::IPCONFIG_MAX_SECONDS)) : self::localInterfaces($output);
    if ($interfaces === []) return self::diagnostic($remoteAddress, 'INTERFAZ_LOCAL_NO_DISPONIBLE', 'No fue posible consultar las interfaces locales del servidor.');
    $candidates = $fromLoopback
      ? array_values(array_filter($interfaces, static fn(array $item): bool => $item['gateway'] !== ''))
      : array_values(array_filter($interfaces, static fn(array $item): bool => in_array($remoteAddress, $item['ips'], true)));
    if ($candidates === []) return self::diagnostic($remoteAddress, 'INTERFAZ_LOCAL_NO_ENCONTRADA', 'No existe una interfaz local activa que corresponda a esta solicitud.');
    if (count($candidates) !== 1) return self::diagnostic($remoteAddress, 'INTERFAZ_LOCAL_AMBIGUA', 'Hay más de una interfaz local candidata; no se atribuyó una MAC.');
    $interface = $candidates[0]; $mac = self::normalizeMac($interface['mac']);
    if ($mac === null || !self::validUnicast($mac)) return self::diagnostic($remoteAddress, 'MAC_LOCAL_INVALIDA', 'La interfaz local candidata no tiene una MAC unicast válida.');
    $result = [
      'mac_address' => $mac,
      'mac_source' => 'INTERFAZ_LOCAL_SERVIDOR',
      'mac_observed_at_utc' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
      'mac_confidence' => 'LOCAL_VERIFICADA',
      'interface_address' => $fromLoopback ? $interface['ips'][0] : $remoteAddress,
    ];
    return self::diagnostic($remoteAddress, 'RESUELTA_LOCAL', 'La IP corresponde a una interfaz local activa del servidor.', $result);
  }

  /** @return array<int,array{index:string,ips:array<int,string>,gateway:string,mac:string,name:string}> */
  private static function localInterfaces(string $output): array
  {
    $interfaces = [];
    foreach (preg_split('/\R/', $output) ?: [] as $line) {
      $parts = explode('|', trim($line), 5);
      if (count($parts) !== 5 || !ctype_digit($parts[0])) continue;
      $ips = array_values(array_filter(explode(',', $parts[1]), static fn(string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false));
      if ($ips === []) continue;
      $interfaces[] = ['index'=>$parts[0], 'ips'=>$ips, 'gateway'=>trim($parts[2]), 'mac'=>trim($parts[3]), 'name'=>trim($parts[4])];
    }
    return $interfaces;
  }

  /** Respaldo sin CIM/WMI; asocia únicamente IPv4 y MAC expuestas por ipconfig. */
  private static function localInterfacesFromIpconfig(?string $output): array
  {
    if ($output === null || trim($output) === '') return [];
    $interfaces = [];
    foreach (preg_split('/\R\s*\R/', $output) ?: [] as $block) {
      if (!preg_match('/(?:[0-9A-F]{2}-){5}[0-9A-F]{2}/i', $block, $macMatch)) continue;
      preg_match_all('/(?<![\d.])(\d{1,3}(?:\.\d{1,3}){3})(?![\d.])/', $block, $ipMatches);
      $ips = array_values(array_unique(array_filter($ipMatches[1] ?? [], static fn(string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false)));
      if ($ips === []) continue;
      $name = trim((string) strtok($block, "\r\n"));
      $interfaces[] = ['index'=>'ipconfig-'.count($interfaces), 'ips'=>$ips, 'gateway'=>'', 'mac'=>$macMatch[0], 'name'=>$name];
    }
    return $interfaces;
  }
  /** @return array<int,array{interface:string,mac:string}> */
  private static function entriesForIp(string $output, string $ip): array
  {
    $currentInterface = null; $found = [];
    // arp.exe hereda la página de códigos de Windows; no imponer UTF-8.
    foreach (preg_split('/\R/', $output) ?: [] as $line) {
      if (preg_match('/^\s*(?:Interface|Interfaz)\s*:\s*(\d{1,3}(?:\.\d{1,3}){3})\s+---/i', $line, $header)) { $currentInterface = $header[1]; continue; }
      if ($currentInterface !== null && preg_match('/^\s*(\d{1,3}(?:\.\d{1,3}){3})\s+([0-9a-f]{2}(?:-[0-9a-f]{2}){5})\s+\S+/i', $line, $entry) && $entry[1] === $ip) $found[] = ['interface' => $currentInterface, 'mac' => $entry[2]];
    }
    return $found;
  }
  private static function isGateway(string $routes, string $ip): bool
  {
    foreach (self::routeEntries($routes) as $route) {
      if ($route['network'] === '0.0.0.0' && $route['mask'] === '0.0.0.0' && $route['gateway'] === $ip) return true;
    }
    return false;
  }
  private static function isLocalInterfaceIp(string $routes, string $ip): bool
  {
    foreach (self::routeEntries($routes) as $route) if ($route['interface'] === $ip) return true;
    return false;
  }
  /** @return string|null Código de diagnóstico; null cuando la ruta es válida. */
  private static function directRouteStatus(string $routes, string $ip, string $interface): ?string
  {
    $candidates = [];
    foreach (self::routeEntries($routes) as $route) {
      // Si REMOTE_ADDR coincide con una dirección local del servidor, no se
      // presenta como MAC de un cliente.
      if ($route['interface'] === $ip) return 'IP_DEL_SERVIDOR';
      if (!self::routeMatches($ip, $route['network'], $route['mask'])) continue;
      $candidates[] = $route;
    }
    if ($candidates === []) return 'RUTA_NO_ENCONTRADA';
    $bestPrefix = max(array_column($candidates, 'prefix'));
    $best = array_values(array_filter($candidates, static fn(array $route): bool => $route['prefix'] === $bestPrefix));
    $interfaces = array_values(array_unique(array_column($best, 'interface')));
    if (count($interfaces) !== 1) return 'INTERFAZ_AMBIGUA';
    if ($interfaces[0] !== $interface) return 'INTERFAZ_DISTINTA';
    foreach ($best as $route) {
      if (self::isOnLinkGateway($route['gateway'])) return null;
    }
    return 'RUTA_NO_DIRECTA';
  }

  private static function routeMessage(string $reason): string
  {
    return [
      'IP_DEL_SERVIDOR' => 'La IP recibida coincide con una interfaz local del servidor.',
      'RUTA_NO_ENCONTRADA' => 'No se encontró una ruta IPv4 aplicable para la IP.',
      'INTERFAZ_AMBIGUA' => 'La mejor ruta coincide con más de una interfaz local.',
      'INTERFAZ_DISTINTA' => 'La interfaz de la ruta no coincide con la interfaz de la entrada ARP.',
      'RUTA_NO_DIRECTA' => 'La ruta hacia la IP no es directamente conectada; ARP no identifica al cliente final.',
    ][$reason] ?? 'La ruta local no pudo validarse.';
  }
  /** @return array<int,array{network:string,mask:string,gateway:string,interface:string,prefix:int}> */
  private static function routeEntries(string $output): array
  {
    $routes = [];
    foreach (preg_split('/\R/', $output) ?: [] as $line) {
      // route.exe entrega texto en la página de códigos local de Windows:
      // no se usa /u porque "En vínculo" puede llegar en CP850/CP1252.
      if (!preg_match('/^\s*(\d{1,3}(?:\.\d{1,3}){3})\s+(\d{1,3}(?:\.\d{1,3}){3})\s+(.+?)\s+(\d{1,3}(?:\.\d{1,3}){3})\s+\d+\s*$/', $line, $match)) continue;
      if (!filter_var($match[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
        || !filter_var($match[2], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
        || !filter_var($match[4], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) continue;
      $prefix = self::maskPrefix($match[2]);
      if ($prefix === null) continue;
      $routes[] = [
        'network' => $match[1], 'mask' => $match[2], 'gateway' => trim($match[3]),
        'interface' => $match[4], 'prefix' => $prefix,
      ];
    }
    return $routes;
  }
  private static function routeMatches(string $ip, string $network, string $mask): bool
  {
    $ipLong = ip2long($ip); $networkLong = ip2long($network); $maskLong = ip2long($mask);
    if ($ipLong === false || $networkLong === false || $maskLong === false) return false;
    return ($ipLong & $maskLong) === ($networkLong & $maskLong);
  }
  private static function maskPrefix(string $mask): ?int
  {
    $long = ip2long($mask);
    if ($long === false) return null;
    $bits = sprintf('%032b', $long);
    return preg_match('/^1*0*$/', $bits) ? substr_count($bits, '1') : null;
  }
  private static function isOnLinkGateway(string $gateway): bool
  {
    // El carácter acentuado de "vínculo" no es estable entre codepages.
    return preg_match('/^(?:on-link|en\s+v.nculo)$/i', trim($gateway)) === 1;
  }
  private static function normalizeMac(string $mac): ?string
  {
    $mac = strtoupper(str_replace('-', ':', trim($mac)));
    return preg_match('/^[0-9A-F]{2}(?::[0-9A-F]{2}){5}$/', $mac) ? $mac : null;
  }
  private static function validUnicast(string $mac): bool
  {
    if ($mac === 'FF:FF:FF:FF:FF:FF' || $mac === '00:00:00:00:00:00') return false;
    return (hexdec(substr($mac, 0, 2)) & 1) === 0;
  }
}
