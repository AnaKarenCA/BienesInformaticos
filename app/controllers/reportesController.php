<?php

class reportesController extends InventoryController implements ControllerInterface
{
  public function index()
  {
    $this->can('reportes-exportar');
    Redirect::to('bienes');
  }

  private function reportTypeFromRequest(): string
  {
    $type = (string) ($_GET['reporte'] ?? 'general');
    if ($type === 'fecha') {
      return 'general';
    }
    return in_array($type, ['general', 'unidad', 'resguardante', 'tipo', 'estado', 'sin_resguardante'], true) ? $type : 'general';
  }

  private function reportFiltersFromRequest(string $reportType): array
  {
    return [
      'q' => trim((string) ($_GET['rq'] ?? '')),
      'unidad' => (int) ($_GET['unidad'] ?? 0),
      'resguardante' => (int) ($_GET['resguardante'] ?? 0),
      'tipo' => (int) ($_GET['tipo'] ?? 0),
      'generico' => (int) ($_GET['generico'] ?? 0),
      'grupo' => (int) ($_GET['grupo'] ?? 0),
      'estado' => in_array((string) ($_GET['estado'] ?? ''), ['0', '1'], true) ? (string) $_GET['estado'] : '',
      'fecha_desde' => $this->normalizeReportDate($_GET['fecha_desde'] ?? ''),
      'fecha_hasta' => $this->normalizeReportDate($_GET['fecha_hasta'] ?? ''),
      'sin_resguardante' => $reportType === 'sin_resguardante',
    ];
  }

  private function normalizeReportDate($value): string
  {
    $value = trim((string) $value);
    if ($value === '') return '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : '';
  }

  private function isAjaxReportRequest(): bool
  {
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
  }

  private function reportRequestError(string $message, int $status = 422): void
  {
    if ($this->isAjaxReportRequest()) {
      http_response_code($status);
      header('Content-Type: application/json; charset=utf-8');
      header('Cache-Control: no-store, private');
      echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
      return;
    }
    Flasher::error($message);
    Redirect::to('bienes');
  }

