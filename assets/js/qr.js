(() => {
  const escapeHtml = value => String(value ?? '').replace(/[&<>'"]/g, character => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
  }[character]));

  const printQr = image => {
    if (!image?.src) return;
    const modal = image.closest('.modal');
    const title = modal?.querySelector('.qr-value')?.textContent?.trim() || '';
    const inventory = modal?.querySelector('[data-list-inventory], .modal-body small')?.textContent?.trim() || '';
    const printWindow = window.open('', '_blank', 'width=500,height=650');
    if (!printWindow) {
      window.alert('Permite las ventanas emergentes para imprimir el código QR.');
      return;
    }
    printWindow.document.write(`<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Código QR</title><style>@page{margin:1cm}html,body{margin:0;background:#fff;color:#161a1d;font-family:Arial,sans-serif}body{display:flex;justify-content:flex-start;align-items:center;flex-direction:column;padding-top:1cm;text-align:center}.qr{display:block;width:5cm;height:5cm;object-fit:contain}.value{margin-top:.3cm;font-weight:700;font-size:11pt}.inventory{margin-top:.12cm;color:#697177;font-size:9pt}</style></head><body><img class="qr" src="${escapeHtml(image.currentSrc || image.src)}" alt="Código QR"><div class="value">${escapeHtml(title)}</div><div class="inventory">${escapeHtml(inventory)}</div></body></html>`);
    printWindow.document.close();
    printWindow.addEventListener('load', () => {
      printWindow.focus();
      printWindow.print();
      printWindow.addEventListener('afterprint', () => printWindow.close(), { once: true });
    }, { once: true });
  };

  document.addEventListener('show.bs.modal', event => {
    if (event.target.id !== 'codigoQrListadoModal') return;
    const trigger = event.relatedTarget;
    const image = event.target.querySelector('[data-list-qr]');
    const output = event.target.querySelector('[data-list-qr-value]');
    const inventoryOutput = event.target.querySelector('[data-list-inventory]');
    const url = trigger?.dataset.qrUrl || '';
    if (image) {
      image.src = url;
      image.alt = 'Código QR de la clave interna del bien';
    }
    if (output) output.textContent = trigger?.dataset.qrValue || '';
    if (inventoryOutput) inventoryOutput.textContent = trigger?.dataset.inventory ? `Número de inventario de Control Interno: ${trigger.dataset.inventory}` : '';
    if (image && url) {
      image.onload = () => {
        if (!image.naturalWidth) image.alt = 'No fue posible cargar el código QR';
      };
    }
  });
  document.querySelectorAll('[data-download-qr]').forEach(button => {
    button.title = 'Descargar código QR en PNG';
    button.setAttribute('aria-label', 'Descargar código QR en PNG');
  });
  document.addEventListener('click', async event => {
    const printButton = event.target.closest('[data-print-qr]');
    const downloadButton = event.target.closest('[data-download-qr]');
    if (!printButton && !downloadButton) return;
    const modal = (printButton || downloadButton).closest('.modal');
    const image = modal?.querySelector('.bi-qr-image');

    if (printButton) {
      if (image && !image.complete) {
        try { await image.decode(); } catch (error) { /* La vista de impresión validará la imagen. */ }
      }
      printQr(image);
      return;
    }

    if (!image?.src) return;
    const value = modal.querySelector('.qr-value')?.textContent?.trim() || 'codigo-qr';
    const filename = value.replace(/[^a-z0-9_-]+/gi, '-').replace(/^-+|-+$/g, '').toLowerCase() || 'codigo-qr';
    try {
      const response = await fetch(image.currentSrc || image.src, { credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) throw new Error(`HTTP_${response.status}`);
      const svgBlob = await response.blob();
      const svgUrl = URL.createObjectURL(svgBlob);
      const svgImage = new Image();
      svgImage.src = svgUrl;
      await new Promise((resolve, reject) => {
        svgImage.onload = resolve;
        svgImage.onerror = reject;
      });
      const canvas = document.createElement('canvas');
      const size = 2048;
      canvas.width = size;
      canvas.height = size;
      const context = canvas.getContext('2d');
      context.fillStyle = '#fff';
      context.fillRect(0, 0, size, size);
      context.imageSmoothingEnabled = false;
      context.drawImage(svgImage, 0, 0, size, size);
      URL.revokeObjectURL(svgUrl);
      const blob = await new Promise((resolve, reject) => canvas.toBlob(result => result ? resolve(result) : reject(new Error('PNG_NOT_CREATED')), 'image/png'));
      const objectUrl = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = objectUrl;
      link.download = `${filename}.png`;
      document.body.append(link);
      link.click();
      link.remove();
      window.setTimeout(() => URL.revokeObjectURL(objectUrl), 1000);
    } catch (error) {
      console.error('Descarga del código QR', error);
      window.alert('No fue posible descargar el código QR. Intenta nuevamente.');
    }
  });
})();
