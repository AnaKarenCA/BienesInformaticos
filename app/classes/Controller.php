<?php 

class Controller {
  /** Instancias de rol reutilizadas únicamente durante la petición actual. */
  private static array $requestRoleManagers = [];
  /**
   * Tipo de controlador, puede ser regular para controladores con función general, ajax para el controlador de AJAX, y tipo
   * endpoint para puntos de acceso a la API autorizados, funcionan de manera diferente cada uno
   *
   * @var string
   */
  protected string $controllerType = 'regular'; // regular | ajax | endpoint

  /**
   * El controlador actual ejecutado
   *
   * @var string|null
   */
  protected ?string $controller    = null;

  /**
   * El método solicitado
   *
   * @var string|null
   */
  protected ?string $method        = null;

  /**
   * La vista a renderizar
   *
   * @var string
   */
  protected string $viewName      = 'index';

  /**
   * El motor de renderizado, puede ser bee o twig
   *
   * @var string
   */
  protected string $engine         = 'bee';

  /**
   * Toda la información que será pasada a la vista o a la ruta para ser procesada en caso de ser ajax o endpoint
   *
   * @var array
   */
  protected ?array $data           = [];

  /**
   * Los archivos enviados en la petición
   *
   * @var array
   */
  protected ?array $files          = [];

  /**
   * La instancia de la clase BeeHttp
   *
   * @var BeeHttp
   */
  protected $http                  = null;

  /**
   * La información de la solicitud
   *
   * @var array|null
   */
  protected $request               = null;


  function __construct(string $controllerType = 'regular')
  {
    $this->controllerType = $controllerType;
    $this->handleControllerType();
  }

  /**
   * Función para validar la sesión de un usuario, puede ser usada
   * en cualquier controlador hijo o que extienda el Controller
   *
   * @return void
   */
  protected function auth()
  {
    if (!Auth::validate()) {
      Flasher::new('Área protegida, debes iniciar sesión para visualizar el contenido.', 'danger');
      Redirect::back('login');
    }
  }

  /** Rechaza sesiones de cuentas desactivadas. */
  protected function requireActiveAccount(): array
  {
    if (!Auth::validate()) {
      Flasher::error('Debes iniciar sesión para continuar.');
      Redirect::to('login');
    }

    $userId = (int) get_user('id');
    $user = $userId > 0 ? userModel::by_id($userId) : [];
    if (!$user || (int) ($user['activo'] ?? 0) !== 1) {
      $message = 'Tu cuenta se encuentra inactiva.';
      BeeSession::destroy_session();
      Auth::logout();
      if (session_status() !== PHP_SESSION_ACTIVE) session_start();
      Flasher::error($message);
      Redirect::to('login');
    }

    return $user;
  }

  protected function roleManagerFor(?string $roleSlug): ?BeeRoleManager
  {
    $roleSlug = trim((string) $roleSlug);
    if ($roleSlug === '') return null;
    if (!isset(self::$requestRoleManagers[$roleSlug])) {
      self::$requestRoleManagers[$roleSlug] = new BeeRoleManager($roleSlug);
    }
    return self::$requestRoleManagers[$roleSlug];
  }

  /** Autorización Bee por rol y permisos, también aplicada a llamadas directas a rutas. */
  protected function requirePermission(string $permission): void
  {
    $user = $this->requireActiveAccount();
    try {
      if ($this->roleManagerFor($user['rol'] ?? null)?->can($permission)) return;
    } catch (Throwable $e) {
      // Un rol inexistente no concede acceso.
    }

    Flasher::error('No tienes permiso para realizar esta acción.');
    Redirect::to('admin');
  }

  protected function hasPermission(string $permission, ?array $user = null): bool
  {
    $user = $user ?? get_user();
    if (!is_array($user)) return false;
    try {
      return $this->roleManagerFor($user['rol'] ?? null)?->can($permission) ?? false;
    } catch (Throwable $e) {
      return false;
    }
  }

  /**
   * Permite desplegar la navegación actual mientras se aplica la migración de
   * permisos de menú; una vez creado el permiso, su valor revocado prevalece.
   */
  protected function hasNavigationPermission(string $navigationPermission, array $fallbackPermissions, ?array $user = null): bool
  {
    if ($this->hasPermission($navigationPermission, $user)) return true;
    $exists = Model::query('SELECT id FROM bee_permisos WHERE slug = :slug LIMIT 1', ['slug' => $navigationPermission]) ?: [];
    if ($exists) return false;
    foreach ($fallbackPermissions as $fallbackPermission) if ($this->hasPermission($fallbackPermission, $user)) return true;
    return false;
  }

