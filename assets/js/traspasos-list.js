(() => {
  const root = document.querySelector('[data-transfer-list]');
  const form = root?.querySelector('[data-transfer-filter-form]');
  const data = root?.querySelector('[data-transfer-units]');
  if (!root || !form || !data) return;
  let units = [];
  try { units = JSON.parse(data.textContent || '[]'); } catch (_) {}
  const labels = { PENDIENTE_VALIDACION: 'Pendiente de validación', VALIDADO: 'Validado', COMPLETADO: 'Completado' };
  const classes = { PENDIENTE_VALIDACION: 'pending', VALIDADO: 'process', COMPLETADO: 'done' };
  const results = root.querySelector('[data-transfer-results]');
  const count = root.querySelector('[data-transfer-results-count]');
  const status = root.querySelector('[data-transfer-results-status]');
  const pagination = root.querySelector('[data-transfer-pagination]');
  const advanced = root.querySelector('[data-transfer-advanced]');
  const more = root.querySelector('[data-transfer-more]');
  const moreLabel = root.querySelector('[data-transfer-more-label]');
  const chips = root.querySelector('[data-transfer-active-chips]');
  const sort = root.querySelector('[data-transfer-sort]');
  let timer = 0;
  let sequence = 0;
  let controller = null;
  let page = Number(new URLSearchParams(window.location.search).get('page') || 1) || 1;

  const input = name => form.elements[name];
  const getParams = () => {
    const params = new URLSearchParams();
    [...form.elements].forEach(field => { if (field.name && field.value.trim()) params.set(field.name, field.value.trim()); });
    if (sort?.value) params.set('sort', sort.value);
    params.set('page', String(page));
    return params;
  };
  const updateUrl = params => { const url = new URL(window.location.href); url.search = params.toString(); url.searchParams.delete('format'); window.history.replaceState({}, '', url); };
  const formatDate = value => { const date = new Date(String(value || '').replace(' ', 'T')); return Number.isNaN(date.getTime()) ? String(value || '—') : date.toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' }); };
  const text = (tag, value, className = '') => { const node = document.createElement(tag); node.textContent = value || '—'; if (className) node.className = className; return node; };
  const small = value => text('small', value || '—', 'd-block text-muted');
  const renderRows = items => {
    results.replaceChildren();
    if (!items.length) { const row = document.createElement('tr'); const cell = text('td', 'No se encontraron traspasos con los filtros seleccionados.'); cell.colSpan = 7; cell.className = 'text-center text-muted py-4'; const link = document.createElement('button'); link.type = 'button'; link.className = 'btn btn-link p-0 d-block mx-auto'; link.textContent = 'Limpiar filtros'; link.addEventListener('click', clearFilters); cell.append(document.createElement('br'), link); row.append(cell); results.append(row); return; }
    items.forEach(item => {
      const row = document.createElement('tr');
      const folio = document.createElement('td'); const folioWrap = document.createElement('div'); folioWrap.className = 'transfer-folio-cell'; const link = document.createElement('a'); link.className = 'transfer-folio-link'; link.href = `${root.dataset.listUrl}/detalle/${encodeURIComponent(item.id_traspaso)}`; link.textContent = item.folio || 'Sin folio'; const type = text('span', item.tipo === 'ENTRE_UNIDADES' ? 'Traspaso entre áreas' : 'Misma área', 'transfer-type-badge'); folioWrap.append(link, type, small(formatDate(item.fecha_creacion))); folio.append(folioWrap);
      const creator = text('td', item.creador_nombre || 'No disponible');
      const origin = document.createElement('td'); origin.append(text('span', item.resguardante_origen_nombre || 'Resguardante histórico'), small(`${item.resguardante_origen_csp || 'Sin CSP'} · ${item.unidad_origen_nombre || 'Sin UA'}`));
      const destination = document.createElement('td'); destination.append(text('span', item.resguardante_destino_nombre || 'Sin resguardante'), small(`${item.resguardante_destino_csp || 'Sin CSP'} · ${item.unidad_destino_nombre || 'Sin UA'}`));
      const goods = text('td', String(item.total_bienes ?? 0)); const state = text('td'); state.append(text('span', labels[item.estado] || String(item.estado || '').replaceAll('_', ' '), `transfer-status transfer-status--${classes[item.estado] || 'neutral'}`)); const actions = document.createElement('td'); actions.className = 'text-end'; const detail = document.createElement('a'); detail.className = 'btn btn-sm btn-outline-secondary bi-button-label'; detail.href = `${root.dataset.listUrl}/detalle/${encodeURIComponent(item.id_traspaso)}`; detail.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i><span>Ver detalle</span>'; actions.append(detail); row.append(folio, creator, origin, destination, goods, state, actions); results.append(row);
    });
  };
  const renderPagination = (meta = {}) => {
    pagination.replaceChildren(); const current = Number(meta.page || 1); const pages = Number(meta.pages || 1); if (pages <= 1) return;
    pagination.classList.add('app-pagination');
    const range = text('small', `Mostrando ${meta.from || 0}–${meta.to || 0} de ${meta.total || 0} registros`, 'text-muted');
    const list = document.createElement('ul'); list.className = 'pagination pagination-sm mb-0';
    const button = (label, target, disabled = false, active = false) => { const li = document.createElement('li'); li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`; const control = text('button', label, 'page-link'); control.type = 'button'; control.disabled = disabled; if (active) control.setAttribute('aria-current', 'page'); control.addEventListener('click', (event) => { event.preventDefault(); event.stopPropagation(); page = target; refresh(); }); li.append(control); list.append(li); };
    button('« Anterior', current - 1, current <= 1);
    (meta.links || []).forEach(item => { if (item.ellipsis) { const li = document.createElement('li'); li.className = 'page-item disabled'; li.innerHTML = '<span class="page-link">…</span>'; list.append(li); } else button(String(item.page), Number(item.page), false, Boolean(item.active)); });
    button('Siguiente »', current + 1, current >= pages); pagination.append(range, list);
  };
  const updateChips = () => { chips.replaceChildren(); const names = { estado: 'Estado', tipo: 'Tipo', unidad_origen: 'Origen', unidad_destino: 'Destino', resguardante_destino: 'Resguardante', desde: 'Desde', hasta: 'Hasta', q: 'Búsqueda' }; Object.entries(names).forEach(([name, label]) => { const field = input(name); if (!field?.value.trim()) return; const chip = document.createElement('button'); chip.type = 'button'; chip.className = 'transfer-active-chip'; chip.dataset.removeFilter = name; chip.textContent = `${label}: ${field.value.trim()} ×`; chip.addEventListener('click', () => { field.value = ''; page = 1; refresh(); }); chips.append(chip); }); const advancedCount = ['unidad_origen','unidad_destino','resguardante_destino','desde','hasta'].filter(name => input(name)?.value.trim()).length; moreLabel.textContent = advancedCount ? `Más filtros (${advancedCount})` : 'Más filtros'; };
  const syncQuick = () => { root.querySelectorAll('[data-quick-state]').forEach(button => button.classList.toggle('is-active', button.dataset.quickState === (input('estado')?.value || ''))); root.querySelectorAll('[data-quick-type]').forEach(button => button.classList.toggle('is-active', button.dataset.quickType === (input('tipo')?.value || ''))); updateChips(); };
  async function refresh() {
    const requestId = ++sequence; if (controller) controller.abort(); controller = new AbortController(); const params = getParams(); updateUrl(params); status.textContent = 'Actualizando resultados…'; root.classList.add('is-loading');
    try { const url = new URL(root.dataset.listUrl, window.location.href); params.set('format', 'json'); url.search = params.toString(); const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal }); const payload = await response.json().catch(() => ({})); if (requestId !== sequence) return; if (!response.ok || !payload.ok) throw new Error(payload.error || 'No fue posible actualizar los resultados.'); renderRows(Array.isArray(payload.items) ? payload.items : []); count.textContent = String(payload.total ?? 0); page = Number(payload.page || page); renderPagination(payload.pagination || {page, pages: payload.pages, total: payload.total}); status.textContent = ''; syncQuick(); } catch (error) { if (error.name === 'AbortError' || requestId !== sequence) return; status.textContent = error.message || 'No fue posible actualizar los resultados.'; } finally { if (requestId === sequence) root.classList.remove('is-loading'); }
  }
  const clearFilters = event => { event?.preventDefault(); [...form.elements].forEach(field => { if (!field.name) return; if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = ''; }); if (sort) sort.value = 'recientes'; page = 1; if (advanced) { advanced.hidden = true; more?.setAttribute('aria-expanded', 'false'); } refresh(); };
  more?.addEventListener('click', () => { const open = advanced.hidden; advanced.hidden = !open; more.setAttribute('aria-expanded', String(open)); });
  root.querySelectorAll('[data-quick-state]').forEach(button => button.addEventListener('click', () => { input('estado').value = button.dataset.quickState; page = 1; refresh(); }));
  root.querySelectorAll('[data-quick-type]').forEach(button => button.addEventListener('click', () => { input('tipo').value = button.dataset.quickType; page = 1; refresh(); }));
  form.querySelectorAll('select,input[type="date"]').forEach(field => field.addEventListener('change', () => { page = 1; refresh(); }));
  form.querySelectorAll('input[type="search"], input[name="resguardante_destino"]').forEach(field => field.addEventListener('input', () => { window.clearTimeout(timer); page = 1; timer = window.setTimeout(refresh, 350); }));
  sort?.addEventListener('change', () => { page = 1; refresh(); }); form.addEventListener('submit', event => { event.preventDefault(); page = 1; refresh(); }); root.querySelectorAll('[data-transfer-clear]').forEach(link => link.addEventListener('click', clearFilters));
  root.querySelectorAll('[data-filter-unit]').forEach(wrap => { const field = wrap.querySelector('input'); const box = wrap.querySelector('.transfer-results'); let debounce = 0; const close = () => { box.hidden = true; field.setAttribute('aria-expanded', 'false'); }; const show = () => { const q = field.value.trim().toLocaleLowerCase(); const matches = q ? units.filter(unit => `${unit.nombre || ''} ${unit.codigo_ua || ''}`.toLocaleLowerCase().includes(q)).slice(0, 8) : []; box.replaceChildren(); if (!matches.length) return close(); matches.forEach(unit => { const option = document.createElement('button'); option.type = 'button'; option.className = 'transfer-result'; option.setAttribute('role', 'option'); option.append(text('strong', unit.nombre || 'Unidad administrativa'), small(`Código: ${unit.codigo_ua || 'Sin código oficial'}`)); option.addEventListener('click', () => { field.value = unit.nombre || unit.codigo_ua || ''; close(); page = 1; refresh(); }); box.append(option); }); box.hidden = false; field.setAttribute('aria-expanded', 'true'); }; field.addEventListener('input', () => { window.clearTimeout(debounce); debounce = window.setTimeout(show, 180); }); field.addEventListener('focus', show); field.addEventListener('blur', () => window.setTimeout(close, 160)); });
  syncQuick();
})();