  public function buscar_catalogo($tipo = null)
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      if (!Auth::validate()) { http_response_code(401); echo json_encode(['success' => false, 'results' => [], 'message' => 'La sesión ya no está disponible.'], JSON_UNESCAPED_UNICODE); return; }
      $user = $this->requireActiveAccount();
      if (!$this->hasPermission('reportes-exportar', $user)) { http_response_code(403); echo json_encode(['success' => false, 'results' => [], 'message' => 'No tienes permiso para consultar catálogos de reportes.'], JSON_UNESCAPED_UNICODE); return; }
      $termino = trim((string) ($_GET['q'] ?? ''));
      if (mb_strlen($termino, 'UTF-8') > 100) { http_response_code(422); echo json_encode(['success' => false, 'results' => [], 'message' => 'La búsqueda es demasiado extensa.'], JSON_UNESCAPED_UNICODE); return; }
      $tipo = (string) $tipo;
      $unidadId = max(0, (int) ($_GET['unidad'] ?? 0));
      $genericoId = max(0, (int) ($_GET['generico'] ?? 0));
      $grupoId = max(0, (int) ($_GET['grupo'] ?? 0));
      $resultados = match ($tipo) {
        'unidad' => ReporteInventarioModel::buscarUnidades($termino),
        'resguardante' => ReporteInventarioModel::buscarResguardantes($termino, 5, $unidadId),
        'generico' => ReporteInventarioModel::buscarGenericos($termino),
        'grupo' => ReporteInventarioModel::buscarGrupos($termino, 5, $genericoId),
        'tipo' => ReporteInventarioModel::buscarTipos($termino, 5, $genericoId, $grupoId),
        default => throw new InvalidArgumentException('Tipo de catálogo no válido.'),
      };
      echo json_encode(['success' => true, 'results' => $resultados, 'message' => $resultados ? '' : 'No se encontraron coincidencias.'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (InvalidArgumentException $e) {
      http_response_code(422); echo json_encode(['success' => false, 'results' => [], 'message' => 'El tipo de búsqueda no es válido.'], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
      http_response_code(500); if (function_exists('logger')) logger('Error en buscador de reportes: ' . $e->getMessage(), 'error');
      echo json_encode(['success' => false, 'results' => [], 'message' => 'No fue posible consultar coincidencias. Inténtalo nuevamente.'], JSON_UNESCAPED_UNICODE);
    }
  }
  public function exportar_pdf()
  {
    $this->can('reportes-exportar');
    $format = strtolower(trim((string) ($_GET['formato'] ?? 'pdf')));
    if (!in_array($format, ['pdf', 'excel', 'qr'], true)) {
      $this->reportRequestError('Selecciona un formato de exportación válido.'); return;
    }
    $reportType = $this->reportTypeFromRequest();
    $filters = $this->reportFiltersFromRequest($reportType);
    $fechaDesdeSolicitada = trim((string) ($_GET['fecha_desde'] ?? ''));
    $fechaHastaSolicitada = trim((string) ($_GET['fecha_hasta'] ?? ''));
    if (($fechaDesdeSolicitada !== '' && $filters['fecha_desde'] === '') || ($fechaHastaSolicitada !== '' && $filters['fecha_hasta'] === '')) {
      $this->reportRequestError('Las fechas deben utilizar el formato AAAA-MM-DD.'); return;
    }
    if ($filters['fecha_desde'] !== '' && $filters['fecha_hasta'] !== '' && $filters['fecha_desde'] > $filters['fecha_hasta']) {
      $this->reportRequestError('La fecha inicial no puede ser posterior a la fecha final.'); return;
    }
    if (in_array($reportType, ['unidad', 'resguardante', 'tipo'], true)) {
      if ($reportType === 'tipo') {
        if ((int) ($filters['tipo'] ?? 0) < 1 && (int) ($filters['grupo'] ?? 0) < 1 && (int) ($filters['generico'] ?? 0) < 1) { $this->reportRequestError('Selecciona un nivel de clasificación válido antes de generar el reporte.'); return; }
      } else {
        $required = ['unidad' => 'unidad administrativa', 'resguardante' => 'resguardante'][$reportType];
        $value = (int) ($filters[$reportType] ?? 0);
        if ($value < 1) { $this->reportRequestError('Selecciona un ' . $required . ' válido antes de generar el reporte.'); return; }
      }
    }
    $bienes = ReporteInventarioModel::inventario($filters);
    if (!$bienes) {
      if ($this->isAjaxReportRequest()) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode(['success' => false, 'message' => 'No existen bienes para los criterios seleccionados.'], JSON_UNESCAPED_UNICODE);
        return;
      }
        Flasher::info('No existen bienes para los criterios seleccionados.'); Redirect::to('bienes'); return;
    }
    if ($format === 'excel') {
      $this->streamInventoryExcel($bienes);
      return;
    }
    if ($format === 'qr') {
      $this->streamQrLabelsPdf($bienes);
      return;
    }
    $criterios = [];
    $primero = $bienes[0];
    if (!empty($filters['unidad'])) $criterios[] = 'Unidad administrativa: ' . ($primero['unidad_nombre'] ?? 'Seleccionada');
    if (!empty($filters['resguardante'])) $criterios[] = 'Resguardante: ' . ($primero['resguardante_nombre'] ?? 'Seleccionado');
    if (!empty($filters['generico'])) $criterios[] = 'Activo genérico: ' . ($primero['activo_generico_nombre'] ?? 'Seleccionado');
    if (!empty($filters['grupo'])) $criterios[] = 'Grupo: ' . ($primero['grupo_nombre'] ?? 'Seleccionado');
    if (!empty($filters['tipo'])) $criterios[] = 'Activo específico: ' . ($primero['activo_especifico_nombre'] ?? 'Seleccionado');
    if ($filters['estado'] !== '') $criterios[] = 'Estado: ' . ((string) $filters['estado'] === '1' ? 'Activos' : 'Inactivos');
    if ($filters['fecha_desde'] !== '') $criterios[] = 'Desde: ' . $filters['fecha_desde'];
    if ($filters['fecha_hasta'] !== '') $criterios[] = 'Hasta: ' . $filters['fecha_hasta'];
    $titulos = ['general' => 'Inventario general', 'unidad' => 'Inventario por unidad administrativa', 'resguardante' => 'Inventario por resguardante', 'tipo' => 'Inventario por clasificación de activo', 'estado' => 'Inventario por estado', 'sin_resguardante' => 'Inventario sin resguardante'];
    $titulo = ($titulos[$reportType] ?? 'Reporte de inventario') . ($criterios ? ' — ' . implode(' · ', $criterios) : '');
    $pdf = new BeePdf();
    $pdf->streamPdf(true);
    $pdf->setPageNumbering(true);
    $pdf->setSize('letter');
    $pdf->setOrientation('portrait');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    $generadoEn = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    $nombreArchivo = 'Inventario_' . $generadoEn->format('YmdHi');
    $pdf->create($nombreArchivo, ReporteModel::inventarioHtml($bienes, $titulo), true);
  }

  private function streamInventoryExcel(array $bienes): void
  {
    if (!class_exists('ZipArchive')) throw new RuntimeException('La generación de archivos Excel no está disponible en este servidor.');
    $xml = static function (string $value): string {
      return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $cell = static function ($value) use ($xml): string {
      $value = (string) ($value ?? '');
      return '<c t="inlineStr"><is><t xml:space="preserve">' . $xml($value) . '</t></is></c>';
    };
    $headers = ['Fecha de registro', 'CEA', 'Inventario', 'Serie', 'Activo específico', 'Resguardante', 'Dependencia', 'Estatus'];
    $rows = [$headers];
    foreach ($bienes as $bien) {
      $dependencia = trim(implode(' - ', array_filter([(string) ($bien['codigo_ua'] ?? ''), (string) ($bien['unidad_nombre'] ?? '')], static fn($value) => $value !== '')));
      $resguardante = trim(implode(' | ', array_filter([(string) ($bien['resguardante_csp'] ?? ''), (string) ($bien['resguardante_nombre'] ?? '')], static fn($value) => $value !== '')));
      $rows[] = [
        (string) ($bien['fecha_registro'] ?? ''),
        (string) ($bien['nic_cea'] ?? ''),
        (string) ($bien['numero_inventario'] ?? ''),
        (string) ($bien['numero_serie'] ?? ''),
        (string) ($bien['activo_especifico_nombre'] ?? ''),
        $resguardante,
        $dependencia,
        (int) ($bien['activo'] ?? 0) === 1 ? 'Activo' : 'Inactivo',
      ];
    }
    $sheetRows = '';
    foreach ($rows as $rowIndex => $row) {
      $cells = '';
      foreach ($row as $columnIndex => $value) {
        $column = '';
        $number = $columnIndex + 1;
        while ($number > 0) { $remainder = ($number - 1) % 26; $column = chr(65 + $remainder) . $column; $number = (int) (($number - $remainder) / 26); }
        $cells .= '<c r="' . $column . ($rowIndex + 1) . '" t="inlineStr"><is><t xml:space="preserve">' . $xml((string) $value) . '</t></is></c>';
      }
      $sheetRows .= '<row r="' . ($rowIndex + 1) . '">' . $cells . '</row>';
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheetRows . '</sheetData></worksheet>';
    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Inventario" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>';
    $temporary = tempnam(sys_get_temp_dir(), 'inventario_xlsx_');
    $zip = new ZipArchive();
    if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('No fue posible preparar el archivo Excel.');
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rootRels);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();
    $generated = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    $filename = 'Inventario_' . $generated->format('YmdHi') . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string) filesize($temporary));
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    readfile($temporary);
    @unlink($temporary);
  }

