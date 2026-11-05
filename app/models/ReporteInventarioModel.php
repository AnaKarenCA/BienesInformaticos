<?php

/** Consultas agrupadas para reportes del inventario actual. */
class ReporteInventarioModel extends Model
{
  private const BASE_SELECT = "SELECT
      b.id_bien, b.clave_interna, b.numero_inventario, b.nombre_bien, b.numero_serie,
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
    if (isset($filtros['estado']) && $filtros['estado'] !== '') { $sql .= ' AND b.activo = :estado'; $params['estado'] = (int) $filtros['estado']; }
    if (!empty($filtros['sin_resguardante'])) { $sql .= ' AND b.activo = 1 AND rg.id_resguardo IS NULL'; }
    $sql .= ' GROUP BY b.id_bien, b.clave_interna, b.numero_inventario, b.nombre_bien, b.numero_serie, b.activo, eu.nombre, ua.id_unidad, ua.codigo_ua, ua.nombre, m.nombre, mo.nombre, ae.id_activo_especifico, ae.nombre, ga.id_grupo_activo, ga.nombre, ag.id_activo_generico, ag.nombre';
    $sql .= ' ORDER BY b.clave_interna, b.id_bien';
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
