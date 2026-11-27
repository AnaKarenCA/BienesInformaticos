const { test, expect } = require('@playwright/test');
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.PW_BASE_URL || 'http://localhost/BienesInformaticos1/';
const evidenceDir = path.resolve(__dirname, '../../evidencias/PNF-005');
fs.mkdirSync(evidenceDir, { recursive: true });

const viewports = [
  { name: 'escritorio', width: 1440, height: 900 },
  { name: 'tableta', width: 768, height: 1024 },
  { name: 'movil', width: 390, height: 844 },
];

for (const device of viewports) {
  test(`PNF-005 - ${device.name}`, async ({ page }) => {
    await page.setViewportSize({ width: device.width, height: device.height });
    const response = await page.goto(`${baseUrl}login`, { waitUntil: 'networkidle' });

    expect(response && response.ok()).toBeTruthy();
    await expect(page.locator('#loginPanel')).toBeVisible();

    const overflow = await page.evaluate(() =>
      document.documentElement.scrollWidth > window.innerWidth + 1
    );
    expect(overflow).toBeFalsy();

    await page.screenshot({
      path: path.join(evidenceDir, `PNF-005-${device.name}.png`),
      fullPage: true,
    });
  });
}
