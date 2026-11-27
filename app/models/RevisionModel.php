<?php

class RevisionModel extends Model
{
  public static function campanaPendienteParaBien(int $campanaId, int $bienId): bool
  {
    if ($campanaId < 1 || $bienId < 1) return false;
    return (bool) parent::query("SELECT cb.id_campana_bien FROM revision_campana_bien cb INNER JOIN revision_campana c ON c.id_campana=cb.id_campana WHERE cb.id_campana=:campana AND cb.id_bien=:bien AND cb.estado='PENDIENTE' AND c.estado='VIGENTE' LIMIT 1", ['campana' => $campanaId, 'bien' => $bienId]);
  }
  public static function resumenBien(int $bienId): array
  {
    if ($bienId < 1) return ['estado' => 'SIN_PROGRAMACION', 'ultima' => null, 'campana' => null];
    $pending = parent::query("SELECT c.id_campana,c.nombre,c.fecha_limite,c.estado FROM revision_campana_bien cb
      INNER JOIN revision_campana c ON c.id_campana=cb.id_campana
      WHERE cb.id_bien=:bien AND cb.estado='PENDIENTE' AND c.estado IN ('BORRADOR','VIGENTE')
      ORDER BY c.fecha_limite ASC,c.id_campana DESC LIMIT 1", ['bien' => $bienId]);
    if ($pending) return ['estado' => 'PENDIENTE', 'ultima' => null, 'campana' => $pending[0]];
    $latest = parent::query("SELECT r.id_revision,r.fecha_revision,r.resultado,u.username AS revisor,c.nombre AS campana_nombre
      FROM revision_bien r LEFT JOIN bee_users u ON u.id=r.id_usuario_revisor LEFT JOIN revision_campana c ON c.id_campana=r.id_campana
      WHERE r.id_bien=:bien AND r.anulada=0 ORDER BY r.fecha_revision DESC,r.id_revision DESC LIMIT 1", ['bien' => $bienId]);
    return ['estado' => $latest ? 'REVISADO' : 'SIN_PROGRAMACION', 'ultima' => $latest[0] ?? null, 'campana' => null];
  }

  public static function campañas(): array
  {
    return parent::query("SELECT c.*, u.username AS creador,
      ua.codigo_ua AS alcance_codigo_ua, ua.nombre AS alcance_unidad,
      CONCAT_WS(' ', rr.nombre, rr.apellido_paterno, NULLIF(rr.apellido_materno, '')) AS alcance_resguardante, rr.csp AS alcance_csp,
      COUNT(cb.id_campana_bien) AS bienes_total,
      COALESCE(SUM(cb.estado = 'REVISADO'), 0) AS revisados,
      COALESCE(SUM(cb.estado = 'PENDIENTE'), 0) AS pendientes,
      COALESCE(SUM(cb.estado = 'FUERA_ALCANCE'), 0) AS fuera_alcance
      FROM revision_campana c
      LEFT JOIN bee_users u ON u.id = c.id_usuario_creador
      LEFT JOIN unidad_administrativa ua ON ua.id_unidad = c.id_unidad
      LEFT JOIN resguardante rr ON rr.id_resguardante = c.id_resguardante
      LEFT JOIN revision_campana_bien cb ON cb.id_campana = c.id_campana
      GROUP BY c.id_campana
      ORDER BY FIELD(c.estado, 'VIGENTE','BORRADOR','CERRADA','CANCELADA'), c.fecha_limite ASC, c.id_campana DESC") ?: [];
  }

  public static function crearCampana(array $datos, int $usuarioId): int
  {
    $pdo = parent::connect(true);
    $pdo->beginTransaction();
    try {
      $insert = $pdo->prepare('INSERT INTO revision_campana (nombre, alcance, id_unidad, id_resguardante, fecha_inicio, fecha_limite, estado, id_usuario_creador) VALUES (:nombre,:alcance,:unidad,:resguardante,:inicio,:limite,:estado,:usuario)');
      $insert->execute([
        'nombre' => $datos['nombre'], 'alcance' => $datos['alcance'],
        'unidad' => $datos['id_unidad'] ?? null, 'resguardante' => $datos['id_resguardante'] ?? null,
        'inicio' => $datos['fecha_inicio'], 'limite' => $datos['fecha_limite'],
        'estado' => $datos['estado'], 'usuario' => $usuarioId
      ]);
      $campaignId = (int) $pdo->lastInsertId();
      $params = [];
      $where = ['b.activo = 1'];
      if ($datos['alcance'] === 'UNIDAD') {
        $where[] = 'b.id_unidad = :unidad';
        $params['unidad'] = (int) $datos['id_unidad'];
      } elseif ($datos['alcance'] === 'RESGUARDANTE') {
        $where[] = 'EXISTS (SELECT 1 FROM resguardo rg WHERE rg.id_bien=b.id_bien AND rg.id_resguardante=:resguardante AND rg.activo=1)';
        $params['resguardante'] = (int) $datos['id_resguardante'];
      } else {
        $ids = array_values(array_unique(array_filter(array_map('intval', $datos['bienes'] ?? []), static fn($id) => $id > 0)));
        if (!$ids) throw new InvalidArgumentException('Selecciona al menos un bien activo.');
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $query = $pdo->prepare("SELECT b.id_bien FROM bien b WHERE b.activo=1 AND b.id_bien IN ($marks)");
        $query->execute($ids);
        $selected = $query->fetchAll(PDO::FETCH_COLUMN);
        if (!$selected) throw new InvalidArgumentException('No hay bienes activos para la selección indicada.');
        $insertAsset = $pdo->prepare('INSERT INTO revision_campana_bien (id_campana,id_bien) VALUES (?,?)');
        foreach ($selected as $bienId) $insertAsset->execute([$campaignId, (int) $bienId]);
        $pdo->commit();
        return $campaignId;
      }
      $query = $pdo->prepare('SELECT b.id_bien FROM bien b WHERE ' . implode(' AND ', $where));
      $query->execute($params);
      $insertAsset = $pdo->prepare('INSERT INTO revision_campana_bien (id_campana,id_bien) VALUES (?,?)');
      foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $bienId) $insertAsset->execute([$campaignId, (int) $bienId]);
      $pdo->commit();
      return $campaignId;
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }
  }

  public static function cambiarEstadoCampana(int $campaignId, string $estado): bool
  {
    $allowed = ['CANCELADA' => ['BORRADOR', 'VIGENTE']];
    if ($campaignId < 1 || !isset($allowed[$estado])) return false;
    $marks = implode(',', array_fill(0, count($allowed[$estado]), '?'));
    $statement = parent::connect(true)->prepare("UPDATE revision_campana SET estado = ? WHERE id_campana = ? AND estado IN ($marks)");
    return $statement->execute(array_merge([$estado, $campaignId], $allowed[$estado])) && $statement->rowCount() === 1;
  }

  public static function registrarRevision(array $datos, int $usuarioId): array
  {
    $pdo = parent::connect(true);
    $pdo->beginTransaction();
    try {
      $campaignId = (int) ($datos['id_campana'] ?? 0) ?: null;
      if ($campaignId) {
        $participant = $pdo->prepare("SELECT estado FROM revision_campana_bien WHERE id_campana=? AND id_bien=? FOR UPDATE");
        $participant->execute([$campaignId, (int) $datos['id_bien']]);
        if (($participant->fetchColumn() ?: '') !== 'PENDIENTE') throw new RuntimeException('Este bien no está pendiente dentro de la campaña indicada.');
        $valid = $pdo->prepare('SELECT id_revision FROM revision_bien WHERE id_campana=? AND id_bien=? AND anulada=0 LIMIT 1 FOR UPDATE');
        $valid->execute([$campaignId, (int) $datos['id_bien']]);
        if ($valid->fetchColumn()) throw new RuntimeException('El bien ya cuenta con una revisión válida en esta campaña.');
      }
      $statement = $pdo->prepare('INSERT INTO revision_bien (id_bien,id_campana,id_usuario_revisor,resultado,id_estado_uso,ubicacion_esperada,resguardante_esperado,ubicacion_verificada,observaciones) VALUES (:bien,:campana,:usuario,:resultado,:estado,:ubicacion,:resguardante,:observada,:observaciones)');
      $statement->execute([
        'bien' => (int) $datos['id_bien'], 'campana' => $campaignId, 'usuario' => $usuarioId,
        'resultado' => $datos['resultado'], 'estado' => $datos['id_estado_uso'] ?: null,
        'ubicacion' => $datos['ubicacion_esperada'] ?: null, 'resguardante' => $datos['resguardante_esperado'] ?: null,
        'observada' => $datos['ubicacion_verificada'] ?: null, 'observaciones' => $datos['observaciones'] ?: null,
      ]);
      $revisionId = (int) $pdo->lastInsertId();
      $campaignCompleted = false;
      if ($campaignId) {
        $update = $pdo->prepare("UPDATE revision_campana_bien SET estado='REVISADO' WHERE id_campana=? AND id_bien=? AND estado='PENDIENTE'");
        $update->execute([$campaignId, (int) $datos['id_bien']]);
        $pending = $pdo->prepare("SELECT COUNT(*) FROM revision_campana_bien WHERE id_campana=? AND estado='PENDIENTE'");
        $pending->execute([$campaignId]);
        if ((int) $pending->fetchColumn() === 0) {
          $close = $pdo->prepare("UPDATE revision_campana SET estado='CERRADA' WHERE id_campana=? AND estado='VIGENTE'");
          $close->execute([$campaignId]);
          $campaignCompleted = $close->rowCount() === 1;
        }
      }
      $pdo->commit();
      return ['revision_id' => $revisionId, 'campaign_id' => $campaignId, 'campaign_completed' => $campaignCompleted];
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      throw $e;
    }
  }

  public static function resultadosCampana(int $campaignId): array
  {
    if ($campaignId < 1) return [];
    return parent::query("SELECT c.nombre AS campana_nombre, b.nombre_bien, b.clave_interna, b.numero_inventario,
      r.resultado, u.username AS revisor, r.fecha_revision, eu.nombre AS estado_uso, r.observaciones
      FROM revision_bien r
      INNER JOIN revision_campana c ON c.id_campana=r.id_campana
      INNER JOIN bien b ON b.id_bien=r.id_bien
      LEFT JOIN bee_users u ON u.id=r.id_usuario_revisor
      LEFT JOIN estado_uso eu ON eu.id_estado_uso=r.id_estado_uso
      WHERE r.id_campana=:campana AND r.anulada=0
      ORDER BY r.fecha_revision ASC, r.id_revision ASC", ['campana' => $campaignId]) ?: [];
  }
}
