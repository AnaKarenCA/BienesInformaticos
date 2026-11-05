# Prototipo de identificación institucional de dispositivos

Este directorio es **exclusivamente de laboratorio**. No está cargado por Bee,
no crea rutas, no cambia permisos y no escribe en `audit_log`.

## Alcance

El agente Windows obtiene la interfaz local que Windows usaría para alcanzar el
servidor configurado. No consulta ARP ni intenta descubrir otros equipos. La
MAC es un dato opcional: si no hay adaptador físico, no hay dirección o la
dirección es localmente administrada, el agente lo informa sin inventar un
valor.

El servicio de laboratorio requiere que Apache termine TLS y valide un
certificado de cliente. Sólo entonces expone al script la huella del
certificado mediante variables `SSL_CLIENT_VERIFY` y `SSL_CLIENT_CERT`.
No se aceptan huellas desde JSON ni cabeceras HTTP del cliente.

Configuración mínima de referencia para el *VirtualHost* de laboratorio
(requiere revisión del administrador de infraestructura):

```apache
SSLEngine on
SSLVerifyClient require
SSLVerifyDepth 2
SSLOptions +StdEnvVars +ExportCertData
```

El sitio debe restringir la ruta del reporte al archivo que carga
`server/DeviceLabEndpoint.php`. El prototipo no añade esta configuración ni
habilita TLS por sí mismo.

## Requisitos antes de ejecutar

1. Una computadora de laboratorio autorizada y su identificador `DEV-...`.
2. .NET 8 SDK para compilar el agente (no estaba instalado en el entorno de
   desarrollo al preparar este prototipo).
3. Un certificado de cliente de prueba, instalado en el almacén de Windows del
   equipo laboratorio, con clave privada no exportable cuando sea posible.
4. Un sitio HTTPS de laboratorio separado y configurado con mTLS obligatorio.
5. Una base de datos **de laboratorio**. Nunca ejecute la migración contra
   `bienes_informaticos` productiva.

## Flujo

1. El equipo se registra previamente en `lab_dispositivo_institucional` con
   `DEV-UUID` y la huella SHA-256 de su certificado.
2. El agente obtiene el adaptador de salida hacia el host del servidor,
   construye un reporte mínimo y lo firma con su certificado.
3. El endpoint comprueba HTTPS, mTLS, huella enrolada, firma, vigencia y
   unicidad del `request_id` antes de guardar la observación.
4. La MAC puede ser `NULL`; una observación sin MAC sigue siendo válida, pero
   con confianza `SIN_MAC`.
5. La vinculación de una sesión web se realiza sólo mediante un desafío de un
   solo uso asociado a la sesión y respondido por el mismo certificado. La IP,
   agente de navegador y horario nunca bastan para crear el vínculo.

## No es despliegue

Los archivos bajo `server/` son referencia ejecutable para el sitio de
laboratorio y no se incluyen desde `index.php`. El adaptador Bee para generar
el desafío debe añadirse sólo después de contar con HTTPS/mTLS de laboratorio.
Por ello este repositorio no expone todavía ningún endpoint nuevo.

## Vinculación de sesión propuesta

Un adaptador Bee autenticado invocará `DeviceLabSessionLink::create()` y
entregará el par `challenge_id`/`challenge_nonce` al agente local mediante un
protocolo explícito del laboratorio (por ejemplo, un enlace de aplicación
registrado). El agente incorpora ambos valores en el reporte que firma y envía
por mTLS. `complete()` consume el desafío dentro de la misma transacción y lo
vincula al dispositivo certificado. Un desafío dura dos minutos y no puede
reutilizarse. Antes de incorporar ese adaptador deben revisarse CSRF, origen
del navegador y el mecanismo de entrega local; el vínculo nunca se crea por
coincidencia de IP.

## Matriz de pruebas pendiente de laboratorio

| Caso | Resultado que debe comprobarse |
| --- | --- |
| Equipo enrolado | Reporte firmado, mTLS y observación `VERIFICADA` o `SIN_MAC`. |
| Equipo no registrado | HTTP 403, sin observación. |
| Certificado revocado | HTTP 403, sin observación. |
| Varios adaptadores | Se informa sólo el adaptador elegido por la ruta al servidor. |
| Wi-Fi/Ethernet | El siguiente reporte refleja la nueva interfaz. |
| MAC localmente administrada | Se conserva, clasificada, sin elevar su confianza. |
| Externo sin agente | No se registra MAC ni se restringe la sesión web. |
| Reutilizar desafío | Rechazado; `respondido_en_utc` impide reutilización. |
| Agente sin red / HTTPS fallido | No hay observación ni vínculo de sesión. |

## Compilación del agente, una vez autorizado

```powershell
dotnet publish .\agent\InstitutionalDeviceAgent.csproj -c Release -r win-x64 --self-contained false
```

Ejemplo de ejecución controlada:

```powershell
InstitutionalDeviceAgent.exe report --server https://laboratorio.example.test --device DEV-UUID --certificate-thumbprint THUMBPRINT
```

La URL debe ser HTTPS y el certificado debe corresponder al dispositivo
enrolado. El agente no guarda usuario, contraseñas ni claves privadas.
