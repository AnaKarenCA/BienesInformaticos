<?php

class bienesController extends InventoryController implements ControllerInterface
{
  private const INVENTORY_PER_PAGE = 20;

  public function index()
  {
    $this->can('bienes-consultar');
    $this->setTitle('Inventario de bienes');
    $user = $this->requireActiveAccount();
    $inventoryFilters = $_GET;
    if (($inventoryFilters['creado_por'] ?? '') === 'me') $inventoryFilters['creado_por_usuario'] = (int) $user['id'];
    unset($inventoryFilters['creado_por']);
    $requestedPage = max(1, (int) ($_GET['page'] ?? 1));
    $requestedOffset = ($requestedPage - 1) * self::INVENTORY_PER_PAGE;
    $total = 0;
    // El total todavía no se conoce, pero el offset solicitado sí. Usar una
    // normalización contra total=0 aquí convertía toda página válida en
    // offset 0 y después sólo actualizaba los metadatos del paginador.
    $bienes = BienModel::buscar($inventoryFilters, self::INVENTORY_PER_PAGE, $requestedOffset, $total);
    $pagination = RecordPagination::normalizePage($requestedPage, $total, self::INVENTORY_PER_PAGE);
    // Si la URL apunta fuera de rango, repetir con la última página válida.
    if ($pagination['offset'] !== $requestedOffset) $bienes = BienModel::buscar($inventoryFilters, self::INVENTORY_PER_PAGE, $pagination['offset']);
    $pagination['links'] = RecordPagination::links($pagination['page'], $pagination['pages']);
    if (($_GET['ajax'] ?? '') === '1') {
      header('X-Record-Pagination: ' . base64_encode(json_encode($pagination, JSON_UNESCAPED_UNICODE)));
      $this->renderInventory('inventory-rows', ['bienes' => $bienes]);
      return;
    }
    $this->renderInventory('index', [
      'bienes' => $bienes,
      'filtros' => $inventoryFilters,
      'pagination' => $pagination,
      // Inventario debe renderizar esta acción con el estado actual del rol,
      // no con una copia antigua del contexto general de navegación.
      'can_create_goods' => $this->hasPermission('bienes-crear', $user)
    ]);
  }

  public function registrar()
  {
    $this->can('bienes-crear');
    $this->formulario();
  }

  public function buscar_unidades()
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $usuario = $this->requireActiveAccount();
      if (!$this->hasPermission('bienes-crear', $usuario) && !$this->hasPermission('bienes-actualizar', $usuario)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para consultar unidades administrativas.'], JSON_UNESCAPED_UNICODE);
        return;
      }

      $termino = trim((string) preg_replace('/\s+/u', ' ', (string) ($_GET['q'] ?? '')));
      $resultados = mb_strlen($termino, 'UTF-8') >= 2 && mb_strlen($termino, 'UTF-8') <= 100
        ? CatalogoModel::buscarUnidades($termino, 5)
        : [];
      echo json_encode(['success' => true, 'results' => $resultados], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (Throwable $e) {
      http_response_code(500);
      if (function_exists('logger')) logger('Buscador AJAX de unidades falló: ' . get_class($e) . ' - ' . $e->getMessage(), 'error');
      echo json_encode(['success' => false, 'message' => 'No fue posible consultar las Unidades Administrativas.'], JSON_UNESCAPED_UNICODE);
    }
  }

