<?php

class resguardosController extends InventoryController implements ControllerInterface
{
  public function index()
  {
    $this->requirePermission('resguardos-consultar');
    $this->setTitle('Resguardos');
    $filtros = [
      'q' => trim((string) ($_GET['q'] ?? '')),
      'estado' => (string) ($_GET['estado'] ?? '1'),
      'id_resguardante' => (int) ($_GET['id_resguardante'] ?? 0),
      'unidad' => (int) ($_GET['unidad'] ?? 0),
      'csp' => trim((string) ($_GET['csp'] ?? '')),
      'bien' => trim((string) ($_GET['bien'] ?? '')),
      'clave' => trim((string) ($_GET['clave'] ?? '')),
    ];
    if (!in_array($filtros['estado'], ['0', '1', ''], true)) $filtros['estado'] = '1';
    $requestedPage = max(1, (int) ($_GET['page'] ?? 1));
    $total = 0;
    $initial = RecordPagination::normalizePage($requestedPage, 0);
    $custodias = ResguardoModel::listarCustodias($filtros, RecordPagination::PER_PAGE, $initial['offset'], $total);
    $pagination = RecordPagination::normalizePage($requestedPage, $total);
    if ($pagination['offset'] !== $initial['offset']) $custodias = ResguardoModel::listarCustodias($filtros, RecordPagination::PER_PAGE, $pagination['offset']);
    $pagination['links'] = RecordPagination::links($pagination['page'], $pagination['pages']);
    $resguardanteSeleccionado = $filtros['id_resguardante'] > 0 ? ResguardanteModel::porId($filtros['id_resguardante']) : [];
    $datos = [
      'resguardantes' => $custodias,
      'filtros' => $filtros,
      'unidades_filtro' => CatalogoModel::unidadesAdministrativas(),
      'resguardante_seleccionado' => $resguardanteSeleccionado,
      'pagination' => $pagination,
    ];
    if (($_GET['ajax'] ?? '') === '1') {
      header('X-Record-Pagination: ' . base64_encode(json_encode($pagination, JSON_UNESCAPED_UNICODE)));
      $this->renderInventory('resguardo-rows', $datos);
      return;
    }
    $this->renderInventory('index', $datos);
  }

  public function detalle($id = null)
  {
    $this->requirePermission('resguardos-consultar');
    $resguardoId = (int) ($_GET['resguardo'] ?? 0);
    $detalle = $resguardoId > 0
      ? ResguardoModel::detalleResguardo($resguardoId)
      : ResguardoModel::detalleResguardante((int) $id);
    if ($resguardoId > 0) $detalle['vista_resguardo_individual'] = true;
    if (!$detalle) { Flasher::error('El resguardante solicitado no existe.'); Redirect::to('resguardos'); }
    $detalle['bienes_asignados'] = count($detalle['asignaciones']);
    $this->setTitle('Detalle de resguardo');
    $this->renderInventory('detalle', ['resguardo' => $detalle]);
  }

  /** Compatibilidad con enlaces anteriores: toda reasignación ahora inicia un expediente. */
  public function cambiar_resguardante($id = null)
  {
    $this->can('traspasos-crear');
    $bien = BienModel::porId((int) $id, false);
    if (!$bien) { Flasher::error('El bien solicitado no existe.'); Redirect::to('bienes'); }
    Flasher::info('El cambio de responsable se registra mediante un expediente de traspaso.');
    Redirect::to('traspasos/crear?bien_id=' . (int) $id);
  }

  public function tarjeta($id = null) { $this->documento('tarjeta', $id); }
  public function resguardo_equipo($id = null) { $this->documento('resguardo', $id); }
  public function baja_resguardante($id = null) { $this->documento('baja', $id); }

  private function documento(string $tipo, $id): void
  {
    $this->requirePermission('documentos-consultar');
    $this->setTitle(ucfirst($tipo) . ' de resguardo');
    $bienId = $id ?: ($_GET['id'] ?? null);
    $this->renderInventory($tipo, ['tipo' => $tipo, 'bien' => $bienId ? BienModel::porId((int) $bienId) : [], 'bienes' => BienModel::buscar(['activo' => 1])]);
  }
}
