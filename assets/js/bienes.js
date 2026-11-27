(() => {
  const inventoryTable = document.querySelector('.bi-inventory-table');
  const inventoryBody = document.querySelector('#inventarioResultados');
  const initialSort = inventoryTable?.querySelector('[data-inventory-sort][data-sort-direction="asc"], [data-inventory-sort][data-sort-direction="desc"]');
  let inventorySort = { key: initialSort?.dataset.inventorySort || '', direction: initialSort?.dataset.sortDirection || '' };
  const inventorySortRows = () => {
    if (!inventoryTable) return;
    const key = inventorySort.key;
    inventoryTable.querySelectorAll('[data-inventory-sort]').forEach(header => {
      const active = header.dataset.inventorySort === key;
      header.setAttribute('aria-sort', active ? (inventorySort.direction === 'asc' ? 'ascending' : 'descending') : 'none');
      header.dataset.sortDirection = active ? inventorySort.direction : 'none';
      const announcement = header.querySelector('[data-sort-announcement]');
      if (announcement) announcement.textContent = active ? `Ordenado ${inventorySort.direction === 'asc' ? 'ascendente' : 'descendente'} por ${header.querySelector('span')?.textContent || ''}` : `Ordenar por ${header.querySelector('span')?.textContent || ''}`;
    });
  };
  inventoryTable?.querySelectorAll('[data-inventory-sort]').forEach(header => header.addEventListener('click', () => {
    const key = header.dataset.inventorySort || '';
    inventorySort = inventorySort.key === key ? { key, direction: inventorySort.direction === 'asc' ? 'desc' : 'asc' } : { key, direction: 'asc' };
    inventorySortRows();
    document.dispatchEvent(new CustomEvent('inventory:sort'));
  }));
  const filterForm = document.querySelector('#inventarioFiltros');
  if (filterForm) {
    const queryInput = filterForm.querySelector('[name="q"]');
    const statusSelect = filterForm.querySelector('[name="activo"]');
    const results = document.querySelector('#inventarioResultados');
    const paginationHost = document.querySelector('#inventarioPaginacion');
    let debounceTimer;
    let currentRequest;
    const renderPagination = meta => {
      if (!paginationHost || !meta) return;
      paginationHost.replaceChildren();
      if (Number(meta.total || 0) <= 0) return;
      const nav = document.createElement('nav'); nav.className = 'app-pagination d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3';
      const label = document.createElement('small'); label.className = 'text-muted'; label.textContent = `Página ${meta.page || 1} de ${meta.pages || 1} · Mostrando ${meta.from || 0}–${meta.to || 0} de ${meta.total || 0} bienes`;
      const list = document.createElement('ul'); list.className = 'pagination pagination-sm mb-0';
      const add = (text, target, disabled = false, active = false) => { const li = document.createElement('li'); li.className = `page-item${disabled ? ' disabled' : ''}${active ? ' active' : ''}`; const button = document.createElement('button'); button.type = 'button'; button.className = 'page-link'; button.textContent = text; button.disabled = disabled; if (active) button.setAttribute('aria-current', 'page'); button.addEventListener('click', () => updateResults(true, target)); li.append(button); list.append(li); };
      add('« Anterior', Number(meta.page) - 1, Number(meta.page) <= 1); (meta.links || []).forEach(item => item.ellipsis ? (() => { const li = document.createElement('li'); li.className = 'page-item disabled'; li.innerHTML = '<span class="page-link">…</span>'; list.append(li); })() : add(String(item.page), item.page, false, item.active)); add('Siguiente »', Number(meta.page) + 1, Number(meta.page) >= Number(meta.pages)); nav.append(label, list); paginationHost.append(nav);
    };
    const updateResults = async (updateHistory = true, requestedPage = 1) => {
      currentRequest?.abort();
      currentRequest = new AbortController();
      const params = new URLSearchParams(new FormData(filterForm));
      const visibleParams = new URLSearchParams(params);
      if (inventorySort.key) {
        params.set('sort', inventorySort.key); params.set('direction', inventorySort.direction);
        visibleParams.set('sort', inventorySort.key); visibleParams.set('direction', inventorySort.direction);
      }
      for (const [key, value] of [...visibleParams.entries()]) if (!value) visibleParams.delete(key);
      params.set('ajax', '1');
      if (requestedPage > 1) { params.set('page', String(requestedPage)); visibleParams.set('page', String(requestedPage)); } else { params.delete('page'); visibleParams.delete('page'); }
      try {
        const response = await fetch(`${filterForm.action}?${params.toString()}`, { cache: 'no-store', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: currentRequest.signal });
        if (!response.ok) throw new Error('No fue posible actualizar los resultados.');
        const markup = await response.text();
        const encodedPagination = response.headers.get('X-Record-Pagination');
        if (!/<tr[\s>]/i.test(markup)) throw new Error('La respuesta de búsqueda no contiene resultados válidos.');
        if (results) results.innerHTML = markup;
        if (encodedPagination) { try { renderPagination(JSON.parse(atob(encodedPagination))); } catch (_) {} }
        inventorySortRows();
        if (updateHistory) history.replaceState(null, '', `${filterForm.action}${visibleParams.size ? `?${visibleParams}` : ''}`);
      } catch (error) {
        if (error.name !== 'AbortError') console.error(error);
      }
    };
    paginationHost?.addEventListener('click', event => {
      const control = event.target.closest('[data-record-page]');
      if (!control || control.disabled || control.getAttribute('aria-disabled') === 'true') return;
      event.preventDefault();
      const page = Number(control.dataset.recordPage);
      if (Number.isInteger(page) && page > 0) updateResults(true, page);
    });
    queryInput?.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => updateResults(), 300);
    });
    statusSelect?.addEventListener('change', () => updateResults());
    document.addEventListener('inventory:sort', () => updateResults(true, 1));
    filterForm.addEventListener('submit', event => { event.preventDefault(); updateResults(); });
    window.addEventListener('popstate', () => {
      const params = new URLSearchParams(location.search);
      if (queryInput) queryInput.value = params.get('q') || '';
      if (statusSelect) statusSelect.value = params.get('activo') || '';
      updateResults(false, Math.max(1, Number(params.get('page') || 1)));
    });
  }

  document.addEventListener('show.bs.modal', event => {
    if (event.target.id !== 'codigoCiModal') return;
    const trigger = event.relatedTarget;
    const value = trigger?.dataset.ciCode || '';
    const output = document.querySelector('#codigoCiValor');
    if (output) output.textContent = value;
  });
  document.querySelector('[data-print-ci]')?.addEventListener('click', () => window.print());
  const exportForm = document.querySelector('[data-inventory-export-form]');
  if (exportForm) {
    const typeSelect = exportForm.querySelector('[data-report-type]');
    const formatSelect = exportForm.querySelector('[data-report-format]');
    const advanced = exportForm.querySelector('[data-report-advanced]');
    const description = exportForm.querySelector('[data-report-description]');
    const exportModal = exportForm.closest('#exportInventoryModal');
    const submitButton = exportForm.querySelector('[data-report-submit]');
    let previousType = typeSelect?.value || 'general';
    const descriptions = {
      general: 'Incluye todos los bienes dentro del alcance autorizado. Puedes aplicar filtros adicionales si lo necesitas.',
      unidad: 'Genera un reporte de los bienes pertenecientes a una unidad administrativa.',
      resguardante: 'Consulta los bienes que se encuentran bajo el resguardo vigente de una persona.',
      tipo: 'Filtra los bienes por activo genérico, grupo o activo específico.',
      estado: 'Consulta todos los bienes, únicamente activos o únicamente inactivos.',
      fecha: 'Filtra el inventario por un rango de fechas de registro.'
    };
    const simpleFilterSlot = exportForm.querySelector('[data-report-simple-filter]');
    const advancedGrid = exportForm.querySelector('[data-report-advanced-grid]');
    const summary = exportForm.querySelector('[data-report-summary]');
    const summaryItems = exportForm.querySelector('[data-report-summary-items]');
    if (formatSelect && !formatSelect.querySelector('option[value="qr"]')) {
      formatSelect.insertAdjacentHTML('beforeend', '<option value="qr">Etiquetas QR (PDF, 9 por hoja)</option>');
    }
    if (typeSelect && !typeSelect.querySelector('option[value="fecha"]')) {
      typeSelect.insertAdjacentHTML('beforeend', '<option value="fecha">Rango de fechas</option>');
    }
    const formatInfo = {
      pdf: { icon: 'fa-file-pdf', title: 'PDF', text: 'Reporte listo para imprimir o compartir.' },
      excel: { icon: 'fa-file-excel', title: 'Excel', text: 'Datos editables para análisis y seguimiento.' },
      qr: { icon: 'fa-qrcode', title: 'Etiquetas QR', text: 'PDF con 9 etiquetas por hoja, usando los filtros seleccionados.' }
    };
    const reportInfo = {
      general: { icon: 'fa-layer-group', title: 'Inventario general', text: 'Incluye los bienes que coincidan con los filtros.' },
      unidad: { icon: 'fa-sitemap', title: 'Por unidad administrativa', text: 'Organiza la información por unidad administrativa.' },
      resguardante: { icon: 'fa-user-shield', title: 'Por resguardante', text: 'Muestra los bienes asociados a una persona responsable.' },
      tipo: { icon: 'fa-tags', title: 'Por clasificación', text: 'Permite consultar por activo genérico, grupo o activo específico.' },
      estado: { icon: 'fa-circle-check', title: 'Por estado', text: 'Separa bienes activos, inactivos o ambos.' },
      fecha: { icon: 'fa-calendar-days', title: 'Rango de fechas', text: 'Filtra el inventario por un rango de fechas de registro.' }
    };
    const createChoiceCards = (select, className, metadata) => {
      if (!select || select.dataset.cardsReady === '1') return;
      select.dataset.cardsReady = '1';
      select.classList.add('report-native-select');
      const cards = document.createElement('div');
      cards.className = className;
      cards.setAttribute('role', 'radiogroup');
      [...select.options].filter(option => option.value).forEach(option => {
        const info = metadata[option.value];
        if (!info) return;
        const card = document.createElement('button');
        card.type = 'button';
        card.className = `report-choice-card report-choice-card--${option.value}`;
        card.dataset.value = option.value;
        card.setAttribute('role', 'radio');
        card.innerHTML = `<i class="fa-solid ${info.icon}" aria-hidden="true"></i><span><strong>${info.title}</strong></span>`;
        card.addEventListener('click', () => { select.value = option.value; select.dispatchEvent(new Event('change', { bubbles: true })); });
        cards.append(card);
      });
      select.after(cards);
      return cards;
    };
    const formatCards = createChoiceCards(formatSelect, 'report-choice-cards report-choice-cards--formats', formatInfo);
    const reportCards = createChoiceCards(typeSelect, 'report-choice-cards report-choice-cards--reports', reportInfo);
    const generationSummary = document.createElement('div');
    generationSummary.className = 'report-generation-summary';
    generationSummary.setAttribute('aria-live', 'polite');
    formatCards?.after(generationSummary);
    const updateSummary = () => {
      if (!summary || !summaryItems) return;
      summaryItems.replaceChildren();
      const labels = { unidad: 'Unidad administrativa', resguardante: 'Resguardante', generico: 'Activo genérico', grupo: 'Grupo de activo', tipo: 'Activo específico' };
      exportForm.querySelectorAll('[data-report-id]').forEach(hidden => {
        if (!hidden.value || !labels[hidden.dataset.reportId]) return;
        const chip = document.createElement('span'); chip.className = 'report-filter-chip';
        const input = exportForm.querySelector(`[data-report-search="${hidden.dataset.reportId}"]`);
        chip.innerHTML = `<span>${labels[hidden.dataset.reportId]}: ${input?.value || 'Seleccionado'}</span><button type="button" aria-label="Quitar filtro ${labels[hidden.dataset.reportId]}" data-remove-report-filter="${hidden.dataset.reportId}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>`;
        summaryItems.append(chip);
      });
      const state = exportForm.querySelector('[data-report-filter="estado"] select');
      if (state?.value) {
        const chip = document.createElement('span'); chip.className = 'report-filter-chip';
        chip.innerHTML = `<span>Estado: ${state.value === '1' ? 'Activos' : 'Inactivos'}</span><button type="button" aria-label="Quitar filtro de estado" data-remove-report-filter="estado"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>`;
        summaryItems.append(chip);
      }
      summary.classList.toggle('d-none', !summaryItems.children.length);
      const selectedFormat = formatInfo[formatSelect?.value] || { icon: 'fa-file-export', title: 'Sin formato', text: 'Selecciona cómo deseas recibir el archivo.' };
      const selectedReport = reportInfo[typeSelect?.value] || { icon: 'fa-list', title: 'Sin tipo de reporte', text: 'Selecciona cómo se organizará la información.' };
      formatCards?.querySelectorAll('.report-choice-card').forEach(card => {
        const active = card.dataset.value === formatSelect?.value;
        card.classList.toggle('is-selected', active);
        card.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      reportCards?.querySelectorAll('.report-choice-card').forEach(card => {
        const active = card.dataset.value === typeSelect?.value;
        card.classList.toggle('is-selected', active);
        card.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (generationSummary) generationSummary.innerHTML = `<div><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>${formatSelect?.value === 'qr' ? 'Se generará un PDF con 9 etiquetas por hoja.' : `Se generará un archivo en ${selectedFormat.title}.`}</span></div>`;
    };
    const generationMessage = () => {
      const formatMeta = formatInfo[formatSelect?.value] || { title: 'Archivo', text: 'Archivo solicitado.' };
      const reportMeta = reportInfo[typeSelect?.value] || { title: 'Reporte', text: 'Información organizada según la selección.' };
      const criteria = [];
      exportForm.querySelectorAll('[data-report-id]').forEach(hidden => {
        if (!hidden.value) return;
        const input = exportForm.querySelector(`[data-report-search="${hidden.dataset.reportId}"]`);
        const labels = { unidad: 'Unidad', resguardante: 'Resguardante', generico: 'Activo genérico', grupo: 'Grupo', tipo: 'Activo específico' };
        if (labels[hidden.dataset.reportId]) criteria.push(`${labels[hidden.dataset.reportId]}: ${input?.value || 'seleccionado'}`);
      });
      const state = exportForm.querySelector('[data-report-filter="estado"] select')?.value;
      if (state) criteria.push(`Estado: ${state === '1' ? 'Activos' : 'Inactivos'}`);
      const from = exportForm.querySelector('[data-report-date-from]')?.value;
      const to = exportForm.querySelector('[data-report-date-to]')?.value;
      if (from || to) criteria.push(`Periodo: ${from || 'inicio'} a ${to || 'hoy'}`);
      return `${formatMeta.title}: ${formatMeta.text} · ${reportMeta.title}: ${reportMeta.text}${criteria.length ? ' · ' + criteria.join(' · ') : ''}.`;
    };
    summaryItems?.addEventListener('click', event => {
      const remove = event.target.closest('[data-remove-report-filter]');
      if (!remove) return;
      const key = remove.dataset.removeReportFilter;
      const input = exportForm.querySelector(`[data-report-search="${key}"]`);
      const hidden = exportForm.querySelector(`[data-report-id="${key}"]`);
      if (input) { input.value = ''; input.setAttribute('aria-expanded', 'false'); }
      if (hidden) hidden.value = '';
      exportForm.querySelector(`[data-report-results="${key}"]`)?.replaceChildren();
      updateSummary();
    });
    const updateReportFields = () => {
      const type = typeSelect?.value || 'general';
      const fields = [...exportForm.querySelectorAll('[data-report-filter]')];
      const simpleVisible = type === 'tipo' ? new Set(['generico', 'grupo', 'tipo']) : new Set([type]);
      if (simpleFilterSlot) simpleFilterSlot.dataset.reportMode = type;
      advanced?.classList.add('d-none');
      fields.forEach(field => {
        if (simpleFilterSlot) simpleFilterSlot.appendChild(field);
        field.classList.toggle('d-none', !simpleVisible.has(field.dataset.reportFilter));
      });
      const advancedTitle = advanced?.querySelector('summary strong');
      const advancedHint = advanced?.querySelector('summary small');
      if (advancedTitle) advancedTitle.textContent = 'Rango de fechas';
      if (advancedHint) advancedHint.textContent = 'Filtra por fecha de registro según el tipo de reporte seleccionado.';
      if (description) {
        const tooltipText = descriptions[type] || descriptions.general;
        description.setAttribute('data-bs-title', tooltipText);
        description.setAttribute('aria-label', `Información sobre ${typeSelect?.selectedOptions?.[0]?.textContent || 'el tipo de reporte'}`);
        const tooltip = window.bootstrap?.Tooltip?.getInstance(description);
        if (tooltip) {
          tooltip.dispose();
          window.bootstrap.Tooltip.getOrCreateInstance(description, { trigger: 'hover focus click', container: 'body', boundary: 'viewport' });
        }
      }
      if (type !== previousType) {
        exportForm.querySelectorAll('[data-report-search]').forEach(input => { input.value = ''; input.setAttribute('aria-expanded', 'false'); });
        exportForm.querySelectorAll('[data-report-id]').forEach(input => { input.value = ''; });
        exportForm.querySelectorAll('[data-report-results]').forEach(list => { list.hidden = true; list.replaceChildren(); });
        exportForm.querySelectorAll('[data-report-error]').forEach(error => { error.textContent = ''; });
        exportForm.querySelectorAll('[data-report-status]').forEach(status => { status.textContent = 'Escribe al menos dos caracteres para buscar.'; });
        previousType = type;
      }
      updateSummary();
    };
    typeSelect?.addEventListener('change', updateReportFields);
    advanced?.addEventListener('toggle', updateReportFields);
    updateReportFields();

    const searchUrl = `${window.Bee?.url || '/BienesInformaticos1/'}reportes/buscar-catalogo/`;
    exportForm.querySelectorAll('[data-report-search]').forEach(input => {
      const kind = input.dataset.reportSearch;
      const results = exportForm.querySelector(`[data-report-results="${kind}"]`);
      const hidden = exportForm.querySelector(`[data-report-id="${kind}"]`);
      const error = exportForm.querySelector(`[data-report-error="${kind}"]`);
      const status = exportForm.querySelector(`[data-report-status="${kind}"]`);
      let timer; let request; let activeIndex = -1;
      const close = () => { if (results) { results.hidden = true; results.replaceChildren(); } input.setAttribute('aria-expanded', 'false'); activeIndex = -1; };
      const select = item => { input.value = item.label; hidden.value = String(item.id); close(); if (error) error.textContent = ''; status.textContent = `Seleccionada: ${item.label}`; status.classList.add('text-success'); if (kind === 'generico' || kind === 'grupo') { const childKinds = kind === 'generico' ? ['grupo', 'tipo'] : ['tipo']; childKinds.forEach(child => { exportForm.querySelector(`[data-report-search="${child}"]`).value = ''; exportForm.querySelector(`[data-report-id="${child}"]`).value = ''; }); } updateSummary(); };
      const render = items => {
        results.replaceChildren(); activeIndex = -1;
        items.forEach(item => { const option = document.createElement('button'); option.type = 'button'; option.className = 'list-group-item list-group-item-action'; option.setAttribute('role', 'option'); option.textContent = item.label; option.addEventListener('click', () => select(item)); results.append(option); });
        results.hidden = items.length === 0; input.setAttribute('aria-expanded', items.length ? 'true' : 'false');
      };
      const query = async () => {
        const term = input.value.trim(); hidden.value = ''; status.classList.remove('text-success'); status.textContent = term.length === 0 ? 'Mostrando sugerencias…' : (term.length < 2 ? 'Escribe al menos dos caracteres para buscar.' : 'Buscando…'); if (term.length === 1) return close();
        request?.abort(); request = new AbortController();
        try {
          const params = new URLSearchParams({ q: term });
          ['unidad', 'generico', 'grupo'].forEach(parent => { const value = exportForm.querySelector(`[data-report-id="${parent}"]`)?.value; if (value) params.set(parent, value); });
          const response = await fetch(`${searchUrl}${encodeURIComponent(kind)}?${params}`, { credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: request.signal });
          const contentType = response.headers.get('content-type') || '';
          if (!response.ok || !contentType.includes('application/json')) throw new Error(`HTTP_${response.status}`);
          const data = await response.json(); if (input.value.trim() !== term) return;
          const items = (data.results || []).map(row => kind === 'unidad' ? { id: row.id_unidad, label: `${row.codigo_ua || 'Sin código'} — ${row.nombre}` } : kind === 'resguardante' ? { id: row.id_resguardante, label: `${row.nombre_completo} — ${row.csp || 'Sin identificador'}` } : kind === 'generico' ? { id: row.id_activo_generico, label: row.nombre } : kind === 'grupo' ? { id: row.id_grupo_activo, label: `${row.nombre} — ${row.generico_nombre}` } : { id: row.id, label: `${row.nombre} — ${row.grupo_nombre || row.generico_nombre || 'Sin clasificación'}` });
          render(items); if (!items.length) { status.textContent = data.message || 'No se encontraron coincidencias.'; } else { status.textContent = `${items.length} coincidencia${items.length === 1 ? '' : 's'} encontrada${items.length === 1 ? '' : 's'}. Selecciona una.`; }
        } catch (err) { if (err.name !== 'AbortError') { status.textContent = ''; error.textContent = 'No fue posible consultar coincidencias. Inténtalo nuevamente.'; console.error('Buscador de reportes', kind, err); } }
      };
      input.addEventListener('input', () => { clearTimeout(timer); hidden.value = ''; updateSummary(); timer = setTimeout(query, 250); });
      input.addEventListener('focus', () => { if (!input.value.trim()) { clearTimeout(timer); timer = setTimeout(query, 0); } });
      input.addEventListener('keydown', event => { const options = [...(results?.querySelectorAll('[role="option"]') || [])]; if (event.key === 'Escape') return close(); if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); activeIndex = Math.max(0, Math.min(options.length - 1, activeIndex + (event.key === 'ArrowDown' ? 1 : -1))); options.forEach((option, index) => option.classList.toggle('active', index === activeIndex)); } if (event.key === 'Enter' && options[activeIndex]) { event.preventDefault(); options[activeIndex].click(); } });
      document.addEventListener('click', event => { if (!input.contains(event.target) && !results?.contains(event.target)) close(); });
    });
    exportForm.querySelector('[data-report-filter="estado"] select')?.addEventListener('change', updateSummary);
    let reportRequestActive = false;
    const updateSubmitButton = () => {
      if (!submitButton || reportRequestActive) return;
      const format = formatSelect?.value || '';
      submitButton.disabled = !format;
      submitButton.innerHTML = format === 'excel'
        ? '<i class="fa-solid fa-file-excel me-1" aria-hidden="true"></i><span>Generar Excel</span>'
        : format === 'qr'
          ? '<i class="fa-solid fa-qrcode me-1" aria-hidden="true"></i><span>Generar etiquetas QR</span>'
          : format === 'pdf'
            ? '<i class="fa-solid fa-file-pdf me-1" aria-hidden="true"></i><span>Generar PDF</span>'
            : '<i class="fa-solid fa-file-export me-1" aria-hidden="true"></i><span>Generar archivo</span>';
    };
    const restoreSubmitButton = () => {
      if (!submitButton || reportRequestActive) return;
      submitButton.disabled = false;
      updateSubmitButton();
    };
    const showReportMessage = (message, type = 'error') => {
      if (window.toastr && typeof window.toastr[type] === 'function') {
        window.toastr[type](message, type === 'success' ? 'Exportación completada' : 'No fue posible generar el archivo', { closeButton: true, timeOut: 8000, extendedTimeOut: 3000, progressBar: true });
        return;
      }
      const generalError = exportForm.querySelector('[data-report-error-general]');
      if (!generalError) return;
      generalError.replaceChildren();
      const messageText = document.createElement('span');
      messageText.textContent = message;
      const closeButton = document.createElement('button');
      closeButton.type = 'button';
      closeButton.className = 'btn-close';
      closeButton.setAttribute('aria-label', 'Cerrar notificación');
      closeButton.addEventListener('click', () => generalError.classList.add('d-none'));
      generalError.append(messageText, closeButton);
      generalError.classList.toggle('alert-success', type === 'success');
      generalError.classList.toggle('alert-danger', type !== 'success');
      generalError.classList.remove('d-none');
    };
    exportModal?.addEventListener('shown.bs.modal', restoreSubmitButton);
    exportModal?.addEventListener('hidden.bs.modal', () => { if (formatSelect) formatSelect.value = ''; restoreSubmitButton(); updateSummary(); });
    formatSelect?.addEventListener('change', () => {
      updateSubmitButton();
      updateSummary();
    });
    typeSelect?.addEventListener('change', updateSubmitButton);
    updateSubmitButton();
    const validateReportDates = (showMessage = true) => {
      const dateFrom = exportForm.querySelector('[data-report-date-from]')?.value || '';
      const dateTo = exportForm.querySelector('[data-report-date-to]')?.value || '';
      const valid = !(dateFrom && dateTo && dateFrom > dateTo);
      const generalError = exportForm.querySelector('[data-report-error-general]');
      if (!valid && showMessage && generalError) {
        generalError.textContent = 'La fecha inicial no puede ser posterior a la fecha final.';
        generalError.classList.remove('d-none');
      }
      if (valid && generalError?.textContent === 'La fecha inicial no puede ser posterior a la fecha final.') generalError.classList.add('d-none');
      return valid;
    };
    exportForm.querySelectorAll('[data-report-date-from], [data-report-date-to]').forEach(input => input.addEventListener('change', () => validateReportDates(true)));
    description?.addEventListener('keydown', event => { if (event.key === 'Escape') window.bootstrap?.Tooltip?.getInstance(description)?.hide(); });
    exportForm.addEventListener('submit', async event => {
      event.preventDefault();
      if (reportRequestActive) return;
      const type = typeSelect?.value || 'general'; const format = formatSelect?.value || ''; const hidden = exportForm.querySelector(`[data-report-id="${type}"]`); const error = exportForm.querySelector(`[data-report-error="${type}"]`); const generalError = exportForm.querySelector('[data-report-error-general]');
      generalError?.classList.add('d-none'); if (error) error.textContent = '';
      if (!format) { if (generalError) { generalError.textContent = 'Selecciona PDF, Excel o etiquetas QR antes de generar el archivo.'; generalError.classList.remove('d-none'); } return; }
      const dateFrom = exportForm.querySelector('[data-report-date-from]')?.value || '';
      const dateTo = exportForm.querySelector('[data-report-date-to]')?.value || '';
      if (!validateReportDates(true)) return;
      const tipoValido = type !== 'tipo' || Boolean(
        exportForm.querySelector('[data-report-id="tipo"]')?.value
        || exportForm.querySelector('[data-report-id="grupo"]')?.value
        || exportForm.querySelector('[data-report-id="generico"]')?.value
      );
      if (['unidad', 'resguardante'].includes(type) && !hidden?.value) { if (error) error.textContent = 'Selecciona una opción válida de la lista.'; return; }
      if (type === 'tipo' && !tipoValido) { if (error) error.textContent = 'Selecciona un activo específico, grupo o activo genérico válido.'; return; }

      reportRequestActive = true;
      if (submitButton) { submitButton.disabled = true; submitButton.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-1" aria-hidden="true"></i><span>Generando ${format === 'excel' ? 'Excel' : format === 'qr' ? 'etiquetas QR' : 'PDF'}...</span>`; }
      try {
        const params = new URLSearchParams(new FormData(exportForm));
        const reportUrl = new URL(exportForm.action, window.location.href);
        reportUrl.search = params.toString();
        const response = await fetch(reportUrl, {
          credentials: 'same-origin',
          cache: 'no-store',
          headers: { Accept: 'application/pdf, application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const contentType = (response.headers.get('content-type') || '').toLowerCase();
        if (!response.ok || contentType.includes('text/html')) {
          let message = `No fue posible generar ${format === 'excel' ? 'el archivo Excel' : format === 'qr' ? 'las etiquetas QR' : 'el PDF'}. Inténtalo nuevamente.`;
          if (contentType.includes('application/json')) {
            const payload = await response.json().catch(() => ({}));
            message = payload.message || message;
          }
          throw new Error(message);
        }
        const validFile = format === 'excel'
          ? contentType.includes('spreadsheetml') || contentType.includes('application/vnd.ms-excel') || contentType.includes('application/octet-stream')
          : contentType.includes('application/pdf');
        if (!validFile) throw new Error(`El servidor no devolvió un archivo ${format === 'excel' ? 'Excel' : 'PDF'} válido.`);
        const blob = await response.blob();
        const disposition = response.headers.get('content-disposition') || '';
        const match = disposition.match(/filename\*?=(?:UTF-8''|\")?([^;\"]+)/i);
        const filename = match?.[1] ? decodeURIComponent(match[1].trim()) : 'Inventario.pdf';
        const objectUrl = URL.createObjectURL(blob);
        const download = document.createElement('a');
        download.href = objectUrl; download.download = filename; download.rel = 'noopener';
        document.body.append(download); download.click(); download.remove();
        window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
        showReportMessage(generationMessage(), 'success');
      } catch (requestError) {
        if (requestError.name !== 'AbortError') showReportMessage(requestError.message || `No fue posible generar ${format === 'excel' ? 'el archivo Excel' : format === 'qr' ? 'las etiquetas QR' : 'el PDF'}. Inténtalo nuevamente.`);
      } finally {
        reportRequestActive = false;
        restoreSubmitButton();
      }
    });
  }

  const form = document.querySelector('#bienForm');
  if (!form) return;

  const csrfRefreshUrl = form.dataset.csrfRefreshUrl;
  let csrfRefreshPromise = null;
  const refreshCsrf = async () => {
    if (!csrfRefreshUrl) return true;
    if (csrfRefreshPromise) return csrfRefreshPromise;
    csrfRefreshPromise = fetch(csrfRefreshUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
      .then(async response => {
        const result = await response.json();
        if (!response.ok || !result.ok || !result.csrf) throw new Error(result.error || 'No fue posible renovar la sesión del formulario.');
        document.querySelectorAll('form [name="csrf"]').forEach(input => { input.value = result.csrf; });
        return true;
      })
      .finally(() => { csrfRefreshPromise = null; });
    return csrfRefreshPromise;
  };
  window.bienRefreshCsrf = refreshCsrf;
  let ultimaActividad = Date.now();
  ['input', 'change', 'keydown', 'pointerdown'].forEach(eventName => document.addEventListener(eventName, () => { ultimaActividad = Date.now(); }, { passive: true }));
  window.setInterval(() => {
    // El token se mantiene vivo mientras el usuario interactúa; la inactividad
    // prolongada sí permite que expire y obliga a renovar antes de guardar.
    if (Date.now() - ultimaActividad < 150000) refreshCsrf().catch(() => {});
  }, 60000);

  const codigoUnidadManual = document.querySelector('#codigoUnidadManual');
  const unidadSeleccionadaId = document.querySelector('#unidadSeleccionadaId');
  const unidadCoincidencias = document.querySelector('#unidadCoincidencias');
  const estadoBusquedaUnidad = document.querySelector('#estadoBusquedaUnidad');
  let temporizadorBusquedaUnidad;
  let solicitudUnidades;
  let codigoSeleccionado = codigoUnidadManual?.value.trim() || '';
  const camposAdministracion = {
    secretaria: '#uaSecretaria', subsecretaria: '#uaSubsecretaria', direccion_secretaria: '#uaDireccion',
    direccion_area: '#uaDireccionArea', subdireccion: '#uaSubdireccion', departamento: '#uaDepartamento', oficina: '#uaOficina'
  };
  const mostrarAdministracion = administracion => {
    Object.entries(camposAdministracion).forEach(([campo, selector]) => {
      const input = document.querySelector(selector);
      if (input) input.value = administracion?.[campo] || '—';
    });
  };
  const actualizarContextoResguardante = ({id = '', codigo = '', nombre = '', valido = false} = {}) => {
    const resguardanteInput = document.querySelector('#bienResguardante');
    const agregarResguardante = document.querySelector('[data-new-resguardante]');
    if (estadoBusquedaUnidad) estadoBusquedaUnidad.textContent = valido && nombre ? `Unidad administrativa seleccionada: ${codigo ? `${codigo} - ` : ''}${nombre}` : 'Unidad administrativa seleccionada: —';
    if (resguardanteInput) {
      resguardanteInput.disabled = !valido;
      if (valido) resguardanteInput.removeAttribute('disabled');
      else resguardanteInput.setAttribute('disabled', 'disabled');
      resguardanteInput.readOnly = false;
      resguardanteInput.removeAttribute('readonly');
      if (!valido) resguardanteInput.placeholder = 'Selecciona primero la Unidad Administrativa';
      else resguardanteInput.placeholder = 'Busca por CSP o nombre';
    }
    if (agregarResguardante) {
      agregarResguardante.disabled = !valido;
      if (valido) agregarResguardante.removeAttribute('disabled');
      else agregarResguardante.setAttribute('disabled', 'disabled');
    }
    document.dispatchEvent(new CustomEvent('bien:unidad-cambiada', { detail: { id: String(id || ''), codigo, nombre, valido } }));
  };
  const informarBusquedaUnidad = (mensaje = '') => {
    if (!estadoBusquedaUnidad) return;
    estadoBusquedaUnidad.textContent = mensaje;
  };
  const ocultarCoincidencias = () => {
    if (!unidadCoincidencias) return;
    unidadCoincidencias.replaceChildren();
    unidadCoincidencias.hidden = true;
    codigoUnidadManual?.setAttribute('aria-expanded', 'false');
  };
  const seleccionarUnidad = unidad => {
    const codigo = String(unidad?.codigo_ua || '').trim();
    const id = Number(unidad?.id_unidad || 0);
    const nombre = String(unidad?.nombre || '').trim();
    if (!id || !nombre || Number(unidad.activo) !== 1) return;
    codigoUnidadManual.value = codigo || nombre;
    unidadSeleccionadaId.value = String(id);
    codigoSeleccionado = codigoUnidadManual.value.trim();
    actualizarContextoResguardante({ id, codigo, nombre, valido: true });
    mostrarAdministracion(unidad.administracion || {});
    ocultarCoincidencias();
  };
  const buscarCoincidenciasUnidad = async termino => {
    solicitudUnidades?.abort();
    solicitudUnidades = new AbortController();
    const url = new URL(codigoUnidadManual.dataset.searchUrl, window.location.href);
    url.searchParams.set('q', termino);
    try {
      const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, signal: solicitudUnidades.signal });
      if (!response.ok) throw new Error('No fue posible consultar las Unidades Administrativas.');
      const data = await response.json();
      if (codigoUnidadManual.value.trim() !== termino) return;
      const resultados = Array.isArray(data.results) ? data.results.slice(0, 3) : [];
      unidadCoincidencias.replaceChildren();
      resultados.forEach(unidad => {
        const opcion = document.createElement('button');
        opcion.type = 'button';
        opcion.className = 'list-group-item list-group-item-action';
        opcion.setAttribute('role', 'option');
        opcion.textContent = unidad.codigo_ua ? `${unidad.codigo_ua} - ${unidad.nombre}` : unidad.nombre;
        opcion.addEventListener('click', () => seleccionarUnidad(unidad));
        unidadCoincidencias.append(opcion);
      });
      const terminoNormalizado = termino.toLocaleLowerCase();
      const exactas = resultados.filter(unidad => String(unidad.codigo_ua || '').trim().toLocaleLowerCase() === terminoNormalizado || String(unidad.nombre || '').trim().toLocaleLowerCase() === terminoNormalizado);
      if (exactas.length === 1) { seleccionarUnidad(exactas[0]); return; }
      if (resultados.length) {
        unidadCoincidencias.hidden = false;
        codigoUnidadManual.setAttribute('aria-expanded', 'true');
        informarBusquedaUnidad('');
      } else {
        ocultarCoincidencias();
        informarBusquedaUnidad('No se encontraron coincidencias.');
      }
    } catch (error) {
      if (error.name !== 'AbortError') informarBusquedaUnidad('No fue posible consultar las Unidades Administrativas.');
    }
  };
  codigoUnidadManual?.addEventListener('input', () => {
    const termino = codigoUnidadManual.value.trim();
    if (termino !== codigoSeleccionado) {
      unidadSeleccionadaId.value = '';
      codigoSeleccionado = '';
      mostrarAdministracion(null);
      actualizarContextoResguardante();
    }
    ocultarCoincidencias();
    clearTimeout(temporizadorBusquedaUnidad);
    solicitudUnidades?.abort();
    if (termino.length < 2) return;
    temporizadorBusquedaUnidad = setTimeout(() => buscarCoincidenciasUnidad(termino), 250);
  });
  codigoUnidadManual?.addEventListener('keydown', event => {
    if (event.key === 'Escape') ocultarCoincidencias();
    if (event.key === 'Enter' && !unidadCoincidencias.hidden) {
      const primeraCoincidencia = unidadCoincidencias.querySelector('[role="option"]');
      if (primeraCoincidencia) { event.preventDefault(); primeraCoincidencia.click(); }
    }
  });
  document.addEventListener('click', event => {
    if (!unidadCoincidencias?.contains(event.target) && event.target !== codigoUnidadManual) ocultarCoincidencias();
  });
  const validationSummary = document.querySelector('#bienFormValidationSummary');
  const requiredFields = [
    { selector: '[name="numero_inventario"]', message: 'Ingresa el número de inventario.' },
    { selector: '[name="nombre_bien"]', message: 'El nombre del bien es obligatorio.' },
    { selector: '#activoGenerico', message: 'Selecciona un Activo genérico.' },
    { selector: '#grupoActivo', message: 'Selecciona o agrega un Grupo del Activo.' },
    { selector: '#activoEspecifico', message: 'Selecciona o agrega un Activo específico.' },
    { selector: '#codigoUnidadManual', message: 'Ingresa y selecciona una Unidad Administrativa válida.' },
    { selector: '#bienResguardante', message: 'Selecciona un Resguardante inicial válido.' }
  ];
  const errorHost = field => field?.closest('.input-group') || field?.parentElement;
  const limpiarError = field => {
    if (!field) return;
    field.classList.remove('is-invalid');
    field.removeAttribute('aria-invalid');
    errorHost(field)?.querySelectorAll('.bien-field-error').forEach(node => node.remove());
    if (validationSummary && !form.querySelector('.is-invalid')) { validationSummary.textContent = ''; validationSummary.classList.add('d-none'); }
  };
  const marcarError = (field, message) => {
    if (!field) return;
    limpiarError(field);
    field.classList.add('is-invalid');
    field.setAttribute('aria-invalid', 'true');
    const feedback = document.createElement('div');
    feedback.className = 'invalid-feedback d-block bien-field-error';
    feedback.textContent = message;
    errorHost(field)?.insertAdjacentElement('afterend', feedback);
  };
  const serverErrorsNode = document.querySelector('#bienServerValidationErrors');
  let serverErrors = [];
  try { serverErrors = JSON.parse(serverErrorsNode?.textContent || '[]'); } catch (_) { serverErrors = []; }
  const serverFieldSelectors = { id_unidad: '#codigoUnidadManual', codigo_ua: '#codigoUnidadManual', id_resguardante: '#bienResguardante' };
  const aplicarErroresServidor = () => {
    const erroresAplicables = serverErrors.filter(error => error && typeof error === 'object' && error.message && error.field && error.field !== 'csrf');
    erroresAplicables.forEach(error => marcarError(form.querySelector(serverFieldSelectors[error.field] || `[name="${error.field}"]`), error.message));
    if (!erroresAplicables.length) return;
    if (validationSummary) { validationSummary.textContent = 'Revisa los campos señalados antes de guardar.'; validationSummary.classList.remove('d-none'); }
    const primero = form.querySelector(serverFieldSelectors[erroresAplicables[0].field] || `[name="${erroresAplicables[0].field}"]`);
    if (primero) { primero.scrollIntoView({ behavior: 'smooth', block: 'center' }); window.setTimeout(() => primero.focus({ preventScroll: true }), 250); }
  };
  const valorVacio = field => !field || field.disabled || !String(field.value || '').trim();
  const validarCamposObligatorios = () => {
    form.querySelectorAll('.bien-field-error').forEach(node => node.remove());
    form.querySelectorAll('.is-invalid').forEach(field => { field.classList.remove('is-invalid'); field.removeAttribute('aria-invalid'); });
    const errores = [];
    requiredFields.forEach(item => {
      const field = form.querySelector(item.selector);
      if (!field || field.type === 'hidden' || (field.disabled && !['grupoActivo', 'activoEspecifico'].includes(field.id))) return;
      if (valorVacio(field)) errores.push({ field, message: item.message });
    });
    if (codigoUnidadManual && !valorVacio(codigoUnidadManual) && (!unidadSeleccionadaId?.value || codigoUnidadManual.value.trim() !== codigoSeleccionado)) {
      errores.push({ field: codigoUnidadManual, message: 'Selecciona una coincidencia válida de la lista de Unidades Administrativas.' });
    }
    const resguardanteInput = form.querySelector('#bienResguardante');
    const resguardanteId = form.querySelector('#bienResguardanteId');
    if (resguardanteInput && (!resguardanteId?.value || !resguardanteInput.value.trim())) {
      errores.push({ field: resguardanteInput, message: 'Selecciona un Resguardante inicial válido.' });
    }
    errores.forEach(error => marcarError(error.field, error.message));
    if (validationSummary) {
      validationSummary.textContent = errores.length ? `Revisa ${errores.length === 1 ? 'el campo señalado' : 'los campos señalados'} antes de guardar.` : '';
      validationSummary.classList.toggle('d-none', errores.length === 0);
    }
    if (!errores.length) return true;
    const primero = errores[0].field;
    primero.scrollIntoView({ behavior: 'smooth', block: 'center' });
    window.setTimeout(() => primero.focus({ preventScroll: true }), 250);
    return false;
  };
  form.addEventListener('input', event => limpiarError(event.target));
  form.addEventListener('change', event => limpiarError(event.target));
  form.addEventListener('submit', event => {
    if (!validarCamposObligatorios()) { event.preventDefault(); return; }
    if (!unidadSeleccionadaId?.value || codigoUnidadManual?.value.trim() !== codigoSeleccionado) {
      event.preventDefault();
      informarBusquedaUnidad('Selecciona una coincidencia válida de la lista antes de guardar.');
      marcarError(codigoUnidadManual, 'Selecciona una coincidencia válida de la lista de Unidades Administrativas.');
      codigoUnidadManual?.scrollIntoView({ behavior: 'smooth', block: 'center' });
      codigoUnidadManual?.focus({ preventScroll: true });
      return;
    }
    if (form.dataset.csrfRefreshing === '1') { event.preventDefault(); return; }
    event.preventDefault();
    form.dataset.csrfRefreshing = '1';
    refreshCsrf().then(() => HTMLFormElement.prototype.submit.call(form)).catch(error => {
      if (validationSummary) { validationSummary.textContent = error.message; validationSummary.classList.remove('d-none'); }
    }).finally(() => { delete form.dataset.csrfRefreshing; });
  });
  if (codigoUnidadManual?.value.trim() && unidadSeleccionadaId?.value) {
    codigoSeleccionado = codigoUnidadManual.value.trim();
    const resguardanteInput = document.querySelector('#bienResguardante');
    const agregarResguardante = document.querySelector('[data-new-resguardante]');
    if (resguardanteInput) { resguardanteInput.disabled = false; resguardanteInput.removeAttribute('disabled'); }
    if (agregarResguardante) { agregarResguardante.disabled = false; agregarResguardante.removeAttribute('disabled'); }
  } else {
    actualizarContextoResguardante();
  }
  aplicarErroresServidor();

  const municipioUbicacion = document.querySelector('#municipioUbicacion');
  const localidadUbicacion = document.querySelector('#localidadUbicacion');
  const localidades = localidadUbicacion ? [...localidadUbicacion.options].map(option => option.cloneNode(true)) : [];
  document.addEventListener('bien:ubicacion-agregada', event => {
    const option = event.detail?.option;
    if (option && !localidades.some(item => item.value === option.value)) localidades.push(option.cloneNode(true));
  });
  const cargarLocalidades = () => {
    if (!localidadUbicacion) return;
    const seleccionActual = localidadUbicacion.value;
    const municipio = municipioUbicacion?.value || '';
    localidadUbicacion.replaceChildren(...localidades.filter(option => !option.value || !municipio || option.dataset.municipio === municipio).map(option => option.cloneNode(true)));
    if ([...localidadUbicacion.options].some(option => option.value === seleccionActual)) localidadUbicacion.value = seleccionActual;
  };
  municipioUbicacion?.addEventListener('change', () => {
    cargarLocalidades();
    localidadUbicacion.value = '';
    const addLocalidad = document.querySelector('#agregarLocalidadBtn');
    if (addLocalidad) addLocalidad.disabled = !municipioUbicacion.value;
  });
  cargarLocalidades();
  const addLocalidad = document.querySelector('#agregarLocalidadBtn');
  if (addLocalidad) addLocalidad.disabled = !municipioUbicacion?.value;

  const hidden = document.querySelector('#componentesInput');
  const list = document.querySelector('#componentesLista');
  const config = document.querySelector('#componentesConfig');
  const tiposIniciales = ['CPU', 'CARGADOR', 'MONITOR', 'MOUSE', 'TECLADO', 'UPS'];
  let componentesExistentes = [];
  try { componentesExistentes = JSON.parse(config?.dataset.componentes || '[]'); } catch (_) { componentesExistentes = []; }
  const usados = new Set();
  const items = tiposIniciales.map(tipo => {
    const existente = componentesExistentes.find(item => !usados.has(item.id_componente) && String(item.tipo_componente || '').trim().toUpperCase() === tipo);
    if (existente) usados.add(existente.id_componente);
    return existente || ({ tipo_componente: tipo, marca: '', modelo: '', numero_serie: '', numero_inventario: '' });
  });

  const input = (value, field, index, listName = '') => {
    const element = document.createElement('input');
    element.className = 'form-control form-control-sm';
    element.value = value || '';
    const labels = { marca: 'Marca', modelo: 'Modelo', numero_serie: 'Número de serie', numero_inventario: 'Inventario o clave interna CI' };
    element.setAttribute('aria-label', `${labels[field] || field} del componente ${items[index].tipo_componente}`);
    if (listName) element.setAttribute('list', listName);
    element.addEventListener('input', () => { items[index][field] = element.value; });
    return element;
  };
  const renderComponentes = () => {
    list.replaceChildren();
    items.forEach((item, index) => {
      const row = document.createElement('tr');
      const tipo = document.createElement('td');
      tipo.textContent = item.tipo_componente;
      row.append(tipo);
      [['marca', ''], ['modelo', ''], ['numero_serie', ''], ['numero_inventario', '']].forEach(([field, listName]) => {
        const cell = document.createElement('td');
        cell.append(input(item[field], field, index, listName));
        row.append(cell);
      });
      list.append(row);
    });
  };
  form.addEventListener('submit', () => {
    hidden.value = JSON.stringify(items.filter(item => String(item.tipo_componente || '').trim() !== '' && (item.id_componente || item.marca || item.modelo || item.numero_serie || item.numero_inventario)));
  });
  renderComponentes();
})();
