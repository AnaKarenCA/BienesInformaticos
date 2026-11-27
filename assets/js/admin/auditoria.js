(() => {
  const form = document.getElementById('auditFilters');
  if (!form) return;
  const base = form.action.replace(/\/$/, '');
  const currentUrl = new URL(window.location.href);
  const hadModuleFilter = currentUrl.searchParams.has('modulo');
  const advancedKeys = ['desde', 'hasta', 'usuario', 'tabla', 'registro'];
  const hasAdvancedFilter = advancedKeys.some((key) => currentUrl.searchParams.get(key));
  if (hadModuleFilter) {
    currentUrl.searchParams.delete('modulo');
    history.replaceState({}, '', currentUrl);
  }
  let timer = null; let controller = null; let lastFocus = null;
  const params = () => { const p = new URLSearchParams(new FormData(form)); p.delete('pagina'); return p; };
  async function refresh(page = 1) {
    if (controller) controller.abort(); controller = new AbortController();
    const p = params(); if (page > 1) p.set('pagina', String(page));
    try {
      const response = await fetch(base + '?' + p.toString(), {headers: {'X-Requested-With': 'XMLHttpRequest'}, signal: controller.signal});
      if (!response.ok) throw new Error('No fue posible consultar el registro de auditoría.');
      const html = await response.text(); const parsed = new DOMParser().parseFromString(html, 'text/html'); const next = parsed.querySelector('.audit-table-card'); const current = document.querySelector('.audit-table-card');
      if (!next || !current) throw new Error('No fue posible actualizar los resultados.'); current.replaceWith(next); history.replaceState({}, '', base + '?' + p.toString()); bindRows();
    } catch (error) { if (error.name !== 'AbortError' && typeof window.notifyBee === 'function') window.notifyBee('error', error.message); }
  }
  function schedule() { clearTimeout(timer); timer = setTimeout(() => refresh(1), 350); }
  form.querySelectorAll('input,select').forEach((control) => {
    control.addEventListener('change', schedule);
    if (control.type !== 'select-one') control.addEventListener('input', schedule);
  });
  document.getElementById('auditClear')?.addEventListener('click', () => { form.reset(); refresh(1); });
  const more = document.getElementById('auditMoreToggle'); const panel = document.getElementById('auditMore');
  more?.addEventListener('click', () => { const open = panel.hidden; panel.hidden = !open; more.setAttribute('aria-expanded', String(open)); more.setAttribute('aria-label', open ? 'Filtros avanzados' : 'Ocultar filtros'); more.title = open ? 'Filtros avanzados' : 'Ocultar filtros'; });
  if (hasAdvancedFilter && panel && more) { panel.hidden = false; more.setAttribute('aria-expanded', 'true'); more.setAttribute('aria-label', 'Ocultar filtros'); more.title = 'Ocultar filtros'; }
  function escape(value) { const node = document.createElement('span'); node.textContent = value === null || value === undefined || value === '' ? '—' : String(value); return node.innerHTML; }
  function value(value) { if (value === null || value === undefined) return '<span class="text-muted">NULL</span>'; if (typeof value === 'boolean') return value ? 'Sí' : 'No'; if (typeof value === 'object') return '<pre class="audit-json">' + escape(JSON.stringify(value, null, 2)) + '</pre>'; return escape(value); }
  function bindRows() {
    document.querySelectorAll('[data-record-page]').forEach((button) => button.addEventListener('click', (event) => { event.preventDefault(); event.stopPropagation(); refresh(Number(button.dataset.recordPage)); }));
    document.querySelectorAll('.audit-detail-btn').forEach((button) => button.addEventListener('click', async () => {
      lastFocus = button; const body = document.getElementById('auditDetailBody'); body.innerHTML = '<p class="text-muted">Cargando…</p>';
      const modalElement = document.getElementById('auditDetailModal'); const modal = window.bootstrap ? bootstrap.Modal.getOrCreateInstance(modalElement) : null; modal?.show();
      try { const response = await fetch(base.replace('/auditoria','/auditoria_detalle') + '?id=' + encodeURIComponent(button.dataset.auditId), {headers: {'X-Requested-With': 'XMLHttpRequest'}}); const payload = await response.json(); if (!response.ok || !payload.ok) throw new Error(payload.message || 'No fue posible consultar el detalle.'); renderDetail(payload.event, body); }
      catch (error) { body.innerHTML = '<div class="alert alert-danger">' + escape(error.message) + '</div>'; }
    }));
  }
  function renderDetail(event, body) {
    const before = event.valores_antes || {}; const after = event.valores_despues || {}; const keys = Array.from(new Set(Object.keys(before).concat(Object.keys(after))));
    let rows = keys.map((key) => '<tr><th scope="row">' + escape(key) + '</th><td>' + value(before[key]) + '</td><td>' + value(after[key]) + '</td></tr>').join('');
    if (!rows) rows = '<tr><td colspan="3" class="text-muted">No hay cambios comparables registrados.</td></tr>';
    const related = (event.relacionados || []).map((item) => '<li><strong>#' + escape(item.id_auditoria) + ' · ' + escape(item.accion_label || item.accion) + '</strong> · ' + escape(item.tabla_seccion) + (item.id_registro ? ' #' + escape(item.id_registro) : '') + (item.observaciones ? '<br><span class="small">' + escape(item.observaciones) + '</span>' : '') + '</li>').join('');
    body.innerHTML = '<dl class="row audit-detail-meta"><dt class="col-sm-3">ID auditoría</dt><dd class="col-sm-9">' + escape(event.id_auditoria) + '</dd><dt class="col-sm-3">Fecha UTC</dt><dd class="col-sm-9">' + escape(event.occurred_at_utc) + '</dd><dt class="col-sm-3">Usuario</dt><dd class="col-sm-9">' + escape(event.usuario_snapshot || 'No autenticado') + '</dd><dt class="col-sm-3">Módulo</dt><dd class="col-sm-9">' + escape(event.modulo) + '</dd><dt class="col-sm-3">Acción</dt><dd class="col-sm-9">' + escape(event.accion_label || event.accion) + '</dd><dt class="col-sm-3">Resultado</dt><dd class="col-sm-9">' + escape(event.resultado) + '</dd><dt class="col-sm-3">Tabla / sección</dt><dd class="col-sm-9">' + escape(event.tabla_seccion) + '</dd><dt class="col-sm-3">ID registro</dt><dd class="col-sm-9">' + escape(event.id_registro) + '</dd><dt class="col-sm-3">IP</dt><dd class="col-sm-9">' + escape(event.ip_address || 'No registrada') + '</dd><dt class="col-sm-3">MAC del dispositivo</dt><dd class="col-sm-9">No disponible</dd></dl><h3 class="h6 mt-4">Cambios registrados</h3><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Campo</th><th>Antes</th><th>Después</th></tr></thead><tbody>' + rows + '</tbody></table></div>' + (event.observaciones ? '<p class="small"><strong>Observaciones:</strong> ' + escape(event.observaciones) + '</p>' : '') + (event.operation_id ? '<h3 class="h6 mt-4">Eventos relacionados</h3><p class="small mb-1"><strong>Operación:</strong> ' + escape(event.operation_id) + '</p>' + (related ? '<ul class="mb-0">' + related + '</ul>' : '<p class="text-muted small">No hay otros eventos persistidos para esta operación.</p>') : '');
    const metadata = body.querySelector('.audit-detail-meta');
    const macLabel = Array.from(metadata?.querySelectorAll('dt') || []).find((node) => node.textContent === 'MAC del dispositivo');
    if (macLabel && macLabel.nextElementSibling) {
      macLabel.nextElementSibling.textContent = event.mac_address || event.mac_label || 'No disponible';
      const addMetadata = (label, content) => {
        const dt = document.createElement('dt'); dt.className = 'col-sm-3'; dt.textContent = label;
        const dd = document.createElement('dd'); dd.className = 'col-sm-9'; dd.textContent = content;
        metadata.append(dt, dd);
      };
      addMetadata('Fuente MAC', event.mac_source || 'No disponible');
      addMetadata('Observada UTC', event.mac_observed_at_utc || '—');
      const confidenceLabels = {
        OBSERVADA_LOCAL: 'Observada por ARP en la red local',
        LOCAL_VERIFICADA: 'Interfaz local del servidor verificada',
        VERIFICADA_INSTITUCIONAL: 'Verificada por infraestructura institucional',
        NO_DISPONIBLE: 'No disponible'
      };
      addMetadata('Confianza', confidenceLabels[event.mac_confidence] || 'No disponible');
      const diagnosticsEnabled = document.getElementById('auditMacDiagnosticsConfig')?.dataset.enabled === '1';
      if (diagnosticsEnabled && event.ip_address) {
        const diagnostic = document.createElement('div');
        diagnostic.className = 'mt-3';
        diagnostic.innerHTML = '<button type="button" class="btn btn-sm btn-outline-secondary" data-audit-mac-diagnose="' + escape(event.ip_address) + '">Ejecutar diagnóstico técnico actual</button><div class="small text-muted mt-2" data-audit-mac-diagnostic-result></div>';
        body.append(diagnostic);
      }
    }
  }
  document.getElementById('auditDetailBody')?.addEventListener('click', async (clickEvent) => {
    const button = clickEvent.target.closest('[data-audit-mac-diagnose]');
    if (!button) return;
    const result = button.parentElement?.querySelector('[data-audit-mac-diagnostic-result]');
    button.disabled = true; if (result) result.textContent = 'Consultando ARP y ruta local…';
    try {
      const endpoint = base.replace('/auditoria', '/auditoria_mac_diagnostico');
      const response = await fetch(endpoint + '?ip=' + encodeURIComponent(button.dataset.auditMacDiagnose), {headers: {'X-Requested-With': 'XMLHttpRequest'}});
      const payload = await response.json(); if (!response.ok || !payload.ok) throw new Error(payload.message || 'No fue posible ejecutar el diagnóstico.');
      const diagnostic = payload.diagnostic || {};
      const suffix = diagnostic.result?.mac_address ? ' MAC: ' + diagnostic.result.mac_address + '.' : '';
      if (result) result.textContent = '[' + (diagnostic.reason || 'NO_DISPONIBLE') + '] ' + (diagnostic.message || 'Sin detalle.') + suffix;
    } catch (error) { if (result) result.textContent = error.message || 'No fue posible ejecutar el diagnóstico.'; }
    finally { button.disabled = false; }
  });
  document.getElementById('auditDetailModal')?.addEventListener('hidden.bs.modal', () => lastFocus?.focus()); bindRows();
  if (hadModuleFilter) refresh(1);
})();
