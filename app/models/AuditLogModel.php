<?php

/** Consultas de sólo lectura para el registro central de auditoría. */
class AuditLogModel extends Model
{
  public static function contarAccionUsuario(int $usuarioId, string $accion): int
  {
    if ($usuarioId < 1 || !in_array($accion, ['CREATE_ASSET'], true)) return 0;
    $rows = parent::query("SELECT COUNT(DISTINCT id_registro) AS total FROM audit_log WHERE id_usuario=:usuario AND accion=:accion AND modulo='bienes' AND resultado='SUCCESS'", ['usuario' => $usuarioId, 'accion' => $accion]) ?: [];
    return (int) ($rows[0]['total'] ?? 0);
  }
  /** Acciones disponibles para la interfaz; no incluye códigos reservados. */
  public static function actions(): array { return AuditLogger::filterActions(); }

  public static function modules(): array
  {
    $rows = parent::query("SELECT DISTINCT modulo FROM audit_log WHERE modulo <> '' ORDER BY modulo") ?: [];
    return array_values(array_filter(array_map(static fn(array $row): string => (string) $row['modulo'], $rows)));
  }

  public static function search(array $filters, int $page = 1, int $perPage = RecordPagination::PER_PAGE): array
  {
    $where = [];
    $params = [];
    $q = trim((string)($filters['q'] ?? ''));
    if ($q !== '') {
      $where[] = '(CAST(a.id_auditoria AS CHAR) LIKE :q_id OR CAST(a.id_usuario AS CHAR) LIKE :q_user_id OR a.usuario_snapshot LIKE :q_user_name OR a.tabla_seccion LIKE :q_table OR CAST(a.id_registro AS CHAR) LIKE :q_record OR a.observaciones LIKE :q_notes)';
      $value = '%' . $q . '%';
      foreach (['q_id','q_user_id','q_user_name','q_table','q_record','q_notes'] as $name) $params[$name] = $value;
    }
    $action = strtoupper(trim((string)($filters['accion'] ?? '')));
    if (in_array($action, self::actions(), true)) { $where[] = 'a.accion = :accion'; $params['accion'] = $action; }
    $module = trim((string)($filters['modulo'] ?? ''));
    if ($module !== '' && preg_match('/^[A-Za-z0-9_.:-]{1,80}$/', $module)) { $where[] = 'a.modulo = :modulo'; $params['modulo'] = $module; }
    $result = strtoupper(trim((string)($filters['resultado'] ?? '')));
    if (in_array($result, ['SUCCESS','FAILED','DENIED'], true)) { $where[] = 'a.resultado = :resultado'; $params['resultado'] = $result; }
    $userFilter = trim((string)($filters['usuario'] ?? ''));
    if ($userFilter !== '') {
      if (preg_match('/^\d+$/', $userFilter)) {
        // El ID debe ser exacto: 1 no puede coincidir con 11, 110 o 771.
        $where[] = 'a.id_usuario = :f_usuario_id';
        $params['f_usuario_id'] = (int) $userFilter;
      } elseif (mb_strlen($userFilter, 'UTF-8') <= 120) {
        // La instantánea conserva el nombre aunque la cuenta ya no exista.
        $where[] = 'a.usuario_snapshot LIKE :f_usuario_nombre';
        $params['f_usuario_nombre'] = '%' . $userFilter . '%';
      }
    }
    foreach (['tabla' => 'a.tabla_seccion', 'registro' => 'a.id_registro'] as $key => $column) {
      $value = trim((string)($filters[$key] ?? ''));
      if ($value !== '' && preg_match('/^[A-Za-z0-9_.:-]{1,120}$/', $value)) { $where[] = $column . ' = :f_' . $key; $params['f_' . $key] = $value; }
    }
    foreach (['desde' => '>=', 'hasta' => '<'] as $key => $operator) {
      $value = trim((string)($filters[$key] ?? ''));
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        $param = 'fecha_' . $key;
        $where[] = 'a.occurred_at_utc ' . $operator . ' :' . $param;
        $localZone = new DateTimeZone(date_default_timezone_get());
        $localDate = new DateTimeImmutable($value . ' 00:00:00', $localZone);
        if ($key === 'hasta') $localDate = $localDate->modify('+1 day');
        $params[$param] = $localDate->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
      }
    }
    $predicate = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $pdo = parent::connect(true);
    $count = $pdo->prepare('SELECT COUNT(*) FROM audit_log a' . $predicate); $count->execute($params); $total = (int)$count->fetchColumn();
    // El tamaño de página es institucional y no se acepta desde la URL.
    $perPage = RecordPagination::PER_PAGE;
    $pages = max(1, (int)ceil($total / $perPage)); $page = min(max(1, $page), $pages); $offset = ($page - 1) * $perPage;
    $sql = 'SELECT a.* FROM audit_log a' . $predicate . ' ORDER BY a.occurred_at_utc DESC, a.id_auditoria DESC LIMIT :limit OFFSET :offset';
    $stmt = $pdo->prepare($sql); foreach ($params as $key => $value) $stmt->bindValue(':' . $key, $value); $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT); $stmt->bindValue(':offset', $offset, PDO::PARAM_INT); $stmt->execute();
    return ['items' => $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [], 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
  }

  public static function find(int $id): ?array
  {
    if ($id < 1) return null;
    $pdo = parent::connect(true); $stmt = $pdo->prepare('SELECT * FROM audit_log WHERE id_auditoria = :id LIMIT 1'); $stmt->execute(['id' => $id]); $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;
    foreach (['valores_antes','valores_despues'] as $key) { $value = json_decode((string)($row[$key] ?? ''), true); $row[$key] = is_array($value) ? $value : null; }
    if (!empty($row['operation_id'])) {
      $related = $pdo->prepare('SELECT id_auditoria,accion,modulo,tabla_seccion,id_registro,resultado,occurred_at_utc,observaciones,valores_antes,valores_despues FROM audit_log WHERE operation_id=:operation AND id_auditoria<>:id ORDER BY occurred_at_utc ASC,id_auditoria ASC');
      $related->execute(['operation' => $row['operation_id'], 'id' => $id]);
      $row['relacionados'] = $related->fetchAll(PDO::FETCH_ASSOC) ?: [];
      foreach ($row['relacionados'] as &$relatedRow) foreach (['valores_antes','valores_despues'] as $key) { $decoded = json_decode((string)($relatedRow[$key] ?? ''), true); $relatedRow[$key] = is_array($decoded) ? $decoded : null; }
      unset($relatedRow);
    } else $row['relacionados'] = [];
    return $row;
  }

  /** Actividades operativas propias para el Inicio del capturista. */
  public static function actividadesUsuario(int $usuarioId, int $limite = 5): array
  {
    if ($usuarioId < 1) return [];
    $rows = parent::query("SELECT a.id_auditoria,a.occurred_at_utc,a.accion,a.modulo,a.id_registro,a.operation_id,a.usuario_snapshot,
        b.id_bien,b.clave_interna,b.nombre_bien,t.id_traspaso,t.folio
      FROM audit_log a
      LEFT JOIN bien b ON a.modulo='bienes' AND b.id_bien=CAST(a.id_registro AS UNSIGNED)
      LEFT JOIN traspaso t ON a.modulo='traspasos' AND a.operation_id LIKE CONCAT('traspaso-',t.id_traspaso,'%')
      WHERE a.id_usuario=:usuario AND a.resultado='SUCCESS'
        AND ((a.modulo='bienes' AND a.accion IN ('CREATE_ASSET','UPDATE_ASSET','CHANGE_ASSET_LOCATION','ACTIVATE','DEACTIVATE'))
          OR (a.modulo='traspasos' AND a.accion IN ('CREATE_TRANSFER','UPDATE_TRANSFER','UPLOAD_DOCUMENT','REPLACE_DOCUMENT','UPLOAD_EVIDENCE','REPLACE_EVIDENCE'))
          OR (a.modulo='resguardos' AND a.accion IN ('CREATE_CUSTODY','CHANGE_CUSTODY')))
      ORDER BY a.occurred_at_utc DESC,a.id_auditoria DESC LIMIT 100", ['usuario' => $usuarioId]) ?: [];
    $groups = [];
    $zoneUtc = new DateTimeZone('UTC');
    $zoneLocal = new DateTimeZone('America/Mexico_City');
    $priority = ['CREATE_ASSET' => 1, 'CREATE_CUSTODY' => 2, 'CREATE_TRANSFER' => 1, 'UPLOAD_EVIDENCE' => 1, 'REPLACE_EVIDENCE' => 1];
    foreach ($rows as $row) {
      $key = trim((string) ($row['operation_id'] ?? '')) ?: 'audit-' . (int) $row['id_auditoria'];
      $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', substr((string) $row['occurred_at_utc'], 0, 26), $zoneUtc);
      if (!$date) $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr((string) $row['occurred_at_utc'], 0, 19), $zoneUtc);
      if (!$date) continue;
      $rank = $priority[(string) $row['accion']] ?? 5;
      if (isset($groups[$key]) && (int) $groups[$key]['_rank'] <= $rank) continue;
      $row['fecha_local'] = $date->setTimezone($zoneLocal)->format('Y-m-d H:i:s');
      $row['actividad'] = match ((string) $row['accion']) {
        'CREATE_ASSET' => 'Alta de bien', 'UPDATE_ASSET' => 'Modificación de bien', 'CHANGE_ASSET_LOCATION' => 'Cambio de ubicación',
        'CREATE_TRANSFER' => 'Creación de traspaso', 'UPLOAD_EVIDENCE' => 'Evidencia enviada', 'REPLACE_EVIDENCE' => 'Evidencia corregida',
        'UPLOAD_DOCUMENT' => 'Documento cargado', 'REPLACE_DOCUMENT' => 'Documento reemplazado', 'CREATE_CUSTODY' => 'Asignación de resguardo',
        'CHANGE_CUSTODY' => 'Cambio de resguardante', 'ACTIVATE' => 'Activación de bien', 'DEACTIVATE' => 'Baja de bien', default => AuditLogger::label((string) $row['accion'])
      };
      $row['referencia'] = $row['clave_interna'] ?: ($row['folio'] ?: ('Registro ' . (string) ($row['id_registro'] ?? '—')));
      $row['url'] = !empty($row['id_traspaso']) ? get_base_url() . 'traspasos/detalle/' . (int) $row['id_traspaso'] : (!empty($row['id_bien']) ? get_base_url() . 'bienes/detalle/' . (int) $row['id_bien'] : null);
      $row['estado'] = 'Realizada';
      $row['_rank'] = $rank;
      $groups[$key] = $row;
    }
    $result = array_values($groups);
    usort($result, static fn(array $a, array $b): int => strcmp((string) $b['fecha_local'], (string) $a['fecha_local']) ?: ((int) $b['id_auditoria'] <=> (int) $a['id_auditoria']));
    foreach ($result as &$row) unset($row['_rank']);
    unset($row);
    return array_slice($result, 0, max(1, $limite));
  }
}
