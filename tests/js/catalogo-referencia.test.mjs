import { test } from 'node:test';
import assert from 'node:assert/strict';

import { CAMPOS_DADOS, CAMPOS_IDENTIDADE, iniciarCodigos, iniciarTecnico, numerarLinha, preencherDados, valoresIdentidade } from '../../assets/js/lib/catalogo-referencia.js';

const formulario = (valores) => {
    const campos = Object.fromEntries(CAMPOS_DADOS.map((nome) => [nome, { value: valores[nome] ?? 'antigo' }]));
    return (nome) => campos[nome] ?? null;
};

test('catálogo: escolher uma referência preenche os dados técnicos e limpa o que ela não tem', () => {
    const obter = formulario({});
    preencherDados(obter, { revisao: 'V1.5', linha: 'Elite' });
    assert.equal(obter('revisao').value, 'V1.5');
    assert.equal(obter('linha').value, 'Elite');
    assert.equal(obter('variante').value, '', 'campo ausente na referência não herda valor anterior');
});

test('catálogo: revisão e variante compõem a identidade que desanexa a referência escolhida', () => {
    assert.deepEqual(CAMPOS_IDENTIDADE, ['revisao', 'variante']);
    const obter = formulario({ revisao: ' V2 ', variante: '' });
    assert.deepEqual(valoresIdentidade(obter), ['V2', '']);
    assert.deepEqual(valoresIdentidade(() => null), ['', '']);
});

function blocoTecnico(modeloId = '', alvoVazio = false) {
    const tipo = Object.assign(new EventTarget(), { value: '', disabled: false });
    const alvo = { innerHTML: '', textContent: '', childElementCount: 1, dataset: {} };
    const raiz = { dataset: { url: '/campos', prefixo: 'attr', idBase: 'novo-attr', exigir: '0', modeloId }, querySelector: (seletor) => (seletor === '[data-catalogo-tipo]' ? tipo : alvo), querySelectorAll: () => [alvo] };
    if (alvoVazio) alvo.childElementCount = 0;
    const chamadas = [];
    return { tipo, alvo, chamadas, escopo: { querySelector: () => raiz }, responder: (fn) => { globalThis.fetch = async (url) => { chamadas.push(new URL(url, 'http://x')); return fn(url); }; } };
}
const resposta = (html) => ({ ok: true, headers: { get: () => 'application/json' }, json: async () => ({ html }) });
globalThis.document = { querySelector: () => null, querySelectorAll: () => [] };

test('catálogo técnico: trocar o tipo pede ao servidor os campos daquele tipo', async () => {
    const b = blocoTecnico();
    b.responder(() => resposta('<p>campos</p>'));
    iniciarTecnico(b.escopo);
    b.tipo.value = '7';
    b.tipo.dispatchEvent(new Event('change'));
    await new Promise((r) => setTimeout(r, 5));
    assert.equal(b.chamadas.at(-1).searchParams.get('tipo_id'), '7');
    assert.equal(b.chamadas.at(-1).searchParams.get('leitura'), '0');
    assert.equal(b.alvo.innerHTML, '<p>campos</p>');
});

test('catálogo técnico: referência escolhida fica em leitura, e editar o código a libera mantendo o que estava na tela', async () => {
    const b = blocoTecnico();
    b.responder(() => resposta('x'));
    const tecnico = iniciarTecnico(b.escopo);
    await tecnico.escolher({ id: 42, tipo_id: 7 });
    assert.equal(b.tipo.disabled, true, 'select desabilitado não é enviado: a OS não altera o cadastro universal');
    assert.equal(b.chamadas.at(-1).searchParams.get('modelo_id'), '42');
    assert.equal(b.chamadas.at(-1).searchParams.get('leitura'), '1');
    await tecnico.liberar();
    assert.equal(b.tipo.disabled, false);
    assert.equal(b.chamadas.at(-1).searchParams.get('modelo_id'), '42', 'a nova referência parte dos valores que o usuário via');
    assert.equal(b.chamadas.at(-1).searchParams.get('leitura'), '0');
    const antes = b.chamadas.length;
    assert.equal(tecnico.liberar(), null, 'liberar sem referência escolhida não faz nada');
    assert.equal(b.chamadas.length, antes);
    await tecnico.limpar();
    assert.equal(b.tipo.value, '');
    assert.equal(b.chamadas.at(-1).searchParams.get('modelo_id'), '');
});

test('catálogo técnico: resposta atrasada de um tipo anterior não sobrescreve a mais nova', async () => {
    const b = blocoTecnico();
    const pendentes = [];
    globalThis.fetch = async () => new Promise((resolver) => pendentes.push(resolver));
    iniciarTecnico(b.escopo);
    b.tipo.value = '1'; b.tipo.dispatchEvent(new Event('change'));
    b.tipo.value = '2'; b.tipo.dispatchEvent(new Event('change'));
    pendentes[1](resposta('tipo 2'));
    await new Promise((r) => setTimeout(r, 5));
    pendentes[0](resposta('tipo 1'));
    await new Promise((r) => setTimeout(r, 5));
    assert.equal(b.alvo.innerHTML, 'tipo 2');
});

test('catálogo técnico: falha ao carregar avisa em vez de deixar campos antigos', async () => {
    const b = blocoTecnico();
    b.responder(() => ({ ok: false, status: 500, headers: { get: () => 'text/plain' }, text: async () => 'erro' }));
    iniciarTecnico(b.escopo);
    b.tipo.dispatchEvent(new Event('change'));
    await new Promise((r) => setTimeout(r, 5));
    assert.match(b.alvo.textContent, /Não foi possível carregar/);
});

