<?php

class ReporteModel extends Model
{
  public static function inventarioHtml(array $bienes, string $titulo = 'Inventario de bienes informáticos'): string
  {
    $e = static fn($value): string => htmlspecialchars(trim((string) ($value ?? '')) !== '' ? trim((string) $value) : '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $fecha = static fn($value): string => ($value !== null && trim((string) $value) !== '') ? htmlspecialchars(substr((string) $value, 0, 10), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '—';
    $filas = '';
    foreach ($bienes as $bien) {
      $resguardante = trim((string) ($bien['resguardante_nombre'] ?? ''));
      $codigoUnidad = trim((string) ($bien['codigo_ua'] ?? ''));
      $nicClass = mb_strlen((string) ($bien['nic_cea'] ?? ''), 'UTF-8') > 12 ? 'code-wrap' : 'code-nowrap';
      $inventarioClass = mb_strlen((string) ($bien['numero_inventario'] ?? ''), 'UTF-8') > 14 ? 'code-wrap' : 'code-nowrap';
      $serieClass = mb_strlen((string) ($bien['numero_serie'] ?? ''), 'UTF-8') > 16 ? 'code-wrap' : 'code-nowrap';
      $unidadClass = mb_strlen($codigoUnidad, 'UTF-8') > 18 ? 'code-wrap' : 'code-nowrap';
      $resguardanteClass = mb_strlen($resguardante, 'UTF-8') > 24 ? 'name-wrap' : 'name-nowrap';
      $filas .= '<tr>'
        . '<td class="center code-nowrap">' . $fecha($bien['fecha_registro'] ?? null) . '</td>'
        . '<td class="center ' . $nicClass . '">' . $e($bien['nic_cea'] ?? null) . '</td>'
        . '<td class="center ' . $inventarioClass . '">' . $e($bien['numero_inventario'] ?? null) . '</td>'
        . '<td class="center ' . $serieClass . '">' . $e($bien['numero_serie'] ?? null) . '</td>'
        . '<td class="center asset-cell">' . $e($bien['activo_especifico_nombre'] ?? null) . '</td>'
        . '<td class="center ' . $resguardanteClass . '">' . ($resguardante !== '' ? $e($resguardante) : 'Sin resguardante') . '</td>'
        . '<td class="center ' . $unidadClass . '">' . ($codigoUnidad !== '' ? $e($codigoUnidad) : 'Sin código') . '</td>'
        . '<td class="center code-nowrap"><span class="estatus">' . ((int) ($bien['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo') . '</span></td>'
        . '</tr>';
    }
    return '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
      . '@page{size:letter portrait;margin:1.25cm .75cm 1.45cm}'
      . 'body{font-family:Arial,sans-serif;font-size:8.2px;font-weight:400;line-height:1.18;color:#000;margin:0;text-transform:uppercase}'
      . 'h1{font-size:16px;font-weight:400;color:#000;text-align:center;margin:0 0 7px;text-transform:uppercase}'
      . 'table{width:100%;border-collapse:collapse;table-layout:fixed}'
      . 'thead{display:table-header-group}tr{page-break-inside:avoid}'
      . 'th:nth-child(1),td:nth-child(1){width:10%}th:nth-child(2),td:nth-child(2){width:8%}th:nth-child(3),td:nth-child(3){width:11%}th:nth-child(4),td:nth-child(4){width:13%}th:nth-child(5),td:nth-child(5){width:18%}th:nth-child(6),td:nth-child(6){width:23%}th:nth-child(7),td:nth-child(7){width:11%}th:nth-child(8),td:nth-child(8){width:6%}'
      . 'th{background:#fff;color:#000;font-size:7.7px;font-weight:400;text-align:center;vertical-align:middle;line-height:1.12}'
      . 'th,td{border:.5pt solid #000;padding:2.5px 2px;font-weight:400;color:#000;text-align:center;vertical-align:middle;overflow-wrap:break-word;word-wrap:break-word;text-transform:uppercase}'
      . 'th{vertical-align:middle}.center,.left{text-align:center}.code-nowrap,.name-nowrap{white-space:nowrap;overflow-wrap:normal;word-break:normal}.code-wrap,.name-wrap{white-space:normal;overflow-wrap:anywhere;word-break:normal}.asset-cell{white-space:normal;overflow-wrap:break-word;word-break:normal}.estatus{font-weight:400}'
      . '</style></head><body><h1>Bienes</h1>'
      . '<table><colgroup><col style="width:10%"><col style="width:8%"><col style="width:11%"><col style="width:13%"><col style="width:18%"><col style="width:23%"><col style="width:11%"><col style="width:6%"></colgroup><thead><tr>'
      . '<th>Fecha de registro</th><th>CEA</th><th>Inventario</th><th>Serie</th><th>Activo específico</th><th>Resguardante</th><th>Dependencia</th><th>Estatus</th>'
      . '</tr></thead><tbody>' . $filas . '</tbody></table></body></html>';
  }

  /** Ficha imprimible construida con datos vigentes y la jerarquía relacional del bien. */
  public static function detalleBienHtml(array $bien): string
  {
    $e = static fn($value): string => htmlspecialchars(trim((string)($value ?? '')) !== '' ? trim((string)$value) : '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $datos = [
      'Clave interna CI' => $bien['clave_interna'] ?? null,
      'Número de inventario' => $bien['numero_inventario'] ?? null,
      'NIC / CEA' => $bien['nic_cea'] ?? null,
      'Nombre del bien' => $bien['nombre_bien'] ?? null,
      'Activo genérico' => $bien['activo_generico_nombre'] ?? null,
      'Grupo del activo' => $bien['grupo_nombre'] ?? null,
      'Activo específico' => $bien['activo_especifico_nombre'] ?? null,
      'Marca / modelo' => trim((string)($bien['marca_nombre'] ?? '') . ' ' . (string)($bien['modelo_nombre'] ?? '')),
      'Material' => $bien['material_nombre'] ?? null,
      'Color' => $bien['color_nombre'] ?? null,
      'Estado de uso' => $bien['estado_nombre'] ?? null,
      'Número de serie' => $bien['numero_serie'] ?? null,
      'Características' => $bien['caracteristicas'] ?? null,
      'Observaciones' => $bien['observaciones'] ?? null,
      'Valor' => isset($bien['valor']) && $bien['valor'] !== '' ? '$' . number_format((float)$bien['valor'], 2) . ' MXN' : null,
      'Fecha de alta' => $bien['fecha_alta'] ?? null,
      'Fecha de adquisición' => $bien['fecha_adquisicion'] ?? null,
      'Fecha de elaboración' => $bien['fecha_elaboracion'] ?? null,
      'Resguardante actual' => $bien['resguardante_nombre'] ?? null,
      'CSP' => $bien['resguardante_csp'] ?? null,
      'Unidad del bien' => trim((string)($bien['codigo_ua'] ?? '') . ' ' . (string)($bien['unidad_nombre'] ?? '')),
      'Ubicación' => $bien['ubicacion_fisica'] ?? null,
      'Municipio' => $bien['municipio'] ?? null,
      'Localidad' => $bien['localidad'] ?? null,
      'Piso' => $bien['piso'] ?? null,
      'Sección / Ala' => $bien['seccion_ala'] ?? null,
      'Cubículo' => $bien['cubiculo'] ?? null,
    ];
    $rows = '';
    foreach ($datos as $label => $value) $rows .= '<tr><th>' . $e($label) . '</th><td>' . $e($value) . '</td></tr>';
    $jerarquiaRows = '';
    foreach (($bien['jerarquia_administrativa']['ruta'] ?? []) as $nodo) {
      $valor = trim((string)($nodo['codigo_ua'] ?? '') . ' ' . (string)($nodo['nombre'] ?? ''));
      $jerarquiaRows .= '<tr><th>' . $e($nodo['tipo_nombre'] ?? 'Pendiente de asignar') . '</th><td>' . $e($valor) . '</td></tr>';
    }
    $componentRows = '';
    foreach (($bien['componentes'] ?? []) as $componente) {
      $componentRows .= '<tr><td>' . $e($componente['tipo_componente'] ?? null) . '</td><td>' . $e($componente['marca'] ?? null) . '</td><td>' . $e($componente['modelo'] ?? null) . '</td><td>' . $e($componente['numero_serie'] ?? null) . '</td><td>' . $e($componente['numero_inventario'] ?? null) . '</td></tr>';
    }
    return '<style>body{font:11px Arial,sans-serif;color:#202124}h1{font-size:19px;color:#680000;border-bottom:3px solid #D4AF37;padding-bottom:8px}h2{font-size:14px;color:#680000;margin:18px 0 7px}table{width:100%;border-collapse:collapse;margin:7px 0}th,td{border:1px solid #bbb;text-align:left;padding:5px;vertical-align:top}th{background:#f1f1f1;width:28%}</style><h1>Ficha del bien: ' . $e($bien['nombre_bien'] ?? null) . '</h1><h2>Identificación, características y ubicación</h2><table>' . $rows . '</table><h2>Jerarquía administrativa vigente</h2><table>' . ($jerarquiaRows ?: '<tr><td>Sin jerarquía administrativa disponible.</td></tr>') . '</table><h2>Componentes</h2><table><thead><tr><th>Componente</th><th>Marca</th><th>Modelo</th><th>Serie</th><th>Inventario / CI</th></tr></thead><tbody>' . ($componentRows ?: '<tr><td colspan="5">Sin componentes registrados.</td></tr>') . '</tbody></table>';
  }
}