  /**
   * Agrega al contexto las capacidades compartidas por los módulos internos.
   * Los controladores especializados pueden añadir permisos propios después.
   */
  protected function addInventoryContext(?array $user): void
  {
    $this->addToData('can_view_inicio_menu', $this->hasNavigationPermission('menu-inicio', ['inicio-consultar'], $user));
    $this->addToData('can_view_inventory_menu', $this->hasNavigationPermission('menu-inventario', ['bienes-consultar'], $user));
    $this->addToData('can_view_identify_menu', $this->hasNavigationPermission('menu-identificar-bien', ['bienes-consultar'], $user));
    $this->addToData('can_view_documents_group', $this->hasNavigationPermission('menu-documentos-traspasos', ['resguardos-consultar', 'traspasos-consultar', 'documentos-consultar'], $user));
    $this->addToData('can_create_goods', $this->hasPermission('bienes-crear', $user));
    $this->addToData('can_view_goods', $this->hasPermission('bienes-consultar', $user));
    $this->addToData('can_identify_goods', $this->hasPermission('bienes-consultar', $user));
    $this->addToData('can_update_goods', $this->hasPermission('bienes-actualizar', $user));
    $this->addToData('can_manage_goods', $this->hasPermission('bienes-crear', $user) || $this->hasPermission('bienes-actualizar', $user));
    $this->addToData('can_activate_goods', $this->hasPermission('bienes-activar', $user));
    $this->addToData('can_deactivate_goods', $this->hasPermission('bienes-desactivar', $user));
    $this->addToData('can_inactivate_goods', $this->hasPermission('bienes-activar', $user) && $this->hasPermission('bienes-desactivar', $user));
    $this->addToData('can_print_goods', $this->hasPermission('bienes-imprimir', $user));
    $this->addToData('can_view_qr', $this->hasPermission('bienes-imprimir', $user));
    $this->addToData('can_create_transfer', $this->hasPermission('traspasos-crear', $user));
    $this->addToData('can_view_catalogs', $this->hasPermission('catalogos-consultar', $user));
    $this->addToData('can_create_catalogs', $this->hasPermission('catalogos-crear', $user));
    $this->addToData('can_update_catalogs', $this->hasPermission('catalogos-actualizar', $user));
    $this->addToData('can_manage_catalogs', $this->hasPermission('catalogos-crear', $user) || $this->hasPermission('catalogos-actualizar', $user));
    $this->addToData('can_activate_catalogs', $this->hasPermission('catalogos-activar', $user));
    $this->addToData('can_deactivate_catalogs', $this->hasPermission('catalogos-desactivar', $user));
    $this->addToData('can_inactivate_catalogs', $this->hasPermission('catalogos-activar', $user) && $this->hasPermission('catalogos-desactivar', $user));
    $this->addToData('can_change_custody', $this->hasPermission('catalogos-actualizar', $user) && $this->hasPermission('catalogos-desactivar', $user));
    $this->addToData('can_view_resguardos', $this->hasPermission('resguardos-consultar', $user));
    $this->addToData('can_view_movements', $this->hasPermission('movimientos-consultar', $user));
    $this->addToData('can_view_transfers', $this->hasPermission('traspasos-consultar', $user));
    $this->addToData('can_access_documents', $this->hasPermission('documentos-consultar', $user));
    $this->addToData('can_admin_users', ($user['rol'] ?? '') === 'admin' && $this->hasPermission('admin-access', $user));
    $this->addToData('can_generate_documents', $this->hasPermission('documentos-generar', $user));
    $this->addToData('can_export_reports', $this->hasPermission('reportes-exportar', $user));
    $this->addToData('can_view_revisions', $this->hasPermission('revisiones-consultar', $user));
    $this->addToData('can_register_revisions', $this->hasPermission('revisiones-registrar', $user));
    $this->addToData('can_manage_review_campaigns', $this->hasPermission('revisiones-campanas-administrar', $user));
  }

  /** Solo usuarios cuyo rol Bee concede administración pueden gestionar cuentas/roles. */
  protected function adminOnly(): void
  {
    $user = $this->requireActiveAccount();
    try {
      if (($user['rol'] ?? '') === 'admin' && $this->roleManagerFor($user['rol'] ?? null)?->can('admin-access')) return;
    } catch (Throwable $e) {
      // Un rol inexistente no concede acceso administrativo.
    }

    Flasher::error('No tienes autorización para administrar el sistema.');
    Redirect::to('admin');
  }

  /**
   * Ejecuta la funcionalidad dependiendo del tipo de controlador
   *
   * @return void
   */
  private function handleControllerType()
  {
    switch ($this->controllerType) {
      case 'ajax':
        $this->isAjaxController();
        break;

      case 'endpoint':
        $this->isEndpointController();
        break;
        
      case 'regular':
      default:
        $this->isRegularController();
        break;
    }
  }

