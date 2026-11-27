(() => {
  const root = document.querySelector('[data-transfer-list]');
  const form = root?.querySelector('[data-transfer-filter-form]');
  if (!root || !form) return;
  const labels = { PENDIENTE_VALIDACION: 'Pendiente de validación', VALIDADO: 'Validado', RECHAZADO: 'Rechazado', COMPLETADO: 'Completado', CANCELADO: 'Cancelado' };
  const classes = { PENDIENTE_VALIDACION: 'pending', VALIDADO: 'process', RECHAZADO: 'rejected', COMPLETADO: 'done', CANCELADO: 'cancelled' };
  const results = root.querySelector('[data-transfer-results]');
  const count = root.querySelector('[data-transfer-results-count]');
  const status = root.querySelector('[data-transfer-results-status]');
  // Contenedor estable, incluso cuando la paginación solo muestra el resumen.
  const pagination = root.querySelector('[data-transfer-pagination]');
  const tableWrap = root.querySelector('[data-transfer-table-wrap]');
  const scrollHint = root.querySelector('[data-transfer-scroll-hint]');
  const advanced = root.querySelector('[data-transfer-advanced]');
  const more = root.querySelector('[data-transfer-more]');
  const moreLabel = root.querySelector('[data-transfer-more-label]');
  const filterCount = root.querySelector('[data-transfer-filter-count]');
  const chips = root.querySelector('[data-transfer-active-chips]');
  const sort = root.querySelector('[data-transfer-sort]');
  const goodsModalElement = document.querySelector('[data-transfer-goods-modal]');
  const goodsModalTitle = goodsModalElement?.querySelector('[data-goods-modal-title]');
  const goodsModalCount = goodsModalElement?.querySelector('[data-goods-modal-count]');
  const goodsModalBody = goodsModalElement?.querySelector('[data-goods-modal-body] tbody');
  let goodsModal = null;
  let timer = 0;
  let sequence = 0;
  let controller = null;
  let page = Number(new URLSearchParams(window.location.search).get('page') || 1) || 1;
  const initialState = new URLSearchParams(window.location.search).get('estado') || '';
  let selectedState = ['', 'PENDIENTE_VALIDACION', 'VALIDADO', 'COMPLETADO'].includes(initialState) ? initialState : '';

  const input = name => form.elements[name];
  const getParams = () => {
    const params = new URLSearchParams();
    [...form.elements].forEach(field => { if (field.name && field.value.trim()) params.set(field.name, field.value.trim()); });
    if (selectedState) params.set('estado', selectedState);
    if (sort?.value) params.set('sort', sort.value);
    params.set('page', String(page));
    return params;
  };
  const updateUrl = params => { const url = new URL(window.location.href); url.search = params.toString(); url.searchParams.delete('format'); window.history.replaceState({}, '', url); };
  const formatDate = value => { const date = new Date(String(value || '').replace(' ', 'T')); return Number.isNaN(date.getTime()) ? String(value || '—') : date.toLocaleString('es-MX', { dateStyle: 'short', timeStyle: 'short' }); };
  const text = (tag, value, className = '') => { const node = document.createElement(tag); node.textContent = value || '—'; if (className) node.className = className; return node; };
  const small = value => text('small', value || '—', 'd-block text-muted');
  const renderGoodLine = item => {
    const wrapper = document.createElement('div'); wrapper.className = 'transfer-list-good';
    const name = text('strong', item.nombre_bien || 'Bien sin nombre');
    const ci = text('span', item.clave_interna || 'Sin CI', 'transfer-good-ci');
    const details = document.createElement('small'); details.append(document.createTextNode(`Inventario: ${item.numero_inventario || 'No registrado'}`), document.createElement('br'), document.createTextNode(`Serie: ${item.numero_serie || 'No registrada'}`));
    wrapper.append(name, ci, details); return wrapper;
  };
  const openGoodsModal = item => {
    if (!goodsModalElement || !goodsModalBody) return;
    const goods = Array.isArray(item.bienes) ? item.bienes : [];
    goodsModalTitle.textContent = `Bienes del traspaso ${item.folio || ''}`.trim();
    goodsModalCount.textContent = `${item.total_bienes ?? goods.length} bienes asociados`;
    goodsModalBody.replaceChildren();
    goods.forEach(good => {
      const row = document.createElement('tr');
      row.append(text('td', good.nombre_bien || 'Bien sin nombre'), text('td', good.clave_interna || 'Sin CI'), text('td', good.numero_inventario || 'No registrado'), text('td', good.numero_serie || 'No registrada'));
      goodsModalBody.append(row);
    });
    goodsModal = goodsModal || (window.bootstrap?.Modal ? window.bootstrap.Modal.getOrCreateInstance(goodsModalElement) : null);
    goodsModal?.show();
  };
  const renderGoodsCell = item => {
    const cell = document.createElement('td'); const wrapper = document.createElement('div'); wrapper.className = 'transfer-list-goods';
    (Array.isArray(item.bienes) ? item.bienes : []).slice(0, 2).forEach(good => wrapper.append(renderGoodLine(good)));
    if (Number(item.total_bienes || 0) > 2) { const button = document.createElement('button'); button.type = 'button'; button.className = 'btn btn-sm btn-link transfer-list-goods__more'; button.innerHTML = '<i class="fa-solid fa-list" aria-hidden="true"></i><span></span>'; button.querySelector('span').textContent = `Ver todos (${item.total_bienes})`; button.setAttribute('aria-label', `Ver todos los ${item.total_bienes} bienes del traspaso ${item.folio || ''}`); button.addEventListener('click', () => openGoodsModal(item)); wrapper.append(button); }
    if (!wrapper.children.length) wrapper.append(text('span', 'Sin bienes asociados', 'text-muted'));
    cell.append(wrapper); return cell;
  };
  const renderRows = items => {
    results.replaceChildren();
    if (!items.length) { const row = document.createElement('tr'); const cell = text('td', 'No se encontraron traspasos con los filtros seleccionados.'); cell.colSpan = 6; cell.className = 'text-center text-muted py-4'; const link = document.createElement('button'); link.type = 'button'; link.className = 'btn btn-link p-0 d-block mx-auto'; link.textContent = 'Limpiar filtros'; link.addEventListener('click', clearFilters); cell.append(document.createElement('br'), link); row.append(cell); results.append(row); return; }
    items.forEach(item => {
      const row = document.createElement('tr');
      const folio = document.createElement('td'); const folioWrap = document.createElement('div'); folioWrap.className = 'transfer-folio-cell'; const link = document.createElement('a'); link.className = 'transfer-folio-link'; link.href = `${root.dataset.listUrl}/detalle/${encodeURIComponent(item.id_traspaso)}`; link.textContent = item.folio || 'Sin folio'; const type = text('span', item.tipo === 'ENTRE_UNIDADES' ? 'Traspaso entre áreas' : 'Misma área', 'transfer-type-text'); const creator = text('span', item.creador_nombre || 'No disponible', 'transfer-registered-inline'); const date = document.createElement('small'); date.className = 'transfer-date'; const parsedDate = new Date(String(item.fecha_creacion || '').replace(' ', 'T')); date.append(text('span', Number.isNaN(parsedDate.getTime()) ? 'Fecha no disponible' : parsedDate.toLocaleDateString('es-MX')), text('span', Number.isNaN(parsedDate.getTime()) ? '' : parsedDate.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' }))); folioWrap.append(link, type, creator, date); folio.append(folioWrap);
      const origin = document.createElement('td'); origin.append(text('strong', item.resguardante_origen_nombre || 'Resguardante histórico', 'transfer-person-name'), text('small', item.unidad_origen_nombre || 'Unidad no registrada', 'transfer-unit-name'));
      const destination = document.createElement('td'); destination.append(text('strong', item.resguardante_destino_nombre || 'Sin resguardante', 'transfer-person-name'), text('small', item.unidad_destino_nombre || 'Unidad no registrada', 'transfer-unit-name'));
      const goods = renderGoodsCell(item); const state = document.createElement('td'); state.className = 'transfer-status-cell'; state.append(text('span', labels[item.estado] || String(item.estado || '').replaceAll('_', ' '), `transfer-status transfer-status--${classes[item.estado] || String(item.estado || 'neutral').toLowerCase().replaceAll('_', '-')}`)); const actions = document.createElement('td'); actions.className = 'text-end transfer-actions-cell'; const detail = document.createElement('a'); detail.className = 'btn btn-sm btn-outline-secondary bi-button-label'; detail.href = `${root.dataset.listUrl}/detalle/${encodeURIComponent(item.id_traspaso)}`; detail.innerHTML = '<i class="fa-solid fa-folder-open" aria-hidden="true"></i><span>Ver expediente</span>'; actions.append(detail); row.append(folio, origin, destination, goods, state, actions); results.append(row);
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
  const updateScrollHint = () => { if (!tableWrap || !scrollHint) return; scrollHint.hidden = tableWrap.scrollWidth <= tableWrap.clientWidth + 1; };
  const updateChips = () => { chips.replaceChildren(); const names = { estado: 'Estado', tipo: 'Tipo', desde: 'Desde', hasta: 'Hasta', q: 'Búsqueda' }; Object.entries(names).forEach(([name, label]) => { const field = input(name); const value = name === 'estado' ? selectedState : field?.value.trim(); if (!value) return; const chip = document.createElement('button'); chip.type = 'button'; chip.className = 'transfer-active-chip'; chip.dataset.removeFilter = name; chip.textContent = `${label}: ${value} ×`; chip.addEventListener('click', () => { if (name === 'estado') selectedState = ''; else if (field) field.value = ''; page = 1; refresh(); }); chips.append(chip); }); const advancedCount = ['desde','hasta'].filter(name => input(name)?.value.trim()).length + (sort?.value && sort.value !== 'recientes' ? 1 : 0); if (filterCount) { filterCount.textContent = String(advancedCount); filterCount.hidden = advancedCount === 0; } if (moreLabel) moreLabel.textContent = 'Filtros'; };
  const syncQuick = () => { root.querySelectorAll('[data-quick-state]').forEach(button => button.classList.toggle('is-active', button.dataset.quickState === selectedState)); root.querySelectorAll('[data-quick-type]').forEach(button => button.classList.toggle('is-active', button.dataset.quickType === (input('tipo')?.value || ''))); updateChips(); };
  async function refresh() {
    const requestId = ++sequence; if (controller) controller.abort(); controller = new AbortController(); const params = getParams(); updateUrl(params); status.textContent = 'Actualizando resultados…'; root.classList.add('is-loading');
    try { const url = new URL(root.dataset.listUrl, window.location.href); params.set('format', 'json'); url.search = params.toString(); const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: controller.signal }); const payload = await response.json().catch(() => ({})); if (requestId !== sequence) return; if (!response.ok || !payload.ok) throw new Error(payload.error || 'No fue posible actualizar los resultados.'); renderRows(Array.isArray(payload.items) ? payload.items : []); count.textContent = String(payload.total ?? 0); page = Number(payload.page || page); renderPagination(payload.pagination || {page, pages: payload.pages, total: payload.total}); status.textContent = ''; syncQuick(); updateScrollHint(); } catch (error) { if (error.name === 'AbortError' || requestId !== sequence) return; status.textContent = error.message || 'No fue posible actualizar los resultados.'; } finally { if (requestId === sequence) root.classList.remove('is-loading'); }
  }
  const clearFilters = event => { event?.preventDefault(); selectedState = ''; [...form.elements].forEach(field => { if (!field.name) return; if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = ''; }); if (sort) sort.value = 'recientes'; page = 1; if (advanced) { advanced.hidden = true; more?.setAttribute('aria-expanded', 'false'); } refresh(); };
  more?.addEventListener('click', () => { const open = advanced.hidden; advanced.hidden = !open; more.setAttribute('aria-expanded', String(open)); });
  root.querySelectorAll('[data-quick-state]').forEach(button => button.addEventListener('click', () => { selectedState = button.dataset.quickState || ''; page = 1; refresh(); }));
  root.querySelectorAll('[data-quick-type]').forEach(button => button.addEventListener('click', () => { input('tipo').value = button.dataset.quickType; page = 1; refresh(); }));
  form.querySelectorAll('select,input[type="date"]').forEach(field => field.addEventListener('change', () => { page = 1; refresh(); }));
  form.querySelectorAll('input[type="search"]').forEach(field => field.addEventListener('input', () => { window.clearTimeout(timer); page = 1; timer = window.setTimeout(refresh, 350); }));
  sort?.addEventListener('change', () => { page = 1; refresh(); }); form.addEventListener('submit', event => { event.preventDefault(); page = 1; refresh(); }); root.querySelectorAll('[data-transfer-clear]').forEach(link => link.addEventListener('click', clearFilters));
  if (tableWrap && window.matchMedia('(max-width: 991.98px)').matches && performance.getEntriesByType('navigation')[0]?.type === 'navigate') tableWrap.scrollLeft = 0;
  window.addEventListener('resize', updateScrollHint, { passive: true });
  if (initialState !== selectedState) { page = 1; refresh(); } else { syncQuick(); updateScrollHint(); }
})();
