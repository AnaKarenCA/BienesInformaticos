<?php

class catalogosController extends InventoryController implements ControllerInterface
{
  public function __construct()
  {
    parent::__construct();
  }

  public function index() { $this->clasificacion(); }
  public function clasificacion()
  {
    $this->can('catalogos-consultar');
    $this->setTitle('Clasificación de activos');
    $genericos = CatalogoModel::administrar('generico');
    $grupos = CatalogoModel::administrar('grupo');
    $especificos = CatalogoModel::administrar('especifico');
    $especificosPorGrupo = [];
    foreach ($especificos as $especifico) $especificosPorGrupo[(int) $especifico['id_grupo_activo']][] = $especifico;
    $gruposPorGenerico = [];
    foreach ($grupos as $grupo) {
      $grupo['activos_especificos'] = $especificosPorGrupo[(int) $grupo['id_grupo_activo']] ?? [];
      $gruposPorGenerico[(int) $grupo['id_activo_generico']][] = $grupo;
    }
    $clasificacionTree = [];
    foreach ($genericos as $generico) {
      $generico['grupos'] = $gruposPorGenerico[(int) $generico['id_activo_generico']] ?? [];
      $clasificacionTree[] = $generico;
    }
    $this->renderInventory('clasificacion', [
      'genericos' => $genericos, 'grupos' => $grupos,
      'especificos' => $especificos, 'clasificacion_tree' => $clasificacionTree,
      'genericos_para_modal' => $genericos, 'grupos_para_modal' => $grupos,
      'busqueda' => (string) ($_GET['q'] ?? '')
    ]);
  }
  public function marcas_modelos() { $this->can('catalogos-consultar'); $this->setTitle('Marcas y modelos'); $this->renderInventory('marcas-modelos', ['marcas' => CatalogoModel::administrar('marca'), 'modelos' => CatalogoModel::administrar('modelo'), 'busqueda' => (string) ($_GET['q'] ?? '')]); }
  public function marca_modelo() { $this->marcas_modelos(); }
  public function colores() { $this->catalogoNombre('color', 'Colores', 'id_color'); }
  public function materiales() { $this->catalogoNombre('material', 'Materiales', 'id_material'); }
  private function catalogoNombre(string $tipo, string $titulo, string $idField): void
  {
    $this->can('catalogos-consultar');
    $this->setTitle($titulo);
    $etiqueta = $tipo === 'color' ? 'color' : ($tipo === 'material' ? 'material' : strtolower($titulo));
    $this->renderInventory('catalogo-simple', [
      'tipo' => $tipo, 'titulo' => $titulo, 'etiqueta' => $etiqueta, 'id_field' => $idField,
      'registros' => CatalogoModel::administrar($tipo)
    ]);
  }
  public function especificos()
  {
    $this->clasificacion();
  }
  public function estados_uso() { $this->can('catalogos-consultar'); $this->setTitle('Estados de uso'); $this->renderInventory('estados-uso', ['estados' => CatalogoModel::administrar('estado')]); }
  public function ubicaciones() { $this->can('catalogos-consultar'); $this->setTitle('Ubicaciones'); $this->renderInventory('ubicaciones', ['ubicaciones' => CatalogoModel::administrar('ubicacion'), 'municipios' => CatalogoModel::resumenUbicaciones()]); }
  public function unidades_admin()
  {
    $this->can('catalogos-consultar');
    $this->setTitle('Unidades administrativas');
    $this->renderInventory('unidades-admin', [
      'unidades' => CatalogoModel::unidadesAdministrativas(),
      'tipos_unidad' => CatalogoModel::tiposUnidad(),
      // Es un token aislado de 2 h: no modifica el token compartido del resto
      // de formularios ni extiende la sesión autenticada.
      'csrf_unidad' => Csrf::scopedToken('catalogos-unidad', 7200)
    ]);
  }
  public function unidades() { $this->unidades_admin(); }
  public function resguardantes()
  {
    $this->can('catalogos-consultar');
    $this->setTitle('Catálogo de resguardantes');
    $resguardantes = ResguardanteModel::listar('');
    $this->renderInventory('resguardantes', [
      'resguardantes' => $resguardantes,
      'unidades' => CatalogoModel::unidadesConJerarquia(null, true), 'busqueda' => (string) ($_GET['q'] ?? '')
    ]);
  }

