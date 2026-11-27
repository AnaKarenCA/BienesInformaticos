<?php

/** Reglas compartidas para consultar y clasificar el Archivo documental. */
class ArchivoDocumentalService
{
  private const ESTADOS_CERRADOS = ['COMPLETADO', 'CANCELADO'];
  private const TIPOS_DOCUMENTO_ARCHIVO = ['TARJETA_RESGUARDO', 'RESGUARDO_EQUIPO', 'BAJA_RESGUARDANTE'];

  public static function traspasoAbierto(string $estado): bool
  {
    return !in_array(strtoupper(trim($estado)), self::ESTADOS_CERRADOS, true);
  }

  public static function estadosCerradosSql(): string
  {
    return implode(',', array_map(static fn(string $estado): string => "'{$estado}'", self::ESTADOS_CERRADOS));
  }

  public static function tiposDocumentosArchivo(): array
  {
    return self::TIPOS_DOCUMENTO_ARCHIVO;
  }

  public static function documentoPerteneceAlBien(array $documento, int $bienId, array $tiposPermitidos = []): bool
  {
    $tipo = (string) ($documento['tipo_documento'] ?? '');
    $pertenece = (int) ($documento['id_bien'] ?? 0) === $bienId || $tipo === 'OFICIO_AUTORIZACION';
    if (!$pertenece) return false;
    return !$tiposPermitidos || in_array($tipo, array_merge($tiposPermitidos, ['OFICIO_AUTORIZACION']), true);
  }

  public static function expedienteEsActual(array $expediente, int $traspasoCustodiaActual = 0): bool
  {
    return !empty($expediente['es_actual'])
      || (int) ($expediente['id_traspaso'] ?? 0) === $traspasoCustodiaActual
      || self::traspasoAbierto((string) ($expediente['estado'] ?? ''));
  }

  public static function resumenExpedientes(array $expedientes, int $traspasoCustodiaActual = 0): array
  {
    $unicos = [];
    foreach ($expedientes as $expediente) {
      $id = (int) ($expediente['id_traspaso'] ?? 0);
      if ($id > 0) $unicos[$id] = $expediente;
    }
    $actuales = count(array_filter($unicos, static fn(array $expediente): bool => self::expedienteEsActual($expediente, $traspasoCustodiaActual)));
    return [
      'total' => count($unicos),
      'actuales' => $actuales,
      'historicos' => max(0, count($unicos) - $actuales),
    ];
  }

  public static function buscarExpedientes(string $busqueda, int $limite, int $offset, ?int &$total = null): array
  {
    $where = '';
    $params = [];
    if ($busqueda !== '') {
      $where = " WHERE t.folio LIKE :q_folio OR t.tipo LIKE :q_tipo OR EXISTS (SELECT 1 FROM traspaso_documento d_search WHERE d_search.id_traspaso=t.id_traspaso AND d_search.nombre_original LIKE :q_documento) OR EXISTS (SELECT 1 FROM traspaso_evento e_search WHERE e_search.id_traspaso=t.id_traspaso AND e_search.metadatos LIKE :q_evento)";
      $like = '%' . $busqueda . '%';
      $params = ['q_folio' => $like, 'q_tipo' => $like, 'q_documento' => $like, 'q_evento' => $like];
    }
    if ($total !== null) {
      $rows = TraspasoModel::query('SELECT COUNT(*) AS total FROM traspaso t' . $where, $params) ?: [];
      $total = (int) ($rows[0]['total'] ?? 0);
    }
    $sql = "SELECT t.id_traspaso,t.folio,t.tipo,t.estado,t.fecha_creacion,uo.codigo_ua AS origen_codigo,uo.nombre AS origen_nombre,ud.codigo_ua AS destino_codigo,ud.nombre AS destino_nombre,COUNT(DISTINCT tb.id_bien) AS bienes_count,GROUP_CONCAT(DISTINCT CONCAT_WS(' · ',b.clave_interna,b.nombre_bien) SEPARATOR ' | ') AS bienes_resumen FROM traspaso t LEFT JOIN unidad_administrativa uo ON uo.id_unidad=t.id_unidad_origen LEFT JOIN unidad_administrativa ud ON ud.id_unidad=t.id_unidad_destino LEFT JOIN traspaso_bien tb ON tb.id_traspaso=t.id_traspaso LEFT JOIN bien b ON b.id_bien=tb.id_bien{$where} GROUP BY t.id_traspaso ORDER BY t.fecha_creacion DESC,t.id_traspaso DESC";
    if ($limite > 0) $sql .= ' LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset);
    return TraspasoModel::query($sql, $params) ?: [];
  }

  public static function buscarDocumentos(string $busqueda, int $limite, int $offset, ?int &$total = null): array
  {
    $where = '';
    $params = [];
    if ($busqueda !== '') {
      $where = " WHERE d.tipo_documento LIKE :q_tipo OR d.nombre_original LIKE :q_nombre OR t.folio LIKE :q_folio OR EXISTS (SELECT 1 FROM traspaso_evento e_search WHERE e_search.id_traspaso=t.id_traspaso AND e_search.metadatos LIKE :q_evento)";
      $like = '%' . $busqueda . '%';
      $params = ['q_tipo' => $like, 'q_nombre' => $like, 'q_folio' => $like, 'q_evento' => $like];
    }
    if ($total !== null) {
      $rows = TraspasoModel::query('SELECT COUNT(*) AS total FROM traspaso_documento d JOIN traspaso t ON t.id_traspaso=d.id_traspaso' . $where, $params) ?: [];
      $total = (int) ($rows[0]['total'] ?? 0);
    }
    $sql = "SELECT d.id_traspaso_documento,d.id_traspaso,d.id_bien,d.tipo_documento,d.nombre_original,d.version,d.id_documento_anterior,d.fecha_carga,t.folio,t.tipo,t.estado,b.clave_interna,b.nombre_bien,CASE WHEN EXISTS (SELECT 1 FROM traspaso_evento e_origin WHERE e_origin.id_traspaso=d.id_traspaso AND e_origin.tipo_evento='CARGA_DOCUMENTO_FIRMADO' AND e_origin.metadatos LIKE CONCAT('%\\\"documento_origen\\\":',d.id_traspaso_documento,'%')) THEN 1 ELSE 0 END AS es_evidencia FROM traspaso_documento d JOIN traspaso t ON t.id_traspaso=d.id_traspaso LEFT JOIN bien b ON b.id_bien=d.id_bien{$where} ORDER BY d.fecha_carga DESC,d.id_traspaso_documento DESC";
    if ($limite > 0) $sql .= ' LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset);
    return TraspasoModel::query($sql, $params) ?: [];
  }
}
