# Bienes Informáticos

Sistema web para administrar bienes informáticos: inventario, clasificación, ubicación, resguardos, traspasos, documentos, evidencia, reportes, etiquetas QR, usuarios, roles y auditoría.

Está construido con PHP sobre Bee Framework y MySQL/MariaDB. Emplea Twig en las pantallas operativas, Dompdf para PDF y Endroid QR Code para QR.

## Requisitos

| Componente | Requerido |
| --- | --- |
| PHP 8.1 o superior | Sí |
| Apache con mod_rewrite y AllowOverride All | Sí |
| MySQL 8 o MariaDB 10.4+ | Sí |
| Composer 2 | Sí |
| Extensiones PHP | pdo_mysql, mbstring, gd, openssl, fileinfo y zip |
| Laragon | Recomendado para Windows |
| Node.js 18+ | Opcional; sólo para Playwright |

## Estructura

~~~
app/
  classes/          Seguridad, sesiones, roles y servicios
  config/           Ruta base y configuración de entorno
  controllers/      Rutas y casos de uso
  core/settings.php Configuración general, conexión local y SMTP
  models/           Acceso a datos
  composer.json     Dependencias PHP
assets/             CSS, JavaScript, imágenes y recursos públicos
database/
  migrations/       Cambios incrementales de base de datos
  diagnostics/      Consultas de revisión
  backups/          Respaldos históricos; no son migraciones
templates/          Vistas Twig/PHP e impresiones PDF
tests/              Pruebas PHP y Playwright
.env                Secretos locales no versionados
~~~

## Funcionalidad principal

- Inventario: consulta, búsqueda, identificación, registro, edición y cambios de estado.
- Catálogos: clasificación, marcas, modelos, materiales, colores, estados de uso, ubicaciones, unidades y resguardantes.
- Resguardos y traspasos con documentos y evidencia documental.
- Centro documental para carga, revisión y seguimiento de evidencias.
- Exportación de inventario a PDF, Excel y etiquetas QR.
- Matriz de usuarios, roles y permisos.
- Auditoría de operaciones relevantes.

## Instalación local con Laragon

### 1. Colocar el proyecto

Copia o clona el repositorio dentro de la carpeta www:

~~~
C:\laragon\www\BienesInformaticos1
~~~

Inicia Apache y MySQL desde Laragon.

### 2. Instalar dependencias

Las dependencias PHP viven en app/composer.json:

~~~powershell
composer install --working-dir=app --no-interaction
~~~

En producción, después de validar el despliegue:

~~~powershell
composer install --working-dir=app --no-dev --optimize-autoloader
~~~

### 3. Configurar URL y conexión

Revisa:

- app/config/bee_config.php: IS_LOCAL, DEV_PATH, LIVE_PATH y configuración de producción.
- app/core/settings.php: zona horaria, conexión local, cookies, SMTP y constantes del sitio.

### 4. Carpeta privada requerida

Debe existir una carpeta privada fuera de la carpeta pública del proyecto:

~~~text
C:\laragon\BienesInformaticosPrivate
~~~

