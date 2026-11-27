(() => {
  const form = document.querySelector('#consultorBienesForm');
  const input = document.querySelector('#consultorBienesQuery');
  const results = document.querySelector('#consultorBienesResultados');
  const status = document.querySelector('#consultorBienesEstado');
  if (!form || !input || !results || !status) return;

  const detailBase = form.dataset.detailBase || '';
  let timer;
  let request;

  const text = (value, fallback = '—') => String(value ?? '').trim() || fallback;
  const cell = (value, className = '') => {
    const node = document.createElement('td');
    if (className) node.className = className;
    node.textContent = value;
    return node;
  };

  const render = (items, query) => {
    results.replaceChildren();
    if (!items.length) {
      const row = document.createElement('tr');
      const empty = cell(query ? 'No hay coincidencias para la búsqueda.' : 'No hay bienes activos para mostrar.');
      empty.colSpan = 4;
      empty.className = 'text-muted';
      row.append(empty);
      results.append(row);
      return;
    }
    items.forEach(bien => {
      const row = document.createElement('tr');
      const name = document.createElement('td');
      name.className = 'bi-consultor-home__asset';
      const nameStrong = document.createElement('strong');
      nameStrong.className = 'bi-consultor-home__asset-name';
      nameStrong.textContent = text(bien.nombre_bien, 'Bien no identificado');
      const identifiers = document.createElement('span');
      identifiers.className = 'bi-consultor-home__identifiers';
      const identifier = (label, value, code = false) => {
        const item = document.createElement('span');
        const labelNode = document.createElement('b');
        labelNode.textContent = label;
        item.append(labelNode, document.createTextNode(` ${text(value)}`));
        if (code) {
          item.replaceChildren(labelNode);
          const codeNode = document.createElement('code');
          codeNode.textContent = text(value);
          item.append(document.createTextNode(' '), codeNode);
        }
        return item;
      };
      identifiers.append(identifier('Clave', bien.clave_interna, true), identifier('Inventario', bien.numero_inventario), identifier('Serie', bien.numero_serie));
      name.append(nameStrong, identifiers);
      row.append(name);

      const keeper = document.createElement('td');
      if (bien.resguardante_nombre) {
        const csp = document.createElement('strong');
        csp.className = 'd-block';
        csp.textContent = text(bien.resguardante_csp, 'CSP no capturado');
        const nameNode = document.createElement('small');
        nameNode.textContent = bien.resguardante_nombre;
        keeper.append(csp, nameNode);
      } else {
        const emptyKeeper = document.createElement('span');
        emptyKeeper.className = 'text-muted';
        emptyKeeper.textContent = 'Sin resguardo vigente';
        keeper.append(emptyKeeper);
      }
      row.append(keeper);

      const unit = cell(text(bien.unidad_nombre, 'Sin unidad'));
      unit.title = text(bien.unidad_nombre, 'Sin unidad');
      row.append(unit);

      const action = document.createElement('td');
      action.className = 'text-end';
      const link = document.createElement('a');
      link.className = 'btn btn-sm btn-outline-secondary';
      link.href = `${detailBase}${encodeURIComponent(bien.id_bien)}`;
      link.textContent = 'Ver detalle';
      action.append(link);
      row.append(action);
      results.append(row);
    });
  };

  const search = async () => {
    const query = input.value.replace(/\s+/g, ' ').trim();
    request?.abort();
    request = new AbortController();
    status.textContent = 'Buscando bienes…';
    try {
      const url = new URL(form.action, window.location.href);
      if (query) url.searchParams.set('q', query);
      const response = await fetch(url, { cache: 'no-store', credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: request.signal });
      if (!response.ok) throw new Error('No fue posible consultar los bienes.');
      const payload = await response.json();
      if (!payload.success) throw new Error(payload.message || 'No fue posible consultar los bienes.');
      render(Array.isArray(payload.results) ? payload.results : [], query);
      status.textContent = query ? `Resultados para “${query}”.` : 'Se muestran cinco bienes activos recientes.';
    } catch (error) {
      if (error.name === 'AbortError') return;
      results.replaceChildren();
      const row = document.createElement('tr');
      const message = cell('No fue posible consultar los bienes. Intenta nuevamente.');
      message.colSpan = 4;
      message.className = 'text-danger';
      row.append(message);
      results.append(row);
      status.textContent = 'La consulta no está disponible en este momento.';
    }
  };

  input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(search, 280);
  });
  form.addEventListener('submit', event => {
    event.preventDefault();
    clearTimeout(timer);
    search();
  });
})();