  /** Sugerencias bajo demanda para el combobox de Unidad padre. */
  public function buscar_unidades_padre()
  {
    // Este endpoint es consultado por fetch. No redirigir una falta de sesión
    // o permiso a HTML: el cliente necesita distinguir 401/403 de una lista
    // vacía.
    if (!Auth::validate() || !is_array(get_user())) {
      http_response_code(401);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['ok' => false, 'code' => 'unauthenticated', 'error' => 'La sesión ya no está disponible.'], JSON_UNESCAPED_UNICODE);
      return;
    }
    if (!$this->hasPermission('catalogos-consultar')) {
      http_response_code(403);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode(['ok' => false, 'code' => 'forbidden', 'error' => 'No tienes permiso para consultar unidades administrativas.'], JSON_UNESCAPED_UNICODE);
      return;
    }
    $termino = trim((string) ($_GET['q'] ?? ''));
    $unidadEditada = !empty($_GET['excluir']) ? (int) $_GET['excluir'] : null;
    header('Content-Type: application/json; charset=utf-8');
    try {
      $limite = filter_var($_GET['limite'] ?? 5, FILTER_VALIDATE_INT);
      $limite = $limite && $limite > 0 ? min($limite, 5) : 5;
      echo json_encode(array_merge(['ok' => true], CatalogoModel::buscarUnidadesPadre($termino, $unidadEditada, $limite)), JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      logger('Autocomplete de unidad padre falló: ' . get_class($e) . ' - ' . $e->getMessage(), 'error');
      http_response_code(500);
      echo json_encode(['ok' => false, 'code' => 'search_error', 'error' => 'No fue posible consultar las unidades padre temporalmente.'], JSON_UNESCAPED_UNICODE);
    }
  }