Utilízala para archivos privados de configuración, respaldos, evidencia o documentos que no deban quedar expuestos directamente por Apache. No la sustituyas por una carpeta dentro de `C:\laragon\www\`.

El respaldo limpio de producción se entrega como `bienes_informaticos1.sql` en la raíz de este proyecto. Antes de restaurarlo, confirma que MySQL esté iniciado y que la base de destino tenga el nombre `bienes_informaticos1`.

Configuración típica de Laragon:

~~~php
define('IS_LOCAL', true);
define('DEV_PATH', '/BienesInformaticos1/');

define('LDB_HOST', 'localhost');
define('LDB_NAME', 'bienes_informaticos');
define('LDB_USER', 'root');
define('LDB_PASS', '');
define('LDB_CHARSET', 'utf8');
~~~

Si la aplicación se publica bajo otra carpeta, ajusta DEV_PATH. Si se publica en la raíz de un dominio, revisa LIVE_PATH.

> No subas ni compartas credenciales de MySQL, SMTP, tokens, sales ni contraseñas. Reemplaza cualquier secreto utilizado en un entorno compartido antes de publicar.

### 4. Configurar .env

Crea o actualiza .env con secretos propios:

~~~dotenv
# Cadena privada aleatoria de al menos 32 caracteres.
PASSWORD_RESET_PEPPER=CAMBIA_ESTE_VALOR_POR_UN_SECRETO_LARGO

# URL codificada en las etiquetas QR.
BIENES_QR_BASE_URL=http://localhost/BienesInformaticos1/
~~~

La URL QR debe ser accesible desde los dispositivos que escanearán las etiquetas. En una red local usa IP o DNS interno, no localhost.

### 5. Crear la base de datos

1. Crea una base de datos, por ejemplo bienes_informaticos.
2. Importa db_beeframework.sql.
3. Aplica database/migrations en orden numérico y cronológico.

~~~powershell
mysql -u root -p -e "CREATE DATABASE bienes_informaticos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p bienes_informaticos < db_beeframework.sql
~~~

Ejecuta las migraciones con HeidiSQL, phpMyAdmin o la consola MySQL y haz un respaldo antes de cada lote.

> Algunas migraciones incluyen ALTER TABLE, claves foráneas, limpieza o PRECHECK. Lee los comentarios antes de ejecutarlas. No ejecutes database/backups, database/diagnostics ni database/maintenance como si fueran migraciones.

Las migraciones de noviembre de 2026 relacionadas con roles y permisos exigen revisar duplicados y referencias huérfanas antes de aplicar sus índices o claves foráneas.

### 6. Abrir el sistema

~~~
http://localhost/BienesInformaticos1/login
~~~

Para acceso por red usa el host o IP del servidor y asegúrate de que coincida con la configuración de ruta base.

No dependas de cuentas o contraseñas demostrativas: crea o habilita una cuenta administradora controlada y cambia sus credenciales antes de usar el sistema.

## Actualización de una instalación existente

1. Avisa a los usuarios o activa mantenimiento.
2. Respalda la base de datos, evidencia y documentos.
3. Actualiza el código y ejecuta Composer.
4. Conserva la configuración del servidor en bee_config.php, settings.php y .env.
5. Ejecuta sólo migraciones pendientes, en orden.
6. Verifica login, Inventario, documentos, PDF/QR y matriz de permisos.
7. Reinicia Apache/PHP si hay OPCache y fuerza recarga del navegador para descartar recursos estáticos antiguos.

## Roles y permisos

El acceso se guarda en:

- bee_roles
- bee_permisos
- bee_roles_permisos
- bee_users.rol

Los roles operativos habituales son Administrador, Capturista y Consultor. La matriz se administra desde **Administración → Roles y permisos**.

- Consultar, crear, editar, activar, desactivar, imprimir y exportar son permisos independientes.
- Ocultar un botón no sustituye la autorización: las rutas y operaciones sensibles deben validar permiso en backend.
- Los cambios de la matriz se guardan de inmediato en base de datos. Con el comportamiento actual, el usuario afectado actualiza su página para obtener los permisos vigentes.
- Antes de modificar permisos en producción, prueba con Capturista y Consultor en sesiones independientes.

## Operación sugerida

1. Configure unidades administrativas y catálogos.
2. Registre cada bien con identificación, clasificación, ubicación y resguardante.
3. Use Inventario o Identificar bien para localizar activos.
4. Use resguardos y traspasos para conservar el historial documental de movimientos.
5. En Centro documental, atienda cada registro mediante la acción disponible: subir evidencia, revisar, ver expediente o ver seguimiento.
6. Exporte sólo con filtros y permisos apropiados.

## Archivos y evidencia

- La evidencia puede contener información sensible. Restringe su lectura directa y respáldala fuera del directorio público.
- Verifica permisos de escritura para Apache/PHP en los directorios utilizados por la aplicación.
- No elimines documentos sin confirmar su relación con expedientes e historial de auditoría.

## Pruebas

Prueba PHP de salvaguardas:

~~~powershell
php tests/CriticalSafeguardsTest.php
~~~

Pruebas opcionales de navegador:

~~~powershell
npm install
npx playwright install
$env:PW_BASE_URL = 'http://localhost/BienesInformaticos1/'
$env:PW_USER = 'usuario_de_prueba'
$env:PW_PASSWORD = 'contraseña_de_prueba'
npx playwright test
~~~

No utilices cuentas reales ni datos sensibles para pruebas automatizadas.

## Problemas frecuentes

| Problema | Revisión inicial |
| --- | --- |
| Error de conexión | Confirma MySQL y revisa LDB_* o DB_*. |
| Error 404 en rutas | Confirma mod_rewrite, AllowOverride All y BASEPATH. |
| No se genera PDF o QR | Ejecuta Composer, verifica extensiones PHP y permisos de archivos. |
| QR con URL incorrecta | Corrige BIENES_QR_BASE_URL en .env. |
| Usuario sin una opción | Revisa rol, permiso exacto y actualiza la página. |
| Cambios visuales no aparecen | Confirma URL base, OPCache y caché del navegador. |
| Recuperación de contraseña falla | Configura SMTP y PASSWORD_RESET_PEPPER. |

## Seguridad y mantenimiento

- Usa HTTPS en producción.
- Cambia credenciales, SMTP, sales y claves heredadas antes de publicar.
- No expongas .env, respaldos SQL, evidencia ni documentos privados desde el servidor web.
- Prueba primero cambios SQL en una copia de la base y registra las migraciones aplicadas.
- Revisa periódicamente auditoría, cuentas activas y permisos.
- No edites app/vendor manualmente; gestiona dependencias con Composer.

## Desarrollo

- Controladores: app/controllers/
- Modelos: app/models/
- Vistas: templates/views/
- Estilos y scripts: assets/css y assets/js
- Migraciones: database/migrations

Al ampliar el sistema, valida autorización en backend, utiliza CSRF para operaciones de escritura, registra auditoría cuando corresponda y agrega migraciones documentadas para cambios de esquema.
