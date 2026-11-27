const { test, expect } = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.PW_BASE_URL || 'http://localhost/BienesInformaticos1/';
const username = process.env.PW_USER;
const password = process.env.PW_PASSWORD;
const bienId = process.env.PW_BIEN_ID || '1';
const evidenceDir = path.resolve(__dirname, '../../evidencias/PNF-005');
fs.mkdirSync(evidenceDir, { recursive: true });

test.beforeEach(async ({ page }) => {
  test.skip(!username || !password, 'Define PW_USER y PW_PASSWORD en PowerShell.');
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(`${baseUrl}login`, { waitUntil: 'networkidle' });
  await page.locator('#loginUsuario').fill(username);
  await page.locator('#loginPassword').fill(password);
  const loginForm = page.locator('form[action*="login/post_login"]');
  // loginView.twig reclama una pestaña mediante AJAX y agrega tab_token al
  // formulario antes de permitir el envío. Esperarlo evita que Playwright
  // pulse mientras la promesa de claimTab aún está pendiente.
  await expect(loginForm.locator('input[name="tab_token"]')).toHaveValue(/^[a-f0-9]{64}$/,
    { timeout: 10000 });
  await loginForm.locator('button[type="submit"]').click();
  // El formulario se envía mediante HTMLFormElement.submit() después de una
  // promesa AJAX; esperar sólo networkidle puede resolver antes del redirect.
  await page.waitForTimeout(500);
  await page.waitForLoadState('networkidle');

  // La aplicación puede detectar una sesión persistente anterior y mostrar
  // una confirmación para cerrarla. En una prueba aislada es seguro aceptar
  // esa sustitución de sesión.
  const replaceSession = page.locator('form[action*="login/confirm_login"] button[type="submit"]');
  if (await replaceSession.count()) {
    await replaceSession.click();
    await page.waitForURL(url => !/\/login(?:\/|$)/.test(url.toString()), { timeout: 10000 });
    await page.waitForLoadState('networkidle');
  } else if (/\/login(?:\/|$)/.test(page.url())) {
    await page.waitForURL(url => !/\/login(?:\/|$)/.test(url.toString()), { timeout: 10000 }).catch(() => {});
  }

  if (/\/login(?:\/|$)/.test(page.url())) {
    const bodyText = (await page.locator('body').innerText()).replace(/\s+/g, ' ').trim();
    throw new Error(`El inicio de sesión no fue aceptado. Mensaje mostrado: ${bodyText.slice(0, 300)}`);
  }
  await expect(page).not.toHaveURL(/\/login(?:\/|$)/);
});

async function capture(page, filename, width, height) {
  await page.setViewportSize({ width, height });
  // El viewport puede cambiarse sin recargar; así evitamos bloquear la prueba
  // en páginas que mantienen peticiones AJAX abiertas.
  await page.waitForTimeout(500);
  const overflow = await page.evaluate(() =>
    document.documentElement.scrollWidth > window.innerWidth + 1
  );
  expect(overflow).toBeFalsy();
  await page.screenshot({ path: path.join(evidenceDir, filename), fullPage: true });
}

test('PNF-005-02 - panel principal escritorio', async ({ page }) => {
  await page.goto(`${baseUrl}inicio`, { waitUntil: 'commit' });
  await capture(page, 'PNF-005-02-panel-escritorio.png', 1440, 900);
});

test('PNF-005-03 - inventario tableta', async ({ page }) => {
  await page.goto(`${baseUrl}bienes`, { waitUntil: 'commit' });
  await capture(page, 'PNF-005-03-inventario-tableta.png', 768, 1024);
});

test('PNF-005-04 - detalle tableta', async ({ page }) => {
  await page.goto(`${baseUrl}bienes/detalle/${bienId}`, { waitUntil: 'commit' });
  await capture(page, 'PNF-005-04-detalle-tableta.png', 768, 1024);
});

test('PNF-005-05 - inventario movil', async ({ page }) => {
  await page.goto(`${baseUrl}bienes`, { waitUntil: 'commit' });
  await capture(page, 'PNF-005-05-inventario-movil.png', 390, 844);
});

test('PNF-005-06 - menu movil', async ({ page }) => {
  await page.goto(`${baseUrl}bienes`, { waitUntil: 'commit' });
  await page.setViewportSize({ width: 390, height: 844 });
  const toggle = page.locator('#biNavToggle');
  await expect(toggle).toBeVisible();
  await toggle.click();
  await page.screenshot({ path: path.join(evidenceDir, 'PNF-005-06-menu-movil.png'), fullPage: true });
});

test('PNF-005-07 - formulario movil', async ({ page }) => {
  await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
  await capture(page, 'PNF-005-07-formulario-movil.png', 390, 844);
});
