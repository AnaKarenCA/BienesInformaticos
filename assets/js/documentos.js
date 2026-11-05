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
  const modalElement = document.getElementById('archiveDetailModal');
  const modalBody = modalElement?.querySelector('[data-archive-modal-body]');
  let archiveModal = null;
  const archiveForm = root.querySelector('.document-archive-filters');
  let archiveTable = root.querySelector('.document-archive-table-wrap');
  let archivePagination = root.querySelector('[data-archive-pagination]');
  const archiveStatus = archiveForm ? (() => { const status = document.createElement('span'); status.className = 'document-filter-status'; status.setAttribute('role', 'status'); status.setAttribute('aria-live', 'polite'); archiveForm.querySelector('.document-filter-actions')?.append(status); return status; })() : null;
  let archiveRequest = null;
  let archiveDebounce = null;

  const evidenceState = document => {
    const evidence = Array.isArray(document.evidencias) ? document.evidencias : [];
    if (!evidence.length) return 'SIN_EVIDENCIA';
    const current = evidence[evidence.length - 1];
    if (current.reemplazada) return 'REEMPLAZADA';
    return current.decision || 'PENDIENTE';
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
      ${evidenceRows ? `<details class="document-evidence-history"><summary>Historial de evidencias (${evidence.length})</summary><ul>${evidenceRows}</ul></details>` : ''}
    </article>`;
  };

  const renderSection = (title, description, transfers, capabilities, emptyMessage) => `<section class="document-archive-detail-section">
    <div class="document-modal-section__heading"><div><p class="document-eyebrow">${escapeHtml(description)}</p><h3>${escapeHtml(title)}</h3></div></div>
    ${transfers.length ? transfers.map(transfer => `<article class="document-archive-transfer">
      <header><div><strong>${escapeHtml(transfer.folio || 'Sin folio')}</strong> · ${escapeHtml(documentLabel(transfer.tipo))}<small>${dateLabel(transfer.fecha_creacion)} · Estado del trámite: ${escapeHtml(String(transfer.estado || '—').replaceAll('_', ' '))}</small></div><a class="btn btn-sm btn-outline-secondary bi-button-label" href="${baseUrl}traspasos/detalle/${encodeURIComponent(transfer.id_traspaso)}#tab-documentos"><span class="document-action-label">Ir al expediente</span></a></header>
      <div class="document-transfer-meta"><span><strong>Origen:</strong> ${escapeHtml([transfer.origen_codigo, transfer.origen_nombre].filter(Boolean).join(' · ') || '—')}</span><span><strong>Destino:</strong> ${escapeHtml([transfer.destino_codigo, transfer.destino_nombre].filter(Boolean).join(' · ') || '—')}</span><span><strong>Resguardante destino:</strong> ${escapeHtml(transfer.resguardante_destino || '—')}</span></div>
      <div class="document-transfer-files">${transfer.documentos.length ? transfer.documentos.map(document => renderDocument(document, transfer, capabilities)).join('') : '<p class="text-muted mb-0">No hay documentos registrados para este expediente.</p>'}</div>
    </article>`).join('') : `<p class="document-empty-state">${escapeHtml(emptyMessage)}</p>`}
  </section>`;

  const openArchive = async button => {
    const bienId = button.dataset.bienId;
    if (!bienId || !modalBody) return;
    archiveModal = archiveModal || (window.bootstrap?.Modal && modalElement ? window.bootstrap.Modal.getOrCreateInstance(modalElement) : null);
    button.disabled = true;
    const oldText = button.textContent;
    button.textContent = 'Cargando…';
    modalBody.innerHTML = '<p class="text-muted mb-0">Cargando expediente documental…</p>';
    archiveModal?.show();
    try {
      const response = await fetch(`${baseUrl}documentos/historial_archivo/${encodeURIComponent(bienId)}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
      const payload = await response.json();
      if (!response.ok || !payload.ok) throw new Error(payload.message || 'No fue posible consultar el expediente.');
      const transfers = Array.isArray(payload.transfers) ? payload.transfers : [];
      const current = transfers.filter(item => item.seccion_archivo === 'VIGENTE');
      const process = transfers.filter(item => item.seccion_archivo === 'PROCESO');
      const history = transfers.filter(item => item.seccion_archivo === 'HISTORIAL');
      const bien = payload.bien || {};
      modalBody.innerHTML = `<section class="document-modal-asset"><div class="document-modal-asset__heading"><div><p class="document-eyebrow">Bien informático</p><h3>${escapeHtml(bien.nombre_bien || 'Bien sin nombre')}</h3></div><a class="btn btn-sm btn-outline-secondary" href="${baseUrl}bienes/detalle/${encodeURIComponent(bien.id_bien)}">Ver bien</a></div><dl><div><dt>Clave interna</dt><dd>${escapeHtml(bien.clave_interna || '—')}</dd></div><div><dt>Inventario</dt><dd>${escapeHtml(bien.numero_inventario || '—')}</dd></div><div><dt>Serie</dt><dd>${escapeHtml(bien.numero_serie || '—')}</dd></div><div><dt>Resguardante actual</dt><dd>${escapeHtml(bien.resguardante_nombre || 'Sin resguardante vigente')}</dd></div><div><dt>Unidad administrativa</dt><dd>${escapeHtml([bien.codigo_ua, bien.unidad_nombre].filter(Boolean).join(' · ') || '—')}</dd></div></dl></section>
        ${renderSection('Documentación vigente', 'Custodia efectiva', current, payload, 'Este bien no tiene un resguardo vigente registrado.')}
        ${renderSection('Traspasos en proceso', 'Trámites abiertos', process, payload, 'No hay traspasos en proceso para este bien.')}
        ${renderSection('Historial documental', 'Antecedentes', history, payload, 'No hay antecedentes documentales registrados para este bien.')}`;
    } catch (error) {
      modalBody.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(error.message || 'No fue posible cargar el expediente.')}</div>`;
    } finally {
      button.disabled = false;
      button.textContent = oldText;
    }
  };

  const bindArchivePagination = () => root.querySelectorAll('[data-record-page]').forEach(button => button.addEventListener('click', () => {
    const page = Number(button.dataset.recordPage);
    if (!Number.isInteger(page) || page < 1) return;
    const url = new URL(window.location.href);
    url.searchParams.set('pagina', String(page));
    window.history.pushState({}, '', url.toString());
    applyArchiveFilters(false);
  }));

  const applyArchiveFilters = async (updateHistory = true) => {
    if (!archiveForm || !archiveTable) return;
    const url = new URL(archiveForm.action, window.location.href);
    const formData = new FormData(archiveForm);
    url.search = new URLSearchParams(formData).toString();
    if (updateHistory) window.history.pushState({}, '', url.toString());
    archiveRequest?.abort();
    archiveRequest = new AbortController();
    archiveTable.classList.add('is-loading');
    if (archiveStatus) { archiveStatus.textContent = 'Actualizando…'; archiveStatus.classList.remove('is-error'); }
    try {
      const response = await fetch(url.toString(), { credentials: 'same-origin', headers: { Accept: 'text/html' }, signal: archiveRequest.signal });
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      const html = await response.text();
      const parsed = new DOMParser().parseFromString(html, 'text/html');
      const nextTable = parsed.querySelector('.document-archive-table-wrap');
      const nextPagination = parsed.querySelector('[data-archive-pagination]');
      if (!nextTable || !nextPagination) throw new Error('Respuesta incompleta del Archivo documental.');
      archiveTable.replaceWith(nextTable);
      archivePagination?.replaceWith(nextPagination);
      archiveTable = nextTable;
      archivePagination = nextPagination;
      if (archiveStatus) archiveStatus.textContent = '';
      bindArchivePagination();
      root.querySelectorAll('[data-archive-open]').forEach(button => button.addEventListener('click', () => openArchive(button)));
    } catch (error) {
      if (error.name !== 'AbortError' && archiveStatus) { archiveStatus.textContent = 'No fue posible consultar el Archivo documental. Inténtalo nuevamente.'; archiveStatus.classList.add('is-error'); }
    } finally {
      root.querySelector('.document-archive-table-wrap')?.classList.remove('is-loading');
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

  root.querySelectorAll('[data-archive-open]').forEach(button => button.addEventListener('click', () => openArchive(button)));
  const requestedAsset = new URL(window.location.href).searchParams.get('abrir_bien');
  if (requestedAsset) root.querySelectorAll('[data-archive-open]').forEach(button => {
    if (button.dataset.bienId === requestedAsset) openArchive(button);
  });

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
  window.addEventListener('popstate', () => window.location.reload());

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
