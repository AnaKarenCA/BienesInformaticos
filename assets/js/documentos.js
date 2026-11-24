(() => {
  const root = document.querySelector('[data-document-center]');
  if (!root || root.dataset.documentReady === '1') return;
  root.dataset.documentReady = '1';

  const baseUrl = root.dataset.baseUrl || '/';
  const normalize = value => String(value || '').trim().toLowerCase();
  const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char]));
  const dateLabel = value => {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    return Number.isNaN(date.getTime()) ? escapeHtml(value) : new Intl.DateTimeFormat('es-MX', { dateStyle: 'short', timeStyle: 'short' }).format(date);
  };
  const documentLabel = type => String(type || 'Documento').replaceAll('_', ' ').toLowerCase().replace(/(^|\s)\S/g, letter => letter.toUpperCase());
  const archiveForm = root.querySelector('.document-archive-filters');
  let archiveTable = root.querySelector('.document-archive-table-wrap');
  let archivePagination = root.querySelector('[data-archive-pagination]');
  const archiveWorkspace = root.querySelector('.document-archive-workspace');
  const archiveHistoryBody = root.querySelector('[data-archive-history-body]');
  let selectedBienId = null;
  const archiveStatus = archiveForm ? (() => { const status = document.createElement('span'); status.className = 'document-filter-status'; status.setAttribute('role', 'status'); status.setAttribute('aria-live', 'polite'); archiveForm.querySelector('.document-filter-actions')?.append(status); return status; })() : null;
  let archiveRequest = null;
  let archiveRequestSequence = 0;
  let archiveDebounce = null;

  const evidenceState = document => {
    const evidence = Array.isArray(document.evidencias) ? document.evidencias : [];
    if (!evidence.length) return 'SIN_EVIDENCIA';
    const current = evidence[evidence.length - 1];
    if (current.reemplazada) return 'REEMPLAZADA';
    return current.decision || 'PENDIENTE';
  };
  const archiveDocumentState = (document, transfer) => {
    const transferState = String(transfer?.estado || '');
    const state = evidenceState(document);
    // El oficio no utiliza evidencias firmadas; su validación se refleja en
    // el estado documental del traspaso. Un expediente completado también
    // confirma los documentos obligatorios aunque falte un evento histórico.
    if (transferState === 'COMPLETADO' && state !== 'RECHAZADA') return 'VALIDADA';
    if (String(document?.tipo_documento || '') === 'OFICIO_AUTORIZACION') {
      if (transferState === 'RECHAZADO') return 'RECHAZADA';
      if (['VALIDADO', 'COMPLETADO'].includes(transferState)) return 'VALIDADA';
      return 'PENDIENTE';
    }
    return state;
  };
  const stateLabel = state => ({
    SIN_EVIDENCIA: 'Sin evidencia',
    PENDIENTE: 'Pendiente de validación',
    VALIDADA: 'Validada',
    RECHAZADA: 'Rechazada',
    REEMPLAZADA: 'Reemplazada posteriormente'
  }[state] || 'Sin evidencia');
  const stateClass = state => ({
    SIN_EVIDENCIA: 'sin-evidencia',
    PENDIENTE: 'pendiente',
    VALIDADA: 'validado',
    RECHAZADA: 'rejected',
    REEMPLAZADA: 'neutral'
  }[state] || 'neutral');
  const anchorFor = document => document.tipo_documento === 'OFICIO_AUTORIZACION'
    ? 'autorizacion-externa'
    : `documento-${document.id_bien || ''}-${document.tipo_documento || ''}`;

  const documentActions = (document, transfer, capabilities) => {
    const links = [];
    const state = evidenceState(document);
    const detailUrl = `${baseUrl}traspasos/detalle/${encodeURIComponent(transfer.id_traspaso)}#${anchorFor(document)}`;
    if (String(transfer.estado || '') === 'CANCELADO') {
      links.push(`<span class="text-muted small">Documento conservado como histórico; sin uso operativo</span>`);
      return links.join('');
    }
    if (capabilities.can_download) {
      links.push(`<a class="btn btn-sm btn-outline-primary bi-button-label" target="_blank" rel="noopener" href="${baseUrl}traspasos/ver-documento/${encodeURIComponent(document.id_traspaso_documento)}"><span class="document-action-label">Ver PDF</span></a>`);
      links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${baseUrl}traspasos/descargar-documento/${encodeURIComponent(document.id_traspaso_documento)}"><span class="document-action-label">Descargar</span></a>`);
    }
    if ((state === 'SIN_EVIDENCIA' || state === 'RECHAZADA') && capabilities.can_upload_evidence && transfer.seccion_archivo !== 'HISTORIAL') {
      links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${detailUrl}"><span class="document-action-label">${state === 'RECHAZADA' ? 'Corregir evidencia' : 'Subir evidencia'}</span></a>`);
    } else if (state === 'PENDIENTE' && capabilities.can_review_evidence && transfer.seccion_archivo !== 'HISTORIAL') {
      links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${detailUrl}"><span class="document-action-label">Revisar evidencia</span></a>`);
    }
    links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${baseUrl}traspasos/detalle/${encodeURIComponent(transfer.id_traspaso)}#tab-documentos"><span class="document-action-label">Ir al expediente</span></a>`);
    return links.join('');
  };

  const documentSecondaryActions = (document, transfer, capabilities) => {
    const links = [];
    const state = archiveDocumentState(document, transfer);
    const detailUrl = `${baseUrl}traspasos/detalle/${encodeURIComponent(transfer.id_traspaso)}#${anchorFor(document)}`;
    if (String(transfer.estado || '') === 'CANCELADO') return '';
    if ((state === 'SIN_EVIDENCIA' || state === 'RECHAZADA') && capabilities.can_upload_evidence && transfer.seccion_archivo !== 'HISTORIAL') {
      links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${detailUrl}"><span class="document-action-label">${state === 'RECHAZADA' ? 'Corregir evidencia' : 'Subir evidencia'}</span></a>`);
    } else if (state === 'PENDIENTE' && capabilities.can_review_evidence && transfer.seccion_archivo !== 'HISTORIAL') {
      links.push(`<a class="btn btn-sm btn-outline-secondary bi-button-label" href="${detailUrl}"><span class="document-action-label">Revisar evidencia</span></a>`);
    }
    return links.join('');
  };

  const evidenceHistoryMarkup = document => {
    const evidence = Array.isArray(document.evidencias) ? document.evidencias : [];
    if (!evidence.length) return '';
    const evidenceRows = evidence.map(item => {
      const eventUser = item.usuario_decision || item.usuario;
      const eventDate = item.fecha_decision || item.fecha;
      return `<li><strong>${escapeHtml(stateLabel(item.reemplazada ? 'REEMPLAZADA' : item.decision))}</strong> · ${escapeHtml(item.nombre || 'Evidencia firmada')} · ${dateLabel(eventDate)}${eventUser ? ` · ${escapeHtml(eventUser)}` : ''}${item.motivo ? `<small>Motivo: ${escapeHtml(item.motivo)}</small>` : ''}</li>`;
    }).join('');
    return `<details class="document-evidence-history"><summary>Historial de evidencias (${evidence.length}) <i class="fa-solid fa-chevron-down document-disclosure-icon" aria-hidden="true"></i></summary><ul>${evidenceRows}</ul></details>`;
  };

  const renderArchiveDocumentRow = (document, transfer, capabilities) => {
    const state = archiveDocumentState(document, transfer);
    const directActions = String(transfer.estado || '') === 'CANCELADO'
      ? '<span class="document-archive-document__historical">Histórico</span>'
      : capabilities.can_download
        ? `<a class="btn btn-sm btn-outline-primary bi-button-label" target="_blank" rel="noopener" href="${baseUrl}traspasos/ver-documento/${encodeURIComponent(document.id_traspaso_documento)}"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i><span class="document-action-label">Ver PDF</span></a><a class="btn btn-sm btn-outline-secondary bi-button-label" href="${baseUrl}traspasos/descargar-documento/${encodeURIComponent(document.id_traspaso_documento)}"><i class="fa-solid fa-download" aria-hidden="true"></i><span class="document-action-label">Descargar</span></a>`
        : '<span class="document-archive-document__historical">Sin permiso de consulta</span>';
    const secondaryActions = documentSecondaryActions(document, transfer, capabilities);
    return `<details class="document-archive-document-row">
      <summary class="document-archive-document-row__summary"><span class="document-archive-document-row__name">${escapeHtml(documentLabel(document.tipo_documento))}<span class="document-archive-document-row__toggle" aria-hidden="true"><span class="document-archive-document-row__toggle-label">Detalles</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span></span><span class="document-status document-status--${stateClass(state)}">${escapeHtml(stateLabel(state))}</span><span class="document-archive-document-row__actions">${directActions}</span></summary>
      <div class="document-archive-document-row__details"><div class="document-archive-document-row__facts"><span><strong>Versión:</strong> ${escapeHtml(document.version || '—')}</span><span><strong>Fecha:</strong> ${dateLabel(document.fecha_carga)}</span><span><strong>Evidencia:</strong> ${escapeHtml(stateLabel(state))}</span></div>${secondaryActions ? `<div class="document-archive-document-row__secondary">${secondaryActions}</div>` : ''}${evidenceHistoryMarkup(document)}</div>
    </details>`;
  };

  const renderDocument = (document, transfer, capabilities) => {
    const state = evidenceState(document);
    const evidence = Array.isArray(document.evidencias) ? document.evidencias : [];
    const evidenceRows = evidence.map(item => {
      const eventUser = item.usuario_decision || item.usuario;
      const eventDate = item.fecha_decision || item.fecha;
      return `<li><strong>${escapeHtml(stateLabel(item.reemplazada ? 'REEMPLAZADA' : item.decision))}</strong> · ${escapeHtml(item.nombre || 'Evidencia firmada')} · ${dateLabel(eventDate)}${eventUser ? ` · ${escapeHtml(eventUser)}` : ''}${item.motivo ? `<small>Motivo: ${escapeHtml(item.motivo)}</small>` : ''}</li>`;
    }).join('');
    return `<article class="document-modal-file">
      <div><h4>${escapeHtml(documentLabel(document.tipo_documento))}</h4><p>Versión ${escapeHtml(document.version || '—')} · ${dateLabel(document.fecha_carga)}</p><span class="document-status document-status--${stateClass(state)}">${escapeHtml(stateLabel(state))}</span></div>
      <div class="document-modal-file__actions">${documentActions(document, transfer, capabilities)}</div>
      ${evidenceRows ? `<details class="document-evidence-history"><summary>Historial de evidencias (${evidence.length}) <i class="fa-solid fa-chevron-down document-disclosure-icon" aria-hidden="true"></i></summary><ul>${evidenceRows}</ul></details>` : ''}
    </article>`;
  };

  const fetchArchiveHistory = async bienId => {
    const response = await fetch(`${baseUrl}documentos/historial_archivo/${encodeURIComponent(bienId)}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const payload = await response.json();
    if (!response.ok || !payload.ok) throw new Error(payload.message || 'No fue posible consultar el historial.');
    return payload;
  };

  const renderHistoryPreview = payload => {
    const transfers = Array.isArray(payload.transfers) ? payload.transfers : [];
    const renderExpedient = (transfer, index) => `<details class="document-archive-expedient"${index === 0 ? ' open' : ''}>
      <summary class="document-archive-expedient__header"><span><strong>${escapeHtml(transfer.folio || 'Sin folio')}</strong><small>${escapeHtml(documentLabel(transfer.tipo))} · ${dateLabel(transfer.fecha_creacion)}</small></span><span class="document-status document-status--${transfer.seccion_archivo === 'VIGENTE' ? 'completo' : transfer.seccion_archivo === 'PROCESO' ? 'pendiente' : 'neutral'}">${escapeHtml(String(transfer.estado || 'Sin estado').replaceAll('_', ' '))}</span><span class="document-archive-expedient__toggle" aria-hidden="true"><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></span></summary>
      <div class="document-archive-expedient__body"><details class="document-archive-transfer-meta"><summary>Datos del expediente</summary><div class="document-archive-expedient__meta"><span><strong>Origen:</strong> ${escapeHtml([transfer.origen_codigo, transfer.origen_nombre].filter(Boolean).join(' · ') || '—')}</span><span><strong>Destino:</strong> ${escapeHtml([transfer.destino_codigo, transfer.destino_nombre].filter(Boolean).join(' · ') || '—')}</span>${transfer.resguardante_destino ? `<span><strong>Resguardante relacionado:</strong> ${escapeHtml(transfer.resguardante_destino)}</span>` : ''}</div></details>
       <div class="document-archive-expedient__documents">${(transfer.documentos || []).length ? transfer.documentos.map(document => renderArchiveDocumentRow(document, transfer, payload)).join('') : '<p class="document-empty-state">Este expediente no tiene documentos registrados para el bien.</p>'}</div></div>
    </details>`;
    return transfers.length ? `<div class="document-archive-expedients">${transfers.map(renderExpedient).join('')}</div>` : '<p class="document-empty-state">No existen expedientes documentales registrados para este bien.</p>';
  };

  const openArchive = async bienId => {
    if (!bienId || !archiveHistoryBody) return;
    archiveHistoryBody.innerHTML = '<p class="document-history-loading">Cargando historial documental…</p>';
    try {
      const payload = await fetchArchiveHistory(bienId);
      if (selectedBienId !== bienId) return;
      archiveHistoryBody.innerHTML = renderHistoryPreview(payload);
    } catch (error) {
      if (selectedBienId !== bienId) return;
      archiveHistoryBody.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(error.message || 'No fue posible cargar el historial.')}</div>`;
    }
  };

  const selectArchiveRow = row => {
    const bienId = row?.dataset?.bienId;
    if (!bienId) return;
    selectedBienId = bienId;
    root.querySelectorAll('[data-archive-row]').forEach(item => {
      const selected = item === row;
      item.classList.toggle('is-selected', selected);
      item.setAttribute('aria-selected', selected ? 'true' : 'false');
    });
    openArchive(bienId);
  };

  const bindArchiveRows = () => root.querySelectorAll('[data-archive-row]').forEach(row => {
    row.addEventListener('click', () => selectArchiveRow(row));
    row.addEventListener('keydown', event => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectArchiveRow(row); } });
  });

  bindArchiveRows();
  if (archiveTable && performance.getEntriesByType('navigation')[0]?.type === 'navigate') archiveTable.scrollLeft = 0;
  const requestedAsset = archiveWorkspace?.dataset.requestedBien || '';
  if (requestedAsset) {
    const requestedRow = root.querySelector(`[data-archive-row][data-bien-id="${CSS.escape(requestedAsset)}"]`);
    if (requestedRow) selectArchiveRow(requestedRow);
  }

  const bindArchivePagination = () => root.querySelectorAll('[data-archive-pagination] [data-record-page]').forEach(button => button.addEventListener('click', event => {
    event.preventDefault();
    const page = Number(button.dataset.recordPage);
    if (!Number.isInteger(page) || page < 1) return;
    const url = new URL(window.location.href);
    url.searchParams.set('pagina', String(page));
    window.history.pushState({}, '', url.toString());
    applyArchiveFilters(false, page);
  }));

  const applyArchiveFilters = async (updateHistory = true, requestedPage = null) => {
    if (!archiveForm || !archiveTable) return;
    const url = new URL(archiveForm.action, window.location.href);
    const formData = new FormData(archiveForm);
    url.search = new URLSearchParams(formData).toString();
    const page = Number.isInteger(requestedPage) && requestedPage > 0
      ? requestedPage
      : (updateHistory ? 1 : Math.max(1, Number(new URL(window.location.href).searchParams.get('pagina') || 1)));
    if (page > 1) url.searchParams.set('pagina', String(page));
    else url.searchParams.delete('pagina');
    if (updateHistory) window.history.pushState({}, '', url.toString());
    archiveRequest?.abort();
    const requestSequence = ++archiveRequestSequence;
    archiveRequest = new AbortController();
    archiveTable.classList.add('is-loading');
    if (archiveStatus) { archiveStatus.textContent = 'Actualizando…'; archiveStatus.classList.add('is-busy'); archiveStatus.classList.remove('is-error'); }
    try {
      const response = await fetch(url.toString(), { credentials: 'same-origin', headers: { Accept: 'text/html' }, signal: archiveRequest.signal });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const html = await response.text();
      if (requestSequence !== archiveRequestSequence) return;
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const nextTable = parsed.querySelector('.document-archive-table-wrap');
      const nextTbody = parsed.querySelector('.document-archive-table tbody');
      const nextPagination = parsed.querySelector('[data-archive-pagination]');
      if (!nextTable || !nextTbody || !nextPagination) throw new Error('Respuesta incompleta del Archivo documental.');
      archiveTable.querySelector('.document-archive-table tbody')?.replaceWith(nextTbody);
      archivePagination?.replaceWith(nextPagination);
      archivePagination = nextPagination;
      selectedBienId = null;
      root.querySelectorAll('[data-archive-row]').forEach(row => {
        row.classList.remove('is-selected');
        row.setAttribute('aria-selected', 'false');
      });
      if (archiveHistoryBody) archiveHistoryBody.innerHTML = '<div class="document-empty-state">Selecciona un bien de la tabla para consultar sus expedientes.</div>';
      if (archiveStatus) { archiveStatus.textContent = ''; archiveStatus.classList.remove('is-busy'); }
      bindArchivePagination();
      bindArchiveRows();
    } catch (error) {
      if (requestSequence === archiveRequestSequence && error.name !== 'AbortError' && archiveStatus) { archiveStatus.textContent = 'No fue posible consultar el Archivo documental. Inténtalo nuevamente.'; archiveStatus.classList.remove('is-busy'); archiveStatus.classList.add('is-error'); }
    } finally {
      if (requestSequence === archiveRequestSequence) root.querySelector('.document-archive-table-wrap')?.classList.remove('is-loading');
    }
  };

  if (archiveForm) {
    archiveForm.addEventListener('submit', event => { event.preventDefault(); applyArchiveFilters(true); });
    archiveForm.querySelector('input[type="search"]')?.addEventListener('input', () => {
      clearTimeout(archiveDebounce);
      archiveDebounce = setTimeout(() => applyArchiveFilters(true), 300);
    });
    archiveForm.querySelectorAll('select, input[type="checkbox"]').forEach(control => control.addEventListener('change', () => applyArchiveFilters(true)));
    archiveForm.querySelector('a[href*="tab=archivo"]')?.addEventListener('click', event => { event.preventDefault(); archiveForm.reset(); applyArchiveFilters(true); });
    bindArchivePagination();
  }

  root.querySelectorAll('[data-record-page]:not(.document-archive-panel [data-record-page])').forEach(button => button.addEventListener('click', () => {
    const page = Number(button.dataset.recordPage);
    if (!Number.isInteger(page) || page < 1) return;
    const url = new URL(window.location.href);
    url.searchParams.set('pagina', String(page));
    window.location.assign(url.toString());
  }));

  root.querySelectorAll('[data-evidence-filter]').forEach(button => button.addEventListener('click', () => {
    const selected = button.dataset.evidenceFilter || 'ATENCION';
    const url = new URL(window.location.href);
    if (selected === 'ATENCION') url.searchParams.delete('pendiente_estado');
    else url.searchParams.set('pendiente_estado', selected);
    url.searchParams.set('pagina', '1');
    window.location.assign(url.toString());
  }));

  // Las tres pestañas se resuelven en servidor. Al usar atrás/adelante se
  // recupera la URL solicitada, sin conservar filtros de otra pestaña.
  if (!window.__documentCenterPopstateBound) {
    window.addEventListener('popstate', () => window.location.reload());
    window.__documentCenterPopstateBound = true;
  }

  root.querySelectorAll('.document-report-table').forEach(table => {
    const headers = [...table.querySelectorAll('th')];
    headers.forEach((header, index) => {
      header.tabIndex = 0;
      header.classList.add('document-report-sort');
      header.addEventListener('click', () => {
        const body = table.tBodies[0];
        const rows = [...body.rows];
        const direction = header.dataset.sortDirection === 'asc' ? -1 : 1;
        headers.forEach(item => delete item.dataset.sortDirection);
        header.dataset.sortDirection = direction === 1 ? 'asc' : 'desc';
        rows.sort((left, right) => normalize(left.cells[index]?.textContent).localeCompare(normalize(right.cells[index]?.textContent), 'es', { numeric: true }) * direction).forEach(row => body.appendChild(row));
      });
    });
  });
})();