  /** Renovación explícita y aislada; requiere sesión y permiso de catálogo. */
  public function renovar_csrf_unidad()
  {
    $this->can('catalogos-consultar');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true, 'csrf' => Csrf::refreshScoped('catalogos-unidad', 7200)], JSON_UNESCAPED_UNICODE);
  }

  public function cambiar_resguardante($id = null)
  {
    $this->can('catalogos-actualizar');
    $this->can('catalogos-desactivar');
    $this->can('traspasos-crear');
    $anteriorId = (int) $id;
    $actual = ResguardanteModel::porId($anteriorId);
    if (!$actual) { Flasher::error('El resguardante solicitado no existe.'); Redirect::to('catalogos/resguardantes'); }
    $bienes = ResguardanteModel::bienesVigentes($anteriorId);
    if (!$bienes) { Flasher::error('Este resguardante ya no tiene bienes vigentes.'); Redirect::to('catalogos/resguardantes'); }
    Flasher::info('La reasignación debe registrarse mediante uno o varios expedientes de traspaso. El resguardante podrá desactivarse cuando ya no tenga bienes vigentes.');
    Redirect::to('traspasos/crear?resguardante_id=' . (int) $actual['id_resguardante']);
  }

  public function guardar($tipo = null, $id = null)
  {
    $esJson = ($_POST['respuesta'] ?? '') === 'json';
    try {
      $isUpdate = !empty($id) || $tipo === 'municipio' || ($tipo === 'resguardante' && !empty($_POST['id_resguardante']));
      // Las altas/ediciones de Unidades se consumen con fetch. Responder en
      // JSON evita que una redirección HTML de autorización se interprete como
      // un fallo genérico y permite conservar el formulario sin recargar.
      if ($esJson && $tipo === 'unidad') {
        if (!Auth::validate() || !is_array(get_user())) {
          http_response_code(401);
          header('Content-Type: application/json; charset=utf-8');
          echo json_encode(['ok' => false, 'success' => false, 'code' => 'session_expired', 'error' => 'Tu sesión terminó. Inicia sesión nuevamente.'], JSON_UNESCAPED_UNICODE);
          return;
        }
        $permiso = $isUpdate ? 'catalogos-actualizar' : 'catalogos-crear';
        if (!$this->hasPermission($permiso)) {
          http_response_code(403);
          header('Content-Type: application/json; charset=utf-8');
          echo json_encode(['ok' => false, 'success' => false, 'code' => 'forbidden', 'error' => 'No tienes permiso para guardar esta Unidad Administrativa.'], JSON_UNESCAPED_UNICODE);
          return;
        }
      }
      // Las altas rápidas y las altas desde Catálogos comparten el mismo permiso.
      $this->can($isUpdate ? 'catalogos-actualizar' : 'catalogos-crear');
      $csrfValido = $tipo === 'unidad'
        ? Csrf::validateScoped('catalogos-unidad', $_POST['csrf'] ?? '', 7200)
        : Csrf::validate($_POST['csrf'] ?? '');
      if (!$csrfValido) throw new Exception($tipo === 'unidad'
        ? 'La autorización del formulario expiró. Actualiza el formulario e inténtalo nuevamente.'
        : 'La sesión del formulario expiró. Renueva la página e inténtalo de nuevo.');
      $registroAnterior = [];
      if ($tipo === 'resguardante' && $id) $registroAnterior = ResguardanteModel::porId((int) $id);
      elseif ($tipo !== 'resguardante' && $tipo !== 'municipio' && $id) $registroAnterior = CatalogoModel::porId((string) $tipo, (int) $id);
      if ($tipo === 'resguardante') {
        if ($esJson && !empty($_POST['unidad_bien']) && (int) $_POST['unidad_bien'] !== (int) ($_POST['id_unidad'] ?? 0)) {
          throw new Exception('La Unidad Administrativa del resguardante debe coincidir con la del bien.');
        }
        $resguardanteId = $id ? (int) $id : (!empty($_POST['id_resguardante']) ? (int) $_POST['id_resguardante'] : null);
        $resguardanteId = ResguardanteModel::guardar($_POST, $resguardanteId, get_user() ?: null);
        $resguardanteNuevo = ResguardanteModel::porId($resguardanteId);
        $this->auditCatalogoGuardado($id ? 'UPDATE' : 'INSERT', 'resguardante', $resguardanteId, $registroAnterior, $resguardanteNuevo, $id ? 'Se actualizaron los datos del resguardante.' : 'Se creó un resguardante.');
        if ($esJson) {
          $resguardante = ResguardanteModel::porId($resguardanteId);
          header('Content-Type: application/json; charset=utf-8');
          echo json_encode(['ok' => true, 'success' => true, 'resguardante' => $resguardante], JSON_UNESCAPED_UNICODE);
          return;
        }
      } elseif ($tipo === 'municipio') {
        $municipioAnterior = trim((string) ($_POST['municipio_original'] ?? ''));
        $municipioNuevo = trim((string) ($_POST['municipio'] ?? ''));
        CatalogoModel::renombrarMunicipio($municipioAnterior, $municipioNuevo);
        if (mb_strtolower($municipioAnterior, 'UTF-8') !== mb_strtolower($municipioNuevo, 'UTF-8')) $this->auditSafe(['accion' => 'UPDATE', 'modulo' => 'catalogos', 'tabla_seccion' => 'ubicacion', 'id_registro' => 'municipio:' . $municipioNuevo, 'observaciones' => 'Se renombró un municipio.', 'valores_antes' => ['municipio' => $municipioAnterior], 'valores_despues' => ['municipio' => $municipioNuevo]]);
      } else {
        $catalogoId = CatalogoModel::guardar((string) $tipo, $_POST, $id ? (int) $id : null);
        $registro = CatalogoModel::porId((string) $tipo, $catalogoId);
        $this->auditCatalogoGuardado($id ? 'UPDATE' : 'INSERT', (string) $tipo, (int) $catalogoId, $registroAnterior, $registro, $id ? 'Se actualizaron datos del catálogo.' : 'Se creó un registro de catálogo.');
        $idFields = [
          'generico' => 'id_activo_generico', 'grupo' => 'id_grupo_activo',
          'especifico' => 'id_activo_especifico', 'marca' => 'id_marca',
          'modelo' => 'id_modelo', 'material' => 'id_material', 'color' => 'id_color',
          'ubicacion' => 'id_ubicacion', 'estado' => 'id_estado_uso', 'unidad' => 'id_unidad'
        ];
        $idField = $idFields[$tipo] ?? null;
        $nombre = $tipo === 'ubicacion'
          ? trim((string) ($registro['localidad'] ?? ''))
          : trim((string) ($registro['nombre'] ?? ''));
        $operacionUnidad = $id ? 'update' : 'create';
        $mensajeUnidad = $id
          ? sprintf('Unidad Administrativa "%s" actualizada correctamente.', $nombre ?: trim((string) ($_POST['nombre'] ?? '')))
          : sprintf('Unidad Administrativa "%s" agregada correctamente.', $nombre ?: trim((string) ($_POST['nombre'] ?? '')));
        if (!$idField || !$registro || empty($registro[$idField]) || $nombre === '' || (array_key_exists('activo', $registro) && (int) $registro['activo'] !== 1)) {
          // El modelo ya confirmó INSERT/UPDATE. No convertir un problema de
          // lectura/refresco en un falso fallo de persistencia ni invitar a
          // reintentar una operación que podría duplicarse.
          if ($esJson) {
            if ($tipo === 'unidad') Flasher::success($mensajeUnidad);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
              'ok' => true, 'success' => true, 'refresh_required' => true, 'id' => $catalogoId,
              'operation' => $tipo === 'unidad' ? $operacionUnidad : ($id ? 'update' : 'create'),
              'estado_confirmado' => true,
              'message' => $tipo === 'unidad' ? $mensajeUnidad . ' La lista requiere actualización.' : 'Los cambios se guardaron correctamente, pero no fue posible actualizar la lista. Puedes recargarla.'
            ], JSON_UNESCAPED_UNICODE);
            return;
          }
          Flasher::success($tipo === 'unidad' ? $mensajeUnidad . ' La lista requiere actualización.' : 'Los cambios se guardaron correctamente, pero no fue posible actualizar la lista. Puedes recargarla.');
          Redirect::back();
          return;
        }
        if ($esJson) {
          if ($tipo === 'unidad') Flasher::success($mensajeUnidad);
          header('Content-Type: application/json; charset=utf-8');
          echo json_encode([
            'ok' => true,
            'success' => true,
            'id' => (int) $registro[$idField],
            'nombre' => $nombre,
            'activo' => (int) ($registro['activo'] ?? 1),
            'operation' => $tipo === 'unidad' ? $operacionUnidad : ($id ? 'update' : 'create'),
            'estado_confirmado' => true,
            'message' => $tipo === 'unidad' ? $mensajeUnidad : null,
            'registro' => $registro
          ], JSON_UNESCAPED_UNICODE);
          return;
        }
      }
      Flasher::success($id ? 'Catálogo actualizado correctamente.' : 'Catálogo registrado correctamente.');
    } catch (Exception $e) {
      if ($esJson) {
        try { $duplicado = CatalogoModel::encontrarDuplicado((string) $tipo, $_POST); }
        catch (Throwable $lookupError) { $duplicado = []; }
        if ($duplicado && (str_contains($e->getMessage(), 'Ya existe') || str_contains($e->getMessage(), 'ya existe'))) {
          $nombre = (string) ($duplicado['nombre'] ?? '');
          if (array_key_exists('activo', $duplicado) && !(int) $duplicado['activo']) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'success' => false, 'error' => "El registro \"{$nombre}\" ya existe, pero está inactivo. Actívalo desde Catálogos para poder seleccionarlo."], JSON_UNESCAPED_UNICODE);
            return;
          }
          $mensaje = match ($tipo) {
            'generico' => "El Activo Genérico \"{$nombre}\" ya existe. Se seleccionó el registro existente.",
            'grupo' => "El Grupo del Activo \"{$nombre}\" ya existe para ese Activo Genérico. Se seleccionó el registro existente.",
            'especifico' => "El Activo Específico \"{$nombre}\" ya existe en este Grupo del Activo. Se seleccionó el registro existente.",
            'color' => "El color \"{$nombre}\" ya existe. Se seleccionó el registro existente.",
            'material' => "El material \"{$nombre}\" ya existe. Se seleccionó el registro existente.",
            default => 'Ese valor ya existía; se seleccionó el registro existente.'
          };
          header('Content-Type: application/json; charset=utf-8');
          echo json_encode(['ok' => true, 'success' => true, 'duplicado' => true, 'registro' => $duplicado, 'mensaje' => $mensaje], JSON_UNESCAPED_UNICODE);
          return;
        }
        $csrfExpirado = $tipo === 'unidad' && str_starts_with($e->getMessage(), 'La autorización del formulario expiró');
        $falloPersistencia = $tipo === 'unidad' && $e instanceof PDOException;
        $mensajeError = $falloPersistencia
          ? 'No fue posible guardar la Unidad Administrativa. No se aplicaron los cambios.'
          : $e->getMessage();
        http_response_code($csrfExpirado ? 419 : ($falloPersistencia ? 500 : 422));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'success' => false, 'code' => $csrfExpirado ? 'csrf_expired' : ($falloPersistencia ? 'persistence_error' : 'validation_error'), 'error' => $mensajeError], JSON_UNESCAPED_UNICODE);
        return;
      }
      Flasher::error($e->getMessage());
    }
    Redirect::back();
  }

  public function cambiar_estado($tipo = null, $id = null)
  {
    if ($tipo === 'unidad') {
      try {
        // Las operaciones de estado no deben ejecutarse por navegación GET.
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
          throw new Exception('El cambio de estado requiere una solicitud POST válida.');
        }
        if (!Auth::validate() || !is_array(get_user())) {
          throw new Exception('Tu sesión terminó. Inicia sesión nuevamente.');
        }
        if (!Csrf::validateScoped('catalogos-unidad', $_POST['csrf'] ?? '', 7200)) {
          throw new Exception('La autorización del formulario expiró. Actualiza el formulario e inténtalo nuevamente.');
        }
        $registro = CatalogoModel::porId('unidad', (int) $id);
        if (!$registro) throw new Exception('La Unidad Administrativa solicitada no existe.');
        $estabaActivo = (int) ($registro['activo'] ?? 0) === 1;
        $permiso = $estabaActivo ? 'catalogos-desactivar' : 'catalogos-activar';
        if (!$this->hasPermission($permiso)) {
          throw new Exception('No tienes permiso para cambiar el estado de esta Unidad Administrativa.');
        }
        CatalogoModel::cambiarEstado('unidad', (int) $id);
        $actualizado = CatalogoModel::porId('unidad', (int) $id);
        $estadoEsperado = $estabaActivo ? 0 : 1;
        if (!$actualizado || (int) ($actualizado['activo'] ?? -1) !== $estadoEsperado) {
          logger('No se pudo confirmar el cambio de estado de unidad ' . (int) $id, 'error');
          throw new Exception('No fue posible actualizar el estado de la Unidad Administrativa.');
        }
        $this->auditSafe(['accion' => $estadoEsperado === 1 ? 'ACTIVATE' : 'DEACTIVATE', 'modulo' => 'catalogos', 'tabla_seccion' => 'unidad_administrativa', 'id_registro' => (string) $id, 'observaciones' => $estadoEsperado === 1 ? 'Unidad Administrativa activada.' : 'Unidad Administrativa desactivada.', 'valores_antes' => ['activo' => $estabaActivo ? 1 : 0], 'valores_despues' => ['activo' => $estadoEsperado]]);
        Flasher::success($estadoEsperado === 1 ? 'Unidad Administrativa activada correctamente.' : 'Unidad Administrativa desactivada correctamente.');
      } catch (Exception $e) {
        $mensaje = $e->getMessage();
        if (!in_array($mensaje, [
          'El cambio de estado requiere una solicitud POST válida.',
          'Tu sesión terminó. Inicia sesión nuevamente.',
          'La autorización del formulario expiró. Actualiza el formulario e inténtalo nuevamente.',
          'La Unidad Administrativa solicitada no existe.',
          'No tienes permiso para cambiar el estado de esta Unidad Administrativa.',
          'No fue posible actualizar el estado de la Unidad Administrativa.'
        ], true)) {
          logger('Error de persistencia al cambiar estado de unidad: ' . get_class($e) . ' - ' . $mensaje, 'error');
          $mensaje = 'No fue posible actualizar el estado de la Unidad Administrativa.';
        }
        Flasher::error($mensaje);
      }
      Redirect::back();
      return;
    }
    try {
      if (!Csrf::validate($_GET['_t'] ?? '')) throw new Exception(get_bee_message(0));
      if ($tipo === 'municipio') {
        $municipio = rawurldecode((string) $id);
        $estadoAnterior = CatalogoModel::municipioActivo($municipio) ? 1 : 0;
        $this->can(CatalogoModel::municipioActivo($municipio) ? 'catalogos-desactivar' : 'catalogos-activar');
        CatalogoModel::cambiarEstadoMunicipio($municipio);
        $this->auditSafe(['accion' => $estadoAnterior ? 'DEACTIVATE' : 'ACTIVATE', 'modulo' => 'catalogos', 'tabla_seccion' => 'ubicacion', 'id_registro' => 'municipio:' . $municipio, 'observaciones' => $estadoAnterior ? 'Municipio desactivado.' : 'Municipio activado.', 'valores_antes' => ['municipio_activo' => $estadoAnterior], 'valores_despues' => ['municipio_activo' => $estadoAnterior ? 0 : 1]]);
        Flasher::success('Estado del municipio actualizado.');
        Redirect::back();
        return;
      }
      $registro = $tipo === 'resguardante' ? ResguardanteModel::porId((int) $id) : CatalogoModel::porId((string) $tipo, (int) $id);
      if (!$registro) throw new Exception('El registro solicitado no existe.');
      $this->can((int) ($registro['activo'] ?? 0) === 1 ? 'catalogos-desactivar' : 'catalogos-activar');
      $estadoAnterior = (int) ($registro['activo'] ?? 0);
      if ($tipo === 'resguardante') ResguardanteModel::cambiarEstado((int) $id);
      else CatalogoModel::cambiarEstado((string) $tipo, (int) $id);
      $actualizado = $tipo === 'resguardante' ? ResguardanteModel::porId((int) $id) : CatalogoModel::porId((string) $tipo, (int) $id);
      $this->auditSafe(['accion' => (int) ($actualizado['activo'] ?? 0) === 1 ? 'ACTIVATE' : 'DEACTIVATE', 'modulo' => 'catalogos', 'tabla_seccion' => $tipo === 'resguardante' ? 'resguardante' : (string) $tipo, 'id_registro' => (string) $id, 'observaciones' => 'Estado de catálogo actualizado.', 'valores_antes' => ['activo' => $estadoAnterior], 'valores_despues' => ['activo' => (int) ($actualizado['activo'] ?? 0)]]);
      Flasher::success('Estado del catálogo actualizado.');
    } catch (Exception $e) { Flasher::error($e->getMessage()); }
    Redirect::back();
  }

  private function auditCatalogoGuardado(string $accion, string $tipo, int $id, array $antes, array $despues, string $observaciones): void
  {
    $antesSeguros = $this->safeCatalogoAuditFields($tipo, $antes);
    $despuesSeguros = $this->safeCatalogoAuditFields($tipo, $despues);
    if ($accion === 'UPDATE' && AuditLogger::diff($antesSeguros, $despuesSeguros) === []) return;
    $evento = ['accion' => $accion, 'modulo' => 'catalogos', 'tabla_seccion' => $tipo === 'unidad' ? 'unidad_administrativa' : $tipo, 'id_registro' => (string) $id, 'observaciones' => $observaciones, 'valores_despues' => $despuesSeguros];
    if ($accion === 'UPDATE') $evento['valores_antes'] = $antesSeguros;
    $this->auditSafe($evento);
  }

  private function safeCatalogoAuditFields(string $tipo, array $registro): array
  {
    $campos = ['nombre','codigo_ua','tipo','id_padre','id_unidad','id_activo_generico','id_grupo_activo','id_marca','municipio','localidad','activo','municipio_activo'];
    if ($tipo === 'resguardante') $campos = ['nombre','apellido_paterno','apellido_materno','csp','id_unidad','activo'];
    $salida = [];
    foreach ($campos as $campo) if (array_key_exists($campo, $registro)) $salida[$campo] = $registro[$campo];
    return $salida;
  }

  private function auditSafe(array $evento): void
  {
    try { AuditLogger::record($evento); }
    catch (Throwable $auditError) {
      if (function_exists('logger')) logger('No fue posible registrar auditoría de catálogos: ' . $auditError->getMessage(), 'error');
      throw new RuntimeException('La operación no pudo confirmarse como auditada. Verifica el registro de auditoría antes de continuar.', 0, $auditError);
    }
  }

}