  public function buscar_resguardantes()
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $usuario = $this->requireActiveAccount();
      if (!$this->hasPermission('bienes-crear', $usuario) && !$this->hasPermission('bienes-actualizar', $usuario)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para consultar resguardantes.'], JSON_UNESCAPED_UNICODE);
        return;
      }
      $unidadId = filter_var($_GET['id_unidad'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
      if (!$unidadId || !CatalogoModel::unidadActivaOActual((int) $unidadId)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Selecciona una Unidad Administrativa válida para buscar resguardantes.'], JSON_UNESCAPED_UNICODE);
        return;
      }
      $termino = trim((string) ($_GET['q'] ?? ''));
      $resultados = strlen($termino) >= 2 && strlen($termino) <= 100 ? ResguardanteModel::buscarActivosPorUnidad((int) $unidadId, $termino, 3) : [];
      echo json_encode(['success' => true, 'results' => $resultados, 'message' => !$resultados ? 'No hay resguardantes registrados en esta Unidad Administrativa.' : ''], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'message' => 'No fue posible consultar resguardantes.'], JSON_UNESCAPED_UNICODE);
    }
  }

  /** Renueva el CSRF para formularios de bienes que permanecen abiertos varios minutos. */
  public function renovar_csrf()
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $usuario = $this->requireActiveAccount();
      if (!$this->hasPermission('bienes-crear', $usuario) && !$this->hasPermission('bienes-actualizar', $usuario)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No tienes permiso para editar bienes.'], JSON_UNESCAPED_UNICODE);
        return;
      }
      echo json_encode(['ok' => true, 'csrf' => Csrf::refresh()], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(401);
      echo json_encode(['ok' => false, 'error' => 'La sesión ya no está disponible. Guarda tu trabajo y vuelve a iniciar sesión.'], JSON_UNESCAPED_UNICODE);
    }
  }

  public function editar($id = null)
  {
    $this->can('bienes-actualizar');
    $bien = BienModel::porId((int) $id, false);
    if (!$bien) { Flasher::error('El bien solicitado no existe.'); Redirect::to('bienes'); }
    $this->formulario($bien);
  }

  private function formulario(array $bien = []): void
  {
    $esNuevo = empty($bien);
    $formId = (int) ($bien['id_bien'] ?? 0);
    $old = $_SESSION['bien_form_old'] ?? null;
    $hasOldForForm = is_array($old) && (int) ($old['_form_id'] ?? 0) === $formId;
    // El código que se presenta en edición pertenece a la unidad vigente del
    // bien (bien.id_unidad), no a la unidad del resguardante ni a un traspaso.
    // Se conserva el valor enviado únicamente al volver por un error de forma.
    if (!$hasOldForForm && array_key_exists('unidad_codigo_ua', $bien)) {
      $bien['codigo_ua'] = trim((string) $bien['unidad_codigo_ua']);
    }
    if ($hasOldForForm) {
      unset($_SESSION['bien_form_old']);
      $campos = ['numero_inventario', 'nic_cea', 'numero_serie', 'nombre_bien', 'id_activo_generico', 'id_grupo_activo', 'id_activo_especifico', 'id_marca', 'id_modelo', 'id_material', 'id_color', 'id_estado_uso', 'caracteristicas', 'codigo_ua', 'id_unidad', 'id_ubicacion', 'piso', 'seccion_ala', 'cubiculo', 'valor', 'fecha_alta', 'fecha_adquisicion', 'fecha_elaboracion', 'observaciones', 'csp', 'id_resguardante', 'resguardante_busqueda', 'fecha_asignacion'];
      foreach ($campos as $campo) if (array_key_exists($campo, $old)) $bien[$campo] = $old[$campo];
      $bien['componentes'] = json_decode((string) ($old['componentes'] ?? '[]'), true) ?: [];
    }
    $validationErrors = $_SESSION['bien_form_errors'] ?? [];
    if (is_array($validationErrors) && (int) ($validationErrors['_form_id'] ?? $formId) === $formId) {
      unset($_SESSION['bien_form_errors']);
    } else {
      $validationErrors = [];
    }
    $idFields = ['id_unidad', 'id_ubicacion', 'id_activo_generico', 'id_grupo_activo', 'id_activo_especifico', 'id_marca', 'id_modelo', 'id_material', 'id_color', 'id_estado_uso', 'id_resguardante'];
    foreach ($idFields as $field) {
      try {
        $bien[$field] = $this->nullableInt($bien[$field] ?? null, $field);
      } catch (InvalidArgumentException $e) {
        $bien[$field] = null;
        $validationErrors[] = ['field' => $field, 'message' => $e->getMessage()];
      }
    }
    $unidadesConAncestros = CatalogoModel::unidadesConJerarquia($bien['id_unidad']);
    $unidades = array_values(array_filter($unidadesConAncestros, static fn($unidad) => (int) $unidad['activo'] === 1 || (int) $unidad['id_unidad'] === (int) ($bien['id_unidad'] ?? 0)));
    $administracionUnidad = $bien['id_unidad'] !== null ? CatalogoModel::jerarquiaUnidad($bien['id_unidad']) : [];
    $this->setTitle($esNuevo ? 'Registrar bien' : 'Editar bien');
    $this->renderInventory('registrar', [
      'bien' => $bien, 'siguiente_ci' => $bien['clave_interna'] ?? BienModel::siguienteCI(),
      'activos_genericos' => CatalogoModel::activosGenericos($bien['id_activo_generico']),
      'grupos' => $bien['id_activo_generico'] !== null ? CatalogoModel::grupos($bien['id_activo_generico'], $bien['id_grupo_activo']) : [],
      'activos_especificos' => $bien['id_grupo_activo'] !== null ? CatalogoModel::activosEspecificos($bien['id_grupo_activo'], $bien['id_activo_especifico']) : [],
      'todos_grupos' => CatalogoModel::grupos(), 'todos_especificos' => CatalogoModel::activosEspecificos(),
      'marcas' => CatalogoModel::marcas($bien['id_marca']), 'modelos' => CatalogoModel::modelos(null, $bien['id_modelo']),
      'materiales' => CatalogoModel::materiales($bien['id_material']), 'colores' => CatalogoModel::colores($bien['id_color']),
      'estados' => CatalogoModel::estados($bien['id_estado_uso']), 'ubicaciones' => CatalogoModel::ubicaciones($bien['id_ubicacion']), 'municipios' => CatalogoModel::municipios($bien['id_ubicacion']),
      'resguardantes' => ResguardanteModel::activos($bien['id_resguardante']),
      'unidades_resguardante' => $unidades,
      'administracion_unidad' => $administracionUnidad,
      'componentes_json' => json_encode($bien['componentes'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
      'validation_errors' => array_values(array_map(static fn($error) => is_array($error) ? (string) ($error['message'] ?? '') : (string) $error, array_filter($validationErrors, static fn($error) => is_array($error) || is_string($error)))),
      'validation_errors_json' => json_encode(array_values(array_filter($validationErrors, 'is_array')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
    ]);
  }

  /** Normaliza IDs opcionales de formularios sin convertir vacíos a cero. */
  private function nullableInt($value, string $field): ?int
  {
    if ($value === null || (is_string($value) && trim($value) === '')) return null;
    if ($value === 0 || (is_string($value) && trim($value) === '0')) return null;
    if (is_int($value) && $value > 0) return $value;
    $text = is_string($value) || is_numeric($value) ? trim((string) $value) : '';
    if (preg_match('/^[1-9][0-9]*$/', $text) !== 1) throw new InvalidArgumentException('El identificador de ' . str_replace('_', ' ', $field) . ' no es válido.');
    return (int) $text;
  }

  public function detalle($id = null)
  {
    $this->can('bienes-consultar');
    $idBien = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idBien === false) { Flasher::error('El identificador del bien no es válido.'); Redirect::to('identificar'); return; }
    $bien = BienModel::porId((int) $idBien);
    if (!$bien) { Flasher::error('No encontramos el bien solicitado.'); Redirect::to('identificar'); return; }
    $this->setTitle('Detalle del bien');
    $codigoQr = [];
    if ($this->hasPermission('bienes-imprimir')) try { $codigoQr = !empty($bien['clave_interna']) ? BienModel::codigoQr((int) $idBien) : []; }
    catch (Throwable $e) { $codigoQr = []; Flasher::error('No fue posible generar el código QR. Revisa la URL base configurada para este entorno.'); }
    $this->renderInventory('detalle', ['bien' => $bien, 'revision_resumen' => RevisionModel::resumenBien((int) $idBien), 'codigo_qr' => $codigoQr, 'can_view_qr' => $this->hasPermission('bienes-imprimir')]);
  }

  public function codigo_barra($id = null)
  {
    $this->can('bienes-consultar');
    $this->can('bienes-imprimir');
    $idBien = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idBien === false) { Flasher::error('El identificador del bien no es válido.'); Redirect::to('identificar'); return; }
    $bien = BienModel::porId((int) $idBien);
    if (!$bien) { Flasher::error('No encontramos el bien solicitado.'); Redirect::to('identificar'); return; }
    try { $codigoQr = BienModel::codigoQr((int) $idBien); }
    catch (Throwable $e) { Flasher::error('No fue posible generar el código QR. Revisa la URL base configurada para este entorno.'); Redirect::to('bienes/detalle/' . (int) $idBien); return; }
    $this->setTitle('Código QR del bien');
    $this->renderInventory('codigo-qr', ['bien' => $bien, 'codigo_qr' => $codigoQr]);
  }

  /** Devuelve el QR del identificador existente para el modal del inventario. */
  public function codigo_qr($id = null)
  {
    try {
      $this->can('bienes-consultar');
      $this->can('bienes-imprimir');
      $idBien = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
      if ($idBien === false) { http_response_code(404); exit; }
      $codigoQr = BienModel::codigoQr((int) $idBien);
      if (!$codigoQr) { http_response_code(404); exit; }
      header('Content-Type: image/svg+xml; charset=utf-8');
      header('Cache-Control: private, max-age=300');
      echo $codigoQr['svg'];
      exit;
    } catch (Throwable $e) {
      http_response_code(404);
      exit;
    }
  }

  public function guardar($id = null)
  {
    $formId = (int) ($id ?? 0);
    $pdo = null;
    $transaccionAlta = false;
    try {
      $this->can($id ? 'bienes-actualizar' : 'bienes-crear');
      $errores = [];
      if (!Csrf::validate($_POST['csrf'] ?? '')) $errores[] = ['field' => 'csrf', 'message' => 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.'];
      foreach ([
        'numero_inventario' => 'Ingresa el número de inventario.',
        'nombre_bien' => 'El nombre del bien es obligatorio.',
        'id_activo_generico' => 'Selecciona un Activo genérico.',
        'id_grupo_activo' => 'Selecciona o agrega un Grupo del Activo.',
        'id_activo_especifico' => 'Selecciona o agrega un Activo específico.',
        'codigo_ua' => 'Ingresa y selecciona una Unidad Administrativa válida.'
      ] as $campo => $mensaje) {
        if (trim((string) ($_POST[$campo] ?? '')) === '') $errores[] = ['field' => $campo, 'message' => $mensaje];
      }
      if ($errores) {
        $this->guardarErroresFormulario($formId, $errores);
        throw new Exception('Completa los campos obligatorios del bien.');
      }
      if (empty($_POST['id_unidad'])) {
        $this->guardarErroresFormulario($formId, [['field' => 'codigo_ua', 'message' => 'Selecciona una coincidencia válida de la lista de Unidades Administrativas.']]);
        throw new Exception('Selecciona una coincidencia válida de la lista de Unidades Administrativas.');
      }
      $idFields = ['id_unidad', 'id_activo_generico', 'id_grupo_activo', 'id_activo_especifico', 'id_marca', 'id_modelo', 'id_material', 'id_color', 'id_estado_uso', 'id_ubicacion', 'id_resguardante'];
      $normalizedIds = [];
      foreach ($idFields as $field) {
        try {
          $normalizedIds[$field] = $this->nullableInt($_POST[$field] ?? null, $field);
        } catch (InvalidArgumentException $e) {
          $errores[] = ['field' => $field, 'message' => $e->getMessage()];
        }
      }
      if ($errores) {
        $this->guardarErroresFormulario($formId, $errores);
        throw new Exception('Revisa los identificadores seleccionados del bien.');
      }
      $bienAnterior = $id ? BienModel::porId((int) $id, false) : [];
      if ($id && !$bienAnterior) throw new Exception('El bien solicitado ya no existe.');
      if ($id && (int) ($normalizedIds['id_unidad'] ?? 0) !== (int) ($bienAnterior['id_unidad'] ?? 0)) {
        $this->guardarErroresFormulario($formId, [['field' => 'id_unidad', 'message' => 'La Unidad Administrativa no se modifica desde la edición del bien. Realiza un traspaso para cambiarla.']]);
        throw new Exception('La Unidad Administrativa solo puede cambiarse mediante un traspaso.');
      }
      $unidadSeleccionada = $normalizedIds['id_unidad'] ?? null;
      $unidad = $unidadSeleccionada ? CatalogoModel::unidadPorId((int) $unidadSeleccionada) : [];
      if (!$unidad || (int) ($unidad['id_unidad'] ?? 0) !== (int) $unidadSeleccionada) {
        $this->guardarErroresFormulario($formId, [['field' => 'codigo_ua', 'message' => 'Selecciona una Unidad Administrativa registrada.']]);
        throw new Exception('Selecciona una Unidad Administrativa registrada.');
      }
      $valorUnidad = trim((string) ($_POST['codigo_ua'] ?? ''));
      $normalizarUnidad = static fn(string $valor): string => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $valor)), 'UTF-8');
      $valorEsperado = trim((string) ($unidad['codigo_ua'] ?? '')) ?: trim((string) ($unidad['nombre'] ?? ''));
      if ($valorUnidad === '' || $normalizarUnidad($valorUnidad) !== $normalizarUnidad($valorEsperado)) {
        $this->guardarErroresFormulario($formId, [['field' => 'codigo_ua', 'message' => 'Selecciona la unidad administrativa desde la lista de coincidencias.']]);
        throw new Exception('Selecciona la unidad administrativa desde la lista de coincidencias.');
      }
      if (array_key_exists('activo', $unidad) && (int) $unidad['activo'] !== 1) {
        $this->guardarErroresFormulario($formId, [['field' => 'codigo_ua', 'message' => 'La Unidad Administrativa existe, pero está inactiva y no puede asignarse.']]);
        throw new Exception('La Unidad Administrativa existe, pero está inactiva y no puede asignarse.');
      }
      $_POST['id_unidad'] = (int) $unidad['id_unidad'];
      $nullable = ['nic_cea', 'id_marca', 'id_modelo', 'id_material', 'id_color', 'id_estado_uso', 'numero_serie', 'caracteristicas', 'observaciones', 'fecha_alta', 'fecha_adquisicion', 'fecha_elaboracion', 'valor', 'id_ubicacion', 'piso', 'seccion_ala', 'cubiculo'];
      $datos = [];
      foreach (array_merge(['numero_inventario', 'id_unidad', 'id_activo_generico', 'id_grupo_activo', 'id_activo_especifico'], $nullable) as $campo) {
        if (array_key_exists($campo, $normalizedIds)) {
          $datos[$campo] = $normalizedIds[$campo];
          continue;
        }
        $valor = isset($_POST[$campo]) ? trim((string) $_POST[$campo]) : null;
        $datos[$campo] = $valor === '' ? null : $valor;
      }
      $datos['id_unidad'] = (int) $unidad['id_unidad'];
      $datos['nombre_bien'] = trim($_POST['nombre_bien']);
      $caracteristicas = trim((string) ($datos['caracteristicas'] ?? ''));
      $datos['caracteristicas'] = $caracteristicas === '' ? 'S/C' : $caracteristicas;
      $observaciones = trim((string) ($_POST['observaciones'] ?? ''));
      $datos['observaciones'] = $observaciones === '' ? 'S/O' : $observaciones;
      if (!$id) $datos['activo'] = 1;
      if (BienModel::inventarioEnUso((string) $datos['numero_inventario'], $id ? (int) $id : null)) throw new Exception('El número de inventario de Control Interno ya está asignado a otro bien.');
      $resguardanteIdSeleccionado = $normalizedIds['id_resguardante'] ?? null;
      $cspSeleccionado = trim((string) ($_POST['csp'] ?? ''));
      if (!$id && !$resguardanteIdSeleccionado) {
        $this->guardarErroresFormulario($formId, [['field' => 'id_resguardante', 'message' => 'Selecciona un Resguardante inicial válido.']]);
        throw new Exception('Selecciona un Resguardante inicial válido antes de registrar el bien.');
      }
      if (!$id) {
        $resguardante = ResguardanteModel::porId($resguardanteIdSeleccionado);
        if (!$resguardante || (int) ($resguardante['activo'] ?? 0) !== 1) throw new Exception('Selecciona un Resguardante inicial válido.');
        if ($cspSeleccionado !== '' && (string) $resguardante['csp'] !== $cspSeleccionado) throw new Exception('El resguardante seleccionado ya no es válido.');
        if ((int) ($resguardante['id_unidad'] ?? 0) !== (int) $unidad['id_unidad']) throw new Exception('El resguardante seleccionado no pertenece a la Unidad Administrativa del bien.');
        $cspSeleccionado = (string) $resguardante['csp'];
      }
      $componentes = json_decode($_POST['componentes'] ?? '[]', true) ?: [];
      if (!is_array($componentes)) throw new Exception('Los componentes recibidos no son válidos.');
      if (!$id) {
        $pdo = Db::connect(true);
        if (!$pdo->inTransaction()) {
          $pdo->beginTransaction();
          $transaccionAlta = true;
        }
      }
      $bienId = BienModel::guardar($datos, $componentes, $id ? (int) $id : null, get_user() ?: null, $id ? null : (int) $resguardanteIdSeleccionado);
      $custodiaResultado = null;
      // La asignación inicial forma parte del alta. La edición de características
      // no debe modificar la custodia vigente.
      if (!$id) {
        $custodiaResultado = ResguardoModel::cambiarCustodia(
          $bienId,
          (int) $resguardanteIdSeleccionado,
          ['fecha_asignacion' => trim((string) ($_POST['fecha_asignacion'] ?? '')) ?: date('Y-m-d')],
          null,
          null,
          null,
          get_user() ?: null,
          $pdo
        );
      }
      $bienPosterior = BienModel::porId((int) $bienId, false);
      $operationId = !empty($custodiaResultado['id_movimiento']) ? 'resguardo-mov-' . (int) $custodiaResultado['id_movimiento'] : null;
      $this->auditBienGuardado($id ? 'UPDATE_ASSET' : 'CREATE_ASSET', (int) $bienId, $bienAnterior, $bienPosterior, $pdo, $id ? 'Se actualizaron los datos del bien.' : 'Se registró el bien ' . (string) ($bienPosterior['clave_interna'] ?? '') . '.', $operationId);
      if ($transaccionAlta && $pdo->inTransaction()) $pdo->commit();
      Flasher::success($id ? 'El bien fue actualizado correctamente.' : 'El bien fue guardado correctamente.');
      Redirect::to($id ? 'bienes' : 'bienes/detalle/' . $bienId);
    } catch (Exception $e) {
      if ($transaccionAlta && $pdo && $pdo->inTransaction()) $pdo->rollBack();
      if (empty($_SESSION['bien_form_old'])) {
        $oldPost = $_POST;
        unset($oldPost['csrf']);
        $_SESSION['bien_form_old'] = array_merge($oldPost, ['_form_id' => $formId]);
      }
      if (empty($_SESSION['bien_form_errors'])) {
        $mensaje = $e->getMessage();
        $campo = str_contains($mensaje, 'número de inventario') ? 'numero_inventario' : (str_contains(mb_strtolower($mensaje, 'UTF-8'), 'resguardante') ? 'id_resguardante' : null);
        $_SESSION['bien_form_errors'] = ['_form_id' => $formId, ['field' => $campo, 'message' => $mensaje]];
      }
      Flasher::error($e->getMessage());
      Redirect::back();
    }
  }

  private function guardarErroresFormulario(int $formId, array $errores): void
  {
    $_SESSION['bien_form_errors'] = array_merge(['_form_id' => $formId], $errores);
  }

  public function cambiar_estado($id = null)
  {
    try {
      if (!Csrf::validate($_GET['_t'] ?? '')) throw new Exception(get_bee_message(0));
      $bien = BienModel::porId((int) $id, false);
      if (!$bien) throw new Exception('El bien solicitado no existe.');
      $this->can((int) ($bien['activo'] ?? 0) === 1 ? 'bienes-desactivar' : 'bienes-activar');
      $anterior = $bien;
      if (!BienModel::cambiarEstado((int) $id, get_user() ?: null)) throw new Exception('No fue posible actualizar el estado del bien.');
      $posterior = BienModel::porId((int) $id, false);
      $accion = (int) ($posterior['activo'] ?? 0) === 1 ? 'ACTIVATE' : 'DEACTIVATE';
      $this->auditSafe(['accion' => $accion, 'modulo' => 'bienes', 'tabla_seccion' => 'bien', 'id_registro' => (string) $id, 'observaciones' => $accion === 'ACTIVATE' ? 'Bien activado.' : 'Bien desactivado.', 'valores_antes' => ['activo' => (int) ($anterior['activo'] ?? 0)], 'valores_despues' => ['activo' => (int) ($posterior['activo'] ?? 0)]]);
      Flasher::success('Estado del bien actualizado.');
    } catch (Exception $e) { Flasher::error($e->getMessage()); }
    Redirect::back();
  }

  private function auditBienGuardado(string $accion, int $id, array $antes, array $despues, ?PDO $pdo, string $observaciones, ?string $operationId = null): void
  {
    $diff = AuditLogger::diff($this->safeBienAuditFields($antes), $this->safeBienAuditFields($despues));
    if ($accion === 'UPDATE_ASSET' && $diff === []) return;
    if ($accion === 'UPDATE_ASSET' && array_keys($diff) === ['id_ubicacion']) { $accion = 'CHANGE_ASSET_LOCATION'; $observaciones = 'Se actualizó la ubicación del bien.'; }
    $evento = ['accion' => $accion, 'modulo' => 'bienes', 'tabla_seccion' => 'bien', 'id_registro' => (string) $id, 'observaciones' => $observaciones, 'valores_despues' => $this->safeBienAuditFields($despues)];
    if (in_array($accion, ['UPDATE_ASSET', 'CHANGE_ASSET_LOCATION'], true)) $evento['valores_antes'] = $this->safeBienAuditFields($antes);
    if ($operationId !== null) $evento['operation_id'] = $operationId;
    $this->auditSafe($evento, $pdo && $pdo->inTransaction() ? $pdo : null);
  }

  private function safeBienAuditFields(array $bien): array
  {
    $fields = [];
    foreach (['clave_interna','numero_inventario','nic_cea','nombre_bien','id_unidad','id_activo_generico','id_grupo_activo','id_activo_especifico','id_marca','id_modelo','id_material','id_color','id_estado_uso','id_ubicacion','numero_serie','caracteristicas','observaciones','fecha_alta','fecha_adquisicion','fecha_elaboracion','valor','piso','seccion_ala','cubiculo','activo'] as $campo) {
      if (array_key_exists($campo, $bien)) $fields[$campo] = $bien[$campo];
    }
    return $fields;
  }

  private function auditSafe(array $evento, ?PDO $pdo = null): void
  {
    try { AuditLogger::record($evento, $pdo); }
    catch (Throwable $auditError) {
      if (function_exists('logger')) logger('No fue posible registrar auditoría de bienes: ' . $auditError->getMessage(), 'error');
      if ($pdo && $pdo->inTransaction()) throw $auditError;
      throw new RuntimeException('La operación no pudo confirmarse como auditada. Verifica el registro de auditoría antes de continuar.', 0, $auditError);
    }
  }
}
