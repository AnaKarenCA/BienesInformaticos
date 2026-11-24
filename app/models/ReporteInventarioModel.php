<?php

/** Consultas agrupadas para reportes del inventario actual. */
class ReporteInventarioModel extends Model
{
  private const BASE_SELECT = "SELECT
      b.id_bien, b.clave_interna, b.nic_cea, b.numero_inventario, b.nombre_bien, b.numero_serie,
      DATE(b.fecha_registro) AS fecha_registro,
      b.activo, eu.nombre AS estado_uso_nombre,
      ua.id_unidad, ua.codigo_ua, ua.nombre AS unidad_nombre,
      m.nombre AS marca_nombre, mo.nombre AS modelo_nombre,
      ae.id_activo_especifico, ae.nombre AS activo_especifico_nombre,
      ga.id_grupo_activo, ga.nombre AS grupo_nombre,
      ag.id_activo_generico, ag.nombre AS activo_generico_nombre,
      COUNT(DISTINCT rg.id_resguardo) AS custodias_activas,
      GROUP_CONCAT(DISTINCT CONCAT_WS(' ', r.nombre, r.apellido_paterno, NULLIF(r.apellido_materno, '')) ORDER BY r.apellido_paterno, r.nombre SEPARATOR ' | ') AS resguardante_nombre,
      GROUP_CONCAT(DISTINCT r.csp ORDER BY r.csp SEPARATOR ' | ') AS resguardante_csp,
      GROUP_CONCAT(DISTINCT CONCAT_WS(' - ', uar.codigo_ua, uar.nombre) ORDER BY uar.codigo_ua SEPARATOR ' | ') AS resguardante_unidad
    FROM bien b
    INNER JOIN unidad_administrativa ua ON ua.id_unidad = b.id_unidad
    LEFT JOIN marca m ON m.id_marca = b.id_marca
    LEFT JOIN modelo mo ON mo.id_modelo = b.id_modelo AND mo.id_marca = b.id_marca
    LEFT JOIN estado_uso eu ON eu.id_estado_uso = b.id_estado_uso
    LEFT JOIN activo_especifico ae ON ae.id_activo_especifico = b.id_activo_especifico
    LEFT JOIN grupo_activo ga ON ga.id_grupo_activo = ae.id_grupo_activo
    LEFT JOIN activo_generico ag ON ag.id_activo_generico = ga.id_activo_generico
    LEFT JOIN resguardo rg ON rg.id_bien = b.id_bien AND rg.activo = 1
      AND rg.id_resguardo = (SELECT MAX(rg_actual.id_resguardo) FROM resguardo rg_actual WHERE rg_actual.id_bien = b.id_bien AND rg_actual.activo = 1)
    LEFT JOIN resguardante r ON r.id_resguardante = rg.id_resguardante
    LEFT JOIN unidad_administrativa uar ON uar.id_unidad = r.id_unidad";

  public static function catalogos(): array
  {
    return [
      'unidades' => parent::query('SELECT id_unidad, codigo_ua, nombre FROM unidad_administrativa ORDER BY codigo_ua IS NULL, codigo_ua, nombre') ?: [],
      'resguardantes' => parent::query("SELECT r.id_resguardante, r.csp, CONCAT_WS(' ', r.nombre, r.apellido_paterno, NULLIF(r.apellido_materno, '')) AS nombre_completo, ua.codigo_ua, ua.nombre AS unidad_nombre FROM resguardante r LEFT JOIN unidad_administrativa ua ON ua.id_unidad = r.id_unidad ORDER BY r.apellido_paterno, r.nombre") ?: [],
      'tipos' => parent::query("SELECT ae.id_activo_especifico AS id, ae.nombre, ga.nombre AS grupo_nombre, ag.nombre AS generico_nombre FROM activo_especifico ae INNER JOIN grupo_activo ga ON ga.id_grupo_activo = ae.id_grupo_activo INNER JOIN activo_generico ag ON ag.id_activo_generico = ga.id_activo_generico ORDER BY ag.nombre, ga.nombre, ae.nombre") ?: [],
    ];
  }

