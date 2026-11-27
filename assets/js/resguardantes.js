(() => {
  const searchInput = document.querySelector('[data-resguardante-search]');
  if (searchInput) {
    searchInput.closest('form')?.addEventListener('submit', event => event.preventDefault());
    const rows = [...document.querySelectorAll('[data-resguardante-row]')];
    const emptyRow = document.querySelector('[data-resguardante-no-results]');
    const normalize = value => (value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
    const filterRows = () => {
      const query = normalize(searchInput.value.trim());
      let visible = 0;
      rows.forEach(row => {
        const matches = normalize(row.dataset.search).includes(query);
        row.classList.toggle('d-none', !matches);
        if (matches) visible++;
      });
      emptyRow?.classList.toggle('d-none', visible !== 0 || rows.length === 0);
    };
    searchInput.addEventListener('input', filterRows);
    filterRows();
  }

  const mostrarNombreSeleccionado = selector => {
    const nombre = selector?.selectedOptions?.[0]?.dataset.nombre || '';
    if (selector?.id === 'bienResguardante') {
      const output = document.querySelector('#nombreBienResguardante');
      if (output) output.textContent = nombre;
    }
    const output = selector?.parentElement?.querySelector('[data-resguardante-name]');
    if (output) output.textContent = nombre;
  };
  document.querySelectorAll('[data-resguardante-selector]').forEach(selector => {
    selector.addEventListener('change', () => mostrarNombreSeleccionado(selector));
    mostrarNombreSeleccionado(selector);
  });

  const initialInput = document.querySelector('[data-resguardante-inicial]');
  const initialId = document.querySelector('#bienResguardanteId');
  const initialCsp = document.querySelector('#bienResguardanteCsp');
  const initialResults = document.querySelector('#bienResguardanteResultados');
  const initialStatus = document.querySelector('#estadoBusquedaResguardante');
  const unidadSeleccionadaId = document.querySelector('#unidadSeleccionadaId');
  let initialTimer;
  let initialRequest;
  const normalize = value => (value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
  const clearInitial = ({clearText = true} = {}) => { if (initialId) initialId.value = ''; if (initialCsp) initialCsp.value = ''; if (clearText && initialInput) initialInput.value = ''; initialInput?.classList.remove('is-invalid'); initialInput?.removeAttribute('aria-invalid'); initialInput?.parentElement?.parentElement?.querySelectorAll('.bien-field-error').forEach(node => node.remove()); };
  const setInitialStatus = message => { if (initialStatus) initialStatus.textContent = message || ''; };
  const showInitialResults = results => {
    if (!initialResults || !initialInput) return;
    initialResults.replaceChildren();
    results.slice(0, 3).forEach(item => {
      const option = document.createElement('button'); option.type = 'button'; option.className = 'list-group-item list-group-item-action'; option.setAttribute('role', 'option');
      const strong = document.createElement('strong'); strong.textContent = `${item.csp || ''} - ${item.nombre_completo || ''}`;
      const small = document.createElement('small'); small.className = 'd-block text-muted'; small.textContent = `${item.unidad_codigo || ''}${item.unidad_nombre ? ` · ${item.unidad_nombre}` : ''}`;
      option.append(strong, small);
      option.addEventListener('click', () => { initialInput.value = `${item.csp || ''} - ${item.nombre_completo || ''}`; initialId.value = item.id_resguardante || ''; initialCsp.value = item.csp || ''; initialInput.classList.remove('is-invalid'); initialResults.hidden = true; initialInput.setAttribute('aria-expanded', 'false'); });
      initialResults.append(option);
    });
    initialResults.hidden = results.length === 0; initialInput.setAttribute('aria-expanded', results.length ? 'true' : 'false');
  };
  if (initialInput) {
    initialInput.addEventListener('input', () => {
      // Al escribir sólo se invalida la selección previa: el texto tecleado
      // debe permanecer para poder consultar CSP o nombre.
      clearInitial({ clearText: false }); clearTimeout(initialTimer); initialRequest?.abort();
      const unidadId = Number(unidadSeleccionadaId?.value || 0);
      const query = initialInput.value.trim();
      if (!unidadId) { showInitialResults([]); setInitialStatus('Selecciona primero la Unidad Administrativa del bien.'); return; }
      setInitialStatus('Sólo se muestran resguardantes de la Unidad Administrativa seleccionada.');
      if (query.length < 2) { showInitialResults([]); return; }
      initialTimer = setTimeout(async () => { try { initialRequest = new AbortController(); const url = new URL(initialInput.dataset.searchUrl, window.location.href); url.searchParams.set('q', query); url.searchParams.set('id_unidad', String(unidadId)); const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: initialRequest.signal }); const data = await response.json(); showInitialResults(data.success ? (data.results || []) : []); setInitialStatus(data.success && data.results?.length ? 'Sólo se muestran resguardantes de la Unidad Administrativa seleccionada.' : (data.message || 'No hay resguardantes registrados en esta Unidad Administrativa.')); } catch (error) { if (error.name !== 'AbortError') { showInitialResults([]); setInitialStatus('No fue posible consultar resguardantes.'); } } }, 200);
    });
    document.addEventListener('click', event => { if (!initialResults?.contains(event.target) && event.target !== initialInput) { initialResults?.replaceChildren(); if (initialResults) initialResults.hidden = true; initialInput.setAttribute('aria-expanded', 'false'); } });
  }

  document.addEventListener('bien:unidad-cambiada', event => {
    initialRequest?.abort();
    clearTimeout(initialTimer);
    clearInitial();
    showInitialResults([]);
    const valido = !!event.detail?.valido && Number(event.detail?.id || 0) > 0;
    if (initialInput) {
      initialInput.disabled = !valido;
      if (valido) initialInput.removeAttribute('disabled');
      else initialInput.setAttribute('disabled', 'disabled');
    }
    setInitialStatus(valido ? 'Sólo se muestran resguardantes de la Unidad Administrativa seleccionada.' : 'Selecciona primero la Unidad Administrativa del bien.');
  });

  document.querySelector('[data-confirm-transfer]')?.addEventListener('submit', event => {
    if (!window.confirm('¿Confirmas reasignar cada bien al resguardante seleccionado y desactivar al resguardante actual?')) event.preventDefault();
  });

  const modalElement = document.querySelector('#resguardanteModal');
  const form = document.querySelector('[data-resguardante-form]');
  if (!modalElement || !form) return;
  // La vista de creación de traspasos tiene un flujo AJAX propio para
  // asociar el nuevo resguardante a la UA destino y evitar doble envío.
  if (document.querySelector('[data-transfer-create]')) return;

  const title = modalElement.querySelector('#resguardanteModalLabel');
  const unitSearch = form.querySelector('[data-resguardante-unit-search]');
  const unitHidden = form.querySelector('#resguardanteUnidad');
  const unitResults = form.querySelector('#resguardanteUnidadResultados');
  const unitStatus = form.querySelector('#resguardanteUnidadEstado');
  if (unitSearch && unitHidden && unitResults) {
    let unitSuggestions = [];
    let unitLookupAbort = null;
    let unitLookupTimer = null;
    const closeUnitSuggestions = () => { unitResults.replaceChildren(); unitResults.classList.add('d-none'); unitSearch.setAttribute('aria-expanded', 'false'); };
    const chooseUnit = unit => {
      unitHidden.value = String(unit.id_unidad || '');
      unitSearch.value = `${unit.codigo_ua || 'Sin código UA oficial'} - ${unit.nombre || ''}`;
      unitSearch.classList.remove('is-invalid');
      if (unitStatus) unitStatus.textContent = 'Unidad Administrativa seleccionada.';
      closeUnitSuggestions();
    };
    const renderUnitSuggestions = items => {
      unitSuggestions = items;
      unitResults.replaceChildren();
      if (!items.length) { closeUnitSuggestions(); if (unitStatus) unitStatus.textContent = 'No se encontraron unidades coincidentes.'; return; }
      items.forEach((unit, index) => {
        const option = document.createElement('button');
        option.type = 'button'; option.className = 'list-group-item list-group-item-action text-start'; option.setAttribute('role', 'option'); option.id = `resguardanteUnidadOpcion${index}`;
        const code = document.createElement('strong');
        code.textContent = String(unit.codigo_ua || 'Sin código UA oficial');
        const name = document.createElement('span');
        name.className = 'd-block';
        name.textContent = String(unit.nombre || '');
        option.append(code, name);
        option.addEventListener('mousedown', event => { event.preventDefault(); chooseUnit(unit); });
        unitResults.append(option);
      });
      unitResults.classList.remove('d-none'); unitSearch.setAttribute('aria-expanded', 'true');
      if (unitStatus) unitStatus.textContent = `${items.length} mejores coincidencia${items.length === 1 ? '' : 's'} disponible${items.length === 1 ? '' : 's'}.`;
    };
    const lookupUnits = async () => {
      const term = unitSearch.value.trim();
      unitHidden.value = '';
      if (unitStatus) unitStatus.textContent = '';
      if (!term) { closeUnitSuggestions(); return; }
      if (unitLookupAbort) unitLookupAbort.abort();
      unitLookupAbort = new AbortController();
      try {
        const url = new URL(unitSearch.dataset.searchUrl, window.location.origin);
        url.searchParams.set('q', term); url.searchParams.set('limite', '3');
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: unitLookupAbort.signal });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.ok === false) throw new Error(data.error || 'No fue posible consultar las unidades.');
        renderUnitSuggestions(data.items || []);
      } catch (error) {
        if (error.name === 'AbortError') return;
        closeUnitSuggestions(); if (unitStatus) unitStatus.textContent = error.message || 'No fue posible consultar las unidades.';
      }
    };
    unitSearch.addEventListener('input', () => { clearTimeout(unitLookupTimer); unitLookupTimer = setTimeout(lookupUnits, 180); });
    unitSearch.addEventListener('keydown', event => {
      if (event.key === 'ArrowDown' && unitSuggestions.length) { event.preventDefault(); unitResults.querySelectorAll('[role="option"]')[0]?.focus(); }
      if (event.key === 'Escape') closeUnitSuggestions();
    });
    document.addEventListener('click', event => { if (!form.contains(event.target)) closeUnitSuggestions(); });
  }
  const alertBox = document.createElement('div');
  alertBox.className = 'alert alert-danger d-none mx-3 mt-3';
  alertBox.setAttribute('role', 'alert');
  form.querySelector('.modal-body').before(alertBox);

  modalElement.addEventListener('show.bs.modal', event => {
    const trigger = event.relatedTarget;
    if (trigger?.hasAttribute('data-new-resguardante') && form.hasAttribute('data-resguardante-bien') && !Number(unidadSeleccionadaId?.value || 0)) {
      event.preventDefault();
      const ua = document.querySelector('#codigoUnidadManual');
      if (ua) { ua.classList.add('is-invalid'); ua.scrollIntoView({ behavior: 'smooth', block: 'center' }); ua.focus({ preventScroll: true }); }
      window.alert('Primero selecciona una Unidad Administrativa válida para el bien.');
      return;
    }
    alertBox.classList.add('d-none');
    alertBox.textContent = '';
    form.reset();
    form.querySelector('#resguardanteId').value = '';
    if (trigger?.hasAttribute('data-edit-resguardante')) {
      title.textContent = 'Editar resguardante';
      form.querySelector('#resguardanteId').value = trigger.dataset.id || '';
      form.querySelector('#resguardanteCsp').value = trigger.dataset.csp || '';
      form.querySelector('#resguardanteNombre').value = trigger.dataset.nombre || '';
      form.querySelector('#resguardantePaterno').value = trigger.dataset.paterno || '';
      form.querySelector('#resguardanteMaterno').value = trigger.dataset.materno || '';
      form.querySelector('#resguardanteUnidad').value = trigger.dataset.unidad || '';
      if (unitSearch) unitSearch.value = `${trigger.dataset.unidadCodigo || 'Sin código UA oficial'} - ${trigger.dataset.unidadNombre || ''}`;
    } else {
      title.textContent = 'Agregar resguardante';
      const unit = form.querySelector('#resguardanteUnidad');
      const unidadActual = String(unidadSeleccionadaId?.value || '');
      unit.value = unidadActual;
      const unitBien = form.querySelector('#resguardanteUnidadBien'); if (unitBien) unitBien.value = unidadActual;
      const unitText = form.querySelector('#resguardanteUnidadTexto');
      const codigo = document.querySelector('#codigoUnidadManual')?.value.trim() || trigger?.dataset.unidadCodigo || '';
      const selectedText = document.querySelector('#estadoBusquedaUnidad')?.textContent.trim() || '';
      const nombre = selectedText.startsWith('Unidad Administrativa seleccionada:') && selectedText.includes(' - ') ? selectedText.slice(selectedText.indexOf(' - ') + 3) : (trigger?.dataset.unidadNombre || '');
      if (unitText) unitText.value = codigo && nombre ? `${codigo} - ${nombre}` : '';
    }
  });

  const clearModalError = field => { field?.classList.remove('is-invalid'); field?.parentElement?.querySelectorAll('.bien-field-error').forEach(node => node.remove()); };
  const validateModal = () => {
    form.querySelectorAll('.bien-field-error').forEach(node => node.remove()); form.querySelectorAll('.is-invalid').forEach(field => clearModalError(field));
    const checks = [
      ['#resguardanteCsp', value => !/^\d{1,9}$/.test(value), 'El CSP es obligatorio y solo puede contener números.'],
      ['#resguardanteNombre', value => !value, 'El nombre es obligatorio.'],
      ['#resguardantePaterno', value => !value, 'El apellido paterno es obligatorio.'],
      ['#resguardanteUnidad', value => !value, 'Selecciona una Unidad Administrativa válida.']
    ];
    const errors = []; checks.forEach(([selector, invalid, message]) => { const field = form.querySelector(selector); const value = String(field?.value || '').trim(); if (field && invalid(value)) errors.push({ field, message }); });
    errors.forEach(({ field, message }) => { field.classList.add('is-invalid'); field.setAttribute('aria-invalid', 'true'); const feedback = document.createElement('div'); feedback.className = 'invalid-feedback d-block bien-field-error'; feedback.textContent = message; field.insertAdjacentElement('afterend', feedback); });
    if (errors[0]) { errors[0].field.scrollIntoView({ behavior: 'smooth', block: 'center' }); errors[0].field.focus({ preventScroll: true }); return false; }
    return true;
  };
  form.addEventListener('input', event => clearModalError(event.target)); form.addEventListener('change', event => clearModalError(event.target));

  form.addEventListener('submit', async event => {
    if (form.dataset.ajax !== '1') return;
    event.preventDefault();
    if (!validateModal()) return;
    alertBox.classList.add('d-none');
    const submit = form.querySelector('[type="submit"]');
    submit.disabled = true;
    try {
      const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.error || 'No fue posible guardar el resguardante.');
      const record = result.resguardante;
      if (initialInput && record?.id_resguardante) {
        initialInput.value = `${record.csp || ''} - ${record.nombre_completo || ''}`;
        initialId.value = record.id_resguardante; initialCsp.value = record.csp || '';
        initialInput.classList.remove('is-invalid');
      } else {
        const selector = document.querySelector('select[name="csp"]');
        if (selector && record?.csp) { let option = [...selector.options].find(item => item.value === record.csp); if (!option) { option = new Option(record.csp, record.csp); selector.add(option); } option.textContent = record.csp; option.dataset.nombre = record.nombre_completo || ''; selector.value = record.csp; mostrarNombreSeleccionado(selector); }
      }
      bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    } catch (error) {
      alertBox.textContent = error.message || 'No fue posible guardar el resguardante.';
      alertBox.classList.remove('d-none');
    } finally {
      submit.disabled = false;
    }
  });

  const editId = new URLSearchParams(location.search).get('editar');
  if (editId) {
    const editButton = [...document.querySelectorAll('[data-edit-resguardante]')].find(button => button.dataset.id === editId);
    if (editButton) bootstrap.Modal.getOrCreateInstance(modalElement).show(editButton);
  }
})();
