<?php

/** Panel operativo común para todos los usuarios con permiso de Inicio. */
class inicioController extends InventoryController implements ControllerInterface
{
  public function buscar_bienes(): void
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $user = $this->requireActiveAccount();
      if (!$this->hasPermission('bienes-consultar', $user)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para consultar bienes.'], JSON_UNESCAPED_UNICODE);
        return;
      }
      $termino = preg_replace('/\s+/u', ' ', trim((string) ($_GET['q'] ?? ''))) ?? '';
      $bienes = BienModel::buscar(['q' => $termino, 'activo' => 1], 5);
      echo json_encode(['success' => true, 'results' => $bienes, 'query' => $termino], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'message' => 'No fue posible consultar los bienes.'], JSON_UNESCAPED_UNICODE);
    }
  }

  public function index(): void
  {
    $this->requirePermission('inicio-consultar');
    $user = $this->requireActiveAccount();

    $canViewGoods = $this->hasPermission('bienes-consultar', $user);
    $canViewTransfers = $this->hasPermission('traspasos-consultar', $user);
    $canViewCustodies = $this->hasPermission('resguardos-consultar', $user);
    $isAdminSupervisor = $this->hasPermission('admin-access', $user);
    $canViewMovements = $this->hasPermission('movimientos-consultar', $user);
    $isCapturista = !$isAdminSupervisor && (
      $this->hasPermission('bienes-crear', $user) ||
      $this->hasPermission('traspasos-crear', $user) ||
      $this->hasPermission('traspasos-subir-documento', $user)
    );
    $isConsultor = !$isAdminSupervisor && !$isCapturista;

    $summary = ['total' => 0, 'activos' => 0, 'inactivos' => 0, 'con_resguardante' => 0, 'sin_resguardante' => 0];
    $recentGoods = [];
    if ($canViewGoods) {
      $summary = BienModel::resumenInicio();
      $recentGoods = BienModel::recientes(5);
    }

    $transferSummary = ['total' => 0, 'pendientes_validacion' => 0, 'validados' => 0, 'rechazados' => 0];
    if ($canViewTransfers) {
      $transferSummary = [
        'total' => TraspasoModel::contar(),
        'pendientes_validacion' => TraspasoModel::contar(['estado' => 'PENDIENTE_VALIDACION']),
        'validados' => TraspasoModel::contar(['estado' => 'VALIDADO']),
        'rechazados' => TraspasoModel::contar(['estado' => 'RECHAZADO']),
      ];
    }

    $documentSummary = ['pendientes_validacion' => 0, 'rechazadas' => 0, 'oficios_pendientes' => 0, 'atencion_total' => 0, 'items' => []];
    if ($this->hasPermission('documentos-consultar', $user)) $documentSummary = DocumentosPendientesModel::resumenInicio(10, $isCapturista ? (int) $user['id'] : null);

    $capturistaSummary = ['mis_bienes' => 0, 'pendientes' => 0, 'rechazadas' => 0, 'traspasos_proceso' => 0];
    $capturistaActivities = [];
    if ($isCapturista) {
      $capturistaSummary['mis_bienes'] = AuditLogModel::contarAccionUsuario((int) $user['id'], 'CREATE_ASSET');
      $capturistaSummary['pendientes'] = (int) $documentSummary['pendientes_validacion'];
      $capturistaSummary['rechazadas'] = (int) ($documentSummary['rechazadas'] ?? 0);
      $capturistaSummary['traspasos_proceso'] = TraspasoModel::contarPropiosEnProceso((int) $user['id']);
      $capturistaActivities = AuditLogModel::actividadesUsuario((int) $user['id'], 5);
    }

    $recentMovements = [];
    if ($canViewMovements && $isAdminSupervisor) {
      // El servicio obtiene un conjunto acotado de candidatos, agrupa y
      // normaliza primero, y aplica el límite final de cinco después.
      $recentMovements = ResguardoModel::movimientosInicio(5);
      foreach ($recentMovements as &$movement) {
        $movement['tipo_label'] = $movement['tipo_inicio'] ?? 'Movimiento de bien';
        $movement['detalle_url'] = !empty($movement['id_traspaso']) && $this->hasPermission('traspasos-consultar', $user)
          ? get_base_url() . 'traspasos/detalle/' . (int) $movement['id_traspaso']
          : ($canViewGoods ? get_base_url() . 'bienes/detalle/' . (int) ($movement['id_bien'] ?? 0) : null);
      }
      unset($movement);
    }

    $consultorSummary = ['bienes_activos' => null, 'movimientos_recientes' => null, 'resguardantes_vigentes' => null];
    $consultorBienes = [];
    if ($isConsultor) {
      $consultorSummary = [
        'bienes_activos' => $canViewGoods ? (int) ($summary['activos'] ?? 0) : null,
        'unidades_activas' => $canViewGoods ? BienModel::contarUnidadesConBienActivo() : null,
        'resguardantes_vigentes' => $canViewCustodies ? ResguardanteModel::contarVigentesConBienActivo() : null,
      ];
      if ($canViewGoods) $consultorBienes = BienModel::buscar(['activo' => 1], 5);
    }

    $this->setTitle('Inicio');
    $this->renderInventory('inicio', [
      'inicio_summary' => $summary,
      'inicio_recent_goods' => $recentGoods,
      'inicio_transfer_summary' => $transferSummary,
      'inicio_recent_movements' => $recentMovements,
      'inicio_can_view_goods' => $canViewGoods,
      'inicio_can_view_transfers' => $canViewTransfers,
      'inicio_can_view_custodies' => $canViewCustodies,
      'inicio_is_admin_supervisor' => $isAdminSupervisor,
      'inicio_is_capturista' => $isCapturista,
      'inicio_is_consultor' => $isConsultor,
      'inicio_consultor_summary' => $consultorSummary,
      'inicio_consultor_bienes' => $consultorBienes,
      'inicio_capturista_summary' => $capturistaSummary,
      'inicio_capturista_documents' => $documentSummary['items'],
      'inicio_capturista_activities' => $capturistaActivities,
      'inicio_document_summary' => $documentSummary,
      'inicio_can_view_movements' => $canViewMovements,
      'inicio_can_create_goods' => $this->hasPermission('bienes-crear', $user),
      'inicio_can_create_transfers' => $this->hasPermission('traspasos-crear', $user),
      'inicio_can_access_documents' => $this->hasPermission('documentos-consultar', $user),
      'inicio_can_upload_documents' => $this->hasPermission('traspasos-subir-documento', $user),
    ]);
  }
}
