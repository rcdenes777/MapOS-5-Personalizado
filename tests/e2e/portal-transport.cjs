// Contrato de transporte do link agregado: fragmento -> troca -> cookie escopado.
// Requer laboratório sintético e MAPOS_PORTAL_TOKEN (token descartável).
const assert = require('node:assert/strict');
const { test } = require('node:test');
const { chromium, request } = require('playwright');

const base = (process.env.MAPOS_LAB_URL || 'http://127.0.0.1:8234').replace(/\/$/, '');
const token = process.env.MAPOS_PORTAL_TOKEN || '';
const portal = `${base}/index.php/publico_cliente`;

test('agregate link exchanges fragment for a scoped cookie and never leaks the token', async () => {
  assert.match(token, /^[a-f0-9]{64}$/);
  const browser = await chromium.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    await page.goto(`${portal}/#${token}`);
    await page.waitForURL('**/publico_cliente/painel');
    assert.equal(page.url().includes(token), false, 'token must not survive in the address bar');
    const cookie = (await context.cookies()).find((item) => item.name === 'portal_cliente_sessao');
    assert.ok(cookie, 'scoped session cookie must exist');
    assert.equal(cookie.httpOnly, true);
    assert.equal(cookie.sameSite, 'Lax');
    assert.match(cookie.path, /publico_cliente/);
    assert.equal((await page.locator('body').innerText()).length > 0, true);

    const legacy = await context.request.get(`${portal}/index/${token}`);
    assert.equal(legacy.status(), 410, 'old aggregate path is gone');
    assert.equal((await legacy.text()).includes(token), false, 'legacy response must not echo the token');

    const withoutCsrf = await context.request.post(`${portal}/sessao`, { form: { token } });
    assert.equal(withoutCsrf.status(), 403, 'exchange without CSRF is rejected');

    const tampered = (await context.cookies()).find((item) => item.name === 'portal_cliente_sessao');
    await context.addCookies([{ ...tampered, value: tampered.value.slice(0, -2) + 'aa' }]);
    assert.equal((await context.request.get(`${portal}/painel`)).status(), 410, 'tampered cookie is rejected');
  } finally {
    await browser.close();
  }
});
