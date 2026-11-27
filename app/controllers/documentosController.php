<?php

/** Centro de consulta documental del inventario. */
class documentosController extends InventoryController implements ControllerInterface
{
  private const PENDING_PER_PAGE = 20;
  private const ARCHIVE_PER_PAGE = 20;

  public function index()
  {
    $this->setTitle('Centro documental');
    $requestedTab = (string) ($_GET['tab'] ?? 'pendientes');
    if ($requestedTab === 'reportes') {
      $this->requirePermission('reportes-exportar');
      $legacyQuery = $_GET;
      unset($legacyQuery['tab']);
      $target = get_base_url() . 'reportes';
      if ($legacyQuery) $target .= '?' . http_build_query($legacyQuery);
      header('Location: ' . $target, true, 302);
      exit;
    }
    $this->requirePermission('documentos-consultar');
    $viewer = $this->requireActiveAccount();
    // La antigua vista de documentación actual se integra en Archivo. Los
    // marcadores externos se conservan mediante una redirección explícita.
    if ($requestedTab === 'documentacion') {
      $legacyQuery = $_GET;
      $legacyQuery['tab'] = 'archivo';
      if (filter_var($legacyQuery['bien'] ?? null, FILTER_VALIDATE_INT)) $legacyQuery['abrir_bien'] = (int) $legacyQuery['bien'];
      unset($legacyQuery['bien']);
      header('Location: ' . get_base_url() . 'documentos/?' . http_build_query($legacyQuery), true, 302);
      exit;
    }
    $allowedTabs = ['pendientes', 'archivo'];
    if (!in_array($requestedTab, $allowedTabs, true)) $requestedTab = 'pendientes';
    $archiveFilters = [
      'q' => trim((string) ($_GET['aq'] ?? '')),
      'archivo_unificado' => true,
      // Un valor vacío no debe convertirse en 0: BienModel interpreta 0
      // como una condición SQL y por eso Archivo quedaba sin resultados.
      'unidad' => filter_var($_GET['a_unidad'] ?? null, FILTER_VALIDATE_INT) ?: '',
      'resguardante' => filter_var($_GET['a_resguardante'] ?? null, FILTER_VALIDATE_INT) ?: '',
      'id_bien' => filter_var($_GET['abrir_bien'] ?? null, FILTER_VALIDATE_INT) ?: '',
      'situaciones' => array_values(array_filter((array) ($_GET['situacion'] ?? []), static fn($value): bool => in_array(strtoupper((string) $value), ['VIGENTE', 'PROCESO', 'HISTORIAL'], true))),
    ];
    $archiveTotal = 0;
    $archivePagination = RecordPagination::normalizePage((int) ($_GET['pagina'] ?? 1), 0, self::ARCHIVE_PER_PAGE);
    // Esta es la única lista de bienes que llega a Archivo: 20 por página.
    // Pendientes se calcula por expedientes documentales y no depende de ella.
    $bienes = BienModel::buscar($archiveFilters, self::ARCHIVE_PER_PAGE, 0, $archiveTotal);
    $archivePagination = RecordPagination::normalizePage((int) ($_GET['pagina'] ?? 1), $archiveTotal, self::ARCHIVE_PER_PAGE);
    if ($archivePagination['offset'] > 0) {
      $bienes = BienModel::buscar($archiveFilters, self::ARCHIVE_PER_PAGE, $archivePagination['offset']);
    }
    $archivePagination['links'] = RecordPagination::links($archivePagination['page'], $archivePagination['pages']);
    // Se conservan a_unidad y a_resguardante para que los enlaces antiguos no
    // fallen, aunque ya no se muestran como filtros separados en Archivo.
    $transferRows = TraspasoModel::query("SELECT t.id_traspaso,t.folio,t.tipo,t.estado,t.fecha_creacion,t.id_usuario_creador,t.id_unidad_origen,t.id_unidad_destino,t.id_resguardante_destino,uo.nombre AS unidad_origen_nombre,uo.codigo_ua AS unidad_origen_codigo,ud.nombre AS unidad_destino_nombre,ud.codigo_ua AS unidad_destino_codigo,CONCAT_WS(' ',rd.nombre,rd.apellido_paterno,NULLIF(rd.apellido_materno,'')) AS resguardante_destino_nombre FROM traspaso t LEFT JOIN unidad_administrativa uo ON uo.id_unidad=t.id_unidad_origen LEFT JOIN unidad_administrativa ud ON ud.id_unidad=t.id_unidad_destino LEFT JOIN resguardante rd ON rd.id_resguardante=t.id_resguardante_destino ORDER BY t.id_traspaso DESC") ?: [];
    $transferBienRows = TraspasoModel::query("SELECT tb.id_traspaso,b.id_bien,b.clave_interna,b.numero_inventario,b.nombre_bien FROM traspaso_bien tb JOIN bien b ON b.id_bien=tb.id_bien ORDER BY tb.id_traspaso") ?: [];
    $currentCustodyRows = TraspasoModel::query("SELECT r.id_bien,tb.id_traspaso FROM resguardo r JOIN traspaso_bien tb ON tb.id_resguardo_destino=r.id_resguardo AND tb.id_bien=r.id_bien WHERE r.activo=1") ?: [];
    $transferBienDetails = [];
    foreach ($transferBienRows as $transferBienRow) {
      $transferBienDetails[(int) $transferBienRow['id_traspaso']][] = [
        'id_bien' => (int) $transferBienRow['id_bien'],
        'clave_interna' => $transferBienRow['clave_interna'] ?? null,
        'numero_inventario' => $transferBienRow['numero_inventario'] ?? null,
        'nombre_bien' => $transferBienRow['nombre_bien'] ?? null,
      ];
    }
    $currentTransferByBien = [];
    foreach ($currentCustodyRows as $currentCustody) $currentTransferByBien[(int) $currentCustody['id_bien']] = (int) $currentCustody['id_traspaso'];
    $documentRows = TraspasoModel::query("SELECT d.id_traspaso_documento,d.id_traspaso,d.id_bien,d.tipo_documento,d.nombre_original,d.version,d.fecha_carga,d.id_usuario_carga,d.id_documento_anterior,t.folio,t.tipo AS tipo_traspaso,t.id_usuario_creador,t.estado,t.motivo_rechazo,t.fecha_creacion,tb.id_resguardante_origen,b.clave_interna,b.numero_inventario,b.nombre_bien,ucre.nombre AS responsable_nombre,ucre.username AS responsable_username FROM traspaso_documento d JOIN traspaso t ON t.id_traspaso=d.id_traspaso LEFT JOIN traspaso_bien tb ON tb.id_traspaso=d.id_traspaso AND tb.id_bien=d.id_bien LEFT JOIN bien b ON b.id_bien=d.id_bien LEFT JOIN bee_users ucre ON ucre.id=t.id_usuario_creador ORDER BY d.id_traspaso_documento DESC") ?: [];
    $eventRows = TraspasoModel::query("SELECT e.id_traspaso_evento,e.id_traspaso,e.tipo_evento,e.metadatos,e.fecha_evento,e.motivo,u.username FROM traspaso_evento e LEFT JOIN bee_users u ON u.id=e.id_usuario WHERE e.tipo_evento IN ('CARGA_DOCUMENTO_FIRMADO','VALIDACION_EVIDENCIA','RECHAZO_EVIDENCIA') ORDER BY e.id_traspaso_evento ASC") ?: [];

    $currentEvidence = [];
    $evidenceHistory = [];
    $evidenceDocumentIds = [];
    $allTransferDocuments = [];
    foreach ($documentRows as $documentRow) $allTransferDocuments[(int) $documentRow['id_traspaso']][] = $documentRow;
    foreach ($eventRows as $event) {
      $meta = json_decode((string) ($event['metadatos'] ?? ''), true) ?: [];
      $origin = (int) ($meta['documento_origen'] ?? 0);
      $evidence = (int) ($meta['documento'] ?? 0);
      if ($event['tipo_evento'] === 'CARGA_DOCUMENTO_FIRMADO' && $origin > 0 && $evidence > 0) {
        if (!empty($evidenceHistory[$origin])) $evidenceHistory[$origin][array_key_last($evidenceHistory[$origin])]['state'] = 'REEMPLAZADA';
        $evidenceHistory[$origin][$evidence] = ['id' => $evidence, 'state' => 'PENDIENTE', 'date' => $event['fecha_evento'] ?? null, 'user' => $event['username'] ?? null, 'reason' => null];
        $currentEvidence[$origin] = ['id' => $evidence, 'evidence_state' => 'PENDIENTE', 'date' => $event['fecha_evento'] ?? null, 'reason' => null];
        $evidenceDocumentIds[$evidence] = true;
        continue;
      }
      $decisionEvidence = (int) ($meta['documento_evidencia'] ?? 0);
      if ($origin > 0 && $decisionEvidence > 0 && isset($currentEvidence[$origin]) && (int) $currentEvidence[$origin]['id'] === $decisionEvidence) {
        $currentEvidence[$origin]['evidence_state'] = $event['tipo_evento'] === 'VALIDACION_EVIDENCIA' ? 'VALIDADO' : 'RECHAZADO';
        $currentEvidence[$origin]['date'] = $event['fecha_evento'] ?? $currentEvidence[$origin]['date'];
        $currentEvidence[$origin]['reason'] = $event['motivo'] ?? null;
        if (isset($evidenceHistory[$origin][$decisionEvidence])) {
          $evidenceHistory[$origin][$decisionEvidence]['state'] = $currentEvidence[$origin]['evidence_state'];
          $evidenceHistory[$origin][$decisionEvidence]['date'] = $event['fecha_evento'] ?? $evidenceHistory[$origin][$decisionEvidence]['date'];
          $evidenceHistory[$origin][$decisionEvidence]['user'] = $event['username'] ?? $evidenceHistory[$origin][$decisionEvidence]['user'];
          $evidenceHistory[$origin][$decisionEvidence]['reason'] = $event['motivo'] ?? null;
        }
      }
    }
    // La relación evidencia-origen vive en los eventos. Enriquecemos el historial
    // solamente para consulta: nunca exponemos la ruta interna del archivo.
    $documentRowsById = [];
    foreach ($documentRows as $documentRow) $documentRowsById[(int) $documentRow['id_traspaso_documento']] = $documentRow;
    foreach ($evidenceHistory as &$historyByOrigin) {
      foreach ($historyByOrigin as &$historyEvidence) {
        $evidenceFile = $documentRowsById[(int) $historyEvidence['id']] ?? null;
        if (!$evidenceFile) continue;
        $historyEvidence['nombre_original'] = $evidenceFile['nombre_original'] ?? 'Evidencia firmada';
        $historyEvidence['fecha_carga'] = $evidenceFile['fecha_carga'] ?? null;
      }
      unset($historyEvidence);
    }
    unset($historyByOrigin);

    $latest = [];
    $documentVersionCounts = [];
    foreach ($documentRows as $document) {
      if (isset($evidenceDocumentIds[(int) $document['id_traspaso_documento']])) continue;
      $key = (int) $document['id_traspaso'] . '|' . (int) ($document['id_bien'] ?? 0) . '|' . (string) $document['tipo_documento'];
      $documentVersionCounts[$key] = ($documentVersionCounts[$key] ?? 0) + 1;
      if (!isset($latest[$key]) || (int) ($document['version'] ?? 0) > (int) ($latest[$key]['version'] ?? 0) || ((int) ($document['version'] ?? 0) === (int) ($latest[$key]['version'] ?? 0) && (int) $document['id_traspaso_documento'] > (int) $latest[$key]['id_traspaso_documento'])) $latest[$key] = $document;
    }

    $requiredTypes = ArchivoDocumentalService::tiposDocumentosArchivo();
    $byTransfer = [];
    $transferBienIds = [];
    $documentosVigentes = 0; $documentosValidados = 0; $pendientesEvidencia = 0; $pendientesValidacion = 0; $rechazados = 0; $oficiosPendientes = 0; $oficiosRechazados = 0;
    foreach ($latest as &$document) {
      $type = (string) $document['tipo_documento'];
      $requiresEvidence = in_array($type, $requiredTypes, true) && ($type !== 'BAJA_RESGUARDANTE' || !empty($document['id_resguardante_origen']));
      $originId = (int) $document['id_traspaso_documento'];
      $state = $currentEvidence[$originId]['evidence_state'] ?? 'SIN_EVIDENCIA';
      // Un expediente COMPLETADO ya pasó la validación de su última
      // evidencia obligatoria. Si por datos históricos no existe el evento
      // de validación asociado, no debe volver a mostrarse como pendiente en
      // Archivo. Se conserva un rechazo explícito para no ocultar una
      // inconsistencia que requiera atención.
      if ((string) ($document['estado'] ?? '') === 'COMPLETADO' && $requiresEvidence && $state !== 'RECHAZADO') {
        $state = 'VALIDADO';
      }
      $document['evidence_required'] = $requiresEvidence;
      $document['evidence_state'] = $state;
      $document['evidence_date'] = $currentEvidence[$originId]['date'] ?? null;
      $document['evidence_reason'] = $currentEvidence[$originId]['reason'] ?? null;
      // La cola operativa necesita abrir la evidencia vigente en consulta, no
      // el PDF generado que le dio origen. Si aún no hay evidencia, conserva 0.
      $document['evidence_document_id'] = (int) ($currentEvidence[$originId]['id'] ?? 0);
      $document['queue_kind'] = $type === 'OFICIO_AUTORIZACION' ? 'OFICIO' : 'EVIDENCIA';
      $document['es_responsable'] = (int) ($document['id_usuario_creador'] ?? 0) === (int) ($viewer['id'] ?? 0)
        || (strtolower(trim((string) ($document['responsable_username'] ?? ''))) !== ''
          && strtolower(trim((string) ($document['responsable_username'] ?? ''))) === strtolower(trim((string) ($viewer['username'] ?? ''))));
      $document['bienes_asociados'] = $type === 'OFICIO_AUTORIZACION' ? ($transferBienDetails[(int) $document['id_traspaso']] ?? []) : [];
      $document['previous_versions'] = max(0, (int) ($documentVersionCounts[(int) $document['id_traspaso'] . '|' . (int) ($document['id_bien'] ?? 0) . '|' . $type] ?? 1) - 1);
      $document['current_bien_document'] = (int) ($document['id_bien'] ?? 0) > 0 && (int) ($currentTransferByBien[(int) $document['id_bien']] ?? 0) === (int) $document['id_traspaso'];
      $document['traspaso_folio'] = (string) ($document['folio'] ?? '');
      $document['category'] = $type === 'OFICIO_AUTORIZACION' ? 'OFICIO' : (in_array($type, $requiredTypes, true) ? 'RESGUARDO' : 'TRASPASO');
      if ($type === 'OFICIO_AUTORIZACION') {
        $document['display_state'] = (string) $document['estado'] === 'RECHAZADO' ? 'RECHAZADO' : (in_array((string) $document['estado'], ['PENDIENTE_VALIDACION', 'CREADO', 'PENDIENTE_AUTORIZACION'], true) ? 'PENDIENTE' : 'VALIDADO');
        $document['evidence_state'] = $document['display_state'];
        $document['evidence_date'] = $document['fecha_carga'] ?? null;
        $document['evidence_reason'] = $document['motivo_rechazo'] ?? null;
      } else {
        $document['display_state'] = $state;
      }
      $document['display_state_label'] = $document['display_state'] === 'SIN_EVIDENCIA' && $requiresEvidence ? 'Falta evidencia' : (['SIN_EVIDENCIA' => 'Sin evidencia', 'PENDIENTE' => 'Pendiente de validación', 'VALIDADO' => 'Validado', 'RECHAZADO' => 'Evidencia rechazada'][$document['display_state']] ?? 'Estado no disponible');
      $document['context_anchor'] = $type === 'OFICIO_AUTORIZACION' ? 'autorizacion-externa' : 'documento-' . (int) ($document['id_bien'] ?? 0) . '-' . $type;
      $documentosVigentes++;
      $byTransfer[(int) $document['id_traspaso']][] = $document;
      if ((int) ($document['id_bien'] ?? 0) > 0) $transferBienIds[(int) $document['id_traspaso']][(int) $document['id_bien']] = true;
    }
    unset($document);

    // Vista de expedientes: una fila por traspaso, independiente de la vista por bien.
    $expedientesTraspaso = [];
    $finalizacionPendientes = [];
    $evidencias = [];
    $transferBienLabels = [];
    foreach ($transferBienRows as $transferBien) $transferBienLabels[(int) $transferBien['id_traspaso']][(int) $transferBien['id_bien']] = trim((string) $transferBien['clave_interna'] . ' · ' . (string) $transferBien['nombre_bien']);
    foreach ($transferRows as $transferRow) {
      $transferId = (int) $transferRow['id_traspaso'];
      $transferDocuments = $byTransfer[$transferId] ?? [];
      $required = $validated = $pending = $missing = $rejected = 0;
      $bienLabels = $transferBienLabels[$transferId] ?? [];
      foreach ($transferDocuments as $document) {
        if ((int) ($document['id_bien'] ?? 0) > 0) $bienLabels[(int) $document['id_bien']] = trim(($document['clave_interna'] ?? '') . ' · ' . ($document['nombre_bien'] ?? ''));
        if (!$document['evidence_required']) continue;
        $required++;
        if ($document['evidence_state'] === 'VALIDADO') $validated++;
        elseif ($document['evidence_state'] === 'PENDIENTE') $pending++;
        elseif ($document['evidence_state'] === 'RECHAZADO') $rejected++;
        else $missing++;
        $evidencias[] = $document;
      }
      $documental = $rejected > 0 || $missing > 0 ? 'REQUIERE_ATENCION' : ($pending > 0 ? 'PENDIENTE' : 'COMPLETO');
      $finalizacionPendiente = (string)($transferRow['estado'] ?? '') === 'VALIDADO' && $documental === 'COMPLETO';
      if ($finalizacionPendiente) $finalizacionPendientes[] = ['id_traspaso'=>$transferId,'folio'=>(string)($transferRow['folio']??''),'fecha'=>$transferRow['fecha_creacion']??null,'bienes'=>array_values($bienLabels)];
      $expedientesTraspaso[] = [
        'id_traspaso' => (int) $transferId,
        'folio' => (string) ($transferRow['folio'] ?? ''),
        'tipo' => (string) ($transferRow['tipo'] ?? ''),
        'estado' => (string) ($transferRow['estado'] ?? ''),
        'fecha' => $transferRow['fecha_creacion'] ?? null,
        'bienes' => array_values($bienLabels),
        'documentos' => $transferDocuments,
        'documentos_historicos' => $allTransferDocuments[$transferId] ?? $transferDocuments,
        'evidencias_requeridas' => $required,
        'evidencias_validadas' => $validated,
        'estado_documental' => $documental,
        'estado_documental_label' => ['REQUIERE_ATENCION' => 'Requiere atención', 'PENDIENTE' => 'Pendiente', 'COMPLETO' => 'Completo'][$documental],
        'finalizacion_pendiente' => $finalizacionPendiente,
      ];
    }
    usort($expedientesTraspaso, static fn(array $a, array $b): int => $b['id_traspaso'] <=> $a['id_traspaso']);
    foreach ($latest as $document) {
      if (($document['queue_kind'] ?? '') === 'OFICIO' && in_array((string) ($document['display_state'] ?? ''), ['PENDIENTE', 'RECHAZADO'], true)) $evidencias[] = $document;
    }
    $evidencias = array_values(array_filter($evidencias, static fn(array $document): bool => (string)($document['estado']??'') !== 'CANCELADO' && in_array((string) ($document['evidence_state'] ?? $document['display_state'] ?? ''), ['SIN_EVIDENCIA', 'PENDIENTE', 'RECHAZADO'], true)));
    $scopeToCurrentUser = ($_GET['usuario_alcance'] ?? '') === 'me';
    if ($scopeToCurrentUser) {
      $currentUser = $this->requireActiveAccount();
      $currentUserId = (int) $currentUser['id'];
      $evidencias = array_values(array_filter($evidencias, static function (array $document) use ($currentUserId, $documentRowsById, $currentEvidence): bool {
        $sourceId = (int) ($document['id_traspaso_documento'] ?? 0);
        $evidenceId = (int) ($currentEvidence[$sourceId]['id'] ?? 0);
        return (int) ($document['id_usuario_creador'] ?? 0) === $currentUserId
          || (int) ($document['id_usuario_carga'] ?? 0) === $currentUserId
          || (int) ($documentRowsById[$evidenceId]['id_usuario_carga'] ?? 0) === $currentUserId;
      }));
    }
    // Los contadores deben representar exactamente la cola visible. Antes se
    // incrementaban al recorrer documentos vigentes, antes de excluir los
    // expedientes CANCELADOS; eso dejaba pendientes fantasma en el resumen.
    $pendientesEvidencia = 0; $pendientesValidacion = 0; $rechazados = 0; $oficiosPendientes = 0; $oficiosRechazados = 0;
    foreach ($evidencias as $pendingDocument) {
      $pendingState = (string) ($pendingDocument['evidence_state'] ?? $pendingDocument['display_state'] ?? '');
      $isOffice = ($pendingDocument['queue_kind'] ?? '') === 'OFICIO';
      if ($isOffice) {
        if ($pendingState === 'PENDIENTE') $oficiosPendientes++;
        if ($pendingState === 'RECHAZADO') $oficiosRechazados++;
      } elseif ($pendingState === 'SIN_EVIDENCIA') $pendientesEvidencia++;
      elseif ($pendingState === 'PENDIENTE') $pendientesValidacion++;
      elseif ($pendingState === 'RECHAZADO') $rechazados++;
    }
    usort($evidencias, static function (array $a, array $b): int {
      $rank = ['RECHAZADO' => 1, 'SIN_EVIDENCIA' => 2, 'PENDIENTE' => 3, 'VALIDADO' => 4];
      $stateOrder = ($rank[$a['evidence_state']] ?? 9) <=> ($rank[$b['evidence_state']] ?? 9);
      if ($stateOrder !== 0) return $stateOrder;
      $dateOrder = strcmp((string) ($b['evidence_date'] ?? $b['fecha_carga'] ?? ''), (string) ($a['evidence_date'] ?? $a['fecha_carga'] ?? ''));
      if ($dateOrder !== 0) return $dateOrder;
      return (int) ($b['id_traspaso_documento'] ?? 0) <=> (int) ($a['id_traspaso_documento'] ?? 0);
    });
    $pendingFilter = strtoupper((string) ($_GET['pendiente_estado'] ?? 'ATENCION'));
    if (!in_array($pendingFilter, ['ATENCION', 'SIN_EVIDENCIA', 'PENDIENTE', 'RECHAZADO', 'VALIDACION'], true)) $pendingFilter = 'ATENCION';
    $pendingMatchesFilter = static function (array $document) use ($pendingFilter): bool {
      $state = (string) ($document['evidence_state'] ?? $document['display_state'] ?? '');
      $kind = (string) ($document['queue_kind'] ?? 'EVIDENCIA');
      return $pendingFilter === 'ATENCION'
        ? in_array($state, ['SIN_EVIDENCIA', 'PENDIENTE', 'RECHAZADO'], true)
        : ($pendingFilter === 'VALIDACION'
          ? $kind === 'OFICIO' && $state === 'PENDIENTE'
          : ($pendingFilter === 'PENDIENTE' ? $kind !== 'OFICIO' && $state === 'PENDIENTE' : $state === $pendingFilter));
    };
    $pendingRows = array_values(array_filter($evidencias, $pendingMatchesFilter));
    $pendingRequestedPage = max(1, (int) ($_GET['pagina'] ?? 1));
    $pendingPagination = RecordPagination::normalizePage($pendingRequestedPage, count($pendingRows), self::PENDING_PER_PAGE);
    $pendingPagination['links'] = RecordPagination::links($pendingPagination['page'], $pendingPagination['pages']);
    $pendingPagination['entity_label'] = 'pendientes';
    $pendingPagination['url_base'] = get_base_url() . 'documentos/?tab=pendientes' . ($pendingFilter !== 'ATENCION' ? '&pendiente_estado=' . rawurlencode($pendingFilter) : '');
    $pendingEvidencias = array_slice($pendingRows, $pendingPagination['offset'], self::PENDING_PER_PAGE);
    $bienCatalog = [];
    foreach ($bienes as $bien) $bienCatalog[(int) $bien['id_bien']] = $bien;
    $transferDocumentStatus = [];
    foreach ($expedientesTraspaso as $transferSummary) $transferDocumentStatus[(int) $transferSummary['id_traspaso']] = (string) ($transferSummary['estado_documental_label'] ?? 'Sin documentos');
    $archiveBienes = [];
    $archiveIndex = [];
    // Archivo también debe permitir consultar bienes sin traspasos ni
    // resguardo vigente; por eso se inicializa con la página solicitada.
    foreach ($bienes as $bien) {
      $bienId = (int) $bien['id_bien'];
      $archiveIndex[$bienId] = [
        'id_bien' => $bienId,
        'clave_interna' => $bien['clave_interna'] ?? null,
        'numero_inventario' => $bien['numero_inventario'] ?? null,
        'numero_serie' => $bien['numero_serie'] ?? null,
        'nombre_bien' => $bien['nombre_bien'] ?? null,
        'resguardante_nombre' => $bien['resguardante_nombre'] ?? null,
        'resguardante_csp' => $bien['resguardante_csp'] ?? null,
        'unidad_nombre' => $bien['unidad_nombre'] ?? null,
        'codigo_ua' => $bien['codigo_ua'] ?? null,
        'traspaso_activo' => null,
        'expedientes' => [],
      ];
    }
    $latestIds = [];
    foreach ($latest as $latestDocument) {
      $latestKey = (int) $latestDocument['id_traspaso'] . '|' . (int) ($latestDocument['id_bien'] ?? 0) . '|' . (string) $latestDocument['tipo_documento'];
      $latestIds[$latestKey] = (int) $latestDocument['id_traspaso_documento'];
    }
    foreach ($transferRows as $transferRow) {
      $transferId = (int) $transferRow['id_traspaso'];
      $transferBienIdsForArchive = [];
      foreach ($transferBienRows as $transferBien) if ((int) $transferBien['id_traspaso'] === $transferId) $transferBienIdsForArchive[(int) $transferBien['id_bien']] = true;
      foreach (array_keys($transferBienIdsForArchive) as $bienId) {
        if (!isset($bienCatalog[$bienId])) continue;
        $bien = $bienCatalog[$bienId] ?? ['id_bien' => $bienId, 'clave_interna' => 'Sin clave', 'nombre_bien' => 'Bien no disponible'];
        $archiveIndex[$bienId] ??= ['id_bien' => $bienId, 'clave_interna' => $bien['clave_interna'] ?? null, 'numero_inventario' => $bien['numero_inventario'] ?? null, 'numero_serie' => $bien['numero_serie'] ?? null, 'nombre_bien' => $bien['nombre_bien'] ?? null, 'resguardante_nombre' => $bien['resguardante_nombre'] ?? null, 'unidad_nombre' => $bien['unidad_nombre'] ?? null, 'codigo_ua' => $bien['codigo_ua'] ?? null, 'traspaso_activo' => null, 'expedientes' => []];
        if (ArchivoDocumentalService::traspasoAbierto((string) ($transferRow['estado'] ?? '')) && empty($archiveIndex[$bienId]['traspaso_activo'])) {
          $archiveIndex[$bienId]['traspaso_activo'] = [
            'id_traspaso' => $transferId,
            'origen_codigo' => $transferRow['unidad_origen_codigo'] ?? null,
            'origen_nombre' => $transferRow['unidad_origen_nombre'] ?? null,
            'destino_codigo' => $transferRow['unidad_destino_codigo'] ?? null,
            'destino_nombre' => $transferRow['unidad_destino_nombre'] ?? null,
          ];
        }
        $transferDocuments = array_values(array_filter($allTransferDocuments[$transferId] ?? [], static fn(array $doc): bool => !isset($evidenceDocumentIds[(int) ($doc['id_traspaso_documento'] ?? 0)]) && ArchivoDocumentalService::documentoPerteneceAlBien($doc, $bienId, $requiredTypes)));
        $documentsByType = [];
        foreach ($transferDocuments as $document) $documentsByType[(string) $document['tipo_documento']][] = $document;
        $archiveDocuments = [];
        foreach ($documentsByType as $documentType => $versions) {
          usort($versions, static fn(array $a, array $b): int => ((int) ($b['version'] ?? 0) <=> (int) ($a['version'] ?? 0)) ?: ((int) $b['id_traspaso_documento'] <=> (int) $a['id_traspaso_documento']));
          $currentId = $latestIds[$transferId . '|' . $bienId . '|' . $documentType] ?? 0;
          $versionRows = [];
          foreach ($versions as $version) {
            $version['archive_state'] = (int) $version['id_traspaso_documento'] === (int) $currentId && $transferId === (int) ($currentTransferByBien[$bienId] ?? 0) ? 'ACTUAL' : 'ANTERIOR';
            $version['evidence_history'] = $evidenceHistory[(int) $version['id_traspaso_documento']] ?? [];
            $versionRows[] = $version;
          }
          $archiveDocuments[] = ['tipo_documento' => $documentType, 'versiones' => $versionRows, 'versiones_anteriores' => max(0, count($versionRows) - 1)];
        }
        $isCurrentArchiveTransfer = $transferId === (int) ($currentTransferByBien[$bienId] ?? 0);
        $originLabel = trim((string) ($transferRow['unidad_origen_codigo'] ?? '') . ' · ' . (string) ($transferRow['unidad_origen_nombre'] ?? ''));
        $destinationLabel = trim((string) ($transferRow['unidad_destino_codigo'] ?? '') . ' · ' . (string) ($transferRow['unidad_destino_nombre'] ?? ''));
        $archiveIndex[$bienId]['expedientes'][] = ['id_traspaso' => $transferId, 'folio' => (string) $transferRow['folio'], 'fecha' => $transferRow['fecha_creacion'], 'tipo' => (string) $transferRow['tipo'], 'estado' => (string) $transferRow['estado'], 'estado_documental' => $transferDocumentStatus[$transferId] ?? 'Sin documentos', 'es_actual' => $isCurrentArchiveTransfer, 'unidad_origen' => $originLabel, 'unidad_destino' => $destinationLabel, 'resguardante_destino' => $transferRow['resguardante_destino_nombre'] ?? null, 'documentos' => $archiveDocuments];
      }
    }
    foreach ($archiveIndex as $bienId => &$archiveBien) {
      usort($archiveBien['expedientes'], static fn(array $a, array $b): int => $b['id_traspaso'] <=> $a['id_traspaso']);
      $archiveBien['has_proceso'] = (bool) array_filter($archiveBien['expedientes'], static fn(array $expediente): bool => ArchivoDocumentalService::traspasoAbierto((string) ($expediente['estado'] ?? '')));
      $archiveBien['has_vigente'] = !$archiveBien['has_proceso'];
      $archiveBien['has_historial'] = (bool) array_filter($archiveBien['expedientes'], static fn(array $expediente): bool => !ArchivoDocumentalService::expedienteEsActual($expediente, (int) ($currentTransferByBien[(int) $bienId] ?? 0)));
      $expedienteResumen = ArchivoDocumentalService::resumenExpedientes($archiveBien['expedientes'], (int) ($currentTransferByBien[(int) $bienId] ?? 0));
      $archiveBien['expedientes_count'] = $expedienteResumen['total'];
      $archiveBien['expedientes_actuales'] = $expedienteResumen['actuales'];
      $archiveBien['expedientes_historicos'] = $expedienteResumen['historicos'];
      $archiveBien['documentos_count'] = array_sum(array_map(static fn(array $expediente): int => array_sum(array_map(static fn(array $documento): int => count($documento['versiones'] ?? []), $expediente['documentos'] ?? [])), $archiveBien['expedientes']));
    }
    unset($archiveBien);
    // Conserva exactamente el orden y el límite entregados por la consulta
    // paginada, incluso cuando un bien aún no tiene documentos.
    foreach ($bienes as $bien) $archiveBienes[] = $archiveIndex[(int) $bien['id_bien']];
    // Referencia compacta para explicar por qué un bien apareció cuando la
    // coincidencia provino del expediente, documento u oficio. La tabla sigue
    // siendo siempre la de bienes y no se duplican resultados documentales.
    $archiveSearchTerms = preg_split('/\s+/u', trim((string) ($archiveFilters['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
    if ($archiveSearchTerms) {
      $containsArchiveTerm = static function ($value, string $term): bool {
        return $value !== null && $value !== '' && mb_stripos((string) $value, $term, 0, 'UTF-8') !== false;
      };
      $transferIdsByBien = [];
      foreach ($transferBienRows as $transferBien) $transferIdsByBien[(int) $transferBien['id_bien']][] = (int) $transferBien['id_traspaso'];
      $transferById = [];
      foreach ($transferRows as $transferRow) $transferById[(int) $transferRow['id_traspaso']] = $transferRow;
      $eventsByTransfer = [];
      foreach ($eventRows as $event) $eventsByTransfer[(int) $event['id_traspaso']][] = $event;
      foreach ($archiveBienes as &$archiveBien) {
        $references = [];
        foreach (array_unique($transferIdsByBien[(int) $archiveBien['id_bien']] ?? []) as $transferId) {
          $transfer = $transferById[$transferId] ?? null;
          foreach ($archiveSearchTerms as $term) {
            if ($transfer && ($containsArchiveTerm($transfer['folio'] ?? null, $term) || $containsArchiveTerm($transfer['tipo'] ?? null, $term))) $references[] = 'Coincidencia: ' . ((string) ($transfer['folio'] ?? '') ?: 'expediente');
            foreach ($allTransferDocuments[$transferId] ?? [] as $document) {
              if ($containsArchiveTerm($document['nombre_original'] ?? null, $term) || $containsArchiveTerm($document['tipo_documento'] ?? null, $term)) {
                $label = str_replace('_', ' ', (string) ($document['tipo_documento'] ?? 'documento'));
                $references[] = 'Coincidencia: documento ' . $label;
                break;
              }
            }
            foreach ($eventsByTransfer[$transferId] ?? [] as $event) {
              if ($containsArchiveTerm($event['metadatos'] ?? null, $term)) { $references[] = 'Coincidencia: oficio o evidencia'; break; }
            }
          }
        }
        $archiveBien['archive_match_reference'] = implode(' · ', array_slice(array_values(array_unique($references)), 0, 2));
      }
      unset($archiveBien);
    }
    $isDocumentAdmin = ($viewer['rol'] ?? '') === 'admin' && $this->hasPermission('admin-access', $viewer);
    $this->renderInventory('index', ['archive_bienes' => $archiveBienes, 'archive_filters' => $archiveFilters, 'archive_pagination' => $archivePagination, 'evidencias' => $evidencias, 'pending_evidencias' => $pendingEvidencias, 'pending_pagination' => $pendingPagination, 'pending_filter' => $pendingFilter, 'expedientes_traspaso' => $expedientesTraspaso, 'finalizacion_pendientes' => $finalizacionPendientes, 'cola_sin_evidencia' => $pendientesEvidencia, 'cola_pendientes' => $pendientesValidacion, 'cola_rechazados' => $rechazados, 'cola_validacion' => $oficiosPendientes, 'cola_total' => count($evidencias), 'oficios_rechazados' => $oficiosRechazados, 'can_download_documents' => $this->hasPermission('traspasos-descargar-documentos'), 'can_upload_documents' => $this->hasPermission('traspasos-subir-documento'), 'can_validate_evidence' => $this->hasPermission('traspasos-autorizar'), 'can_reject_evidence' => $this->hasPermission('traspasos-rechazar'), 'is_document_admin' => $isDocumentAdmin, 'requested_tab' => $requestedTab]);
  }

  /** Detalle de consulta bajo demanda: no modifica documentos ni expedientes. */
  public function historial_archivo($bienId = null): void
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $this->requirePermission('documentos-consultar');
      $id = filter_var($bienId, FILTER_VALIDATE_INT);
      if (!$id) throw new InvalidArgumentException('El bien solicitado no es válido.');
      $bien = BienModel::porId((int) $id, false);
      if (!$bien) throw new RuntimeException('No se encontró el bien solicitado.');

      $transfers = TraspasoModel::query("SELECT t.id_traspaso,t.folio,t.tipo,t.estado,t.fecha_creacion,uo.codigo_ua origen_codigo,uo.nombre origen_nombre,ud.codigo_ua destino_codigo,ud.nombre destino_nombre,CONCAT_WS(' ',rd.nombre,rd.apellido_paterno,NULLIF(rd.apellido_materno,'')) resguardante_destino FROM traspaso_bien tb JOIN traspaso t ON t.id_traspaso=tb.id_traspaso LEFT JOIN unidad_administrativa uo ON uo.id_unidad=t.id_unidad_origen LEFT JOIN unidad_administrativa ud ON ud.id_unidad=t.id_unidad_destino LEFT JOIN resguardante rd ON rd.id_resguardante=t.id_resguardante_destino WHERE tb.id_bien=:bien ORDER BY t.id_traspaso DESC", ['bien' => $id]) ?: [];
      $currentRows = TraspasoModel::query('SELECT tb.id_traspaso FROM resguardo r JOIN traspaso_bien tb ON tb.id_resguardo_destino=r.id_resguardo AND tb.id_bien=r.id_bien WHERE r.id_bien=:bien AND r.activo=1 LIMIT 1', ['bien' => $id]) ?: [];
      $currentTransfer = (int) ($currentRows[0]['id_traspaso'] ?? 0);
      $transferIds = array_map(static fn(array $row): int => (int) $row['id_traspaso'], $transfers);
      if (!$transferIds) {
        echo json_encode(['ok' => true, 'bien' => $bien, 'current_transfer_id' => $currentTransfer, 'transfers' => [], 'can_download' => $this->hasPermission('traspasos-descargar-documentos'), 'can_upload_evidence' => $this->hasPermission('traspasos-subir-documento'), 'can_review_evidence' => $this->hasPermission('traspasos-autorizar') || $this->hasPermission('traspasos-rechazar')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return;
      }
      $marks = implode(',', array_fill(0, count($transferIds), '?'));
      $documents = TraspasoModel::query("SELECT d.id_traspaso_documento,d.id_traspaso,d.id_bien,d.tipo_documento,d.nombre_original,d.version,d.fecha_carga,d.id_documento_anterior FROM traspaso_documento d WHERE d.id_traspaso IN ($marks) AND (d.id_bien=? OR d.tipo_documento='OFICIO_AUTORIZACION') ORDER BY d.id_traspaso_documento DESC", [...$transferIds, $id]) ?: [];
      $events = TraspasoModel::query("SELECT e.id_traspaso,e.tipo_evento,e.metadatos,e.fecha_evento,e.motivo,u.username FROM traspaso_evento e LEFT JOIN bee_users u ON u.id=e.id_usuario WHERE e.id_traspaso IN ($marks) AND e.tipo_evento IN ('CARGA_DOCUMENTO_FIRMADO','VALIDACION_EVIDENCIA','RECHAZO_EVIDENCIA') ORDER BY e.id_traspaso_evento", $transferIds) ?: [];
      $docsById = [];
      foreach ($documents as $document) $docsById[(int) $document['id_traspaso_documento']] = $document;
      $evidenceByOrigin = [];
      foreach ($events as $event) {
        $meta = json_decode((string) ($event['metadatos'] ?? ''), true) ?: [];
        $origin = (int) ($meta['documento_origen'] ?? 0);
        if (!$origin) continue;
        if ($event['tipo_evento'] === 'CARGA_DOCUMENTO_FIRMADO') {
          $evidence = (int) ($meta['documento'] ?? 0);
          if (!isset($docsById[$evidence])) continue;
          if (!empty($evidenceByOrigin[$origin])) $evidenceByOrigin[$origin][array_key_last($evidenceByOrigin[$origin])]['reemplazada'] = true;
          $evidenceByOrigin[$origin][] = ['id' => $evidence, 'nombre' => $docsById[$evidence]['nombre_original'], 'fecha' => $docsById[$evidence]['fecha_carga'], 'usuario' => $event['username'] ?? null, 'decision' => 'PENDIENTE', 'motivo' => null, 'reemplazada' => false];
          continue;
        }
        $evidence = (int) ($meta['documento_evidencia'] ?? 0);
        foreach ($evidenceByOrigin[$origin] ?? [] as &$entry) if ((int) $entry['id'] === $evidence) { $entry['decision'] = $event['tipo_evento'] === 'VALIDACION_EVIDENCIA' ? 'VALIDADA' : 'RECHAZADA'; $entry['fecha_decision'] = $event['fecha_evento']; $entry['usuario_decision'] = $event['username'] ?? null; $entry['motivo'] = $event['motivo'] ?? null; }
        unset($entry);
      }
      $byTransfer = [];
      $evidenceIds = [];
      foreach ($evidenceByOrigin as $history) foreach ($history as $entry) $evidenceIds[(int) $entry['id']] = true;
      $archiveDocumentTypes = ArchivoDocumentalService::tiposDocumentosArchivo();
      foreach ($documents as $document) {
        if (!isset($evidenceIds[(int) $document['id_traspaso_documento']]) && ArchivoDocumentalService::documentoPerteneceAlBien($document, $id, $archiveDocumentTypes)) {
          $byTransfer[(int) $document['id_traspaso']][] = $document;
        }
      }
      foreach ($transfers as &$transfer) {
        $items = $byTransfer[(int) $transfer['id_traspaso']] ?? [];
        $transfer['actual'] = (int) $transfer['id_traspaso'] === $currentTransfer;
        $transfer['seccion_archivo'] = $transfer['actual'] ? 'VIGENTE' : (ArchivoDocumentalService::traspasoAbierto((string) ($transfer['estado'] ?? '')) ? 'PROCESO' : 'HISTORIAL');
        $transfer['documentos'] = [];
        foreach ($items as $document) {
          $document['evidencias'] = $evidenceByOrigin[(int) $document['id_traspaso_documento']] ?? [];
          // La finalización del traspaso es la confirmación definitiva del
          // expediente. Normaliza evidencias antiguas que quedaron sin evento
          // de validación aunque el trámite ya esté COMPLETADO.
          if ((string) ($transfer['estado'] ?? '') === 'COMPLETADO') {
            foreach ($document['evidencias'] as &$evidence) {
              if (($evidence['decision'] ?? '') === 'PENDIENTE' && empty($evidence['reemplazada'])) $evidence['decision'] = 'VALIDADA';
            }
            unset($evidence);
          }
          $transfer['documentos'][] = $document;
        }
      }
      unset($transfer);
      echo json_encode(['ok' => true, 'bien' => $bien, 'current_transfer_id' => $currentTransfer, 'transfers' => $transfers, 'can_download' => $this->hasPermission('traspasos-descargar-documentos'), 'can_upload_evidence' => $this->hasPermission('traspasos-subir-documento'), 'can_review_evidence' => $this->hasPermission('traspasos-autorizar') || $this->hasPermission('traspasos-rechazar')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (Throwable $e) {
      logger('Consulta de historial documental falló: ' . get_class($e) . ' - ' . $e->getMessage(), 'error');
      http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
      echo json_encode(['ok' => false, 'message' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'No fue posible cargar el historial documental. Conserva tu búsqueda e inténtalo nuevamente.'], JSON_UNESCAPED_UNICODE);
    }
  }
}
