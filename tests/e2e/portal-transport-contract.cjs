// Run against the isolated HGT016 lab: node tests/e2e/portal-transport-contract.cjs
const assert = require('node:assert/strict');
const { test } = require('node:test');
const { request } = require('playwright');

const base = (process.env.MAPOS_LAB_URL || 'http://127.0.0.1:8234').replace(/\/$/, '');
const token = 'synthetic-token-not-a-real-capability';

test('legacy aggregate token paths are gone without exposing the token', async () => {
  const context = await request.newContext({ maxRedirects: 0 });
  try {
    for (const suffix of [`index/${token}`, `os/${token}/1`, `anexo/${token}/1/1`, `miniatura/${token}/1/1`, `imagem/${token}/1/1`, `video/${token}/1/1`]) {
      const response = await context.get(`${base}/index.php/publico_cliente/${suffix}`);
      assert.equal(response.status(), 410, suffix.split('/')[0]);
      assert.equal(response.headers().location, undefined);
      assert.equal((await response.text()).includes(token), false);
    }
  } finally {
    await context.dispose();
  }
});
