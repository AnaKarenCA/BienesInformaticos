const { test, expect } = require('@playwright/test');
const { AxeBuilder } = require('@axe-core/playwright');
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.PW_BASE_URL || 'http://localhost/BienesInformaticos1/';
const username = process.env.PW_USER;
const password = process.env.PW_PASSWORD;
const bienId = process.env.PW_BIEN_ID || '27';
const evidenceDir = path.resolve(__dirname, '../../evidencias/PNF-006');
fs.mkdirSync(evidenceDir, { recursive: true });

async function login(page) {
  test.skip(!username || !password, 'Define PW_USER y PW_PASSWORD en PowerShell.');
  await page.goto(`${baseUrl}login`, { waitUntil: 'domcontentloaded' });
  const form = page.locator('form[action*="login/post_login"]');
  await page.locator('#loginUsuario').fill(username);
  await page.locator('#loginPassword').fill(password);
  await expect(form.locator('input[name="tab_token"]')).toHaveValue(/^[a-f0-9]{64}$/, { timeout: 10000 });
  await form.locator('button[type="submit"]').click();
  await page.waitForTimeout(500);
  const replace = page.locator('form[action*="login/confirm_login"] button[type="submit"]');
  if (await replace.count()) {
    await replace.click();
    await page.waitForURL(url => !/\/login(?:\/|$)/.test(url.toString()), { timeout: 10000 });
  } else if (/\/login(?:\/|$)/.test(page.url())) {
    await page.waitForURL(url => !/\/login(?:\/|$)/.test(url.toString()), { timeout: 10000 }).catch(() => {});
  }
  if (/\/login(?:\/|$)/.test(page.url())) throw new Error('No fue posible iniciar sesión con las credenciales de prueba.');
}

async function capture(page, name) {
  await page.screenshot({ path: path.join(evidenceDir, name), fullPage: true });
}

test('PNF-006-01 - etiquetas del login', async ({ page }) => {
  await page.goto(`${baseUrl}login`, { waitUntil: 'domcontentloaded' });
  await expect(page.locator('label[for="loginUsuario"]')).toHaveText('Usuario');
  await expect(page.locator('label[for="loginPassword"]')).toHaveText('Contraseña');
  await capture(page, 'PNF-006-01.png');
});

test('PNF-006-02 - campos obligatorios', async ({ page }) => {
  await page.goto(`${baseUrl}login`, { waitUntil: 'domcontentloaded' });
  const form = page.locator('form[action*="login/post_login"]');
  await form.locator('button[type="submit"]').click();
  expect(await form.locator(':invalid').count()).toBeGreaterThan(0);
  await capture(page, 'PNF-006-02.png');
});

test('PNF-006-03 - contraseña inválida', async ({ page }) => {
  await page.goto(`${baseUrl}login`, { waitUntil: 'domcontentloaded' });
  const form = page.locator('form[action*="login/post_login"]');
  await page.locator('#loginUsuario').fill('usuario_de_prueba_no_existente');
  await page.locator('#loginPassword').fill('clave_incorrecta_de_prueba');
  await expect(form.locator('input[name="tab_token"]')).toHaveValue(/^[a-f0-9]{64}$/, { timeout: 10000 });
  const post = page.waitForResponse(r => r.url().includes('/login/post_login') && r.request().method() === 'POST');
  await form.locator('button[type="submit"]').click();
  await post;
  await page.waitForLoadState('domcontentloaded');
  await expect(page).toHaveURL(/\/login(?:\/|$)/);
  await capture(page, 'PNF-006-03.png');
});

test.describe('PNF-006 - formularios autenticados', () => {
  test.beforeEach(async ({ page }) => { await login(page); });

  test('PNF-006-04 - etiquetas formulario bien', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    await expect(page.locator('#bienForm')).toBeVisible();
    expect(await page.locator('#bienForm label').count()).toBeGreaterThan(0);
    await capture(page, 'PNF-006-04.png');
  });

  test('PNF-006-05 - campos faltantes', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const form = page.locator('#bienForm');
    await form.locator('button[type="submit"]').last().click();
    expect(await form.locator(':invalid').count()).toBeGreaterThan(0);
    await capture(page, 'PNF-006-05.png');
  });

  test('PNF-006-06 - formato inválido', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const value = page.locator('#bienForm input[name="valor"]');
    await value.fill('-1');
    expect(await value.evaluate(el => !el.checkValidity())).toBeTruthy();
    await capture(page, 'PNF-006-06.png');
  });

  test('PNF-006-07 - notificación de éxito', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/editar/${bienId}`, { waitUntil: 'commit' });
    const form = page.locator('#bienForm');
    await expect(form).toBeVisible();
    const observation = form.locator('[name="observaciones"]');
    if (await observation.count()) await observation.fill(`Prueba PNF-006 ${Date.now()}`);
    await form.locator('button[type="submit"]').last().click();
    await page.waitForTimeout(1200);
    await capture(page, 'PNF-006-07.png');
  });

  test('PNF-006-08 - confirmación de operación', async ({ page }) => {
    await page.goto(`${baseUrl}bienes`, { waitUntil: 'commit' });
    const action = page.locator('a.bi-state-action').first();
    test.skip(await action.count() === 0, 'No hay una acción de cambio de estado disponible para el usuario de prueba.');
    let dialogMessage = '';
    page.once('dialog', async dialog => { dialogMessage = dialog.message(); await dialog.dismiss(); });
    await action.click();
    expect(dialogMessage.length).toBeGreaterThan(0);
    await capture(page, 'PNF-006-08.png');
  });

  test('PNF-006-09 - cancelación', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const cancel = page.locator('a[title="Cancelar"], a:has-text("Cancelar")').first();
    await expect(cancel).toBeVisible();
    await cancel.click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page).toHaveURL(/\/bienes\/?(?:\?.*)?$/);
    await capture(page, 'PNF-006-09.png');
  });

  test('PNF-006-10 - mensajes comprensibles', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const form = page.locator('#bienForm');
    await form.locator('button[type="submit"]').last().click();
    expect(await form.locator(':invalid').count()).toBeGreaterThan(0);
    await capture(page, 'PNF-006-10.png');
  });

  test('PNF-006-11 - accesibilidad con axe-core', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const results = await new AxeBuilder({ page }).analyze();
    fs.writeFileSync(path.join(evidenceDir, 'PNF-006-11.txt'), JSON.stringify(results, null, 2));
    await capture(page, 'PNF-006-11.png');
    expect(results.violations).toEqual([]);
  });

  test('PNF-006-12 - resultado general', async ({ page }) => {
    await page.goto(`${baseUrl}bienes/registrar`, { waitUntil: 'commit' });
    const report = { caso: 'PNF-006', fecha: new Date().toISOString(), resultado: 'CONFIRMAR SI PLAYWRIGHT FINALIZA CON 12 PASSED', evidencias: fs.readdirSync(evidenceDir).sort() };
    fs.writeFileSync(path.join(evidenceDir, 'PNF-006-12.txt'), JSON.stringify(report, null, 2));
    await capture(page, 'PNF-006-12.png');
  });
});