  /** Genera etiquetas QR agrupadas en hojas de 3 x 3 etiquetas. */
  private function streamQrLabelsPdf(array $bienes): void
  {
    $escape = static fn($value): string => htmlspecialchars(trim((string) ($value ?? '')) ?: '—', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $labels = [];
    foreach ($bienes as $bien) {
      try { $qr = BienModel::codigoQr((int) ($bien['id_bien'] ?? 0)); }
      catch (Throwable $e) { continue; }
      if (empty($qr['svg'])) continue;
      $src = 'data:image/svg+xml;base64,' . base64_encode((string) $qr['svg']);
      $labels[] = '<td class="label"><img src="' . $src . '" alt="Código QR"><strong>' . $escape($bien['clave_interna'] ?? null) . '</strong><span>' . $escape($bien['numero_inventario'] ?? null) . '</span></td>';
    }
    if (!$labels) throw new RuntimeException('No fue posible generar las etiquetas QR seleccionadas.');

    $pages = '';
    foreach (array_chunk($labels, 9) as $pageIndex => $pageLabels) {
      $rows = '';
      foreach (array_chunk($pageLabels, 3) as $row) {
        while (count($row) < 3) $row[] = '<td class="label empty"></td>';
        $rows .= '<tr>' . implode('', $row) . '</tr>';
      }
      $pages .= '<table class="sheet' . ($pageIndex < (int) ceil(count($labels) / 9) - 1 ? ' page-break' : '') . '"><tbody>' . $rows . '</tbody></table>';
    }

    $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><style>'
      . '@page{size:letter portrait;margin:.65cm}.sheet{width:100%;height:9.45in;border-collapse:collapse;table-layout:fixed;page-break-inside:avoid}.sheet.page-break{page-break-after:always}.label{width:33.333%;height:3.15in;padding:.16in;text-align:center;vertical-align:middle;border:.35pt solid #b8b8b8;font-family:Arial,sans-serif}.label img{display:block;width:1.85in;height:1.85in;margin:0 auto .12in}.label strong,.label span{display:block;line-height:1.15;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.label strong{font-size:10pt;color:#111}.label span{margin-top:.05in;font-size:8pt;color:#555}.label.empty{border-color:transparent}'
      . '</style></head><body>' . $pages . '</body></html>';
    $pdf = new BeePdf();
    $pdf->streamPdf(true);
    $pdf->setPageNumbering(false);
    $pdf->setSize('letter');
    $pdf->setOrientation('portrait');
    $generated = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
    $pdf->create('Etiquetas_QR_' . $generated->format('YmdHi'), $html, true);
  }

  /** Genera la ficha PDF del bien desde la misma librería usada por los reportes. */
  public function bien($id = null)
  {
    $this->can('bienes-consultar');
    $this->can('bienes-imprimir');
    $bien = BienModel::porId((int) $id);
    if (!$bien) { Flasher::error('El bien solicitado no existe.'); Redirect::to('bienes'); }
    $pdf = new BeePdf();
    $pdf->streamPdf(true);
    $filename = 'bien-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)($bien['clave_interna'] ?: $bien['id_bien']));
    $pdf->create($filename, ReporteModel::detalleBienHtml($bien), true);
  }

  public function documento($tipo = 'tarjeta', $id = null)
  {
    $this->can('documentos-generar');
    $tipo = in_array((string) $tipo, ['tarjeta', 'resguardo', 'baja'], true) ? (string) $tipo : 'tarjeta';
    $bienId = (int) $id;
    // PRG: el PDF siempre se genera desde GET, nunca como respuesta directa
    // a un POST, para evitar entradas reenviables en el historial.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
      if (!Csrf::validate($_POST['csrf'] ?? '')) {
        Flasher::error(get_bee_message(0));
        Redirect::to('resguardos/' . ($tipo === 'resguardo' ? 'resguardo_equipo' : ($tipo === 'baja' ? 'baja_resguardante' : 'tarjeta')) . '/' . $bienId);
      }
      $observaciones = trim((string) ($_POST['observaciones'] ?? ''));
      if ($tipo === 'baja' && ($_POST['confirmar_baja'] ?? '') === '1') {
        try {
          $this->can('bienes-desactivar');
          ResguardoModel::darDeBaja($bienId, $_POST['fecha_baja'] ?? date('Y-m-d'), trim($_POST['motivo'] ?? ''), $observaciones, get_user() ?: null);
        } catch (Exception $e) {
          Flasher::error($e->getMessage());
          Redirect::to('resguardos/baja_resguardante/' . $bienId);
        }
      }
      $_SESSION['report_document_request'] = ['tipo' => $tipo, 'id' => $bienId, 'observaciones' => $observaciones, 'expires_at' => time() + 120];
      Redirect::to('reportes/documento/' . rawurlencode($tipo) . '/' . $bienId);
    }

    $observaciones = '';
    $queued = $_SESSION['report_document_request'] ?? null;
    if (is_array($queued) && (int) ($queued['expires_at'] ?? 0) >= time() && (string) ($queued['tipo'] ?? '') === $tipo && (int) ($queued['id'] ?? 0) === $bienId) {
      $observaciones = trim((string) ($queued['observaciones'] ?? ''));
    }
    unset($_SESSION['report_document_request']);

    $bien = BienModel::porId($bienId);
    if (!$bien) { Flasher::error('El bien solicitado no existe.'); Redirect::to('bienes'); }
    $titulos = ['tarjeta' => 'Tarjeta de resguardo', 'resguardo' => 'Resguardo del equipo', 'baja' => 'Baja de resguardante'];
    $titulo = $titulos[$tipo] ?? 'Documento de resguardo';
    $codigoUA = !empty($bien['codigo_ua']) ? $bien['codigo_ua'] : 'Sin código UA';
    $nombreResguardante = !empty($bien['resguardante_nombre'])
      ? '<strong>' . htmlspecialchars($bien['resguardante_csp'] ?: 'CSP no capturado') . '</strong><br><small>' . htmlspecialchars($bien['resguardante_nombre']) . '</small>'
      : 'Sin asignar';
    $unidadResguardante = !empty($bien['resguardante_unidad_nombre'])
      ? htmlspecialchars($bien['resguardante_unidad_nombre']) . '<br><small>' . htmlspecialchars(!empty($bien['resguardante_codigo_ua']) ? $bien['resguardante_codigo_ua'] : 'Sin código UA') . '</small>'
      : 'Sin unidad registrada';
    $contenido = '<style>body{font:12px Arial;color:#333}h1{color:#680000;border-bottom:3px solid #D4AF37;padding-bottom:8px}.linea{margin:14px 0;border-bottom:1px solid #777}small{font-size:10px;color:#555}</style>' .
      '<h1>' . htmlspecialchars($titulo) . '</h1><p><strong>CI:</strong> ' . htmlspecialchars($bien['clave_interna'] ?? '—') . '</p><p><strong>Número de inventario de Control Interno:</strong> ' . htmlspecialchars($bien['numero_inventario'] ?? '—') . '</p><p><strong>Bien:</strong> ' . htmlspecialchars($bien['nombre_bien']) . '</p><p><strong>Serie:</strong> ' . htmlspecialchars($bien['numero_serie'] ?? '—') . '</p><p><strong>Unidad del bien:</strong> ' . htmlspecialchars($bien['unidad_nombre']) . '<br><small>' . htmlspecialchars($codigoUA) . '</small></p><p><strong>Resguardante:</strong><br>' . $nombreResguardante . '</p><p><strong>Unidad administrativa del resguardante:</strong><br>' . $unidadResguardante . '</p>' . ($observaciones ? '<p><strong>Observaciones:</strong><br>' . nl2br(htmlspecialchars($observaciones)) . '</p>' : '') . '<br><div class="linea"></div><p>Firma del resguardante</p>';
    $pdf = new BeePdf(); $pdf->streamPdf(true); $pdf->create(strtolower(str_replace(' ', '-', $titulo)), $contenido, true);
  }
}