test('catálogo técnico: sem o bloco na tela, nada é iniciado', () => {
    assert.equal(iniciarTecnico({ querySelector: () => null }), null);
});

test('catálogo técnico: na ficha, trocar de tipo pede também os valores já guardados da referência (nunca campos vazios que apagariam)', async () => {
    const b = blocoTecnico('15');
    b.responder(() => resposta('x'));
    iniciarTecnico(b.escopo);
    b.tipo.value = '7';
    b.tipo.dispatchEvent(new Event('change'));
    await new Promise((r) => setTimeout(r, 5));
    assert.equal(b.chamadas.at(-1).searchParams.get('modelo_id'), '15');
});

test('catálogo técnico: tipo escolhido antes de o módulo ligar é carregado ao iniciar, e o bloco sinaliza que está pronto', async () => {
    const b = blocoTecnico('', true);
    b.tipo.value = '9';
    b.responder(() => resposta('campos do tipo 9'));
    const raiz = b.escopo.querySelector();
    iniciarTecnico(b.escopo);
    await new Promise((r) => setTimeout(r, 5));
    assert.equal(b.chamadas.at(-1).searchParams.get('tipo_id'), '9');
    assert.equal(b.alvo.innerHTML, 'campos do tipo 9');
    assert.equal(raiz.dataset.pronto, '1');
});

test('catálogo técnico: com os campos já exibidos (ou sem tipo), iniciar não faz nenhuma chamada', async () => {
    for (const [valor, vazio] of [['9', false], ['', true]]) {
        const b = blocoTecnico('', vazio);
        b.tipo.value = valor;
        b.responder(() => resposta('x'));
        iniciarTecnico(b.escopo);
        await new Promise((r) => setTimeout(r, 5));
        assert.equal(b.chamadas.length, 0);
    }
});

test('catálogo técnico: cada seção da tela (técnica e complementar) pede só os atributos do próprio grupo', async () => {
    const tipo = Object.assign(new EventTarget(), { value: '9', disabled: false });
    const tecnica = { innerHTML: '', textContent: '', childElementCount: 1, dataset: { grupo: 'tecnica' } };
    const complementar = { innerHTML: '', textContent: '', childElementCount: 1, dataset: { grupo: 'complementar' } };
    const raiz = { dataset: { url: '/campos', prefixo: 'attr', idBase: 'novo-attr', exigir: '1', modeloId: '' }, querySelector: () => tipo, querySelectorAll: () => [tecnica, complementar] };
    const chamadas = [];
    globalThis.fetch = async (url) => { const u = new URL(url, 'http://x'); chamadas.push(u); return resposta(`campos ${u.searchParams.get('grupo')}`); };
    iniciarTecnico({ querySelector: () => raiz });
    tipo.dispatchEvent(new Event('change'));
    await new Promise((r) => setTimeout(r, 5));
    assert.deepEqual(chamadas.map((c) => c.searchParams.get('grupo')).sort(), ['complementar', 'tecnica']);
    assert.equal(tecnica.innerHTML, 'campos tecnica');
    assert.equal(complementar.innerHTML, 'campos complementar');
});

test('códigos: o marcador de índice vira um número único por linha (ids e nomes não se repetem)', () => {
    const modelo = '<input id="novo-extra-valor-__i__" name="codigo_extra_valor[]"><label for="novo-extra-valor-__i__">Código</label>';
    assert.equal(numerarLinha(modelo, 3), '<input id="novo-extra-valor-3" name="codigo_extra_valor[]"><label for="novo-extra-valor-3">Código</label>');
    assert.ok(!numerarLinha(modelo, 1).includes('__i__'));
});

test('códigos: "Adicionar outro código" acrescenta linhas numeradas, e "Remover" retira só a linha clicada', () => {
    const linhas = [];
    const lista = { querySelectorAll: () => linhas, append: (l) => linhas.push(l), addEventListener: (_, fn) => { lista.aoClicar = fn; } };
    const botao = { addEventListener: (_, fn) => { botao.aoClicar = fn; } };
    const modelo = { innerHTML: '<div id="x-__i__" data-codigo-extra></div>' };
    const doc = { createElement: () => { const molde = { set innerHTML(v) { molde.html = v; molde.firstElementChild = { html: v, querySelector: () => null, remove() { linhas.splice(linhas.indexOf(this), 1); }, closest() { return this; } }; } }; return molde; } };
    const escopo = { ownerDocument: doc, querySelector: (s) => ({ '[data-codigos-extras]': lista, 'template[data-modelo-codigo]': modelo, '[data-adicionar-codigo]': botao })[s] ?? null };
    const codigos = iniciarCodigos(escopo);
    botao.aoClicar();
    botao.aoClicar();
    assert.equal(codigos.total(), 2);
    assert.deepEqual(linhas.map((l) => l.html), ['<div id="x-1" data-codigo-extra></div>', '<div id="x-2" data-codigo-extra></div>']);
    const primeira = linhas[0];
    lista.aoClicar({ target: { closest: (s) => (s === '[data-remover-codigo]' ? { closest: () => primeira } : null) } });
    assert.equal(codigos.total(), 1);
    assert.equal(linhas[0].html, '<div id="x-2" data-codigo-extra></div>');
});

test('códigos: sem o botão ou o modelo, iniciar não faz nada', () => {
    assert.equal(iniciarCodigos({ querySelector: () => null }), null);
});
