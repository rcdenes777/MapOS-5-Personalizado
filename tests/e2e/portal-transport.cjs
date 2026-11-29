// Contrato de transporte do link agregado: fragmento -> troca -> cookie escopado.
// Requer laboratório sintético e MAPOS_PORTAL_TOKEN (token descartável).
const assert = require('node:assert/strict');
const { test } = require('node:test');
const { chromium, request } = require('playwright');

const base = (process.env.MAPOS_LAB_URL || 'http://127.0.0.1:8234').replace(/\/$/, '');
const token = process.env.MAPOS_PORTAL_TOKEN || '';
const portal = `${base}/index.php/publico_cliente`;

test('aggregate link exchanges the fragment for a scoped cookie and closes read methods', async () => {
  assert.match(token, /^[a-f0-9]{64}$/);
  const browser = await chromium.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const page = await context.newPage();

    const bootstrap = await context.request.get(`${portal}/`);
    const html = await bootstrap.text();
    const csrfName = (html.match(/name="([^"]+)" value="[a-f0-9]+"/) || [])[1];
    const csrfValue = (html.match(/name="[^"]+" value="([a-f0-9]+)"/) || [])[1];
    assert.ok(csrfName && csrfValue, 'bootstrap must carry a CSRF field');

    await page.goto(`${portal}/#${token}`);
    await page.waitForURL('**/publico_cliente/painel');
    assert.equal(page.url().includes(token), false, 'token must not survive in the address bar');
    const session = (await context.cookies()).find((item) => item.name === 'portal_cliente_sessao');
    assert.ok(session, 'scoped session cookie must exist');
    assert.equal(session.httpOnly, true);
    assert.equal(session.sameSite, 'Lax');
    assert.match(session.path, /publico_cliente/);

    // CSRF double-submit: the cookie value is the field value, never HttpOnly.
    const csrfCookie = (await context.cookies()).find((item) => item.name === 'MAPOS_COOKIE')
      || (await context.cookies()).find((item) => item.value === csrfValue);
    assert.ok(csrfCookie, 'CSRF cookie must exist');
    assert.equal((await context.request.post(`${portal}/painel`, { form: { [csrfName]: csrfCookie.value } })).status(), 404, 'POST on a read route is rejected');
    assert.equal((await context.request.put(`${portal}/painel`, { data: {} })).status(), 404, 'PUT on a read route is rejected');
    assert.equal((await context.request.get(`${portal}/sessao`)).status(), 404, 'exchange is POST only');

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

test('exchange redirects to the configured public origin with a clean absolute URL', async () => {
  assert.match(token, /^[a-f0-9]{64}$/);
  const context = await request.newContext({ maxRedirects: 0 });
  try {
    const bootstrap = await context.get(`${portal}/`);
    assert.equal(bootstrap.status(), 200);
    const html = await bootstrap.text();
    const csrfName = (html.match(/name="([^"]+)" value="[a-f0-9]+"/) || [])[1];
    const csrfValue = (html.match(/name="[^"]+" value="([a-f0-9]+)"/) || [])[1];
    const response = await context.post(`${portal}/sessao`, { form: { [csrfName]: csrfValue, token } });
    assert.equal(response.status(), 303);
    const location = response.headers().location || '';
    assert.equal(location, `${portal}/painel`);
    assert.equal(location.includes(token), false);
  } finally {
    await context.dispose();
  }
});
