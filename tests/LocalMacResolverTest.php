<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/classes/LocalMacResolver.php';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void { if (!$condition) $failures[] = $message; };
$arp = "Interface: 192.168.0.106 --- 0x7\r\n  Internet Address      Physical Address      Type\r\n  192.168.0.107         aa-bb-cc-dd-ee-ff     dynamic\r\n";
$routes = "===========================================================================\r\nActive Routes:\r\nNetwork Destination        Netmask          Gateway       Interface  Metric\r\n          0.0.0.0          0.0.0.0      192.168.0.1    192.168.0.106     25\r\n      192.168.0.0    255.255.255.0         On-link    192.168.0.106    281\r\n";
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => basename($path) === 'arp.exe' ? $arp : $routes);
$resolved = LocalMacResolver::resolve('192.168.0.107');
$assert($resolved !== null && $resolved['mac_address'] === 'AA:BB:CC:DD:EE:FF', 'Entrada ARP válida: no normalizó la MAC.');
$assert($resolved !== null && $resolved['interface_address'] === '192.168.0.106', 'Interfaz: no conservó la interfaz ARP correspondiente.');
$assert($resolved !== null && $resolved['mac_confidence'] === 'OBSERVADA_LOCAL', 'Confianza: no clasificó la asociación local.');
$assert($resolved !== null && $resolved['mac_source'] === 'ARP_LOCAL', 'Fuente ARP: no clasificó la asociación local.');

$localInterfaces = "11|192.168.0.106|192.168.0.1|c0-35-32-87-28-6b|Wi-Fi\r\n";
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => str_ends_with(strtolower(str_replace('\\', '/', $path)), '/powershell.exe') ? $localInterfaces : $routes);
$local = LocalMacResolver::resolve('192.168.0.106');
$assert($local !== null && $local['mac_address'] === 'C0:35:32:87:28:6B', 'Interfaz local: no normalizó la MAC de la IP del servidor.');
$assert($local !== null && $local['mac_source'] === 'INTERFAZ_LOCAL_SERVIDOR' && $local['mac_confidence'] === 'LOCAL_VERIFICADA', 'Interfaz local: no registró fuente y confianza local.');
$loopback = LocalMacResolver::resolve('127.0.0.1');
$assert($loopback !== null && $loopback['interface_address'] === '192.168.0.106', 'Localhost: no eligió la interfaz local con puerta de enlace.');
$loopbackV6 = LocalMacResolver::resolve('::1');
$assert($loopbackV6 !== null && $loopbackV6['mac_address'] === 'C0:35:32:87:28:6B', 'Localhost IPv6: no verificó la interfaz local del servidor.');

$ipconfig = "Adaptador de LAN inal\xE1mbrica Wi-Fi:\r\n"
  . "   Direcci\xF3n f\xEDsica. . . . . . . . . . . . . . . . : C0-35-32-87-28-6B\r\n"
  . "   Direcci\xF3n IPv4. . . . . . . . . . . . . . . . . : 192.168.0.106(Preferido)\r\n";
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => str_ends_with(strtolower(str_replace('\\', '/', $path)), '/powershell.exe') ? null : (str_ends_with(strtolower(str_replace('\\', '/', $path)), '/ipconfig.exe') ? $ipconfig : $routes));
$ipconfigFallback = LocalMacResolver::resolve('192.168.0.106');
$assert($ipconfigFallback !== null && $ipconfigFallback['mac_address'] === 'C0:35:32:87:28:6B', 'Respaldo ipconfig: no resolvió la interfaz local cuando CIM/WMI no está disponible.');

LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => basename($path) === 'arp.exe' ? $arp : $routes);

$routesSpanish = str_replace('On-link', "En v\xEDnculo", $routes);
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $arp : $routesSpanish);
$assert(LocalMacResolver::resolve('192.168.0.107') !== null, 'Ruta localizada: no reconoció \"En vínculo\" de Windows.');

LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $arp : $routes);
$assert(LocalMacResolver::resolve('192.168.0.108') === null, 'Sin entrada ARP: devolvió una MAC.');
$assert(LocalMacResolver::diagnose('192.168.0.108')['reason'] === 'ARP_SIN_ENTRADA', 'Diagnóstico ARP: no explicó la ausencia de entrada.');

$gatewayArp = str_replace('192.168.0.107', '192.168.0.1', $arp);
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $gatewayArp : $routes);
$assert(LocalMacResolver::resolve('192.168.0.1') === null, 'Gateway: atribuyó una MAC de puerta de enlace.');

$invalidArp = str_replace('aa-bb-cc-dd-ee-ff', 'ff-ff-ff-ff-ff-ff', $arp);
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $invalidArp : $routes);
$assert(LocalMacResolver::resolve('192.168.0.107') === null, 'MAC broadcast: fue aceptada.');

$routedArp = str_replace(['192.168.0.106', '192.168.0.107'], ['10.0.0.10', '10.20.30.40'], $arp);
$routedRoutes = "Network Destination        Netmask          Gateway       Interface  Metric\r\n"
  . "          0.0.0.0          0.0.0.0       10.0.0.1        10.0.0.10     25\r\n"
  . "       10.20.30.0    255.255.255.0       10.0.0.1        10.0.0.10     35\r\n";
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $routedArp : $routedRoutes);
$assert(LocalMacResolver::resolve('10.20.30.40') === null, 'Otra subred: aceptó una MAC no conectada directamente.');

$ambiguousArp = $arp
  . "Interface: 192.168.0.206 --- 0x8\r\n"
  . "  Internet Address      Physical Address      Type\r\n"
  . "  192.168.0.107         11-22-33-44-55-66     dynamic\r\n";
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $ambiguousArp : $routes);
$assert(LocalMacResolver::resolve('192.168.0.107') === null, 'Interfaces ambiguas: atribuyó una MAC.');

$selfArp = str_replace('192.168.0.107', '192.168.0.106', $arp);
LocalMacResolver::setRunnerForTests(static fn(string $path, array $args): ?string => $args[0] === '-a' ? $selfArp : $routes);
$assert(LocalMacResolver::resolve('192.168.0.106') === null, 'IP local del servidor: atribuyó su propia MAC al cliente.');

LocalMacResolver::setRunnerForTests(null);
if ($failures) { fwrite(STDERR, implode(PHP_EOL, $failures) . PHP_EOL); exit(1); }
fwrite(STDOUT, "LocalMacResolverTest: OK (sin consultar red ni modificar base de datos).\n");
