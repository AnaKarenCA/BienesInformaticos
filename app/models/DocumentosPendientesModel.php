<?php

/**
 * Cola documental compartida por Inicio y el Centro documental.
 *
 * La unidad de conteo es la obligación documental vigente: una evidencia o
 * un oficio, nunca una versión histórica ni un expediente duplicado.
 */
class DocumentosPendientesModel extends Model
{
  public static function resumenInicio(int $limite = 10, ?int $usuarioId = null): array
  {
    $documentos = parent::query("SELECT d.id_traspaso_documento,d.id_traspaso,d.id_bien,d.tipo_documento,d.nombre_original,d.version,d.fecha_carga,d.id_usuario_carga,t.id_usuario_creador,t.folio,t.estado,t.motivo_rechazo,t.fecha_creacion,tb.id_resguardante_origen,b.clave_interna,b.numero_inventario,b.nombre_bien FROM traspaso_documento d JOIN traspaso t ON t.id_traspaso=d.id_traspaso LEFT JOIN traspaso_bien tb ON tb.id_traspaso=d.id_traspaso AND tb.id_bien=d.id_bien LEFT JOIN bien b ON b.id_bien=d.id_bien ORDER BY d.id_traspaso_documento DESC") ?: [];
    $eventos = parent::query("SELECT e.id_traspaso_evento,e.id_traspaso,e.tipo_evento,e.metadatos,e.fecha_evento,e.motivo,u.username FROM traspaso_evento e LEFT JOIN bee_users u ON u.id=e.id_usuario WHERE e.tipo_evento IN ('CARGA_DOCUMENTO_FIRMADO','VALIDACION_EVIDENCIA','RECHAZO_EVIDENCIA') ORDER BY e.id_traspaso_evento ASC") ?: [];

    $evidenciasActuales = [];
    $documentosEvidencia = [];
    foreach ($eventos as $evento) {
      $meta = json_decode((string) ($evento['metadatos'] ?? ''), true) ?: [];
      $origen = (int) ($meta['documento_origen'] ?? 0);
      $evidencia = (int) ($meta['documento'] ?? 0);
      if ($evento['tipo_evento'] === 'CARGA_DOCUMENTO_FIRMADO' && $origen > 0 && $evidencia > 0) {
        $evidenciasActuales[$origen] = ['id' => $evidencia, 'estado' => 'PENDIENTE', 'fecha' => $evento['fecha_evento'] ?? null, 'motivo' => null];
        $documentosEvidencia[$evidencia] = true;
        continue;
      }
      $evidenciaDecision = (int) ($meta['documento_evidencia'] ?? 0);
      if ($origen > 0 && $evidenciaDecision > 0 && isset($evidenciasActuales[$origen]) && (int) $evidenciasActuales[$origen]['id'] === $evidenciaDecision) {
        $evidenciasActuales[$origen]['estado'] = $evento['tipo_evento'] === 'VALIDACION_EVIDENCIA' ? 'VALIDADO' : 'RECHAZADO';
        $evidenciasActuales[$origen]['fecha'] = $evento['fecha_evento'] ?? $evidenciasActuales[$origen]['fecha'];
        $evidenciasActuales[$origen]['motivo'] = $evento['motivo'] ?? null;
      }
    }

    $ultimos = [];
    foreach ($documentos as $documento) {
      if (isset($documentosEvidencia[(int) $documento['id_traspaso_documento']])) continue;
      $clave = (int) $documento['id_traspaso'] . '|' . (int) ($documento['id_bien'] ?? 0) . '|' . (string) $documento['tipo_documento'];
      if (!isset($ultimos[$clave]) || (int) $documento['version'] > (int) $ultimos[$clave]['version'] || ((int) $documento['version'] === (int) $ultimos[$clave]['version'] && (int) $documento['id_traspaso_documento'] > (int) $ultimos[$clave]['id_traspaso_documento'])) $ultimos[$clave] = $documento;
    }

    $required = ['TARJETA_RESGUARDO', 'RESGUARDO_EQUIPO', 'BAJA_RESGUARDANTE'];
    $tipoLabels = [
      'TARJETA_RESGUARDO' => 'Tarjeta de resguardo',
      'RESGUARDO_EQUIPO' => 'Resguardo del equipo',
      'BAJA_RESGUARDANTE' => 'Baja de resguardante',
      'OFICIO_AUTORIZACION' => 'Oficio de autorización',
    ];
    $documentById = [];
    foreach ($documentos as $documento) $documentById[(int) $documento['id_traspaso_documento']] = $documento;
    $items = [];
    foreach ($ultimos as $documento) {
      $tipo = (string) $documento['tipo_documento'];
      $esOficio = $tipo === 'OFICIO_AUTORIZACION';
      $requiere = $esOficio || (in_array($tipo, $required, true) && ($tipo !== 'BAJA_RESGUARDANTE' || !empty($documento['id_resguardante_origen'])));
      if (!$requiere || (string) ($documento['estado'] ?? '') === 'CANCELADO') continue;
      $estado = $esOficio
        ? ((string) $documento['estado'] === 'RECHAZADO' ? 'RECHAZADO' : (in_array((string) $documento['estado'], ['PENDIENTE_VALIDACION', 'CREADO', 'PENDIENTE_AUTORIZACION'], true) ? 'PENDIENTE' : 'VALIDADO'))
        : (string) ($evidenciasActuales[(int) $documento['id_traspaso_documento']]['estado'] ?? 'SIN_EVIDENCIA');
      if (!$esOficio && !in_array($estado, ['SIN_EVIDENCIA', 'PENDIENTE', 'RECHAZADO'], true)) continue;
      if ($esOficio && !in_array($estado, ['PENDIENTE', 'RECHAZADO'], true)) continue;
      $evidenceId = (int) ($evidenciasActuales[(int) $documento['id_traspaso_documento']]['id'] ?? 0);
      $evidenceUploader = (int) ($documentById[$evidenceId]['id_usuario_carga'] ?? 0);
      $creator = (int) ($documento['id_usuario_creador'] ?? 0);
      if ($usuarioId !== null && $creator !== $usuarioId && $evidenceUploader !== $usuarioId && (int) ($documento['id_usuario_carga'] ?? 0) !== $usuarioId) continue;
      $items[] = [
        'id_traspaso_documento' => (int) $documento['id_traspaso_documento'],
        'id_traspaso' => (int) $documento['id_traspaso'],
        'id_bien' => (int) ($documento['id_bien'] ?? 0),
        'folio' => (string) ($documento['folio'] ?? ''),
        'tipo_documento' => $tipo,
        'tipo_label' => $tipoLabels[$tipo] ?? ucwords(strtolower(str_replace('_', ' ', $tipo))),
        'estado' => $estado,
        'fecha' => $esOficio ? ($documento['fecha_creacion'] ?? null) : ($evidenciasActuales[(int) $documento['id_traspaso_documento']]['fecha'] ?? $documento['fecha_carga'] ?? null),
        'clave_interna' => $documento['clave_interna'] ?? null,
        'nombre_bien' => $documento['nombre_bien'] ?? null,
        'motivo' => $evidenciasActuales[(int) $documento['id_traspaso_documento']]['motivo'] ?? $documento['motivo_rechazo'] ?? null,
        'url' => get_base_url() . 'traspasos/detalle/' . (int) $documento['id_traspaso'] . '#documento-' . (int) ($documento['id_bien'] ?? 0) . '-' . rawurlencode($tipo),
        'alcance' => $creator === $usuarioId || (int) ($documento['id_usuario_carga'] ?? 0) === $usuarioId || $evidenceUploader === $usuarioId ? 'Expediente o evidencia propia' : 'Consulta autorizada',
      ];
    }
    // FIFO: la obligación pendiente vigente más antigua debe atenderse primero.
    // La fecha ya fue resuelta por estado: generación de la obligación para
    // SIN_EVIDENCIA y evento de carga/decisión para PENDIENTE/RECHAZADO.
    usort($items, static fn(array $a, array $b): int => strcmp((string) ($a['fecha'] ?? ''), (string) ($b['fecha'] ?? '')) ?: ($a['id_traspaso_documento'] <=> $b['id_traspaso_documento']));
    $pendientes = array_values(array_filter($items, static fn(array $item): bool => $item['estado'] === 'PENDIENTE' && $item['tipo_documento'] !== 'OFICIO_AUTORIZACION'));
    $rechazadas = array_values(array_filter($items, static fn(array $item): bool => $item['estado'] === 'RECHAZADO'));
    $oficios = array_values(array_filter($items, static fn(array $item): bool => $item['estado'] === 'PENDIENTE' && $item['tipo_documento'] === 'OFICIO_AUTORIZACION'));
    $limiteVista = $usuarioId !== null ? 5 : max(1, $limite);
    return ['pendientes_validacion' => count($pendientes), 'rechazadas' => count($rechazadas), 'oficios_pendientes' => count($oficios), 'atencion_total' => count($items), 'items' => array_slice($items, 0, $limiteVista)];
  }
}