  /**
   * Se ejecuta cuando es un controlador regular con funcionalidad genérica
   * y su información por defecto incluida en $data
   *
   * @return void
   */
  private function isRegularController()
  {
    // Valores iniciales del controlador y del método ejecutado
    $this->controller = CONTROLLER;
    $this->method     = METHOD;

    // Validar el engine a utilizar por defecto
    $this->engine     = USE_TWIG === true ? 'twig' : $this->engine;

    // Definir el título por defecto de la página
    $this->addToData('title'      , 'Reemplaza el título de la página');
    $this->addToData('controller' , $this->controller);
    $this->addToData('method'     , $this->method);

    // Autenticación del usuario
    $this->addToData('auth'       , is_logged());
    $this->addToData('user'       , get_user());

    // Carrito de compras
    // TODO: Configurar si se usarán o no carritos de compras
    $this->addToData('cart'       , BeeCartHandler::get());

    BeeHookManager::runHook('is_regular_controller', $this);
  }

  /**
   * Se ejecuta si es el controlador de AJAX
   *
   * @return void
   */
  private function isAjaxController()
  {
    // Prevenir el acceso no autorizado
    if (!defined('DOING_AJAX')) {
      http_response_code(403);
      json_output(json_build(403));
    }

    // Procesamos la petición que está siendo mandada al servidor
    try {
      $this->http    = new BeeHttp();
      $this->http->setCallType($this->controllerType);
      $this->http->process();
      $this->request = $this->http->get_request();
      $this->data    = $this->request['data'];
      $this->files   = $this->request['files'];
      BeeHookManager::runHook('is_ajax_controller', $this);
    } catch (BeeHttpException $e) {
      http_response_code($e->getStatusCode());
      json_output(json_build($e->getStatusCode(), [], $e->getMessage()));

    } catch (Exception $e) {
      http_response_code(400);
      json_output(json_build(400, [], $e->getMessage()));

    }
  }

  /**
   * Se ejecuta si el controlador es un endpoint
   *
   * @return void
   */
  private function isEndpointController()
  {
    // Prevenir el acceso no autorizado
    if (!defined('DOING_API')) {
      http_response_code(403);
      json_output(json_build(403));
    }

    // Procesamos la petición que está siendo mandada al servidor
    try {
      $this->http    = new BeeHttp();
      $this->http->setCallType($this->controllerType);
      $this->http->registerDomain('*'); // Recomiendo cambiar a un dominio específico por seguridad
      BeeHookManager::runHook('before_process_request_endpoint', $this->http);
      $this->http->process();
      $this->request = $this->http->get_request();
      $this->data    = $this->request['data'];
      $this->files   = $this->request['files'];
      BeeHookManager::runHook('is_endpoint_controller', $this);
    } catch (BeeHttpException $e) {
      http_response_code($e->getStatusCode());
      json_output(json_build($e->getStatusCode(), [], $e->getMessage()));

    } catch (Exception $e) {
      http_response_code(400);
      json_output(json_build(400, [], $e->getMessage()));

    }
  }

  /**
   * Define el título de la página o ruta actual
   *
   * @param string $pageTitle
   * @return void
   */
  function setTitle(string $pageTitle)
  {
    $this->data['title'] = $pageTitle;
  }

  /**
   * Agrega un elemento a $data que será pasada a la vista
   *
   * @param string $key
   * @param mixed $value
   * @return void
   */
  function addToData(string $key, $value)
  {
    $this->data[$key] = $value;
  }

  /**
   * Define todo el contenido de $data que será pasada a la vista
   *
   * @param array $data
   * @return void
   */
  function setData(array $data)
  {
    $this->data = array_merge($this->data, $data);
  }

  /**
   * Regresa todo el contenido de $data
   *
   * @return array
   */
  function getData()
  {
    return $this->data;
  }

  /**
   * Define el engine de vistas a ser utilizado en la ruta actual
   *
   * @param string $engine
   * @return void
   */
  function setEngine(string $engine)
  {
    $this->engine = $engine;
  }

  /**
   * Define el nombre de la vista a ser utilizada en la ruta actual
   *
   * @param string $viewName
   * @return void
   */
  function setView(string $viewName)
  {
    $this->viewName = $viewName;
  }
  
  /**
   * Realiza el renderizado de la vista
   *
   * @return void
   */
  function render()
  {
    View::render($this->viewName, $this->data, $this->engine);
  }
  
  /**
   * Regresa la petición procesada
   *
   * @return array
   */
  function getRequest()
  {
    return $this->request;
  }

  /**
   * Regresa el valor del tipo de controladores
   *
   * @return string
   */
  function getControllerType()
  {
    return $this->controllerType;
  }
}
