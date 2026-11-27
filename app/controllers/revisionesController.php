<?php

class revisionesController extends InventoryController implements ControllerInterface
{
  private function hasCampaignPermission(string $permission): bool
  {
    return $this->hasPermission($permission) || $this->hasPermission('revisiones-campanas-administrar');
  }

  private function requireCampaignPermission(string $permission): void
  {
    if (!$this->hasCampaignPermission($permission)) $this->can($permission);
  }

  public function index(): void
  {
    $this->can('revisiones-consultar');
    $this->setTitle('Campañas de revisión');
    $this->renderInventory('index', [
      'campanas' => RevisionModel::campañas(),
      'can_manage_campaigns' => $this->hasCampaignPermission('revisiones-campanas-cancelar') || $this->hasCampaignPermission('revisiones-campanas-crear'),
      'can_create_campaigns' => $this->hasCampaignPermission('revisiones-campanas-crear'),
      'can_cancel_campaigns' => $this->hasCampaignPermission('revisiones-campanas-cancelar'),
      'can_export_campaigns' => $this->hasPermission('revisiones-exportar') || $this->hasPermission('revisiones-campanas-administrar'),
    ]);
  }

  public function crear(): void
  {
    $this->requireCampaignPermission('revisiones-campanas-crear');
    $this->setTitle('Nueva campaña de revisión');
    $this->renderInventory('crear', [
      'unidades' => CatalogoModel::unidadesConJerarquia(),
      'resguardantes' => ResguardanteModel::activos(),
    ]);
  }

  public function buscar_unidades(): void
  {
    $this->responderOpciones('unidades', function (string $termino): array {
      return CatalogoModel::buscarUnidades($termino, 5);
    });
  }

  public function buscar_resguardantes(): void
  {
    $this->responderOpciones('resguardantes', function (string $termino): array {
      return ResguardanteModel::buscarActivosParaRegistro($termino, 5);
    });
  }

  public function buscar_bienes(): void
  {
    $this->responderOpciones('bienes', function (string $termino): array {
      if (mb_strlen($termino, 'UTF-8') < 2) return [];
      return BienModel::buscar(['q' => $termino, 'activo' => 1], 5);
    });
  }

