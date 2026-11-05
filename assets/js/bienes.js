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
      if (Number(meta.pages || 1) <= 1) return;
      const nav = document.createElement('nav'); nav.className = 'app-pagination d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3';
      const label = document.createElement('small'); label.className = 'text-muted'; label.textContent = `Mostrando ${meta.from || 0}–${meta.to || 0} de ${meta.total || 0} bienes`;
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
  document.querySelectorAll('[data-print-qr]').forEach(button => button.addEventListener('click', () => window.print()));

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