  public static function buscarUnidades(string $termino, int $limite = 5): array
  {
    $limite = max(1, min(20, $limite));
    $termino = trim((string) $termino);
    if ($termino === '') {
      return array_slice(CatalogoModel::unidades(), 0, $limite);
    }
    if (mb_strlen($termino, 'UTF-8') < 2) return [];
    return array_slice(CatalogoModel::buscarUnidades($termino, $limite), 0, $limite);
  }

  public static function buscarResguardantes(string $termino, int $limite = 5, int $unidadId = 0): array
  {
    $like = '%' . trim($termino) . '%';
    $params = ['term_csp' => $like, 'term_nombre' => $like, 'term_apellido_paterno' => $like, 'term_apellido_materno' => $like, 'term_completo' => $like];
    $where = "r.activo = 1 AND (r.csp LIKE :term_csp OR r.nombre LIKE :term_nombre OR r.apellido_paterno LIKE :term_apellido_paterno OR r.apellido_materno LIKE :term_apellido_materno OR CONCAT_WS(' ', r.nombre, r.apellido_paterno, r.apellido_materno) LIKE :term_completo)";
    if ($unidadId > 0) { $where .= ' AND r.id_unidad = :unidad'; $params['unidad'] = $unidadId; }
    return parent::query("SELECT r.id_resguardante, r.csp, CONCAT_WS(' ', r.nombre, r.apellido_paterno, NULLIF(r.apellido_materno, '')) AS nombre_completo, ua.codigo_ua, ua.nombre AS unidad_nombre FROM resguardante r LEFT JOIN unidad_administrativa ua ON ua.id_unidad = r.id_unidad WHERE $where ORDER BY r.apellido_paterno, r.nombre LIMIT " . max(1, min(20, $limite)), $params) ?: [];
  }

  public static function buscarGenericos(string $termino, int $limite = 5): array
  {
    $like = '%' . trim($termino) . '%';
    return parent::query('SELECT id_activo_generico, nombre FROM activo_generico WHERE activo = 1 AND nombre LIKE :term ORDER BY nombre LIMIT ' . max(1, min(20, $limite)), ['term' => $like]) ?: [];
  }

  public static function buscarGrupos(string $termino, int $limite = 5, int $genericoId = 0): array
  {
    $like = '%' . trim($termino) . '%'; $params = ['term' => $like]; $where = 'g.activo = 1 AND g.nombre LIKE :term';
    if ($genericoId > 0) { $where .= ' AND g.id_activo_generico = :generico'; $params['generico'] = $genericoId; }
    return parent::query("SELECT g.id_grupo_activo, g.id_activo_generico, g.nombre, a.nombre AS generico_nombre FROM grupo_activo g INNER JOIN activo_generico a ON a.id_activo_generico = g.id_activo_generico WHERE $where ORDER BY g.nombre LIMIT " . max(1, min(20, $limite)), $params) ?: [];
  }

  public static function buscarTipos(string $termino, int $limite = 5, int $genericoId = 0, int $grupoId = 0): array
  {
    $like = '%' . trim($termino) . '%'; $params = ['term_tipo' => $like, 'term_grupo' => $like, 'term_generico' => $like]; $where = 'ae.activo = 1 AND (ae.nombre LIKE :term_tipo OR ga.nombre LIKE :term_grupo OR ag.nombre LIKE :term_generico)';
    if ($genericoId > 0) { $where .= ' AND ag.id_activo_generico = :generico'; $params['generico'] = $genericoId; }
    if ($grupoId > 0) { $where .= ' AND ae.id_grupo_activo = :grupo'; $params['grupo'] = $grupoId; }
    return parent::query("SELECT ae.id_activo_especifico AS id, ae.nombre, ga.nombre AS grupo_nombre, ag.nombre AS generico_nombre FROM activo_especifico ae INNER JOIN grupo_activo ga ON ga.id_grupo_activo = ae.id_grupo_activo INNER JOIN activo_generico ag ON ag.id_activo_generico = ga.id_activo_generico WHERE $where ORDER BY ae.nombre LIMIT " . max(1, min(20, $limite)), $params) ?: [];
  }

