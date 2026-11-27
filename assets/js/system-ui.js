(() => {
  const tabTokenKey = 'bee.active-tab-token';
  const tabChannel = 'BroadcastChannel' in window ? new BroadcastChannel('bee-active-tab') : null;
  const originalFetch = window.fetch.bind(window);
  let tabInactive = false;

  const currentTabToken = () => {
    try { return sessionStorage.getItem(tabTokenKey) || ''; } catch (_) { return ''; }
  };
  const navigateWithTabToken = url => {
    window.location.assign(url.toString());
  };
  if (!currentTabToken() && window.Bee?.tabToken) {
    try { sessionStorage.setItem(tabTokenKey, window.Bee.tabToken); } catch (_) {}
  }
  const markTabInactive = () => {
    if (tabInactive) return;
    tabInactive = true;
    document.body.classList.add('bi-tab-inactive');
    document.querySelectorAll('button, input, select, textarea').forEach(control => {
      if (!control.closest('.bi-tab-inactive-dialog')) control.disabled = true;
    });
    document.querySelectorAll('a, [tabindex]').forEach(control => {
      if (!control.closest('.bi-tab-inactive-dialog')) {
        control.setAttribute('aria-disabled', 'true');
        control.setAttribute('tabindex', '-1');
      }
    });
    const overlay = document.createElement('div');
    overlay.className = 'bi-tab-inactive-overlay';
    overlay.setAttribute('role', 'alertdialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.innerHTML = '<div class="bi-tab-inactive-dialog"><h2>Sesión en otra pestaña</h2><p>Esta pestaña ha dejado de estar activa porque el sistema se abrió en otra pestaña.</p><a href="' + (window.Bee?.url || '/') + 'login">Ir al inicio de sesión</a></div>';
    document.body.appendChild(overlay);
    try { window.close(); } catch (_) {}
  };
  const checkTabAuthorization = async () => {
    const token = currentTabToken();
    if (!token || !window.Bee?.url || tabInactive) return;
    try {
      const response = await originalFetch(`${window.Bee.url}login/tab_status`, {
        method: 'GET',
        cache: 'no-store',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Bee-Tab-Token': token }
      });
      if (response.status === 409) markTabInactive();
    } catch (_) {}
  };
  tabChannel?.addEventListener('message', event => {
    const message = event.data || {};
    const token = currentTabToken();
    if (message.type === 'tab-active' && message.token && message.token !== token) markTabInactive();
  });
  const initialToken = currentTabToken();
  if (!initialToken && window.Bee?.url) markTabInactive();
  window.addEventListener('pageshow', checkTabAuthorization);
  window.addEventListener('popstate', checkTabAuthorization);
  checkTabAuthorization();

  window.fetch = (input, init = {}) => {
    const token = currentTabToken();
    const headers = new Headers(init.headers || (input instanceof Request ? input.headers : undefined));
    if (token) headers.set('X-Bee-Tab-Token', token);
    return originalFetch(input, { ...init, headers }).then(response => {
      if (response.status === 409) response.clone().json().then(result => { if (result?.code === 'inactive_tab') markTabInactive(); }).catch(() => {});
      return response;
    });
  };

  document.addEventListener('click', event => {
    if (tabInactive && !event.target.closest?.('.bi-tab-inactive-dialog')) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);
  document.addEventListener('submit', event => {
    if (tabInactive) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);
  document.addEventListener('click', event => {
    const link = event.target.closest?.('a.confirmar[href]');
    const token = currentTabToken();
    if (!link || !token || event.defaultPrevented || event.button !== 0) return;
    event.preventDefault();
    event.stopImmediatePropagation();
    const title = link.dataset.titulo || '¿Estás seguro?';
    const message = link.dataset.mensaje || 'No se puede revertir esta acción.';
    const proceed = result => {
      if (!result) return;
      const url = new URL(link.href, window.location.href);
      navigateWithTabToken(url);
    };
    if (window.Swal?.fire) {
      window.Swal.fire({ title, html: message, showCancelButton: true, confirmButtonText: link.dataset.textoBoton || 'Sí, está bien' }).then(result => proceed(result.isConfirmed));
    } else {
      proceed(window.confirm(`${title}\n\n${message}`));
    }
  }, true);
  document.addEventListener('submit', event => {
    const token = currentTabToken();
    if (!token || !event.target?.querySelector) return;
    let field = event.target.querySelector('input[name="tab_token"]');
    if (!field) {
      field = document.createElement('input');
      field.type = 'hidden';
      field.name = 'tab_token';
      event.target.appendChild(field);
    }
    field.value = token;
  }, true);

  // Navegación accesible compartida para los listados que no requieren AJAX.
  // Conserva exactamente los filtros activos y únicamente sustituye "page".
  document.addEventListener('click', event => {
    const control = event.target.closest('[data-record-page]');
    if (!control || control.disabled) return;
    const page = Number(control.dataset.recordPage || 0);
    if (!Number.isInteger(page) || page < 1) return;
    const url = new URL(window.location.href);
    url.searchParams.set('page', String(page));
    window.location.assign(url.toString());
  });
  const body = document.body;
  const desktop = window.matchMedia('(min-width: 992px)');
  const storage = (key, value) => {
    try {
      if (value === undefined) return localStorage.getItem(key) === 'true';
      localStorage.setItem(key, value ? 'true' : 'false');
    } catch (error) { return value === undefined ? false : undefined; }
  };

  const setupSidebar = ({ nav, toggle, backdrop, bodyCollapsed, bodyOpen, storageKey }) => {
    if (!nav || !toggle) return null;
    let collapsed = storage(storageKey);
    let flyoutButton = null;
    // En ventanas estrechas el submenú no debe convertirse en un flyout que
    // cubra el contenido; se conserva el menú completo para que el panel
    // pueda abrirse dentro del cajón lateral.
    const isCompact = () => desktop.matches && collapsed && window.innerWidth >= 1100;
    const groups = [...nav.querySelectorAll('.bi-nav-section')];
    const expandedStates = new Map(groups.map(button => [button, button.getAttribute('aria-expanded')]));
    const syncActiveSemantics = () => {
      nav.querySelectorAll('.nav-item.active > .nav-link').forEach(link => link.setAttribute('aria-current', 'page'));
    };
    const syncSidebarTooltips = () => {
      nav.querySelectorAll('.bi-nav-section, .nav-item > .nav-link, [title], [data-bi-tooltip-label], [data-bs-title], [data-bs-toggle="tooltip"]').forEach(control => {
        window.bootstrap?.Tooltip?.getInstance(control)?.dispose();
        control.removeAttribute('title');
        control.removeAttribute('data-bi-tooltip-label');
        control.removeAttribute('data-bs-title');
        if (control.getAttribute('data-bs-toggle') === 'tooltip') control.removeAttribute('data-bs-toggle');
      });
    };
    const ensureActiveVisible = () => {
      const active = nav.querySelector('.nav-item.active > .nav-link, .nav-item.active a[aria-current="page"]');
      if (!active || !nav.clientHeight) return;
      if (isCompact() && active.closest('.collapse') && !active.closest('.collapse.bi-flyout-active')) return;
      const navRect = nav.getBoundingClientRect();
      const activeRect = active.getBoundingClientRect();
      const topMargin = 12;
      const bottomMargin = 12;
      if (activeRect.top < navRect.top + topMargin) nav.scrollTop -= navRect.top + topMargin - activeRect.top;
      else if (activeRect.bottom > navRect.bottom - bottomMargin) nav.scrollTop += activeRect.bottom - (navRect.bottom - bottomMargin);
    };
    const panelFor = button => {
      const id = button.getAttribute('data-bs-target') || button.getAttribute('data-target');
      return id ? nav.querySelector(id) : null;
    };
    const closeFlyouts = () => {
      groups.forEach(button => {
        const panel = panelFor(button);
        panel?.classList.remove('bi-flyout-active', 'bi-flyout-constrained');
        panel?.style.removeProperty('width');
        panel?.style.removeProperty('--bi-flyout-max-height');
        panel?.style.removeProperty('--bi-flyout-top');
        panel?.style.removeProperty('--bi-flyout-left');
      });
      flyoutButton?.setAttribute('aria-expanded', 'false');
      flyoutButton = null;
    };
    const sizeFlyout = (panel, availableWidth) => {
      // Measure the complete labels before applying the constrained mode. This
      // prevents a previous narrow layout from becoming the source of the
      // next width calculation.
      panel.classList.remove('bi-flyout-constrained');
      panel.style.removeProperty('width');
      // Force the max-content geometry before reading row widths. This avoids
      // reusing an inline width left by an earlier open or window resize.
      void panel.offsetWidth;
      const panelStyle = window.getComputedStyle(panel);
      const panelBorders = parseFloat(panelStyle.borderLeftWidth || 0) + parseFloat(panelStyle.borderRightWidth || 0);
      const panelHorizontal = parseFloat(panelStyle.paddingLeft || 0) + parseFloat(panelStyle.paddingRight || 0) + panelBorders;
      const scrollbarWidth = Math.max(10, panel.offsetWidth - panel.clientWidth);
      const measureText = (text, source) => {
        const sourceStyle = window.getComputedStyle(source);
        const probe = document.createElement('span');
        probe.textContent = text;
        probe.setAttribute('aria-hidden', 'true');
        probe.style.cssText = 'position:fixed;left:-10000px;top:-10000px;display:inline-block;visibility:hidden;white-space:nowrap;pointer-events:none;';
        probe.style.font = sourceStyle.font;
        probe.style.letterSpacing = sourceStyle.letterSpacing;
        probe.style.textTransform = sourceStyle.textTransform;
        document.body.appendChild(probe);
        const width = probe.getBoundingClientRect().width;
        probe.remove();
        return width;
      };
      const rows = [...panel.querySelectorAll('.nav-item > .nav-link')];
      const longestLabel = rows
        .map(link => link.querySelector('span'))
        .filter(Boolean)
        .reduce((widest, label) => (
          !widest || measureText(label.textContent.trim(), label) > measureText(widest.textContent.trim(), widest)
            ? label
            : widest
        ), null);
      // Keep three characters free between the longest label and the scrollbar.
      // Use the label font, not the panel font, because the flyout label has its
      // own compact type scale.
      const endSafetyGap = Math.max(
        measureText('000', longestLabel || panel),
        parseFloat(window.getComputedStyle(longestLabel || panel).fontSize || 0) * 1.5
      );
      // Do not use link.scrollWidth here. Flyout links intentionally have
      // min-width: 100%, so that value can inherit a previous or transient
      // panel width and make the result differ between otherwise identical
      // views. Measure the intrinsic row contents instead.
      const widestRow = Math.max(0, ...rows.map(link => {
        const linkStyle = window.getComputedStyle(link);
        const icon = link.querySelector('i');
        const label = link.querySelector('span');
        const iconWidth = icon ? icon.getBoundingClientRect().width : 0;
        const gap = parseFloat(linkStyle.columnGap || linkStyle.gap || 0);
        const labelWidth = label ? measureText(label.textContent.trim(), label) : 0;
        const horizontal =
          parseFloat(linkStyle.marginLeft || 0) +
          parseFloat(linkStyle.marginRight || 0) +
          parseFloat(linkStyle.paddingLeft || 0) +
          parseFloat(linkStyle.paddingRight || 0) +
          parseFloat(linkStyle.borderLeftWidth || 0) +
          parseFloat(linkStyle.borderRightWidth || 0);
        return iconWidth + (icon && label ? gap : 0) + labelWidth + horizontal;
      }));
      const requiredWidth = widestRow + panelHorizontal + scrollbarWidth + endSafetyGap;
      const viewportWidth = Math.max(180, window.innerWidth - 16);
      const maxWidth = Math.min(viewportWidth, Math.max(180, availableWidth));
      // A flyout can opt into a content contract without changing every
      // submenu. Catálogos needs room for its longest visible label plus the
      // reserved scrollbar gutter; the configured floor is still capped by
      // the actual horizontal space available to this panel.
      const configuredMinWidth = Number.parseFloat(panel.dataset.flyoutMinWidth || '0');
      const desiredWidth = Math.max(requiredWidth, Number.isFinite(configuredMinWidth) ? configuredMinWidth : 0);
      const constrained = desiredWidth > maxWidth;
      panel.classList.toggle('bi-flyout-constrained', constrained);
      const width = Math.min(Math.ceil(desiredWidth), maxWidth);
      panel.style.width = `${width}px`;
      return width;
    };
    const positionFlyout = (button, panel) => {
      const buttonRect = button.getBoundingClientRect();
      const sidebarRight = nav.getBoundingClientRect().right;
      const preferredLeft = Math.max(sidebarRight, buttonRect.right);
      const availableWidth = window.innerWidth - preferredLeft - 8;
      sizeFlyout(panel, availableWidth);
      const left = Math.max(8, preferredLeft);
      panel.style.setProperty('--bi-flyout-left', `${left}px`);
      const topbar = nav.closest('.bi-body, .bi-legacy-body')?.querySelector('.bi-topbar, .bi-legacy-topbar');
      const safeTop = Math.max(8, topbar?.getBoundingClientRect().bottom + 8 || 8);
      const safeBottom = window.innerHeight - 8;
      const panelHeight = panel.offsetHeight;
      const spaceBelow = safeBottom - buttonRect.top;
      const spaceAbove = buttonRect.bottom - safeTop;
      let top = buttonRect.top;
      if (panelHeight > spaceBelow && panelHeight <= spaceAbove) top = buttonRect.bottom - panelHeight;
      else if (panelHeight > spaceBelow && panelHeight > spaceAbove) top = Math.max(safeTop, safeBottom - panelHeight);
      top = Math.max(safeTop, Math.min(top, safeBottom - 1));
      panel.style.setProperty('--bi-flyout-max-height', `${Math.max(8, safeBottom - top)}px`);
      panel.style.setProperty('--bi-flyout-top', `${top}px`);
      const active = panel.querySelector('.nav-item.active > .nav-link, .nav-item.active a[aria-current="page"]');
      if (!active) return;
      const panelRect = panel.getBoundingClientRect();
      const activeRect = active.getBoundingClientRect();
      if (activeRect.top < panelRect.top) panel.scrollTop -= panelRect.top - activeRect.top;
      else if (activeRect.bottom > panelRect.bottom) panel.scrollTop += activeRect.bottom - panelRect.bottom;
    };
    const openFlyout = button => {
      if (flyoutButton === button) { closeFlyouts(); return; }
      closeFlyouts();
      const panel = panelFor(button);
      if (!panel) return;
      panel.classList.add('bi-flyout-active');
      button.setAttribute('aria-expanded', 'true');
      flyoutButton = button;
      requestAnimationFrame(() => {
        requestAnimationFrame(() => {
          if (flyoutButton === button && panel.classList.contains('bi-flyout-active')) positionFlyout(button, panel);
        });
      });
    };
    const update = () => {
      body.classList.toggle(bodyCollapsed, isCompact());
      toggle.setAttribute('aria-expanded', String(isCompact() ? false : desktop.matches ? true : body.classList.contains(bodyOpen)));
      groups.forEach(button => {
        if (isCompact()) button.setAttribute('aria-expanded', button === flyoutButton ? 'true' : 'false');
        else if (expandedStates.has(button)) button.setAttribute('aria-expanded', expandedStates.get(button));
      });
      syncActiveSemantics();
      syncSidebarTooltips();
      window.requestAnimationFrame(ensureActiveVisible);
    };
    const closeDrawer = () => {
      body.classList.remove(bodyOpen);
      update();
    };
    toggle.addEventListener('click', () => {
      closeFlyouts();
      if (desktop.matches) {
        collapsed = !collapsed;
        storage(storageKey, collapsed);
        update();
      } else {
        body.classList.toggle(bodyOpen);
        update();
        if (body.classList.contains(bodyOpen)) nav.querySelector('a[href], .bi-nav-section')?.focus();
      }
    });
    backdrop?.addEventListener('click', closeDrawer);
    nav.addEventListener('click', event => {
      const section = event.target.closest('.bi-nav-section');
      if (section && isCompact()) {
        event.preventDefault();
        event.stopImmediatePropagation();
        openFlyout(section);
      } else if (section) {
        const willOpen = !panelFor(section)?.classList.contains('show');
        groups.forEach(other => expandedStates.set(other, other === section && willOpen ? 'true' : 'false'));
        groups.forEach(other => {
          if (other === section) return;
          const panel = panelFor(other);
          if (!panel?.classList.contains('show')) return;
          if (window.bootstrap?.Collapse) window.bootstrap.Collapse.getOrCreateInstance(panel, { toggle: false }).hide();
          else if (window.jQuery) window.jQuery(panel).collapse('hide');
        });
      }
      const link = event.target.closest('a[href]');
      if (link && isCompact()) closeFlyouts();
      if (link && !desktop.matches) closeDrawer();
    }, true);
    document.addEventListener('click', event => {
      if (flyoutButton && !nav.contains(event.target)) closeFlyouts();
    }, true);
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && flyoutButton) {
        const prior = flyoutButton;
        closeFlyouts();
        prior.focus();
      } else if (event.key === 'Escape' && body.classList.contains(bodyOpen)) {
        closeDrawer();
        toggle.focus();
      }
      if (event.key === 'Tab' && body.classList.contains(bodyOpen)) {
        const focusable = [...nav.querySelectorAll('a[href], button:not(:disabled)')].filter(el => el.offsetParent !== null);
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
      }
    });
    nav.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { if (!desktop.matches) closeDrawer(); }));
    let resizeFrame = null;
    window.addEventListener('resize', () => {
      if (!isCompact()) {
        closeFlyouts();
        update();
        return;
      }
      if (!flyoutButton) return;
      window.cancelAnimationFrame(resizeFrame);
      resizeFrame = window.requestAnimationFrame(() => {
        const panel = panelFor(flyoutButton);
        if (isCompact() && panel?.classList.contains('bi-flyout-active')) positionFlyout(flyoutButton, panel);
      });
    });
    desktop.addEventListener('change', () => { closeFlyouts(); closeDrawer(); collapsed = storage(storageKey); update(); });
    update();
    return { closeFlyouts, syncSidebarTooltips, ensureActiveVisible };
  };

  const inventory = setupSidebar({
    nav: document.querySelector('#accordionSidebar:not(.bi-legacy-sidebar)'),
    toggle: document.querySelector('#biNavToggle'),
    backdrop: document.querySelector('[data-bi-sidebar-backdrop]'),
    bodyCollapsed: 'bi-sidebar-collapsed', bodyOpen: 'bi-sidebar-open', storageKey: 'bi-sidebar-collapsed'
  });
  const legacy = setupSidebar({
    nav: document.querySelector('#accordionSidebar.bi-legacy-sidebar'),
    toggle: document.querySelector('#biLegacyNavToggle'),
    backdrop: document.querySelector('[data-bi-legacy-backdrop]'),
    bodyCollapsed: 'bi-legacy-collapsed', bodyOpen: 'bi-legacy-sidebar-open', storageKey: 'bi-legacy-sidebar-collapsed'
  });

  const standardIcons = {
    agregar: 'fa-plus', editar: 'fa-pen-to-square', eliminar: 'fa-trash-can', borrar: 'fa-trash-can',
    ver: 'fa-eye', buscar: 'fa-magnifying-glass', guardar: 'fa-floppy-disk', cancelar: 'fa-xmark',
    cerrar: 'fa-xmark', descargar: 'fa-download', imprimir: 'fa-print', filtrar: 'fa-filter',
    limpiar: 'fa-eraser', regresar: 'fa-arrow-left', configuracion: 'fa-gear', usuario: 'fa-user',
    inventario: 'fa-boxes-stacked', movimiento: 'fa-clock-rotate-left', resguardo: 'fa-file-signature', baja: 'fa-file-circle-minus',
    logout: 'fa-right-from-bracket'
  };
  const actionAliases = [
    [/\b(?:agregar|registrar|nuevo|nueva|crear)\b/i, 'agregar'],
    [/\b(?:editar|modificar)\b/i, 'editar'], [/\b(?:eliminar|borrar)\b/i, 'eliminar'],
    [/\b(?:ver|consultar|detalle|identificar)\b/i, 'ver'], [/\b(?:buscar|busqueda)\b/i, 'buscar'],
    [/\b(?:guardar|actualizar|capturar)\b/i, 'guardar'], [/\b(?:cancelar|cerrar|quitar)\b/i, 'cancelar'],
    [/\bdescargar\b/i, 'descargar'], [/\bimprimir\b/i, 'imprimir'], [/\bfiltrar\b/i, 'filtrar'],
    [/\blimpiar\b/i, 'limpiar'], [/\b(?:regresar|volver)\b/i, 'regresar'],
    [/\b(?:configuracion|ajustes)\b/i, 'configuracion'], [/\busuario\b/i, 'usuario'],
    [/\binventario\b/i, 'inventario'], [/\bmovimiento\b/i, 'movimiento'], [/\bresguardo\b/i, 'resguardo'], [/\bbaja\b/i, 'baja']
  ];
  const normalize = root => {
    const controls = root.matches?.('button, a.btn') ? [root] : [...(root.querySelectorAll?.('button, a.btn') || [])];
    controls.forEach(control => {
      // La vista de identificación necesita botones completos (texto + icono) con fondo visible.
      // El normalizador global convertiría estos controles en icon-only y los dejaría transparentes.
      if (control.closest('.bi-identify-view')) return;
      if (control.classList.contains('bi-nav-section') || control.matches('[role="tab"], .navbar-toggler, .bi-topbar-toggle, .bi-legacy-sidebar-toggle')) return;
      if (control.classList.contains('catalog-tree-toggle')) {
        control.setAttribute('title', control.getAttribute('aria-label') || 'Expandir sección');
        return;
      }
      if (control.classList.contains('close')) {
        control.setAttribute('title', control.getAttribute('aria-label') || 'Cerrar');
        return;
      }
      // Las acciones del oficio ya tienen una etiqueta textual y no deben
      // pasar por la heurística global que interpreta fa-xmark como "Cancelar".
      if (control.matches('.transfer-office-action, .transfer-office-reject-modal__action')) {
        control.classList.remove('bi-icon-action');
        control.querySelectorAll('span:not(.visually-hidden)').forEach(span => span.classList.remove('visually-hidden'));
        control.removeAttribute('data-bs-title');
        control.removeAttribute('data-bs-original-title');
        control.removeAttribute('data-original-title');
        if (control.classList.contains('transfer-office-reject-modal__confirm')) {
          control.setAttribute('aria-label', 'Rechazar oficio');
          control.setAttribute('title', 'Rechazar oficio');
        } else {
          control.removeAttribute('title');
        }
        return;
      }
      const visibleText = [...control.childNodes].filter(node => node.nodeType === Node.TEXT_NODE).map(node => node.textContent).join(' ').trim();
      const fullText = `${control.getAttribute('aria-label') || ''} ${control.getAttribute('title') || ''} ${control.textContent || ''}`.replace(/\s+/g, ' ').trim();
      const stateControl = control.classList.contains('bi-state-action') || /fa-user-(?:slash|check)|fa-toggle-(?:on|off)/.test(control.innerHTML) || /^(?:Desactivar|Inactivar|Activar)$/i.test(fullText);
      if (stateControl) {
        const current = /\bInactivo\b/i.test(fullText) || /\bActivar\b/i.test(fullText) && !/\b(?:Desactivar|Inactivar)\b/i.test(fullText)
          ? 'Inactivo'
          : (/\bActivo\b/i.test(fullText) || /\b(?:Desactivar|Inactivar)\b/i.test(fullText) || control.getAttribute('aria-checked') === 'true' ? 'Activo' : 'Inactivo');
        control.classList.add('bi-state-switch');
        control.setAttribute('role', 'switch');
        control.setAttribute('aria-checked', String(current === 'Activo'));
        control.setAttribute('aria-label', current);
        control.setAttribute('title', current);
        control.setAttribute('data-bs-title', current);
        if (!control.dataset.biSwitchKeyboardBound) {
          control.addEventListener('keydown', event => {
            if (event.key === ' ' && !control.hasAttribute('aria-readonly')) { event.preventDefault(); control.click(); }
          });
          control.dataset.biSwitchKeyboardBound = 'true';
        }
        control.querySelectorAll('i').forEach(icon => icon.remove());
        control.querySelectorAll('span:not(.visually-hidden)').forEach(span => span.classList.add('visually-hidden'));
        control.childNodes.forEach(node => { if (node.nodeType === Node.TEXT_NODE && node.textContent.trim()) node.textContent = ''; });
        return;
      }

      if (!control.matches('.btn, a.btn')) return;
      // Estas acciones tienen una etiqueta textual permanente. No deben pasar
      // por la heurística de acciones icon-only, que limpia nodos de texto.
      if (control.classList.contains('document-action-btn')) {
        control.classList.remove('bi-icon-action');
        const documentActionLabel = control.textContent.replace(/\s+/g, ' ').trim();
        if (documentActionLabel) {
          control.setAttribute('aria-label', control.getAttribute('aria-label') || documentActionLabel);
          control.removeAttribute('title');
          control.removeAttribute('data-bs-title');
          control.removeAttribute('data-bs-original-title');
        }
        control.classList.add('bi-action-with-label');
        return;
      }
      if (control.classList.contains('bi-button-label')) {
        const accessibleLabel = control.dataset.biLabel || control.getAttribute('aria-label') || control.textContent.trim();
        const tooltipLabel = control.getAttribute('title') || accessibleLabel;
        if (accessibleLabel) control.setAttribute('aria-label', accessibleLabel);
        if (tooltipLabel) {
          control.setAttribute('title', tooltipLabel);
          control.setAttribute('data-bs-title', tooltipLabel);
        }
        control.classList.add('bi-action-with-label');
        if (control.classList.contains('bi-no-tooltip')) {
          control.removeAttribute('title');
          control.removeAttribute('data-bs-title');
          control.removeAttribute('data-bs-original-title');
        }
        return;
      }
      const actionMatch = fullText.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
      const iconMatch = control.querySelector('i')?.className || '';
      const iconAliases = [
        [/fa-(?:plus|user-plus|circle-plus|folder-plus)/, 'agregar'], [/fa-(?:pen|pen-to-square|edit)/, 'editar'],
        [/fa-(?:trash|trash-can|delete)/, 'eliminar'], [/fa-eye/, 'ver'], [/fa-(?:magnifying-glass|search)/, 'buscar'],
        [/fa-(?:floppy-disk|save)/, 'guardar'], [/fa-(?:xmark|times|close)/, 'cancelar'], [/fa-download/, 'descargar'],
        [/fa-print/, 'imprimir'], [/fa-filter/, 'filtrar'], [/fa-eraser/, 'limpiar'], [/fa-arrow-left/, 'regresar'],
        [/fa-(?:gear|sliders)/, 'configuracion'], [/fa-users?\b/, 'usuario'], [/fa-(?:boxes-stacked|laptop|box)/, 'inventario'],
        [/fa-clock-rotate-left/, 'movimiento'], [/fa-file-signature/, 'resguardo'], [/fa-file-circle-minus/, 'baja']
      ];
      const action = /\bcerrar\s+sesion\b/i.test(actionMatch) ? 'logout'
        : actionAliases.find(([pattern]) => pattern.test(actionMatch))?.[1]
        || iconAliases.find(([pattern]) => pattern.test(iconMatch))?.[1];
      const currentLabel = control.getAttribute('aria-label') || control.getAttribute('title') || (visibleText || fullText);
      const label = action ? ({ agregar: 'Agregar', editar: 'Editar', eliminar: 'Eliminar', ver: 'Ver', buscar: 'Buscar', guardar: 'Guardar', cancelar: 'Cancelar', descargar: 'Descargar', imprimir: 'Imprimir', filtrar: 'Filtrar', limpiar: 'Limpiar filtros', regresar: 'Regresar', configuracion: 'Configuración', usuario: 'Usuarios', inventario: 'Inventario', movimiento: 'Movimientos', resguardo: 'Resguardos', baja: 'Bajas', logout: 'Cerrar sesión' }[action]) : currentLabel;
      if (label) {
        control.setAttribute('aria-label', label);
        control.setAttribute('title', label);
        control.setAttribute('data-bs-title', label);
      } else {
        control.setAttribute('aria-label', 'Acción');
        control.setAttribute('title', 'Acción');
        control.setAttribute('data-bs-title', 'Acción');
      }
      if (action) {
        let icon = control.querySelector('i');
        if (!icon) { icon = document.createElement('i'); control.prepend(icon); }
        icon.className = `fa-solid ${standardIcons[action]}`;
        icon.setAttribute('aria-hidden', 'true');
      }
      if (control.classList.contains('bi-no-tooltip')) {
        control.removeAttribute('title');
        control.removeAttribute('data-bs-title');
        control.removeAttribute('data-bs-original-title');
      }
      control.classList.add('bi-icon-action');
      control.querySelectorAll('span:not(.visually-hidden)').forEach(span => span.classList.add('visually-hidden'));
      control.childNodes.forEach(node => { if (node.nodeType === Node.TEXT_NODE && node.textContent.trim()) node.textContent = ''; });
    });
    if (window.bootstrap?.Tooltip) {
      root.querySelectorAll?.('[data-bi-context-help], .bi-identify-help, .transfer-help, .transfer-state-help')?.forEach(el => {
        const text = el.getAttribute('data-bs-title') || el.getAttribute('title');
        if (text && !el.getAttribute('data-bs-title')) el.setAttribute('data-bs-title', text);
        if (!el.getAttribute('data-bs-toggle')) el.setAttribute('data-bs-toggle', 'tooltip');
        const isInfo = el.classList.contains('transfer-state-help--document') || (el.classList.contains('transfer-state-help') && !el.classList.contains('transfer-state-help--evidence'));
        el.classList.add('bi-context-help', isInfo ? 'bi-context-help--info' : 'bi-context-help--question');
        if (!el.querySelector('i')) {
          const icon = document.createElement('i');
          icon.className = `fa-solid ${isInfo ? 'fa-circle-info' : 'fa-circle-question'}`;
          icon.setAttribute('aria-hidden', 'true');
          el.textContent = '';
          el.appendChild(icon);
        }
        bootstrap.Tooltip.getOrCreateInstance(el, {
          trigger: 'hover focus click',
          container: 'body',
          boundary: 'viewport'
        });
      });
      root.querySelectorAll?.('[title]:not([data-bs-toggle="popover"]):not([data-bs-toggle="dropdown"]), [data-bs-toggle="tooltip"]:not([data-bs-toggle="popover"]):not([data-bs-toggle="dropdown"])')?.forEach(el => {
      if (el.closest('#accordionSidebar, .bi-sidebar')) return;
      bootstrap.Tooltip.getOrCreateInstance(el, { trigger: 'hover focus' });
      });
    }
  };
  normalize(document);
  inventory?.syncSidebarTooltips();
  legacy?.syncSidebarTooltips();
  inventory?.ensureActiveVisible();
  legacy?.ensureActiveVisible();
  new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(node => { if (node.nodeType === Node.ELEMENT_NODE) normalize(node); })))
    .observe(document.body, { childList: true, subtree: true });
})();
