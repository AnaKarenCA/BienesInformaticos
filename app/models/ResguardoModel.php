<?php

class ResguardoModel extends Model
{
  public static function vigentes(): array
  {
    $sql = "SELECT r.*, b.activo AS bien_activo, b.numero_inventario, b.clave_interna, b.nombre_bien, b.numero_serie, ua.codigo_ua, ua.nombre unidad_nombre,
      p.csp AS resguardante_csp, p.id_unidad AS resguardante_id_unidad,
      uar.codigo_ua AS resguardante_codigo_ua, uar.nombre AS resguardante_unidad_nombre,
      CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) resguardante_nombre
      FROM resguardo r INNER JOIN bien b ON b.id_bien=r.id_bien INNER JOIN resguardante p ON p.id_resguardante=r.id_resguardante
      INNER JOIN unidad_administrativa ua ON ua.id_unidad=b.id_unidad
      LEFT JOIN unidad_administrativa uar ON uar.id_unidad=p.id_unidad
      WHERE r.activo=1 ORDER BY resguardante_nombre, b.nombre_bien";
    return parent::query($sql) ?: [];
  }

  /** Resumen de la custodia vigente, filtrado desde la base de datos. */
  public static function resumenResguardantes(array $filtros = []): array
  {
    $sql = "SELECT p.id_resguardante, p.csp, p.nombre, p.apellido_paterno, p.apellido_materno,
        p.id_unidad, p.activo, ua.codigo_ua AS unidad_codigo_ua, ua.nombre AS unidad_nombre,
        CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) AS nombre_completo,
        COUNT(b.id_bien) AS bienes_asignados,
        MAX(rg.fecha_asignacion) AS ultima_asignacion
      FROM resguardante p
      LEFT JOIN unidad_administrativa ua ON ua.id_unidad = p.id_unidad
      LEFT JOIN resguardo rg ON rg.id_resguardante = p.id_resguardante AND rg.activo = 1
      LEFT JOIN bien b ON b.id_bien = rg.id_bien
      WHERE 1 = 1";
    $params = [];

    $estado = (string) ($filtros['estado'] ?? '1');
    if (in_array($estado, ['0', '1'], true)) {
      $sql .= ' AND p.activo = :estado';
      $params['estado'] = (int) $estado;
    }

    $busqueda = trim((string) ($filtros['q'] ?? ''));
    if ($busqueda !== '') {
      $terminos = preg_split('/\s+/u', $busqueda, -1, PREG_SPLIT_NO_EMPTY);
      if (!empty($terminos)) {
        $condicionesTerminos = [];
        foreach ($terminos as $idx => $termino) {
          $pCsp   = 't' . $idx . '_csp';
          $pNom   = 't' . $idx . '_nom';
          $pPat   = 't' . $idx . '_pat';
          $pMat   = 't' . $idx . '_mat';
          $pFull  = 't' . $idx . '_full';
          $pUaCod = 't' . $idx . '_uacod';
          $pUaNom = 't' . $idx . '_uanom';

          $condicionesTerminos[] = "(p.csp LIKE :$pCsp
            OR p.nombre LIKE :$pNom
            OR p.apellido_paterno LIKE :$pPat
            OR p.apellido_materno LIKE :$pMat
            OR CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) LIKE :$pFull
            OR ua.codigo_ua LIKE :$pUaCod
            OR ua.nombre LIKE :$pUaNom)";

          $like = '%' . $termino . '%';
          $params[$pCsp]   = $like;
          $params[$pNom]   = $like;
          $params[$pPat]   = $like;
          $params[$pMat]   = $like;
          $params[$pFull]  = $like;
          $params[$pUaCod] = $like;
          $params[$pUaNom] = $like;
        }
        $sql .= ' AND (' . implode(' AND ', $condicionesTerminos) . ')';
      }
    }

    $sql .= " GROUP BY p.id_resguardante, p.csp, p.nombre, p.apellido_paterno, p.apellido_materno,
        p.id_unidad, p.activo, ua.codigo_ua, ua.nombre
      ORDER BY p.apellido_paterno, p.nombre";
    return parent::query($sql, $params) ?: [];
  }

  /**
   * Lista custodias como relaciones resguardo-bien, no como personas agrupadas.
   * Mantiene el estado de la asignación separado del estado maestro del resguardante.
   */
  public static function listarCustodias(array $filtros = [], int $limite = 0, int $offset = 0, ?int &$total = null): array
  {
    $sql = "SELECT rg.id_resguardo, rg.id_bien, rg.id_resguardante, rg.csp,
        rg.fecha_asignacion, rg.fecha_devolucion, rg.activo AS resguardo_activo,
        rg.observaciones AS resguardo_observaciones,
        b.activo AS bien_activo, b.clave_interna, b.numero_inventario, b.nombre_bien,
        b.numero_serie, b.id_activo_especifico, ae.nombre AS activo_especifico_nombre,
        p.activo AS resguardante_activo,
        p.csp AS resguardante_csp,
        CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) AS resguardante_nombre,
        p.id_unidad AS resguardante_id_unidad, uar.codigo_ua AS resguardante_codigo_ua,
        uar.nombre AS resguardante_unidad_nombre,
        ua.codigo_ua AS bien_codigo_ua, ua.nombre AS bien_unidad_nombre
      FROM resguardo rg
      LEFT JOIN bien b ON b.id_bien = rg.id_bien
      LEFT JOIN activo_especifico ae ON ae.id_activo_especifico = b.id_activo_especifico
      LEFT JOIN resguardante p ON p.id_resguardante = rg.id_resguardante
      LEFT JOIN unidad_administrativa uar ON uar.id_unidad = p.id_unidad
      LEFT JOIN unidad_administrativa ua ON ua.id_unidad = b.id_unidad
      WHERE 1 = 1";
    $params = [];

    $estado = (string) ($filtros['estado'] ?? '1');
    if (in_array($estado, ['0', '1'], true)) {
      $sql .= ' AND rg.activo = :estado';
      $params['estado'] = (int) $estado;
    }
    $resguardanteId = (int) ($filtros['id_resguardante'] ?? 0);
    if ($resguardanteId > 0) { $sql .= ' AND rg.id_resguardante = :resguardante'; $params['resguardante'] = $resguardanteId; }
    $unidadId = (int) ($filtros['unidad'] ?? 0);
    if ($unidadId > 0) { $sql .= ' AND p.id_unidad = :unidad'; $params['unidad'] = $unidadId; }
    $csp = trim((string) ($filtros['csp'] ?? ''));
    if ($csp !== '') { $sql .= ' AND (rg.csp LIKE :csp OR p.csp LIKE :csp_persona)'; $params['csp'] = '%' . $csp . '%'; $params['csp_persona'] = '%' . $csp . '%'; }
    $clave = trim((string) ($filtros['clave'] ?? ''));
    if ($clave !== '') { $sql .= ' AND (b.clave_interna LIKE :clave OR b.numero_inventario LIKE :inventario)'; $params['clave'] = '%' . $clave . '%'; $params['inventario'] = '%' . $clave . '%'; }
    $bien = trim((string) ($filtros['bien'] ?? ''));
    if ($bien !== '') {
      $sql .= ' AND (b.nombre_bien LIKE :bien_nombre OR ae.nombre LIKE :bien_especifico OR b.numero_serie LIKE :bien_serie)';
      $likeBien = '%' . $bien . '%';
      $params['bien_nombre'] = $likeBien; $params['bien_especifico'] = $likeBien; $params['bien_serie'] = $likeBien;
    }
    $busqueda = trim((string) ($filtros['q'] ?? ''));
    if ($busqueda !== '') {
      $sql .= ' AND (b.clave_interna LIKE :q_clave OR b.numero_inventario LIKE :q_inventario OR b.nombre_bien LIKE :q_bien OR ae.nombre LIKE :q_especifico OR rg.csp LIKE :q_csp OR p.csp LIKE :q_persona_csp OR CONCAT_WS(\' \', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, \'\')) LIKE :q_persona)';
      $like = '%' . $busqueda . '%';
      foreach (['q_clave', 'q_inventario', 'q_bien', 'q_especifico', 'q_csp', 'q_persona_csp', 'q_persona'] as $parametro) $params[$parametro] = $like;
    }
    if ($total !== null) {
      $conteo = parent::query('SELECT COUNT(*) AS total FROM (' . $sql . ') AS custodias_paginadas', $params) ?: [];
      $total = (int) ($conteo[0]['total'] ?? 0);
    }
    $sql .= ' ORDER BY rg.activo DESC, rg.fecha_asignacion DESC, b.nombre_bien, rg.id_resguardo DESC';
    if ($limite > 0) $sql .= ' LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset);
    return parent::query($sql, $params) ?: [];
  }

  public static function contextoBien(int $bienId): array
  {
    $rows = parent::query("SELECT b.id_bien, b.clave_interna, b.numero_inventario, b.nombre_bien, b.activo AS bien_activo,
      b.id_unidad, ua.codigo_ua, ua.nombre AS unidad_nombre, b.id_ubicacion, ub.municipio, ub.localidad,
      b.piso, b.seccion_ala, b.cubiculo, rg.id_resguardo, rg.id_resguardante,
      p.csp, CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) AS resguardante_nombre,
      uar.codigo_ua AS codigo_ua_resguardante, uar.nombre AS unidad_resguardante_nombre
      FROM bien b LEFT JOIN unidad_administrativa ua ON ua.id_unidad = b.id_unidad
      LEFT JOIN ubicacion ub ON ub.id_ubicacion = b.id_ubicacion
      LEFT JOIN resguardo rg ON rg.id_bien = b.id_bien AND rg.activo = 1
      LEFT JOIN resguardante p ON p.id_resguardante = rg.id_resguardante
      LEFT JOIN unidad_administrativa uar ON uar.id_unidad = p.id_unidad
      WHERE b.id_bien = :id LIMIT 1", ['id' => $bienId]);
    if (!$rows) return [];
    $contexto = $rows[0];
    $ubicacion = array_filter([$contexto['municipio'] ?? null, $contexto['localidad'] ?? null]);
    $espacio = [];
    foreach (['piso' => 'Piso', 'seccion_ala' => 'Sección/Ala', 'cubiculo' => 'Cubículo'] as $campo => $etiqueta) {
      if (trim((string) ($contexto[$campo] ?? '')) !== '') $espacio[] = $etiqueta . ': ' . trim((string) $contexto[$campo]);
    }
    $contexto['ubicacion_detalle'] = trim(implode(' · ', array_filter([implode(', ', $ubicacion), implode(' · ', $espacio)])));
    return $contexto;
  }

  /** Guarda instantáneas legibles para que el movimiento no dependa de los datos actuales de los catálogos. */
  public static function registrarMovimiento(int $bienId, string $tipo, array $anterior = [], array $nuevo = [], ?string $motivo = null, ?string $observaciones = null, ?array $usuario = null, ?int $resguardoAnterior = null, ?int $resguardoNuevo = null): int
  {
    return (int) parent::add('movimiento_bien', self::datosMovimiento($bienId, $tipo, $anterior, $nuevo, $motivo, $observaciones, $usuario, $resguardoAnterior, $resguardoNuevo));
  }

  /** Variante para procesos que ya mantienen una transacción PDO abierta. */
  public static function registrarMovimientoEn(PDO $pdo, int $bienId, string $tipo, array $anterior = [], array $nuevo = [], ?string $motivo = null, ?string $observaciones = null, ?array $usuario = null, ?int $resguardoAnterior = null, ?int $resguardoNuevo = null): int
  {
    $datos = self::datosMovimiento($bienId, $tipo, $anterior, $nuevo, $motivo, $observaciones, $usuario, $resguardoAnterior, $resguardoNuevo);
    $columnas = array_keys($datos);
    $parametros = array_map(static fn($columna) => ':' . $columna, $columnas);
    $sql = 'INSERT INTO movimiento_bien (' . implode(', ', $columnas) . ') VALUES (' . implode(', ', $parametros) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($datos);
    return (int) $pdo->lastInsertId();
  }

  private static function datosMovimiento(int $bienId, string $tipo, array $anterior, array $nuevo, ?string $motivo, ?string $observaciones, ?array $usuario, ?int $resguardoAnterior, ?int $resguardoNuevo): array
  {
    $persona = static fn(array $c, string $campo) => trim((string) ($c[$campo] ?? '')) ?: null;
    $idAnterior = (int) ($anterior['id_resguardante'] ?? 0);
    $idNuevo = (int) ($nuevo['id_resguardante'] ?? 0);
    $userId = isset($usuario['id']) && is_numeric($usuario['id']) ? (int) $usuario['id'] : null;
    $nombreUsuario = trim((string) ($usuario['nombre'] ?? $usuario['username'] ?? '')) ?: null;
    return [
      'id_bien' => $bienId, 'tipo_movimiento' => $tipo,
      'ubicacion_anterior' => $anterior['id_ubicacion'] ?? null, 'ubicacion_nueva' => $nuevo['id_ubicacion'] ?? null,
      'resguardante_anterior' => $idAnterior ?: null, 'resguardante_nuevo' => $idNuevo ?: null,
      'fecha_movimiento' => now(), 'motivo' => $motivo ?: null, 'observaciones' => $observaciones ?: null,
      'id_resguardo_anterior' => $resguardoAnterior ?: ($anterior['id_resguardo'] ?? null),
      'id_resguardo_nuevo' => $resguardoNuevo ?: ($nuevo['id_resguardo'] ?? null),
      'id_usuario' => $userId, 'usuario_nombre' => $nombreUsuario,
      'codigo_ua_anterior' => $persona($anterior, 'codigo_ua'), 'unidad_anterior' => $persona($anterior, 'unidad_nombre'),
      'codigo_ua_nueva' => $persona($nuevo, 'codigo_ua'), 'unidad_nueva' => $persona($nuevo, 'unidad_nombre'),
      'ubicacion_anterior_detalle' => $persona($anterior, 'ubicacion_detalle'), 'ubicacion_nueva_detalle' => $persona($nuevo, 'ubicacion_detalle'),
      'csp_anterior' => $persona($anterior, 'csp'), 'nombre_resguardante_anterior' => $persona($anterior, 'resguardante_nombre'),
      'csp_nuevo' => $persona($nuevo, 'csp'), 'nombre_resguardante_nuevo' => $persona($nuevo, 'resguardante_nombre'),
      'codigo_ua_resguardante_anterior' => $persona($anterior, 'codigo_ua_resguardante'), 'unidad_resguardante_anterior' => $persona($anterior, 'unidad_resguardante_nombre'),
      'codigo_ua_resguardante_nueva' => $persona($nuevo, 'codigo_ua_resguardante'), 'unidad_resguardante_nueva' => $persona($nuevo, 'unidad_resguardante_nombre'),
      'estado_anterior' => isset($anterior['bien_activo']) ? ((int) $anterior['bien_activo'] ? 'Activo' : 'Inactivo') : null,
      'estado_nuevo' => isset($nuevo['bien_activo']) ? ((int) $nuevo['bien_activo'] ? 'Activo' : 'Inactivo') : null,
    ];
  }

  private static function consultaMovimientos(): string
  {
    return "SELECT m.*, b.clave_interna, b.numero_inventario, b.nombre_bien,
      COALESCE(m.csp_anterior, ra.csp) AS csp_anterior_vista,
      COALESCE(m.nombre_resguardante_anterior, CONCAT_WS(' ', ra.nombre, ra.apellido_paterno, NULLIF(ra.apellido_materno, ''))) AS nombre_resguardante_anterior_vista,
      COALESCE(m.csp_nuevo, rn.csp) AS csp_nuevo_vista,
      COALESCE(m.nombre_resguardante_nuevo, CONCAT_WS(' ', rn.nombre, rn.apellido_paterno, NULLIF(rn.apellido_materno, ''))) AS nombre_resguardante_nuevo_vista,
      COALESCE(m.ubicacion_anterior_detalle, CONCAT_WS(' · ', uba.municipio, uba.localidad)) AS ubicacion_anterior_vista,
      COALESCE(m.ubicacion_nueva_detalle, CONCAT_WS(' · ', ubn.municipio, ubn.localidad)) AS ubicacion_nueva_vista,
      COALESCE(NULLIF(TRIM(m.usuario_nombre), ''), NULLIF(TRIM(u.nombre), ''), NULLIF(TRIM(u.username), '')) AS usuario_vista
      , t.id_traspaso, t.folio AS folio_traspaso
      FROM movimiento_bien m INNER JOIN bien b ON b.id_bien = m.id_bien
      LEFT JOIN resguardante ra ON ra.id_resguardante = m.resguardante_anterior
      LEFT JOIN resguardante rn ON rn.id_resguardante = m.resguardante_nuevo
      LEFT JOIN ubicacion uba ON uba.id_ubicacion = m.ubicacion_anterior
      LEFT JOIN ubicacion ubn ON ubn.id_ubicacion = m.ubicacion_nueva
      LEFT JOIN bee_users u ON u.id = m.id_usuario
      LEFT JOIN traspaso_bien tb ON tb.id_movimiento = m.id_movimiento
      LEFT JOIN traspaso t ON t.id_traspaso = tb.id_traspaso";
  }

  private static function fechaValida(string $fecha): bool
  {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)) return false;
    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
  }

  public static function historico(array $filtros = [], int $limite = 0, int $offset = 0, ?int &$total = null): array
  {
    $sql = self::consultaMovimientos() . ' WHERE 1=1'; $params = [];
    if (!empty($filtros['q'])) {
      $sql .= ' AND (b.clave_interna LIKE :q1 OR b.numero_inventario LIKE :q2 OR b.nombre_bien LIKE :q3 OR m.tipo_movimiento LIKE :q4 OR m.motivo LIKE :q5 OR m.observaciones LIKE :q6 OR m.csp_anterior LIKE :q7 OR m.csp_nuevo LIKE :q8 OR m.nombre_resguardante_anterior LIKE :q9 OR m.nombre_resguardante_nuevo LIKE :q10 OR m.unidad_anterior LIKE :q11 OR m.unidad_nueva LIKE :q12 OR ra.csp LIKE :q13 OR ra.nombre LIKE :q14 OR ra.apellido_paterno LIKE :q15 OR rn.csp LIKE :q16 OR rn.nombre LIKE :q17 OR rn.apellido_paterno LIKE :q18 OR m.usuario_nombre LIKE :q19 OR u.username LIKE :q20 OR m.codigo_ua_anterior LIKE :q21 OR m.codigo_ua_nueva LIKE :q22 OR m.unidad_resguardante_anterior LIKE :q23 OR m.unidad_resguardante_nueva LIKE :q24 OR m.ubicacion_anterior_detalle LIKE :q25 OR m.ubicacion_nueva_detalle LIKE :q26 OR uba.municipio LIKE :q27 OR uba.localidad LIKE :q28 OR ubn.municipio LIKE :q29 OR ubn.localidad LIKE :q30)';
      $like = '%' . trim((string) $filtros['q']) . '%';
      for ($i = 1; $i <= 30; $i++) $params['q' . $i] = $like;
    }
    if (!empty($filtros['tipo'])) { $sql .= ' AND m.tipo_movimiento = :tipo'; $params['tipo'] = (string) $filtros['tipo']; }
    if (!empty($filtros['desde']) && self::fechaValida((string) $filtros['desde'])) { $sql .= ' AND m.fecha_movimiento >= :desde'; $params['desde'] = $filtros['desde'] . ' 00:00:00'; }
    if (!empty($filtros['hasta']) && self::fechaValida((string) $filtros['hasta'])) {
      $fechaSiguiente = (new DateTimeImmutable($filtros['hasta']))->modify('+1 day')->format('Y-m-d');
      $sql .= ' AND m.fecha_movimiento < :hasta_exclusivo'; $params['hasta_exclusivo'] = $fechaSiguiente . ' 00:00:00';
    }
    if ($total !== null) {
      $conteo = parent::query('SELECT COUNT(*) AS total FROM (' . $sql . ') AS movimientos_paginados', $params) ?: [];
      $total = (int) ($conteo[0]['total'] ?? 0);
    }
    $sql .= ' ORDER BY m.fecha_movimiento DESC, m.id_movimiento DESC';
    if ($limite > 0) $sql .= ' LIMIT ' . max(1, $limite) . ' OFFSET ' . max(0, $offset);
    return parent::query($sql, $params) ?: [];
  }

  public static function movimientoPorId(int $id): array
  {
    $rows = parent::query(self::consultaMovimientos() . ' WHERE m.id_movimiento = :id LIMIT 1', ['id' => $id]);
    return $rows ? $rows[0] : [];
  }

  /**
   * Actividad patrimonial resumida para Inicio.
   *
   * Combina movimientos patrimoniales con modificaciones auditadas de bienes.
   * La asignación inicial sólo se reemplaza por "Alta de bien" cuando existe
   * la relación explícita de operación creada por bienesController; no se
   * deduplican filas por proximidad temporal. Cuando una modificación de
   * bien también genera movimientos de ubicación/unidad, la auditoría y el
   * movimiento comparten una transición patrimonial exacta y se muestran
   * como una sola actividad.
   */
  public static function movimientosInicio(int $limite = 5): array
  {
    $zonaLocal = new DateTimeZone('America/Mexico_City');
    $zonaUtc = new DateTimeZone('UTC');
    $candidatos = [];
    $altasAgrupadas = [];
    $movimientosFuente = [];
    $unidades = [];
    $movimientos = parent::query(str_replace('SELECT m.*,', 'SELECT m.*, alta.id_auditoria AS id_auditoria_alta, alta.operation_id AS alta_operation_id, alta.occurred_at_utc AS alta_occurred_at_utc,', self::consultaMovimientos()) . "
      LEFT JOIN audit_log alta ON alta.operation_id = CONCAT('resguardo-mov-', m.id_movimiento)
        AND alta.accion = 'CREATE_ASSET' AND alta.modulo = 'bienes' AND alta.resultado = 'SUCCESS'
      WHERE 1=1
      ORDER BY m.fecha_movimiento DESC, m.id_movimiento DESC
      LIMIT 1000") ?: [];

    // La relación explícita con CREATE_ASSET identifica la primera custodia
    // que pertenece al alta. Se usa para ocultar sólo la fila visual
    // equivalente, conservando ambos registros históricos.
    foreach ($movimientos as $movimiento) {
      $movimientosFuente[] = $movimiento;
      $tipo = mb_strtolower((string) ($movimiento['tipo_movimiento'] ?? ''), 'UTF-8');
      if (!empty($movimiento['id_auditoria_alta']) && (str_contains($tipo, 'asign') || str_contains($tipo, 'resguardante'))) {
        $altasAgrupadas[(int) ($movimiento['id_bien'] ?? 0)] = (string) ($movimiento['alta_operation_id'] ?? '');
      }
    }

    foreach (parent::query('SELECT id_unidad, codigo_ua, nombre FROM unidad_administrativa') ?: [] as $unidad) {
      $unidades[(int) ($unidad['id_unidad'] ?? 0)] = $unidad;
    }

    foreach ($movimientos as $movimiento) {
      $tipo = mb_strtolower((string) ($movimiento['tipo_movimiento'] ?? ''), 'UTF-8');
      $idTraspaso = (int) ($movimiento['id_traspaso'] ?? 0);
      $esAltaInicial = !empty($movimiento['id_auditoria_alta']);
      $esAltaVisualDuplicada = !$esAltaInicial && str_contains($tipo, 'alta') && isset($altasAgrupadas[(int) ($movimiento['id_bien'] ?? 0)]);
      if ($esAltaVisualDuplicada) continue;

      $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr((string) ($movimiento['fecha_movimiento'] ?? ''), 0, 19), $zonaLocal);
      if ($esAltaInicial && !empty($movimiento['alta_occurred_at_utc'])) {
        $fechaAlta = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', substr((string) $movimiento['alta_occurred_at_utc'], 0, 26), $zonaUtc);
        if (!$fechaAlta) $fechaAlta = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr((string) $movimiento['alta_occurred_at_utc'], 0, 19), $zonaUtc);
        if ($fechaAlta) $fecha = $fechaAlta->setTimezone($zonaLocal);
      }
      if (!$fecha) continue;

      // Dos filas pueden representar la misma transición dentro del mismo
      // guardado. La firma usa los valores patrimoniales persistidos y el
      // instante exacto almacenado, no nombre, usuario ni una ventana temporal.
      $firmaMovimiento = [
        'bien' => (int) ($movimiento['id_bien'] ?? 0),
        'ubicacion_anterior' => $movimiento['ubicacion_anterior'] ?? null,
        'ubicacion_nueva' => $movimiento['ubicacion_nueva'] ?? null,
        'resguardante_anterior' => $movimiento['resguardante_anterior'] ?? null,
        'resguardante_nuevo' => $movimiento['resguardante_nuevo'] ?? null,
        'resguardo_anterior' => $movimiento['id_resguardo_anterior'] ?? null,
        'resguardo_nuevo' => $movimiento['id_resguardo_nuevo'] ?? null,
        'unidad_anterior' => $movimiento['codigo_ua_anterior'] ?? ($movimiento['unidad_anterior'] ?? null),
        'unidad_nueva' => $movimiento['codigo_ua_nueva'] ?? ($movimiento['unidad_nueva'] ?? null),
        'estado_anterior' => $movimiento['estado_anterior'] ?? null,
        'estado_nuevo' => $movimiento['estado_nuevo'] ?? null,
        'fecha' => substr((string) ($movimiento['fecha_movimiento'] ?? ''), 0, 19),
      ];
      $grupo = 'movimiento:' . hash('sha256', json_encode($firmaMovimiento, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
      if ($esAltaInicial) {
        $grupo = 'alta:' . (int) ($movimiento['id_bien'] ?? 0) . ':' . ($movimiento['alta_operation_id'] ?? '');
        $movimiento['tipo_inicio'] = 'Alta de bien';
      } elseif ($idTraspaso > 0) {
        $grupo = 'traspaso:' . $idTraspaso . ':' . (int) ($movimiento['id_bien'] ?? 0);
        $movimiento['tipo_inicio'] = 'Traspaso de bien';
      } elseif (str_contains($tipo, 'baja') || (($movimiento['estado_anterior'] ?? null) === 'Activo' && ($movimiento['estado_nuevo'] ?? null) === 'Inactivo')) {
        $movimiento['tipo_inicio'] = str_contains($tipo, 'bien') || (($movimiento['estado_nuevo'] ?? null) === 'Inactivo') ? 'Baja de bien' : 'Baja de resguardante';
      } elseif (str_contains($tipo, 'asign') || str_contains($tipo, 'resguardante')) {
        $movimiento['tipo_inicio'] = 'Cambio de resguardante';
      } elseif (str_contains($tipo, 'ubicación') || str_contains($tipo, 'ubicacion')) {
        $movimiento['tipo_inicio'] = 'Cambio de ubicación';
      } else {
        $movimiento['tipo_inicio'] = 'Movimiento de bien';
      }
      $movimiento['origen_inicio'] = 'movimiento';
      $movimiento['fecha_movimiento'] = $fecha->format('Y-m-d H:i:s');
      $movimiento['fecha_evento_inicio'] = $fecha->format('U.u');
      $movimiento['instante_inicio'] = (float) $fecha->format('U.u');
      if (!isset($candidatos[$grupo]) || $movimiento['instante_inicio'] > $candidatos[$grupo]['instante_inicio']) {
        $candidatos[$grupo] = $movimiento;
      }
    }

    // UPDATE_ASSET/CHANGE_ASSET_LOCATION sólo llegan aquí si hubo cambios
    // efectivos: bienesController no registra auditoría para un guardado sin
    // diferencias.
    $auditorias = parent::query("SELECT a.id_auditoria,a.id_registro,a.id_usuario,a.occurred_at_utc,a.usuario_snapshot,a.operation_id,a.valores_antes,a.valores_despues,b.id_bien,b.clave_interna,b.numero_inventario,b.nombre_bien
      FROM audit_log a LEFT JOIN bien b ON b.id_bien = CAST(a.id_registro AS UNSIGNED)
      WHERE a.modulo='bienes' AND a.accion IN ('UPDATE_ASSET','CHANGE_ASSET_LOCATION') AND a.resultado='SUCCESS'
      ORDER BY a.occurred_at_utc DESC, a.id_auditoria DESC LIMIT 1000") ?: [];
    foreach ($auditorias as $auditoria) {
      // El cambio de ubicación emitido dentro de la finalización de un
      // traspaso ya está representado por el movimiento patrimonial del
      // expediente; no debe crear una segunda fila visual.
      if (str_starts_with((string) ($auditoria['operation_id'] ?? ''), 'traspaso-')) continue;
      $idBien = (int) ($auditoria['id_bien'] ?? 0);
      if ($idBien < 1) continue;
      $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.u', substr((string) ($auditoria['occurred_at_utc'] ?? ''), 0, 26), $zonaUtc);
      if (!$fecha) $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr((string) ($auditoria['occurred_at_utc'] ?? ''), 0, 19), $zonaUtc);
      if (!$fecha) continue;
      $fechaLocal = $fecha->setTimezone($zonaLocal);
      // Si la auditoría describe la misma transición que ya está registrada
      // en movimiento_bien, conservar sólo el movimiento patrimonial. La
      // comparación exige bien, usuario y valores patrimoniales coincidentes;
      // no depende de una ventana temporal aproximada.
      $antes = json_decode((string) ($auditoria['valores_antes'] ?? ''), true);
      $despues = json_decode((string) ($auditoria['valores_despues'] ?? ''), true);
      $antes = is_array($antes) ? $antes : [];
      $despues = is_array($despues) ? $despues : [];
      $representadaPorMovimiento = false;
      foreach ($movimientosFuente as $movimientoFuente) {
        if ((int) ($movimientoFuente['id_bien'] ?? 0) !== $idBien
          || (int) ($movimientoFuente['id_usuario'] ?? 0) !== (int) ($auditoria['id_usuario'] ?? 0)) continue;
        $comparaciones = 0;
        $coinciden = true;
        foreach ([
          'id_ubicacion' => ['ubicacion_anterior', 'ubicacion_nueva'],
          'activo' => ['estado_anterior', 'estado_nuevo'],
        ] as $campo => [$campoAnterior, $campoNuevo]) {
          if (!array_key_exists($campo, $antes) && !array_key_exists($campo, $despues)) continue;
          $comparaciones++;
          if (array_key_exists($campo, $antes) && (string) ($movimientoFuente[$campoAnterior] ?? '') !== (string) ($antes[$campo] ?? '')) $coinciden = false;
          if (array_key_exists($campo, $despues) && (string) ($movimientoFuente[$campoNuevo] ?? '') !== (string) ($despues[$campo] ?? '')) $coinciden = false;
        }
        foreach (['id_unidad' => ['codigo_ua_anterior', 'unidad_anterior', 'codigo_ua_nueva', 'unidad_nueva']] as $campo => [$codigoAnterior, $nombreAnterior, $codigoNuevo, $nombreNuevo]) {
          if (array_key_exists($campo, $antes)) {
            $comparaciones++;
            $unidad = $unidades[(int) $antes[$campo]] ?? [];
            $coinciden = $coinciden && (
              (string) ($movimientoFuente[$codigoAnterior] ?? '') === (string) ($unidad['codigo_ua'] ?? '')
              || mb_strtolower(trim((string) ($movimientoFuente[$nombreAnterior] ?? '')), 'UTF-8') === mb_strtolower(trim((string) ($unidad['nombre'] ?? '')), 'UTF-8')
            );
          }
          if (array_key_exists($campo, $despues)) {
            $comparaciones++;
            $unidad = $unidades[(int) $despues[$campo]] ?? [];
            $coinciden = $coinciden && (
              (string) ($movimientoFuente[$codigoNuevo] ?? '') === (string) ($unidad['codigo_ua'] ?? '')
              || mb_strtolower(trim((string) ($movimientoFuente[$nombreNuevo] ?? '')), 'UTF-8') === mb_strtolower(trim((string) ($unidad['nombre'] ?? '')), 'UTF-8')
            );
          }
        }
        if ($comparaciones > 0 && $coinciden) {
          $representadaPorMovimiento = true;
          break;
        }
      }
      if ($representadaPorMovimiento) continue;
      $grupo = 'auditoria:' . ((string) ($auditoria['operation_id'] ?? '') ?: (int) $auditoria['id_auditoria']);
      $candidatos[$grupo] = [
        'id_bien' => $idBien,
        'clave_interna' => $auditoria['clave_interna'] ?? null,
        'numero_inventario' => $auditoria['numero_inventario'] ?? null,
        'nombre_bien' => $auditoria['nombre_bien'] ?? null,
        'fecha_evento_inicio' => $fecha->format('U.u'),
        'instante_inicio' => (float) $fecha->format('U.u'),
        'fecha_movimiento' => $fechaLocal->format('Y-m-d H:i:s'),
        'tipo_inicio' => 'Modificación de bien',
        'usuario_vista' => $auditoria['usuario_snapshot'] ?? null,
        'id_traspaso' => 0,
        'origen_inicio' => 'auditoria',
      ];
    }

    $resultado = array_values($candidatos);
    usort($resultado, static fn(array $a, array $b): int => ($b['instante_inicio'] <=> $a['instante_inicio']) ?: ((int) ($b['id_movimiento'] ?? $b['id_auditoria'] ?? 0) <=> (int) ($a['id_movimiento'] ?? $a['id_auditoria'] ?? 0)));
    return array_slice($resultado, 0, max(1, $limite));
  }

  /** Cuenta movimientos patrimoniales normalizados de los últimos días. */
  public static function contarMovimientosInicio(int $dias = 7): int
  {
    $dias = max(1, $dias);
    $zonaLocal = new DateTimeZone('America/Mexico_City');
    $desde = (new DateTimeImmutable('now', $zonaLocal))->modify('-' . $dias . ' days');
    $total = 0;
    foreach (self::movimientosInicio(1000) as $movimiento) {
      $fecha = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', substr((string) ($movimiento['fecha_movimiento'] ?? ''), 0, 19), $zonaLocal);
      if ($fecha && $fecha >= $desde) $total++;
    }
    return $total;
  }

  public static function tiposMovimiento(): array
  {
    return parent::query('SELECT DISTINCT tipo_movimiento FROM movimiento_bien ORDER BY tipo_movimiento') ?: [];
  }

  public static function detalleResguardante(int $id): array
  {
    $persona = parent::query("SELECT r.*, ua.codigo_ua AS unidad_codigo_ua, ua.nombre AS unidad_nombre,
      CONCAT_WS(' ', r.nombre, r.apellido_paterno, NULLIF(r.apellido_materno, '')) AS nombre_completo
      FROM resguardante r LEFT JOIN unidad_administrativa ua ON ua.id_unidad = r.id_unidad WHERE r.id_resguardante = :id LIMIT 1", ['id' => $id]);
    if (!$persona) return [];
    $detalle = $persona[0];
    $detalle['unidad_jerarquia'] = !empty($detalle['id_unidad'])
      ? CatalogoModel::jerarquiaUnidad((int) $detalle['id_unidad'])
      : ['ruta' => []];
    $detalle['asignaciones'] = parent::query("SELECT rg.fecha_asignacion, b.id_bien, b.clave_interna, b.numero_inventario, b.nombre_bien, b.numero_serie,
      b.activo AS bien_activo, m.nombre AS marca_nombre, mo.nombre AS modelo_nombre, eu.nombre AS estado_uso_nombre,
      ua.codigo_ua, ua.nombre AS unidad_nombre, ub.municipio, ub.localidad, ub.ubicacion_fisica, b.piso, b.seccion_ala, b.cubiculo
      FROM resguardo rg INNER JOIN bien b ON b.id_bien = rg.id_bien
      LEFT JOIN unidad_administrativa ua ON ua.id_unidad = b.id_unidad
      LEFT JOIN marca m ON m.id_marca = b.id_marca
      LEFT JOIN modelo mo ON mo.id_modelo = b.id_modelo AND mo.id_marca = b.id_marca
      LEFT JOIN estado_uso eu ON eu.id_estado_uso = b.id_estado_uso
      LEFT JOIN ubicacion ub ON ub.id_ubicacion = b.id_ubicacion
      WHERE rg.id_resguardante = :id AND rg.activo = 1 ORDER BY rg.fecha_asignacion DESC, b.nombre_bien, b.id_bien", ['id' => $id]) ?: [];
    return $detalle;
  }

  /** Detalle de una custodia concreta, incluyendo custodias históricas. */
  public static function detalleResguardo(int $id): array
  {
    $rows = parent::query("SELECT rg.id_resguardo, rg.id_resguardante, rg.id_bien, rg.csp,
        rg.fecha_asignacion, rg.fecha_devolucion, rg.activo AS resguardo_activo,
        rg.tipo_equipo, rg.estado_equipo, rg.observaciones AS resguardo_observaciones,
        p.nombre, p.apellido_paterno, p.apellido_materno, p.activo AS resguardante_activo,
        p.id_unidad AS resguardante_id_unidad,
        CONCAT_WS(' ', p.nombre, p.apellido_paterno, NULLIF(p.apellido_materno, '')) AS nombre_completo,
        uar.codigo_ua AS unidad_codigo_ua, uar.nombre AS unidad_nombre,
        b.id_bien, b.activo AS bien_activo, b.clave_interna, b.numero_inventario,
        b.nombre_bien, b.numero_serie, m.nombre AS marca_nombre, mo.nombre AS modelo_nombre,
        eu.nombre AS estado_uso_nombre, ae.nombre AS activo_especifico_nombre,
        ua.codigo_ua, ua.nombre AS bien_unidad_nombre, ub.municipio, ub.localidad,
        ub.ubicacion_fisica, b.piso, b.seccion_ala, b.cubiculo
      FROM resguardo rg
      LEFT JOIN resguardante p ON p.id_resguardante = rg.id_resguardante
      LEFT JOIN unidad_administrativa uar ON uar.id_unidad = p.id_unidad
      LEFT JOIN bien b ON b.id_bien = rg.id_bien
      LEFT JOIN activo_especifico ae ON ae.id_activo_especifico = b.id_activo_especifico
      LEFT JOIN marca m ON m.id_marca = b.id_marca
      LEFT JOIN modelo mo ON mo.id_modelo = b.id_modelo AND mo.id_marca = b.id_marca
      LEFT JOIN estado_uso eu ON eu.id_estado_uso = b.id_estado_uso
      LEFT JOIN unidad_administrativa ua ON ua.id_unidad = b.id_unidad
      LEFT JOIN ubicacion ub ON ub.id_ubicacion = b.id_ubicacion
      WHERE rg.id_resguardo = :id LIMIT 1", ['id' => $id]);
    if (!$rows) return [];
    $detalle = $rows[0];
    $detalle['unidad_jerarquia'] = !empty($detalle['resguardante_id_unidad'])
      ? CatalogoModel::jerarquiaUnidad((int) $detalle['resguardante_id_unidad'])
      : ['ruta' => []];
    $detalle['bienes_asignados'] = 1;
    $detalle['asignaciones'] = [$detalle];
    return $detalle;
  }

  /**
   * Única operación para cambiar la custodia de un bien. Puede abrir su propia
   * transacción o participar en una transacción global (por ejemplo, una
   * reasignación masiva). El bloqueo del bien serializa los cambios concurrentes.
   */
  public static function cambiarCustodia(
    int $bienId,
    ?int $resguardanteNuevoId,
    array $datosNuevo = [],
    ?string $tipoMovimiento = null,
    ?string $motivo = null,
    ?string $observaciones = null,
    ?array $usuario = null,
    ?PDO $pdo = null,
    ?array $contextoAnteriorOverride = null,
    ?string $operationId = null
  ): array {
    $conexionPropia = $pdo === null;
    $pdo ??= parent::connect(true);
    $savepoint = null;
    if ($conexionPropia) {
      // Db::query deja abierta la transacción iniciada por lecturas. Al no
      // haber escrituras pendientes antes de esta operación, se cierra para
      // iniciar aquí una transacción cuyo ciclo de vida sí controlamos.
      if ($pdo->inTransaction()) $pdo->commit();
      $pdo->beginTransaction();
    } elseif (!$pdo->inTransaction()) {
      throw new Exception('La operación de custodia requiere una transacción contenedora activa.');
    } else {
      $savepoint = 'custodia_operation';
      $pdo->exec('SAVEPOINT ' . $savepoint);
    }

    try {
      $bienStmt = $pdo->prepare('SELECT id_bien FROM bien WHERE id_bien = ? FOR UPDATE');
      $bienStmt->execute([$bienId]);
      if (!$bienStmt->fetch(PDO::FETCH_ASSOC)) throw new Exception('El bien solicitado no existe.');

      $actualStmt = $pdo->prepare('SELECT * FROM resguardo WHERE id_bien = ? AND activo = 1 FOR UPDATE');
      $actualStmt->execute([$bienId]);
      $resguardosActivos = $actualStmt->fetchAll(PDO::FETCH_ASSOC);
      if (count($resguardosActivos) > 1) {
        throw new Exception('El bien tiene más de un resguardo activo. La operación se canceló; revisa la inconsistencia antes de continuar.');
      }
      $anterior = $resguardosActivos[0] ?? null;
      $contextoAnterior = $contextoAnteriorOverride ?? self::contextoBien($bienId);

      $destino = null;
      if ($resguardanteNuevoId !== null) {
        $destinoStmt = $pdo->prepare('SELECT id_resguardante, csp, activo FROM resguardante WHERE id_resguardante = ? FOR UPDATE');
        $destinoStmt->execute([$resguardanteNuevoId]);
        $destino = $destinoStmt->fetch(PDO::FETCH_ASSOC);
        if (!$destino) throw new Exception('El resguardante seleccionado no existe.');
        if ((int) $destino['activo'] !== 1) throw new Exception('El resguardante seleccionado está inactivo.');
      }

      if ($anterior && $destino && (int) $anterior['id_resguardante'] === (int) $destino['id_resguardante']) {
        $fecha = trim((string) ($datosNuevo['fecha_asignacion'] ?? ''));
        if ($fecha !== '' && $fecha !== (string) $anterior['fecha_asignacion']) {
          $fechaStmt = $pdo->prepare('UPDATE resguardo SET fecha_asignacion = ? WHERE id_resguardo = ? AND activo = 1');
          $fechaStmt->execute([$fecha, $anterior['id_resguardo']]);
        }
        if ($conexionPropia) $pdo->commit();
        else $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
        return ['changed' => false, 'resguardo_anterior' => (int) $anterior['id_resguardo'], 'resguardo_nuevo' => (int) $anterior['id_resguardo'], 'id_movimiento' => null];
      }

      if (!$anterior && !$destino) throw new Exception('El bien no tiene una custodia vigente que pueda liberarse.');

      if ($anterior) {
        $cierre = $pdo->prepare('UPDATE resguardo SET activo = 0, fecha_devolucion = CURDATE() WHERE id_resguardo = ? AND activo = 1');
        $cierre->execute([$anterior['id_resguardo']]);
        if ($cierre->rowCount() !== 1) throw new Exception('No fue posible cerrar el resguardo vigente. La operación se canceló.');
      }

      $idResguardoNuevo = null;
      if ($destino) {
        // Los datos propios del equipo pertenecen a la asignación y se conservan
        // al cambiar de responsable, salvo que el llamador indique otros valores.
        $datos = [];
        foreach (['tipo_equipo', 'estado_equipo', 'observaciones', 'candado'] as $campo) {
          $datos[$campo] = $datosNuevo[$campo] ?? ($anterior[$campo] ?? null);
        }
        $datos['fecha_asignacion'] = trim((string) ($datosNuevo['fecha_asignacion'] ?? '')) ?: date('Y-m-d');
        $insert = $pdo->prepare('INSERT INTO resguardo (id_bien, id_resguardante, csp, tipo_equipo, estado_equipo, observaciones, candado, fecha_asignacion, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)');
        $insert->execute([$bienId, $destino['id_resguardante'], $destino['csp'], $datos['tipo_equipo'], $datos['estado_equipo'], $datos['observaciones'], $datos['candado'], $datos['fecha_asignacion']]);
        $idResguardoNuevo = (int) $pdo->lastInsertId();
      }

      $contextoNuevo = self::contextoBien($bienId);
      $tipo = $tipoMovimiento ?: ($destino ? ($anterior ? 'Cambio de resguardante' : 'Asignación de resguardo') : 'Liberación de resguardo');
      $idMovimiento = self::registrarMovimientoEn($pdo, $bienId, $tipo, $contextoAnterior, $contextoNuevo, $motivo, $observaciones, $usuario,
        $anterior ? (int) $anterior['id_resguardo'] : null, $idResguardoNuevo);

      // La custodia y su evento de auditoría comparten la misma transacción.
      // Así, un rollback nunca deja un SUCCESS sin la modificación patrimonial.
      $accionAuditoria = !$anterior && $destino ? 'CREATE_CUSTODY' : ($destino ? 'CHANGE_CUSTODY' : 'DEACTIVATE');
      $valoresAntes = [
        'id_bien' => $bienId,
        'id_resguardo' => $anterior ? (int) $anterior['id_resguardo'] : null,
        'id_resguardante' => $anterior ? (int) $anterior['id_resguardante'] : null,
        'activo' => $anterior ? 1 : 0,
      ];
      $valoresDespues = [
        'id_bien' => $bienId,
        'id_resguardo' => $idResguardoNuevo,
        'id_resguardante' => $destino ? (int) $destino['id_resguardante'] : null,
        'activo' => $destino ? 1 : 0,
      ];
      $actor = is_array($usuario) && !empty($usuario['id']) ? [
        'id' => (int) $usuario['id'],
        'snapshot' => trim((string) ($usuario['nombre'] ?? $usuario['username'] ?? '')) ?: null,
      ] : null;
      $eventoAuditoria = [
        'accion' => $accionAuditoria,
        'modulo' => 'resguardos',
        'tabla_seccion' => 'resguardo',
        'id_registro' => (string) ($idResguardoNuevo ?: ($anterior['id_resguardo'] ?? $bienId)),
        'operation_id' => $operationId ?: ('resguardo-mov-' . $idMovimiento),
        'observaciones' => 'Movimiento de custodia: ' . $tipo . '.',
        'valores_antes' => $valoresAntes,
        'valores_despues' => $valoresDespues,
      ];
      if ($actor) $eventoAuditoria['_usuario_actor'] = $actor;
      AuditLogger::record($eventoAuditoria, $pdo);

      if ($conexionPropia) $pdo->commit();
      else $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
      return ['changed' => true, 'resguardo_anterior' => $anterior ? (int) $anterior['id_resguardo'] : null, 'resguardo_nuevo' => $idResguardoNuevo, 'id_movimiento' => $idMovimiento];
    } catch (Throwable $e) {
      if ($conexionPropia && $pdo->inTransaction()) $pdo->rollBack();
      elseif ($savepoint !== null && $pdo->inTransaction()) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
        $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
      }
      throw $e;
    }
  }

  /** Vincula la baja del resguardo origen con el traspaso y su documento vigente. */
  public static function registrarBajaPorTraspasoEn(PDO $pdo, int $bienId, int $resguardoId, int $traspasoId, int $documentoId, int $usuarioId, string $fecha, ?string $motivo, ?string $observaciones): void
  {
    if (!$pdo->inTransaction()) throw new Exception('La baja por traspaso requiere una transacción activa.');
    $check = $pdo->prepare("SELECT rg.id_resguardo FROM resguardo rg
      JOIN traspaso_bien tb ON tb.id_resguardo_origen=rg.id_resguardo AND tb.id_bien=rg.id_bien
      JOIN traspaso_documento td ON td.id_traspaso=tb.id_traspaso AND td.id_bien=tb.id_bien
      WHERE rg.id_resguardo=? AND rg.id_bien=? AND rg.activo=1 AND tb.id_traspaso=?
        AND td.id_traspaso_documento=? AND td.tipo_documento='BAJA_RESGUARDANTE' FOR UPDATE");
    $check->execute([$resguardoId, $bienId, $traspasoId, $documentoId]);
    if (!$check->fetchColumn()) throw new Exception('No fue posible acreditar la baja con el resguardo y documento vigentes del traspaso.');
    // La relación no se duplica en baja_resguardo: se reconstruye por
    // baja_resguardo.id_resguardo -> traspaso_bien.id_resguardo_origen.
    $insert = $pdo->prepare('INSERT INTO baja_resguardo (id_resguardo,id_bien,fecha_baja,motivo,observaciones) VALUES (?,?,?,?,?)');
    $insert->execute([$resguardoId,$bienId,$fecha,$motivo ?: null,$observaciones ?: null]);
  }

  /** Registra la devolución/baja sólo cuando el usuario la confirma explícitamente. */
  public static function darDeBaja(int $bienId, string $fecha, ?string $motivo, ?string $observaciones, ?array $usuario = null, ?PDO $pdo = null): void
  {
    $conexionPropia = $pdo === null;
    $pdo ??= parent::connect(true);
    $savepoint = null;
    if ($conexionPropia) {
      // Las consultas previas del framework pueden haber dejado una transacción
      // de lectura abierta; la devolución inicia y controla su propia transacción.
      if ($pdo->inTransaction()) $pdo->commit();
      $pdo->beginTransaction();
    } elseif (!$pdo->inTransaction()) {
      throw new Exception('La devolución requiere una transacción contenedora activa.');
    } else {
      $savepoint = 'custodia_return';
      $pdo->exec('SAVEPOINT ' . $savepoint);
    }
    try {
      $stmt = $pdo->prepare('SELECT id_resguardo FROM resguardo WHERE id_bien = ? AND activo = 1 FOR UPDATE');
      $stmt->execute([$bienId]);
      $activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
      if (!$activos) throw new Exception('El bien no tiene una custodia vigente que pueda darse de baja.');
      if (count($activos) > 1) throw new Exception('El bien tiene más de un resguardo activo. La operación se canceló; revisa la inconsistencia antes de continuar.');
      $idResguardo = (int) $activos[0]['id_resguardo'];
      $baja = $pdo->prepare('INSERT INTO baja_resguardo (id_resguardo, id_bien, fecha_baja, motivo, observaciones) VALUES (?, ?, ?, ?, ?)');
      $baja->execute([$idResguardo, $bienId, $fecha, $motivo ?: null, $observaciones ?: null]);
      self::cambiarCustodia($bienId, null, [], 'Devolución de resguardo', $motivo, $observaciones, $usuario, $pdo);
      // Conserva la fecha seleccionada en el formulario como fecha de devolución.
      $actualizarFecha = $pdo->prepare('UPDATE resguardo SET fecha_devolucion = ? WHERE id_resguardo = ? AND activo = 0');
      $actualizarFecha->execute([$fecha, $idResguardo]);
      if ($conexionPropia) $pdo->commit();
      else $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
    } catch (Throwable $e) {
      if ($conexionPropia && $pdo->inTransaction()) $pdo->rollBack();
      elseif ($savepoint !== null && $pdo->inTransaction()) {
        $pdo->exec('ROLLBACK TO SAVEPOINT ' . $savepoint);
        $pdo->exec('RELEASE SAVEPOINT ' . $savepoint);
      }
      throw $e;
    }
  }
}
