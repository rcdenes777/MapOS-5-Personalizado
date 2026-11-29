// Segurança do transporte agregado: isolamento por cliente, revogação,
// rotação e expiração invalidam o cookie imediatamente, inclusive mídia.
// Laboratório sintético. Requer os tokens descartáveis em MAPOS_PORTAL_TOKEN_A/B.
const assert = require('node:assert/strict');
const cp = require('node:child_process');
const fs = require('node:fs');
const { test } = require('node:test');
const { chromium, request } = require('playwright');

const base = (process.env.MAPOS_LAB_URL || 'http://127.0.0.1:8234').replace(/\/$/, '');
const portal = `${base}/index.php/publico_cliente`;
const db = process.env.MAPOS_LAB_DB || 'mapos-hgt016-lab-db';
const php = process.env.MAPOS_LAB_PHP || 'mapos-hgt016-lab-php';
const tokenA = process.env.MAPOS_PORTAL_TOKEN_A || '';
const tokenB = process.env.MAPOS_PORTAL_TOKEN_B || '';
const clientA = process.env.MAPOS_PORTAL_CLIENT_A || '1';
const clientB = process.env.MAPOS_PORTAL_CLIENT_B || '7';

function sql(query) {
  cp.execFileSync('docker', ['exec', db, 'sh', '-lc', `mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -N mapos_hgt016_lab -e "${query}"`], { stdio: 'ignore' });
}
function regenerate(cliente) {
  const dir = process.env.MAPOS_PORTAL_TOKEN_DIR || '/home/dragonblue/.hermes/profiles/supervisor/cache/scratch/hgt016-lab.vA3TLs';
  cp.execFileSync('docker', ['exec', php, 'php', '/lab/make-portal-link-arg.php', String(cliente), '1'], { stdio: 'ignore' });
  return fs.readFileSync(`${dir}/portal-link-token-${cliente}.txt`, 'utf8').trim();
}
async function session(token) {
  const context = await request.newContext({ maxRedirects: 0 });
  const bootstrap = await context.get(`${portal}/`);
  const html = await bootstrap.text();
  const name = (html.match(/name="([^"]+)" value="[a-f0-9]+"/) || [])[1];
  const value = (html.match(/name="[^"]+" value="([a-f0-9]+)"/) || [])[1];
  const response = await context.post(`${portal}/sessao`, { form: { [name]: value, token } });
  assert.equal(response.status(), 303);
  return context;
}

test('same browser switching A -> B shows B, and an invalid fragment never falls back to A', async () => {
  assert.match(tokenA, /^[a-f0-9]{64}$/);
  assert.match(tokenB, /^[a-f0-9]{64}$/);
  const browser = await chromium.launch({ headless: true });
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const leaked = [];
    page.on('request', (req) => {
      if (req.url().includes(tokenA) || req.url().includes(tokenB)) leaked.push(req.url());
    });
    const open = async (token) => {
      await page.goto(`${portal}/#${token}`);
      await page.waitForURL('**/publico_cliente/painel');
      return page.locator('body').innerText();
    };

    assert.match(await open(tokenA), /OS #1\b/);
    assert.equal(page.url().includes('#'), false, 'fragment must be cleared after exchange');
    let text = await open(tokenB);
    assert.match(text, /OS #9\b/);
    assert.doesNotMatch(text, /OS #1\b/);

    await page.goto(`${portal}/#${'a'.repeat(64)}`);
    await page.waitForLoadState('load');
    text = await page.locator('body').innerText();
    assert.doesNotMatch(text, /OS #1\b|OS #9\b/, 'invalid link must not display a previous session');
    assert.match(text, /indisponível|inválido/i);
    assert.equal(page.url().includes('/painel'), false);

    await page.goto(`${portal}/`);
    await page.waitForURL('**/publico_cliente/painel');
    assert.match(await page.locator('body').innerText(), /OS #9\b/, 'clean root keeps the current session');

    assert.match(await open(tokenA), /OS #1\b/);
    assert.deepEqual(leaked, [], 'bearer must never appear in a request URL');
  } finally {
    await browser.close();
  }
});

test('cross-client isolation, revocation, rotation and expiry close the cookie immediately', async () => {
  assert.match(tokenA, /^[a-f0-9]{64}$/);
  assert.match(tokenB, /^[a-f0-9]{64}$/);
  const a = await session(tokenA);
  const b = await session(tokenB);
  try {
    const listA = await (await a.get(`${portal}/painel`)).text();
    const listB = await (await b.get(`${portal}/painel`)).text();
    assert.match(listA, /OS #1\b/);
    assert.doesNotMatch(listA, /OS #9\b/);
    assert.match(listB, /OS #9\b/);
    assert.doesNotMatch(listB, /OS #1\b/);
    assert.equal((await a.get(`${portal}/os/9`)).status(), 404);
    assert.equal((await b.get(`${portal}/os/1`)).status(), 404);
    assert.equal((await b.get(`${portal}/anexo/1/1`)).status(), 404);
    assert.equal((await a.get(`${portal}/anexo/1/1`)).status(), 200);

    sql(`UPDATE trifase_cliente_publico_links SET token_hash=NULL, token_cifrado=NULL, expira_em=NULL WHERE cliente_id=${clientA}`);
    assert.equal((await a.get(`${portal}/painel`)).status(), 410);
    assert.equal((await a.get(`${portal}/anexo/1/1`)).status(), 410);
    assert.equal((await b.get(`${portal}/painel`)).status(), 200);

    const rotated = regenerate(clientA);
    assert.equal((await a.get(`${portal}/painel`)).status(), 410, 'old cookie dies on rotation');
    const next = await session(rotated);
    assert.equal((await next.get(`${portal}/painel`)).status(), 200);
    sql(`UPDATE trifase_cliente_publico_links SET expira_em=1 WHERE cliente_id=${clientA}`);
    assert.equal((await next.get(`${portal}/painel`)).status(), 410);
    assert.equal((await next.get(`${portal}/anexo/1/1`)).status(), 410);
    await next.dispose();
  } finally {
    regenerate(clientA);
    await a.dispose();
    await b.dispose();
  }
});