  private function responderOpciones(string $tipo, callable $busqueda): void
  {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    try {
      $this->requireCampaignPermission('revisiones-campanas-crear');
      $termino = trim((string) preg_replace('/\s+/u', ' ', (string) ($_GET['q'] ?? '')));
      $resultados = mb_strlen($termino, 'UTF-8') >= 2 && mb_strlen($termino, 'UTF-8') <= 100 ? $busqueda($termino) : [];
      echo json_encode(['success' => true, 'type' => $tipo, 'results' => $resultados], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    } catch (Throwable $e) {
      http_response_code(500);
      echo json_encode(['success' => false, 'results' => [], 'message' => 'No fue posible consultar opciones.'], JSON_UNESCAPED_UNICODE);
    }
  }

  public function guardar(): void
  {
    try {
      $this->requireCampaignPermission('revisiones-campanas-crear');
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new RuntimeException('La solicitud no es válida.');
      $nombre = trim((string) ($_POST['nombre'] ?? ''));
      $alcance = (string) ($_POST['alcance'] ?? '');
      $inicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
      $limite = trim((string) ($_POST['fecha_limite'] ?? ''));
      if (mb_strlen($nombre, 'UTF-8') < 3 || mb_strlen($nombre, 'UTF-8') > 180) throw new InvalidArgumentException('Escribe un nombre de campaña de 3 a 180 caracteres.');
      if (!in_array($alcance, ['UNIDAD','RESGUARDANTE','SELECCION'], true)) throw new InvalidArgumentException('Selecciona un alcance válido.');
      if (!DateTimeImmutable::createFromFormat('!Y-m-d', $inicio) || !DateTimeImmutable::createFromFormat('!Y-m-d', $limite) || $inicio > $limite) throw new InvalidArgumentException('Revisa las fechas de inicio y límite.');
      $datos = ['nombre' => $nombre, 'alcance' => $alcance, 'fecha_inicio' => $inicio, 'fecha_limite' => $limite, 'estado' => 'VIGENTE'];
      if ($alcance === 'UNIDAD') $datos['id_unidad'] = max(0, (int) ($_POST['id_unidad'] ?? 0));
      if ($alcance === 'RESGUARDANTE') $datos['id_resguardante'] = max(0, (int) ($_POST['id_resguardante'] ?? 0));
      if (($alcance === 'UNIDAD' && !$datos['id_unidad']) || ($alcance === 'RESGUARDANTE' && !$datos['id_resguardante'])) throw new InvalidArgumentException('Selecciona el alcance de la campaña.');
      $datos['bienes'] = $_POST['bienes'] ?? [];
      $usuario = $this->requireActiveAccount();
      $id = RevisionModel::crearCampana($datos, (int) $usuario['id']);
      AuditLogger::record(['accion' => 'INSERT', 'modulo' => 'revisiones', 'tabla_seccion' => 'revision_campana', 'id_registro' => (string) $id, 'observaciones' => 'Se creó la campaña de revisión ' . $nombre . '.']);
      Flasher::success('Campaña creada. Los bienes activos quedaron registrados como participantes.');
    } catch (Throwable $e) {
      Flasher::error($e->getMessage());
      Redirect::to('revisiones/crear');
      return;
    }
    Redirect::to('revisiones');
  }

  public function cambiar_estado($id = null): void
  {
    try {
      $this->requireCampaignPermission('revisiones-campanas-cancelar');
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new RuntimeException('La solicitud no es válida.');
      $campaignId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
      $estado = (string) ($_POST['estado'] ?? '');
      if ($estado !== 'CANCELADA') throw new RuntimeException('Las campañas se finalizan automáticamente al revisar todos sus bienes.');
      if (!$campaignId || !RevisionModel::cambiarEstadoCampana((int) $campaignId, $estado)) throw new RuntimeException('No fue posible cambiar el estado de la campaña.');
      AuditLogger::record(['accion' => 'UPDATE', 'modulo' => 'revisiones', 'tabla_seccion' => 'revision_campana', 'id_registro' => (string) $campaignId, 'observaciones' => 'La campaña cambió a estado ' . $estado . '.']);
      Flasher::success('Estado de campaña actualizado.');
    } catch (Throwable $e) {
      Flasher::error($e->getMessage());
    }
    Redirect::to('revisiones');
  }

  public function registrar($id = null): void
  {
    $this->can('revisiones-registrar');
    $bienId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $bien = $bienId ? BienModel::porId((int) $bienId) : [];
    if (!$bien) { Flasher::error('No encontramos el bien solicitado.'); Redirect::to('identificar'); return; }
    $campanaId = filter_var($_GET['campana'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    if ($campanaId && !RevisionModel::campanaPendienteParaBien((int) $campanaId, (int) $bienId)) $campanaId = null;
    $this->setTitle('Registrar revisión');
    $this->renderInventory('registrar', ['bien' => $bien, 'revision_resumen' => RevisionModel::resumenBien((int) $bienId), 'estados_uso' => CatalogoModel::estados(), 'id_campana' => $campanaId]);
  }

  public function guardar_revision($id = null): void
  {
    try {
      $this->can('revisiones-registrar');
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf'] ?? '')) throw new RuntimeException('La solicitud no es válida.');
      $bienId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
      $bien = $bienId ? BienModel::porId((int) $bienId) : [];
      if (!$bien) throw new RuntimeException('No encontramos el bien solicitado.');
      $resultado = (string) ($_POST['resultado'] ?? '');
      if (!in_array($resultado, ['CONFORME','CON_OBSERVACIONES','NO_LOCALIZADO'], true)) throw new InvalidArgumentException('Selecciona el resultado de la revisión.');
      $observaciones = trim((string) ($_POST['observaciones'] ?? ''));
      if (mb_strlen($observaciones, 'UTF-8') > 1500) throw new InvalidArgumentException('Las notas de revisión exceden la longitud permitida.');
      if ($resultado === 'NO_LOCALIZADO' && $observaciones === '') throw new InvalidArgumentException('Explica en las notas que el bien no se encontró en la ubicación registrada.');
      $campanaId = filter_var($_POST['id_campana'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
      if ($campanaId && !RevisionModel::campanaPendienteParaBien((int) $campanaId, (int) $bienId)) throw new InvalidArgumentException('El bien ya no está pendiente en la campaña seleccionada.');
      $usuario = $this->requireActiveAccount();
      $location = trim(implode(' / ', array_filter([(string) ($bien['municipio'] ?? ''), (string) ($bien['localidad'] ?? ''), (string) ($bien['piso'] ?? ''), (string) ($bien['seccion_ala'] ?? ''), (string) ($bien['cubiculo'] ?? '')])));
      $revisionId = RevisionModel::registrarRevision([
        'id_bien' => (int) $bienId, 'resultado' => $resultado,
        'id_estado_uso' => max(0, (int) ($_POST['id_estado_uso'] ?? 0)),
        'ubicacion_esperada' => $location,
        'resguardante_esperado' => trim((string) ($bien['resguardante_nombre'] ?? '')),
        'id_campana' => $campanaId, 'ubicacion_verificada' => null, 'observaciones' => $observaciones,
      ], (int) $usuario['id']);
      AuditLogger::record(['accion' => 'INSERT', 'modulo' => 'revisiones', 'tabla_seccion' => 'revision_bien', 'id_registro' => (string) ($revisionId['revision_id'] ?? 0), 'observaciones' => 'Se registró una revisión física con resultado ' . $resultado . '.']);
      if (!empty($revisionId['campaign_completed'])) {
        Flasher::success('Revisión registrada. La campaña se completó automáticamente; ya puedes exportar sus resultados.');
        Redirect::to('revisiones?campana_completada=' . (int) $revisionId['campaign_id']);
        return;
      }
      Flasher::success('Revisión registrada. No se modificaron los datos del bien.');
      Redirect::to('bienes/detalle/' . (int) $bienId);
    } catch (Throwable $e) {
      Flasher::error($e->getMessage());
      Redirect::to('revisiones/registrar/' . (int) $id);
    }
  }

  public function exportar_campana($id = null): void
  {
    if (!$this->hasPermission('revisiones-exportar') && !$this->hasPermission('revisiones-campanas-administrar')) $this->can('revisiones-exportar');
    $campaignId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$campaignId) { Flasher::error('La campaña solicitada no es válida.'); Redirect::to('revisiones'); return; }
    $rows = RevisionModel::resultadosCampana((int) $campaignId);
    if (!$rows) { Flasher::error('La campaña no tiene resultados para exportar.'); Redirect::to('revisiones'); return; }
    $escape = static fn($value): string => '"' . str_replace('"', '""', (string) ($value ?? '')) . '"';
    $csv = "\xEF\xBB\xBF" . implode(',', array_map($escape, ['Campaña', 'Bien', 'Clave interna', 'Inventario', 'Resultado', 'Revisor', 'Fecha y hora', 'Estado de uso', 'Notas'])) . "\r\n";
    foreach ($rows as $row) {
      $csv .= implode(',', array_map($escape, [
        $row['campana_nombre'], $row['nombre_bien'], $row['clave_interna'], $row['numero_inventario'],
        str_replace('_', ' ', $row['resultado']), $row['revisor'], $row['fecha_revision'], $row['estado_uso'], $row['observaciones'],
      ])) . "\r\n";
    }
    $filename = 'Resultados_revision_' . (int) $campaignId . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo $csv;
  }
}
