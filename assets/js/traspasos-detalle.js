(() => {
  const detail = document.querySelector('.transfer-detail');
  const tabs = [...document.querySelectorAll('[data-transfer-tab]')];
  const panes = [...document.querySelectorAll('[data-transfer-pane]')];
  const officePreviews = [...document.querySelectorAll('[data-office-preview]')];
  officePreviews.forEach(preview => {
    const layout = preview.closest('.transfer-office-layout');
    const documentColumn = layout?.querySelector('.transfer-office-document');
    if (layout && documentColumn) layout.insertBefore(preview, documentColumn);
  });
  const loadOfficePreview = preview => {
    if (!preview) return;
    const frame = preview.querySelector('iframe');
    if (!frame) return;
    preview.hidden = false;
    if (!frame.getAttribute('src')) frame.src = preview.dataset.officePreviewUrl || '';
  };
  const tabForAnchor = anchor => {
    if (anchor === 'autorizacion-externa') return 'oficio';
    if (anchor === 'documentos-expediente' || anchor.startsWith('documento-')) return 'documentos';
    if (anchor === 'transfer-history-pane') return 'historial';
    return 'resumen';
  };
  const activateTab = (name, updateHash = false) => {
    const tab = tabs.find(item => item.dataset.transferTab === name) || tabs[0];
    if (!tab) return;
    detail?.classList.add('transfer-tabs-enabled');
    tabs.forEach(item => {
      const active = item === tab;
      item.setAttribute('aria-selected', String(active));
      item.tabIndex = active ? 0 : -1;
    });
    panes.forEach(pane => {
      const active = pane.dataset.transferPane === tab.dataset.transferTab;
      pane.classList.toggle('is-active', active);
      pane.hidden = !active;
    });
    if (tab.dataset.transferTab === 'oficio') officePreviews.forEach(loadOfficePreview);
    const orientationAction = document.querySelector('[data-transfer-orientation-action]');
    if (orientationAction) {
      const isCurrentDestination = orientationAction.dataset.transferTabTarget === tab.dataset.transferTab;
      orientationAction.hidden = isCurrentDestination;
      orientationAction.setAttribute('aria-hidden', String(isCurrentDestination));
    }
    if (updateHash && window.history?.replaceState) window.history.replaceState(null, '', `#tab-${tab.dataset.transferTab}`);
  };
  tabs.forEach(tab => tab.addEventListener('click', () => activateTab(tab.dataset.transferTab, true)));
  tabs.forEach(tab => tab.addEventListener('keydown', event => {
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const index = tabs.indexOf(tab);
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1 : (index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length;
    tabs[next]?.focus();
    activateTab(tabs[next]?.dataset.transferTab || 'resumen', true);
  }));
  document.querySelectorAll('[data-transfer-tab-target]').forEach(link => link.addEventListener('click', event => {
    event.preventDefault();
    activateTab(link.dataset.transferTabTarget, true);
  }));
  const initialTab = window.location.hash.startsWith('#tab-') ? window.location.hash.slice(5) : null;
  activateTab(initialTab || 'resumen');

  const createModalController = element => {
    if (!element) return null;
    if (window.bootstrap?.Modal) {
      const instance = window.bootstrap.Modal.getOrCreateInstance(element);
      return { show: () => instance.show(), hide: () => instance.hide() };
    }
    return {
      show: () => { element.classList.add('show'); element.style.display = 'block'; element.removeAttribute('aria-hidden'); document.body.classList.add('modal-open'); },
      hide: () => { element.classList.remove('show'); element.style.display = 'none'; element.setAttribute('aria-hidden', 'true'); document.body.classList.remove('modal-open'); element.dispatchEvent(new Event('hidden.bs.modal')); }
    };
  };
  const editModalElement = document.getElementById('transferEditModal');
  const editBody = editModalElement?.querySelector('[data-transfer-edit-body]');
  const editModal = createModalController(editModalElement);
  let editOrigin = null;
  document.querySelectorAll('.transfer-card-editor > summary, .transfer-ccp-editor details > summary').forEach(summary => summary.addEventListener('click', event => {
    if (!editModal || !editBody) return;
    event.preventDefault();
    const details = summary.parentElement;
    const form = details?.querySelector('form');
    if (!form) return;
    editOrigin = { details, form, parent: form.parentElement, next: form.nextSibling };
    const titleNode = editModalElement.querySelector('#transferEditModalTitle');
    if (titleNode) titleNode.textContent = summary.textContent.trim();
    editBody.appendChild(form);
    details.open = false;
    editModal.show();
  }));
  editModalElement?.addEventListener('hidden.bs.modal', () => {
    if (!editOrigin) return;
    if (editOrigin.next && editOrigin.next.parentNode === editOrigin.parent) editOrigin.parent.insertBefore(editOrigin.form, editOrigin.next);
    else editOrigin.parent.appendChild(editOrigin.form);
    editOrigin = null;
  });
  editModalElement?.querySelectorAll('[data-bs-dismiss="modal"]').forEach(button => button.addEventListener('click', () => editModal?.hide()));

  // Keep document editing as the first action in each document card. The form
  // remains in the details element so the existing edit modal can restore it.
  document.querySelectorAll('.transfer-document-card').forEach(card => {
    const actions = card.querySelector('.transfer-document-actions');
    const editor = card.querySelector(':scope > .transfer-card-editor, :scope > .transfer-ccp-editor details');
    if (actions && editor) {
      editor.classList.add('transfer-inline-editor');
      actions.prepend(editor);
    }
  });

  document.querySelectorAll('[data-unedited-warning]').forEach(link => {
    link.addEventListener('click', event => {
      if (!window.confirm(link.dataset.uneditedWarning || 'Los datos aún no han sido editados. ¿Desea continuar?')) event.preventDefault();
    });
  });

  const officeRejectForm = document.querySelector('[data-office-reject-form]');
  const officeRejectReason = officeRejectForm?.querySelector('textarea[name="motivo"]');
  const officeRejectStorageKey = `traspaso-office-reject:${window.location.pathname}`;
  if (officeRejectForm && officeRejectReason) {
    try {
      const savedReason = sessionStorage.getItem(officeRejectStorageKey);
      if (savedReason && !officeRejectReason.value) officeRejectReason.value = savedReason;
    } catch (_) { /* sessionStorage puede estar bloqueado por el navegador */ }
    officeRejectForm.addEventListener('submit', () => {
      try { sessionStorage.setItem(officeRejectStorageKey, officeRejectReason.value); } catch (_) { /* la validación nativa sigue activa */ }
    });
  } else {
    try { sessionStorage.removeItem(officeRejectStorageKey); } catch (_) { /* ignore unavailable storage */ }
  }

  const toggle = document.querySelector('[data-history-toggle]');
  const timeline = document.querySelector('[data-transfer-timeline]');
  const historySort = document.querySelector('[data-history-sort]');
  const historyEvents = () => timeline ? [...timeline.querySelectorAll('.transfer-timeline__event')] : [];
  const applyHistoryVisibility = () => {
    if (!timeline) return;
    const events = historyEvents();
    const expanded = toggle?.getAttribute('aria-expanded') === 'true';
    events.forEach((event, index) => {
      event.hidden = !expanded && events.length > 2 && index >= 2;
      event.toggleAttribute('data-history-extra', !expanded && events.length > 2 && index >= 2);
    });
  };
  const sortHistory = (direction = 'desc') => {
    if (!timeline) return;
    const events = historyEvents();
    events.sort((a, b) => {
      const dateDifference = Date.parse(b.dataset.historyTimestamp || '') - Date.parse(a.dataset.historyTimestamp || '');
      if (dateDifference !== 0 && Number.isFinite(dateDifference)) return direction === 'desc' ? dateDifference : -dateDifference;
      const idDifference = Number(b.dataset.historyId || 0) - Number(a.dataset.historyId || 0);
      return direction === 'desc' ? idDifference : -idDifference;
    });
    events.forEach(event => timeline.appendChild(event));
    applyHistoryVisibility();
  };
  sortHistory(historySort?.value || 'desc');
  historySort?.addEventListener('change', () => sortHistory(historySort.value));
  if (toggle && timeline) {
    toggle.addEventListener('click', () => {
      const expanded = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!expanded));
      const label = toggle.querySelector('[data-history-label]');
      if (label) label.textContent = expanded ? 'Mostrar historial completo' : 'Contraer historial';
      const icon = toggle.querySelector('[data-history-icon]');
      icon?.classList.toggle('fa-chevron-up', !expanded);
      icon?.classList.toggle('fa-chevron-down', expanded);
      applyHistoryVisibility();
    });
  }
  const historyLabels = {
    CREACION: 'Se creó el traspaso',
    VALIDACION_DOCUMENTAL: 'Se validó el documento',
    RECHAZO_OFICIO: 'Se rechazó el oficio de autorización',
    OFICIO_REEMPLAZADO: 'Se reemplazó el oficio de autorización',
    EDICION_TARJETA_RESGUARDO: 'Se editó la Tarjeta de Resguardo',
    EDICION_RESGUARDO_EQUIPO: 'Se editó el Resguardo del Equipo',
    EDICION_CCP_BAJA: 'Se editó la Baja de Resguardante',
    EJECUCION: 'Se completó el traspaso',
    ENTREGA_REGISTRADA: 'Se registró la entrega física',
    RECEPCION_REGISTRADA: 'Se registró la recepción física'
  };
  const documentNames = {
    OFICIO_AUTORIZACION: 'oficio de autorización',
    TARJETA_RESGUARDO: 'Tarjeta de Resguardo',
    RESGUARDO_EQUIPO: 'Resguardo del Equipo',
    BAJA_RESGUARDANTE: 'Baja de Resguardante'
  };
  let creationShown = false;
  timeline?.querySelectorAll('.transfer-timeline__event').forEach(event => {
    const type = (event.dataset.historyType || '').toUpperCase();
    const documentType = (event.dataset.historyDocument || '').toUpperCase();
    const documentName = documentNames[documentType] || 'documento';
    let label = historyLabels[type];
    if (type === 'CARGA_DOCUMENTO_FIRMADO') label = `Se subió evidencia de ${documentName}`;
    if (type === 'VALIDACION_EVIDENCIA') label = `Se validó la evidencia de ${documentName}`;
    if (type === 'RECHAZO_EVIDENCIA') label = `Se rechazó la evidencia de ${documentName}`;
    if (type === 'CARGA_DOCUMENTO' && documentType !== 'OFICIO_AUTORIZACION') event.hidden = true;
    if (['GENERACION_DOCUMENTO', 'EDICION_DATOS_DOCUMENTO'].includes(type)) event.hidden = true;
    if (type === 'CREACION') {
      if (creationShown) event.hidden = true;
      creationShown = true;
    }
    const action = event.querySelector('strong');
    if (label && action) action.textContent = label;
  });

  const contextKey = `traspaso-context:${window.location.pathname}`;
  document.querySelectorAll('[data-evidence-trigger]').forEach((button) => {
    button.addEventListener('click', () => document.getElementById(button.dataset.evidenceTrigger)?.click());
  });
  document.querySelectorAll('.transfer-evidence-upload input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      if (!input.files?.length) return;
      const form = input.form;
      if (form?.reportValidity()) form.requestSubmit();
    });
  });
  document.querySelectorAll('.transfer-evidence').forEach((evidence) => {
    if (!evidence.querySelector('.transfer-evidence-pill--validado')) return;
    evidence.querySelectorAll('input, button, select, textarea').forEach(control => { control.disabled = true; });
    return;
  });
  document.querySelectorAll('.transfer-evidence-pill--rechazado').forEach(pill => {
    const button = pill.closest('.transfer-evidence')?.querySelector('.transfer-evidence-upload button');
    if (button) button.innerHTML = '<i class="fa-solid fa-upload" aria-hidden="true"></i> Subir nueva versión';
  });
  document.querySelectorAll('.transfer-card-editor form, .transfer-ccp-editor form').forEach(form => {
    if (form.querySelector('.transfer-edit-help')) return;
    const help = document.createElement('p');
    help.className = 'small text-muted transfer-edit-help mb-1';
    help.textContent = 'Edita los datos necesarios antes de imprimir o descargar.';
    form.insertBefore(help, form.firstElementChild);
  });
  document.querySelectorAll('.transfer-card-editor > summary, .transfer-ccp-editor summary').forEach(summary => {
    summary.childNodes.forEach(node => {
      if (node.nodeType === Node.TEXT_NODE && /Editar datos del documento/i.test(node.textContent)) node.textContent = 'Editar datos';
    });
  });
  document.querySelectorAll('.transfer-evidence-history > summary').forEach((summary, index) => {
    const details = summary.parentElement;
    const count = summary.textContent.match(/\(\d+\)/)?.[0] || '';
    if (details && !details.id) details.id = `transfer-evidence-history-${index + 1}`;
    if (details?.id) summary.setAttribute('aria-controls', details.id);
    const sync = () => summary.setAttribute('aria-expanded', String(Boolean(details?.open)));
    summary.textContent = `Historial de evidencias ${count}`.trim();
    sync();
    details?.addEventListener('toggle', sync);
  });
  document.querySelectorAll('#documentos-expediente details > summary').forEach(summary => {
    if (summary.textContent.trim() === 'Evidencias de versiones anteriores') summary.parentElement.hidden = true;
  });

  document.querySelectorAll('[data-equipment-state-select]').forEach((select) => {
    const custom = document.getElementById(select.dataset.customTarget || '');
    if (!custom) return;
    const sync = () => {
      if (select.value === '__custom__') {
        if (['completo', 'incompleto'].includes(custom.value.trim().toLowerCase())) custom.value = '';
        custom.type = 'text';
        custom.required = true;
        custom.focus();
      } else {
        custom.value = select.value;
        custom.type = 'hidden';
        custom.required = false;
      }
    };
    select.addEventListener('change', sync);
  });

  const forms = document.querySelectorAll('.transfer-detail form[method="post"]');
  forms.forEach((form) => {
    form.addEventListener('submit', () => {
      const anchor = form.querySelector('input[name="return_anchor"]')?.value || '';
      try { sessionStorage.setItem(contextKey, JSON.stringify({ anchor, y: window.scrollY })); } catch (_) { /* anchor redirect remains the primary restore path */ }
    });
  });

  const restore = () => {
    let saved = null;
    try { saved = JSON.parse(sessionStorage.getItem(contextKey) || 'null'); } catch (_) { /* ignore invalid old state */ }
    const rawHash = decodeURIComponent(window.location.hash.slice(1));
    if (rawHash.startsWith('tab-')) activateTab(rawHash.slice(4));
    const hashAnchor = rawHash.startsWith('tab-') ? '' : rawHash;
    const anchor = hashAnchor || saved?.anchor || '';
    if (anchor) activateTab(tabForAnchor(anchor));
    const target = anchor ? document.getElementById(anchor) : null;
    const notice = document.querySelector('#mainContent > .alert.alert-dismissible');
    if (notice && (anchor || saved)) notice.classList.add('transfer-action-notice');
    if (target) {
      target.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      target.classList.add('transfer-context-highlight');
      if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
      target.focus({ preventScroll: true });
      target.addEventListener('animationend', () => target.classList.remove('transfer-context-highlight'), { once: true });
    }
    else if (saved && Number.isFinite(saved.y)) window.scrollTo({ top: saved.y, behavior: 'auto' });
    if (saved) { try { sessionStorage.removeItem(contextKey); } catch (_) { /* ignore unavailable storage */ } }
  };
  window.addEventListener('load', () => requestAnimationFrame(() => requestAnimationFrame(restore)), { once: true });
})();