  public static function inventario(array $filtros = []): array
  {
    $sql = self::BASE_SELECT . ' WHERE 1 = 1';
    $params = [];
    $terms = preg_split('/\s+/u', trim((string) ($filtros['q'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
    foreach ($terms as $index => $term) {
      $conditions = [];
      foreach (['b.clave_interna', 'b.numero_inventario', 'b.numero_serie', 'b.nombre_bien', 'm.nombre', 'mo.nombre', 'ae.nombre', 'r.csp', 'r.nombre', 'r.apellido_paterno', 'ua.codigo_ua', 'ua.nombre'] as $columnIndex => $column) {
        $key = 'q' . $index . '_' . $columnIndex;
        $conditions[] = "$column LIKE :$key";
        $params[$key] = '%' . $term . '%';
      }
      $sql .= ' AND (' . implode(' OR ', $conditions) . ')';
    }
    if (!empty($filtros['unidad'])) { $sql .= ' AND b.id_unidad = :unidad'; $params['unidad'] = (int) $filtros['unidad']; }
    if (!empty($filtros['resguardante'])) { $sql .= ' AND rg.id_resguardante = :resguardante'; $params['resguardante'] = (int) $filtros['resguardante']; }
    if (!empty($filtros['tipo'])) { $sql .= ' AND ae.id_activo_especifico = :tipo'; $params['tipo'] = (int) $filtros['tipo']; }
    if (!empty($filtros['generico'])) { $sql .= ' AND ag.id_activo_generico = :generico'; $params['generico'] = (int) $filtros['generico']; }
    if (!empty($filtros['grupo'])) { $sql .= ' AND ga.id_grupo_activo = :grupo'; $params['grupo'] = (int) $filtros['grupo']; }
    if (isset($filtros['estado']) && $filtros['estado'] !== '') { $sql .= ' AND b.activo = :estado'; $params['estado'] = (int) $filtros['estado']; }
    if (!empty($filtros['fecha_desde'])) { $sql .= ' AND b.fecha_registro >= :fecha_desde'; $params['fecha_desde'] = $filtros['fecha_desde'] . ' 00:00:00'; }
    if (!empty($filtros['fecha_hasta'])) { $sql .= ' AND b.fecha_registro < DATE_ADD(:fecha_hasta, INTERVAL 1 DAY)'; $params['fecha_hasta'] = $filtros['fecha_hasta'] . ' 00:00:00'; }
    if (!empty($filtros['sin_resguardante'])) { $sql .= ' AND b.activo = 1 AND rg.id_resguardo IS NULL'; }
    $sql .= ' GROUP BY b.id_bien, b.clave_interna, b.nic_cea, b.numero_inventario, b.nombre_bien, b.numero_serie, b.fecha_registro, b.activo, eu.nombre, ua.id_unidad, ua.codigo_ua, ua.nombre, m.nombre, mo.nombre, ae.id_activo_especifico, ae.nombre, ga.id_grupo_activo, ga.nombre, ag.id_activo_generico, ag.nombre';
    $sql .= ' ORDER BY b.fecha_registro ASC, b.numero_inventario ASC, b.id_bien ASC';
    return parent::query($sql, $params) ?: [];
  }

  public static function resumen(array $rows): array
  {
    $summary = ['total' => count($rows), 'activos' => 0, 'inactivos' => 0, 'con_resguardante' => 0, 'sin_resguardante' => 0, 'inconsistencias' => 0];
    foreach ($rows as $row) {
      if ((int) ($row['activo'] ?? 0) === 1) $summary['activos']++; else $summary['inactivos']++;
      $custodias = (int) ($row['custodias_activas'] ?? 0);
      if ($custodias > 0) $summary['con_resguardante']++; else $summary['sin_resguardante']++;
      if ($custodias > 1) $summary['inconsistencias']++;
    }
    return $summary;
  }
}
