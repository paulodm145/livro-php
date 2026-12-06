import { chromium } from 'playwright-core';
const browser = await chromium.launch({ executablePath: '/usr/bin/google-chrome', args: ['--no-sandbox'] });
const page = await browser.newPage({ locale: 'pt-BR', deviceScaleFactor: 2, viewport: { width: 1280, height: 760 } });
const t = (s) => page.getByText(s, { exact: true }).first();
await page.goto('http://localhost:5050/login');
await page.fill('input[name=email]', 'admin@exemplo.com');
await page.fill('input[name=password]', 'admin123');
await page.keyboard.press('Enter');
await page.waitForTimeout(6000);
if (!(await t('Livro PHP').isVisible())) { await t('Servers').dblclick(); await page.waitForTimeout(1500); }
await page.screenshot({ path: '/tmp/pga2.png' });
await page.waitForTimeout(2500);
await page.keyboard.type('livro123');
await page.keyboard.press('Enter');
await page.waitForTimeout(4000);
for (const n of ['Databases', 'livro']) {
  if (!(await t(n).isVisible())) { console.log('sem', n); continue; }
}
await page.screenshot({ path: '/tmp/pga3.png' });
await t('livro').click();
await page.waitForTimeout(1000);
await page.keyboard.press('Alt+Shift+Q');
await page.waitForTimeout(7000);
await page.keyboard.type("SELECT p.titulo, u.nome AS autor, p.status\nFROM posts p\nJOIN usuarios u ON u.id = p.autor_id\nORDER BY p.id;");
await page.keyboard.press('F5');
await page.waitForTimeout(4000);
await page.screenshot({ path: '/tmp/pga4.png' });
await browser.close();
