(() => {
  const normalizar = texto => (texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
  const search = document.querySelector('[data-global-catalog-search]');
  const groupPane = document.querySelector('[data-catalog-child-pane="grupos"]');
  const specificPane = document.querySelector('[data-catalog-child-pane="especificos"]');
  const brandModel = document.querySelector('[data-catalog-brand-model]');
  const locationCatalog = document.querySelector('[data-catalog-location]');
  let municipalityStates = {};
  try { municipalityStates = Object.fromEntries(JSON.parse(document.querySelector('[data-municipality-states]')?.textContent || '[]').map(item => [item.municipio, Number(item.activo) === 1])); } catch (_) {}
  const lists = [...document.querySelectorAll('[data-catalog-list]')];
  let selectedGenericId = '';
  let selectedGenericName = '';
  let selectedGroupId = '';
  let selectedGroupName = '';
  const addMunicipalityButton = locationCatalog?.querySelector('[data-catalog-add="ubicacion"]:not([data-location-add-locality])');
  if (addMunicipalityButton) addMunicipalityButton.dataset.catalogLabel = 'municipio y localidad';

  const applyBrandModelView = () => {
    if (!brandModel) return;
    const term = normalizar(search?.value.trim());
    const modelPane = brandModel.querySelector('[data-catalog-child-pane="modelos"]');
    const brandList = brandModel.querySelector('[data-catalog-level="marca"]');
    const modelList = brandModel.querySelector('[data-catalog-level="modelo"]');
    brandList?.querySelectorAll('[data-catalog-row]').forEach(row => {
      const visible = !term || normalizar(row.textContent).includes(term);
      row.classList.toggle('d-none', !visible);
    });
    brandList?.querySelector('[data-search-empty]')?.classList.toggle('d-none', !term || [...brandList.querySelectorAll('[data-catalog-row]')].some(row => !row.classList.contains('d-none')));
    const showModels = !!term || !!selectedGenericId;
    if (modelPane) modelPane.hidden = !showModels;
    modelList?.querySelector('[data-catalog-selection-prompt]')?.toggleAttribute('hidden', !!term || !!selectedGenericId);
    let visibleModels = 0;
    modelList?.querySelectorAll('[data-catalog-row]').forEach(row => {
      const relation = !!term || row.dataset.parentMarca === selectedGenericId;
      const visible = relation && (!term || normalizar(row.textContent).includes(term));
      row.classList.toggle('d-none', !visible); if (visible) visibleModels++;
    });
    modelList?.querySelector('[data-catalog-relation-empty]')?.classList.toggle('d-none', !!term || !selectedGenericId || visibleModels > 0);
    modelList?.querySelector('[data-search-empty]')?.classList.toggle('d-none', !term || visibleModels > 0);
  };
  const applyLocationView = () => {
    if (!locationCatalog) return;
    const term = normalizar(document.querySelector('[data-location-global-search]')?.value.trim());
    const municipalityList = locationCatalog.querySelector('[data-catalog-level="municipio"]');
    const localityList = locationCatalog.querySelector('[data-catalog-level="localidad"]');
    const localityStateLink = locationCatalog.querySelector('a[href*="/catalogos/cambiar_estado/ubicacion/"]');
    const municipalityStateUrl = locationCatalog.dataset.municipalityStateUrl || '';
    if ((localityStateLink || municipalityStateUrl) && municipalityList) municipalityList.querySelectorAll('[data-catalog-row]').forEach(row => {
      if (row.querySelector('[data-municipality-switch]')) return;
      const municipio = row.dataset.municipio || '';
      const actions = row.querySelector('.catalog-card-actions') || (() => { const element = document.createElement('div'); element.className = 'catalog-card-actions'; row.append(element); return element; })();
      const activeCountMatch = row.textContent.match(/(\d+)\s+activas?/i);
      const hasActiveLocalities = Number(activeCountMatch?.[1] || 0) > 0;
      const active = municipalityStates[municipio] === true;
      if (active && hasActiveLocalities) {
        const existingBlocked = actions.querySelector('button[disabled]');
        if (existingBlocked) { existingBlocked.dataset.municipalitySwitch = ''; return; }
        const blocked = document.createElement('button'); blocked.type = 'button'; blocked.className = 'btn btn-sm btn-outline-secondary'; blocked.disabled = true; blocked.dataset.municipalitySwitch = ''; blocked.title = `Tiene ${activeCountMatch[1]} localidades activas. Desactívalas primero.`; blocked.setAttribute('aria-label', blocked.title); blocked.innerHTML = '<i class="fa-solid fa-lock" aria-hidden="true"></i><span class="ms-1">Activo</span>'; actions.append(blocked); return;
      }
      const switchLink = document.createElement('a'); switchLink.className = `btn btn-sm btn-outline-${active ? 'success' : 'danger'}`; switchLink.dataset.municipalitySwitch = ''; switchLink.href = municipalityStateUrl ? municipalityStateUrl.replace('__MUNICIPIO__', encodeURIComponent(municipio)) : localityStateLink.href.replace(/\/ubicacion\/[^?]+/, `/municipio/${encodeURIComponent(municipio)}`); switchLink.title = active ? 'Desactivar municipio' : 'Activar municipio'; switchLink.setAttribute('aria-label', `${active ? 'Activo' : 'Inactivo'}. ${switchLink.title}`); switchLink.onclick = () => confirm(active ? `¿Desactivar el municipio ${municipio}?` : `¿Activar el municipio ${municipio}?`); switchLink.innerHTML = `<i class="fa-solid ${active ? 'fa-toggle-on' : 'fa-toggle-off'}" aria-hidden="true"></i><span class="ms-1">${active ? 'Activo' : 'Inactivo'}</span>`; actions.append(switchLink);
    });
    if (document.querySelector('[data-catalog-add="ubicacion"]')) municipalityList?.querySelectorAll('[data-catalog-row]').forEach(row => {
      if (row.querySelector('[data-location-add-locality]')) return;
      const municipio = row.dataset.municipio || '';
      const actions = row.querySelector('.catalog-card-actions') || (() => { const element = document.createElement('div'); element.className = 'catalog-card-actions'; row.append(element); return element; })();
      const button = document.createElement('button'); button.type = 'button'; button.className = 'btn btn-sm btn-outline-primary'; button.dataset.catalogAdd = 'ubicacion'; button.dataset.locationAddLocality = ''; button.dataset.parent = municipio; button.dataset.catalogLabel = 'localidad'; button.dataset.bsToggle = 'modal'; button.dataset.bsTarget = '#ubicacionModal'; button.title = `Agregar localidad a ${municipio}`; button.setAttribute('aria-label', button.title); button.innerHTML = '<i class="fa-solid fa-plus" aria-hidden="true"></i><span class="ms-1">Agregar localidad</span>'; actions.prepend(button);
    });
    const municipalityRows = [...(municipalityList?.querySelectorAll('[data-catalog-row]') || [])];
    municipalityRows.forEach(row => {
      const municipalityName = normalizar(row.dataset.municipio || '');
      const hasMatchingLocality = term && [...(localityList?.querySelectorAll('[data-catalog-row]') || [])].some(locality => locality.dataset.parentMunicipio === row.dataset.municipio && normalizar(locality.querySelector('.catalog-card-copy strong')?.textContent || '').includes(term));
      row.classList.toggle('d-none', !!term && !municipalityName.includes(term) && !hasMatchingLocality);
    });
    municipalityList?.querySelector('[data-location-municipality-empty]')?.classList.toggle('d-none', !term || municipalityRows.some(row => !row.classList.contains('d-none')));
    const parentLabel = locationCatalog.querySelector('[data-catalog-parent-label]');
    if (parentLabel) parentLabel.textContent = selectedGenericName || 'Selecciona un municipio';
    locationCatalog.querySelector('[data-catalog-selection-prompt]')?.classList.toggle('d-none', !!selectedGenericId || !!term);
    let visible = 0;
    localityList?.querySelectorAll('[data-catalog-row]').forEach(row => {
      const localityName = normalizar(row.querySelector('.catalog-card-copy strong')?.textContent || '');
      const parentName = normalizar(row.dataset.parentMunicipio || '');
      const related = !!selectedGenericId && row.dataset.parentMunicipio === selectedGenericId;
      const shown = term ? (localityName.includes(term) || parentName.includes(term)) : related;
      row.classList.toggle('d-none', !shown); if (shown) visible++;
      const stateLink = row.querySelector('a[href*="/catalogos/cambiar_estado/ubicacion/"]');
      if (stateLink) { const active = /\bActiva\b/i.test(row.querySelector('.badge')?.textContent || ''); stateLink.classList.remove('btn-outline-danger', 'btn-outline-success'); stateLink.classList.add(active ? 'btn-outline-success' : 'btn-outline-danger'); stateLink.title = active ? 'Desactivar localidad' : 'Activar localidad'; stateLink.setAttribute('aria-label', `${active ? 'Activa' : 'Inactiva'}. ${stateLink.title}`); stateLink.innerHTML = `<i class="fa-solid ${active ? 'fa-toggle-on' : 'fa-toggle-off'}" aria-hidden="true"></i><span class="ms-1">${active ? 'Activa' : 'Inactiva'}</span>`; }
    });
    localityList?.querySelector('[data-location-locality-empty]')?.classList.toggle('d-none', visible > 0 || (!selectedGenericId && !term));
    const status = document.querySelector('[data-location-search-status]');
    if (status) status.textContent = term ? `${municipalityRows.filter(row => !row.classList.contains('d-none')).length} municipios y ${visible} localidades encontradas.` : '';
    locationCatalog.querySelector('[data-location-locality-count]')?.replaceChildren(document.createTextNode(String(visible)));
  };

  const applyCatalogView = () => {
    const term = normalizar(search?.value.trim());
    if (brandModel) { applyBrandModelView(); return; }
    if (locationCatalog) { applyLocationView(); return; }
    if (!groupPane || !specificPane) {
      [...document.querySelectorAll('[data-catalog-list], [data-catalog-table]')].forEach(list => {
        let visibleRows = 0;
        list.querySelector('[data-catalog-no-records]')?.classList.toggle('d-none', !!term);
        list.querySelectorAll('[data-catalog-row]').forEach(row => {
          const visible = !term || normalizar(row.textContent).includes(term);
          row.classList.toggle('d-none', !visible);
          if (visible) visibleRows++;
        });
        list.querySelector('[data-search-empty]')?.classList.toggle('d-none', visibleRows > 0 || !term);
      });
      return;
    }
    groupPane.hidden = !term && !selectedGenericId;
    specificPane.hidden = !term && !selectedGroupId;
    groupPane.querySelector('[data-catalog-parent-label]').textContent = selectedGenericName || 'Selecciona un activo genérico';
    specificPane.querySelector('[data-catalog-parent-label]').textContent = selectedGroupName || 'Selecciona un grupo de activo';
    groupPane.querySelector('[data-catalog-selection-prompt]').hidden = !!term || !!selectedGenericId;
    specificPane.querySelector('[data-catalog-selection-prompt]').hidden = !!term || !!selectedGroupId;

    lists.filter(list => list.dataset.catalogLevel).forEach(list => {
      const level = list.dataset.catalogLevel;
      let visibleRows = 0;
      const rows = [...list.querySelectorAll('[data-catalog-row]')];
      rows.forEach(row => {
        const relationMatches = !!term || level === 'generico'
          || (level === 'grupo' && row.dataset.parentGenerico === selectedGenericId)
          || (level === 'especifico' && row.dataset.parentGrupo === selectedGroupId);
        const searchMatches = !term || normalizar(row.textContent).includes(term);
        const visible = relationMatches && searchMatches;
        row.classList.toggle('d-none', !visible);
        if (visible) visibleRows++;
      });
      const noRecords = list.querySelector('[data-catalog-no-records]');
      const searchEmpty = list.querySelector('[data-search-empty]');
      const relationEmpty = list.querySelector('[data-catalog-relation-empty]');
      const relevantLevel = level === 'generico' || level === 'grupo' && selectedGenericId || level === 'especifico' && selectedGroupId;
      noRecords?.classList.toggle('d-none', !!term || rows.length > 0 || !relevantLevel);
      searchEmpty?.classList.toggle('d-none', !term || visibleRows > 0);
      relationEmpty?.classList.toggle('d-none', !!term || !relevantLevel || rows.length === 0 || visibleRows > 0);
    });
  };

  search?.addEventListener('input', () => applyCatalogView());
  document.querySelector('[data-location-global-search]')?.addEventListener('input', applyLocationView);

  document.addEventListener('click', event => {
    if (locationCatalog) {
      const localityRow = event.target.closest('[data-catalog-level="localidad"] [data-catalog-row]');
      if (localityRow && !event.target.closest('a,button')) {
        selectedGenericId = localityRow.dataset.parentMunicipio || '';
        selectedGenericName = [...locationCatalog.querySelectorAll('[data-catalog-select-municipio]')].find(button => button.dataset.catalogSelectMunicipio === selectedGenericId)?.querySelector('strong')?.textContent.trim() || selectedGenericId;
        try { sessionStorage.setItem('ubicaciones.municipio', selectedGenericId); } catch (_) {}
        locationCatalog.querySelectorAll('[data-catalog-select-municipio]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.catalogSelectMunicipio === selectedGenericId)));
        applyLocationView();
        return;
      }
      const addLocality = event.target.closest('[data-location-add-locality]');
      if (addLocality) { selectedGenericId = addLocality.dataset.parent || ''; selectedGenericName = [...locationCatalog.querySelectorAll('[data-catalog-select-municipio]')].find(button => button.dataset.catalogSelectMunicipio === selectedGenericId)?.querySelector('strong')?.textContent.trim() || selectedGenericId; locationCatalog.querySelectorAll('[data-catalog-select-municipio]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.catalogSelectMunicipio === selectedGenericId))); applyLocationView(); return; }
      const home = event.target.closest('[data-catalog-location-home]');
      if (home) { selectedGenericId = selectedGenericName = ''; locationCatalog.querySelectorAll('[data-catalog-select-municipio]').forEach(button => button.setAttribute('aria-pressed', 'false')); applyLocationView(); return; }
      const municipality = event.target.closest('[data-catalog-select-municipio]');
      if (municipality) { selectedGenericId = municipality.dataset.catalogSelectMunicipio; selectedGenericName = municipality.querySelector('strong')?.textContent.trim() || ''; try { sessionStorage.setItem('ubicaciones.municipio', selectedGenericId); } catch (_) {} locationCatalog.querySelectorAll('[data-catalog-select-municipio]').forEach(button => button.setAttribute('aria-pressed', String(button === municipality))); applyLocationView(); return; }
    }
    if (brandModel) {
      const home = event.target.closest('[data-catalog-brand-home]');
      if (home) { selectedGenericId = selectedGenericName = ''; brandModel.querySelectorAll('[data-catalog-select-marca]').forEach(button => button.setAttribute('aria-pressed', 'false')); applyBrandModelView(); return; }
      const brand = event.target.closest('[data-catalog-select-marca]');
      if (brand) { selectedGenericId = brand.dataset.catalogSelectMarca; selectedGenericName = brand.querySelector('strong')?.textContent.trim() || ''; brandModel.querySelectorAll('[data-catalog-select-marca]').forEach(button => button.setAttribute('aria-pressed', String(button === brand))); applyBrandModelView(); return; }
    }
    const genericButton = event.target.closest('[data-catalog-select-generico]');
    if (genericButton) {
      selectedGenericId = genericButton.dataset.catalogSelectGenerico;
      selectedGenericName = genericButton.querySelector('strong')?.textContent.trim() || '';
      selectedGroupId = '';
      selectedGroupName = '';
      document.querySelectorAll('[data-catalog-select-generico]').forEach(button => button.setAttribute('aria-pressed', String(button === genericButton)));
      document.querySelectorAll('[data-catalog-select-grupo]').forEach(button => button.setAttribute('aria-pressed', 'false'));
      applyCatalogView();
      return;
    }

    const groupButton = event.target.closest('[data-catalog-select-grupo]');
    if (groupButton) {
      selectedGenericId = groupButton.dataset.parent;
      selectedGenericName = groupButton.closest('[data-catalog-row]')?.dataset.parentName || '';
      selectedGroupId = groupButton.dataset.catalogSelectGrupo;
      selectedGroupName = groupButton.querySelector('strong')?.textContent.trim() || '';
      document.querySelectorAll('[data-catalog-select-generico]').forEach(button => button.setAttribute('aria-pressed', String(button.dataset.catalogSelectGenerico === selectedGenericId)));
      document.querySelectorAll('[data-catalog-select-grupo]').forEach(button => button.setAttribute('aria-pressed', String(button === groupButton)));
      applyCatalogView();
    }
  });

  const unitForm = document.querySelector('[data-unit-form]');
  if (unitForm) {
    const parentInput = unitForm.querySelector('#unidadPadreBusqueda');
    const parentId = unitForm.querySelector('[name="id_padre"]');
    const results = unitForm.querySelector('#unidadPadreResultados');
    const selection = unitForm.querySelector('[data-unit-parent-selection]');
    const selectionCode = unitForm.querySelector('[data-unit-parent-selection-code]');
    const selectionName = unitForm.querySelector('[data-unit-parent-selection-name]');
    const status = unitForm.querySelector('[data-unit-parent-status], #unidadPadreEstado');
    const error = unitForm.querySelector('[data-unit-form-error]');
    const submit = unitForm.querySelector('[type="submit"]');
    let suggestions = [];
    let activeSuggestion = -1;
    let lookupAbort = null;
    let lookupTimer = null;
    let saving = false;

    const closeSuggestions = () => {
      results.replaceChildren(); results.classList.add('d-none');
      parentInput.setAttribute('aria-expanded', 'false'); activeSuggestion = -1;
    };
    const displayParent = (id = '', code = '', name = '') => {
      parentId.value = id;
      selection.hidden = !id;
      selectionCode.textContent = id ? code : '';
      selectionName.textContent = id ? name : '';
      if (id) parentInput.value = '';
    };
    const invalidateParent = () => {
      if (parentId.value) displayParent();
    };
    const activateSuggestion = index => {
      activeSuggestion = index;
      [...results.querySelectorAll('[role="option"]')].forEach((item, itemIndex) => {
        item.classList.toggle('active', itemIndex === index);
        item.setAttribute('aria-selected', String(itemIndex === index));
      });
      const active = results.querySelectorAll('[role="option"]')[index];
      if (active) { parentInput.setAttribute('aria-activedescendant', active.id); active.scrollIntoView({block: 'nearest'}); }
      else parentInput.removeAttribute('aria-activedescendant');
    };
    const chooseSuggestion = item => {
      const code = item.codigo_ua || 'Sin código oficial';
      displayParent(String(item.id_unidad), code, item.nombre);
      status.textContent = 'Unidad padre seleccionada.';
      closeSuggestions();
    };
    const renderSuggestions = (items, hasMore) => {
      suggestions = items; results.replaceChildren();
      if (!items.length) { status.textContent = 'No se encontraron unidades padre válidas.'; closeSuggestions(); return; }
      items.forEach((item, index) => {
        const option = document.createElement('button'); option.type = 'button'; option.className = 'list-group-item list-group-item-action text-start';
        option.id = `unidadPadreOpcion${index}`; option.setAttribute('role', 'option'); option.setAttribute('aria-selected', 'false');
        const code = item.codigo_ua || 'Sin código oficial';
        const type = item.tipo_nombre || item.tipo || 'Pendiente de asignar';
        const superior = item.padre_nombre ? ` · Superior: ${(item.padre_codigo || 'Sin código oficial')} - ${item.padre_nombre}` : '';
        option.innerHTML = `<strong>${code}</strong><span class="d-block">${item.nombre}</span><small class="text-muted">${type}${superior}</small>`;
        option.addEventListener('mousedown', event => { event.preventDefault(); chooseSuggestion(item); });
        results.append(option);
      });
      if (hasMore) { const hint = document.createElement('div'); hint.className = 'list-group-item small text-muted'; hint.textContent = 'Escribe más caracteres para precisar la búsqueda.'; results.append(hint); }
      results.classList.remove('d-none'); parentInput.setAttribute('aria-expanded', 'true');
      status.textContent = `${items.length} coincidencia${items.length === 1 ? '' : 's'} disponible${items.length === 1 ? '' : 's'}.`;
    };
    const lookup = async () => {
      const term = parentInput.value.trim();
      invalidateParent(); error.textContent = '';
      if (!term) { closeSuggestions(); status.textContent = ''; return; }
      if (lookupAbort) lookupAbort.abort(); lookupAbort = new AbortController();
      const editId = unitForm.dataset.editingId || '';
      try {
        const url = new URL(unitForm.dataset.parentSearchUrl, window.location.origin);
        url.searchParams.set('q', term); if (editId) url.searchParams.set('excluir', editId);
        const response = await fetch(url, {headers: {'Accept': 'application/json'}, signal: lookupAbort.signal, credentials: 'same-origin'});
        const contentType = (response.headers.get('content-type') || '').toLowerCase();
        if (response.status === 401) throw new Error('Tu sesión terminó. Inicia sesión nuevamente para buscar unidades padre.');
        if (response.status === 403) throw new Error('No tienes permiso para consultar unidades padre.');
        if (response.status >= 500) throw new Error('El servicio de búsqueda no está disponible temporalmente.');
        if (!contentType.includes('application/json')) throw new Error('El servidor no devolvió una respuesta válida para la búsqueda.');
        if (!response.ok) throw new Error(`La búsqueda no pudo completarse (HTTP ${response.status}).`);
        const data = await response.json();
        if (data.ok === false) throw new Error(data.error || 'La búsqueda no pudo completarse.');
        renderSuggestions(data.items || [], !!data.has_more);
      } catch (lookupError) {
        if (lookupError.name !== 'AbortError') {
          closeSuggestions();
          status.textContent = lookupError instanceof TypeError
            ? 'No se pudo conectar con el servicio de búsqueda.'
            : lookupError.message;
        }
      }
    };
    parentInput.addEventListener('input', () => { clearTimeout(lookupTimer); lookupTimer = setTimeout(lookup, 180); });
    parentInput.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown') { event.preventDefault(); if (suggestions.length) activateSuggestion(Math.min(activeSuggestion + 1, suggestions.length - 1)); }
      else if (event.key === 'ArrowUp') { event.preventDefault(); if (suggestions.length) activateSuggestion(Math.max(activeSuggestion - 1, 0)); }
      else if (event.key === 'Enter' && activeSuggestion >= 0) { event.preventDefault(); chooseSuggestion(suggestions[activeSuggestion]); }
      else if (event.key === 'Escape') { closeSuggestions(); }
    });
    unitForm.querySelector('[data-unit-parent-clear]')?.addEventListener('click', () => { displayParent(); parentInput.focus(); });
    unitForm.querySelector('[data-unit-parent-none]')?.addEventListener('click', () => { displayParent(); parentInput.value = ''; status.textContent = 'Se guardará sin unidad padre.'; closeSuggestions(); });
    document.addEventListener('click', event => { if (!unitForm.contains(event.target)) closeSuggestions(); });

    unitForm.addEventListener('submit', async event => {
      event.preventDefault();
      if (saving) return;
      error.textContent = '';
      if (!unitForm.reportValidity()) return;
      saving = true; submit.disabled = true; submit.dataset.originalLabel ||= submit.textContent; submit.textContent = 'Guardando…';
      try {
        const response = await fetch(unitForm.action, {method: 'POST', body: new FormData(unitForm), headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
        const payload = await response.json().catch(() => ({}));
        if (!response.ok || !payload.ok) {
          if (payload.code === 'csrf_expired') {
            await unitForm.refreshCsrf();
            status.textContent = `${payload.error || 'La autorización del formulario expiró.'} Se renovó la protección; revisa tus datos y vuelve a guardar.`;
            return;
          }
          if (response.status === 401 || payload.code === 'session_expired') throw new Error(payload.error || 'Tu sesión terminó. Inicia sesión nuevamente. Tus datos siguen en el formulario.');
          if (response.status === 403 || payload.code === 'forbidden') throw new Error(payload.error || 'No tienes permiso para guardar esta Unidad Administrativa.');
          if (response.status >= 500 || payload.code === 'persistence_error') throw new Error(payload.error || 'No fue posible guardar la Unidad Administrativa. No se aplicaron los cambios.');
          if (response.status === 422 || payload.code === 'validation_error') throw new Error(payload.error || 'Revisa los datos de la Unidad Administrativa.');
          throw new Error(payload.error || 'No fue posible guardar la Unidad Administrativa. No se aplicaron los cambios.');
        }
        if (payload.estado_confirmado !== true) throw new Error('La respuesta no confirmó el guardado de la Unidad Administrativa. No se recargó la lista.');
        // El backend ya dejó un único flash en sesión. La recarga sólo ocurre
        // después de confirmar la persistencia, y el mensaje sobrevive al PRG.
        status.textContent = payload.message || (unitForm.dataset.editingId ? 'Unidad Administrativa actualizada correctamente.' : 'Unidad Administrativa agregada correctamente.');
        window.location.reload();
      } catch (saveError) { error.textContent = saveError.message; }
      finally { saving = false; submit.disabled = false; submit.textContent = submit.dataset.originalLabel || 'Guardar'; }
    });

    unitForm.refreshCsrf = async () => {
      const response = await fetch(unitForm.dataset.csrfRefreshUrl, {headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
      const payload = await response.json();
      if (!response.ok || !payload.ok || !payload.csrf) throw new Error('No fue posible renovar la protección del formulario.');
      unitForm.querySelector('[name="csrf"]').value = payload.csrf;
      return payload.csrf;
    };
    // Renueva de forma explícita antes de que caduque, sin enviar ni guardar el formulario.
    window.setTimeout(() => unitForm.refreshCsrf().catch(() => {}), 105 * 60 * 1000);
  }

  document.addEventListener('show.bs.modal', event => {
    const trigger = event.relatedTarget;
    const tipo = trigger?.dataset.catalogAdd || trigger?.dataset.catalogEdit;
    if (!tipo) return;
    const modal = event.target;
    if (tipo === 'municipio') {
      const form = modal.querySelector('form');
      if (form) { form.querySelector('[name="municipio_original"]').value = trigger.dataset.municipio || ''; form.querySelector('[name="municipio"]').value = trigger.dataset.municipio || ''; }
      return;
    }
    const form = modal.querySelector(`[data-catalog-form="${tipo}"]`);
    if (!form) return;
    const baseAction = form.dataset.baseAction || form.action;
    form.dataset.baseAction = baseAction;
    form.reset();
    form.action = baseAction;
    const editing = trigger.hasAttribute('data-catalog-edit');
    const typeSelect = form.querySelector('[data-unit-type-select]');
    if (typeSelect) typeSelect.required = !editing || !!trigger.getAttribute('data-tipo');
    modal.querySelector('[data-catalog-title]').textContent = `${editing ? 'Editar' : 'Agregar'} ${trigger.dataset.catalogLabel || tipo.replace(/^./, c => c.toUpperCase())}`;
    const submitLabel = modal.querySelector('[data-submit-label]');
    if (submitLabel) submitLabel.textContent = editing ? 'Actualizar' : 'Guardar';
    const parent = form.querySelector('[name="id_activo_generico"], [name="id_grupo_activo"], [name="id_marca"]');
    parent?.querySelectorAll('option[data-active]').forEach(option => {
      option.disabled = option.dataset.active !== '1' && (!editing || option.value !== trigger.dataset.parent);
    });
    if (!editing) {
      if (tipo === 'ubicacion' && trigger.hasAttribute('data-location-add-locality')) {
        const municipality = form.querySelector('[name="municipio"]');
        municipality.value = selectedGenericId;
        municipality.readOnly = true;
      }
      const selectedParent = trigger.dataset.parent || (tipo === 'grupo' || tipo === 'modelo' ? selectedGenericId : tipo === 'especifico' ? selectedGroupId : '');
      const selectableOption = [...(parent?.options || [])].find(option => option.value === selectedParent && !option.disabled);
      if (selectableOption) parent.value = selectableOption.value;
      if (tipo === 'unidad' && unitForm) {
        unitForm.dataset.editingId = '';
        unitForm.querySelector('[name="id_padre"]').value = '';
        unitForm.querySelector('[data-unit-parent-selection]').hidden = true;
        unitForm.querySelector('[data-unit-parent-selection-code]').textContent = '';
        unitForm.querySelector('[data-unit-parent-selection-name]').textContent = '';
        unitForm.querySelector('[data-unit-form-error]').textContent = '';
      }
      return;
    }
    if (tipo === 'ubicacion') form.querySelector('[name="municipio"]')?.removeAttribute('readonly');
    form.action = `${baseAction}/${trigger.dataset.id}`;
    form.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach(field => {
      const dataAttributeNames = {nombre: 'name', codigo_ua: 'codigo-ua'};
      const attribute = `data-${dataAttributeNames[field.name] || field.name.replaceAll('_', '-')}`;
      const value = field.name === 'id_padre' || field.name.startsWith('id_') && field.name !== 'id_unidad'
        ? (trigger.dataset.parent ?? trigger.getAttribute(attribute))
        : trigger.getAttribute(attribute);
      if (value !== null && value !== undefined) field.value = value;
    });
    if (tipo === 'unidad' && unitForm) {
      unitForm.dataset.editingId = trigger.dataset.id || '';
      const idPadre = trigger.dataset.parent || '';
      const code = trigger.dataset.parentCode || 'Sin código oficial';
      const name = trigger.dataset.parentName || '';
      unitForm.querySelector('[name="id_padre"]').value = idPadre;
      unitForm.querySelector('[data-unit-parent-selection]').hidden = !idPadre;
      unitForm.querySelector('[data-unit-parent-selection-code]').textContent = idPadre ? code : '';
      unitForm.querySelector('[data-unit-parent-selection-name]').textContent = idPadre ? name : '';
      unitForm.querySelector('#unidadPadreBusqueda').value = '';
      unitForm.querySelector('[data-unit-form-error]').textContent = '';
    }
  });

  if (locationCatalog) {
    try {
      const saved = sessionStorage.getItem('ubicaciones.municipio');
      const button = saved && [...locationCatalog.querySelectorAll('[data-catalog-select-municipio]')].find(item => item.dataset.catalogSelectMunicipio === saved);
      if (button) { selectedGenericId = saved; selectedGenericName = button.querySelector('strong')?.textContent.trim() || ''; button.setAttribute('aria-pressed', 'true'); }
    } catch (_) {}
  }
  applyCatalogView();
})();
