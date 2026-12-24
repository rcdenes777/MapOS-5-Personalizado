import test from 'node:test';
import assert from 'node:assert/strict';
import iniciar from '../../assets/js/modules/os/formulario.js';

class Campo extends EventTarget {
    constructor(value = '') { super(); this.value = value; this.disabled = false; this.dataset = {}; }
}
function tela({ cliente = '', descricao = '', cadastro = false } = {}) {
    const c = new Campo(cliente);
    const d = new Campo(descricao);
    const botao = new Campo(), origem = new Campo(), nome = new Campo('Cliente digitado');
    origem.dataset.autocompleteNovoModal = 'cliente-rapido';
    origem.querySelector = () => nome;
    botao.closest = () => origem;
    let aberturas = 0;
    globalThis.document = { getElementById: () => ({ showModal: () => aberturas++ }) };
    const raiz = {
        querySelectorAll: () => [], // O autocomplete genérico possui sua própria suíte.
        querySelector: (s) => ({ '[name=clientes_id]': c, '[name=descricaoProduto]': d, '[data-nova-os-cliente]': cadastro ? botao : null })[s],
    };
    iniciar(raiz);
    return { c, d, botao, origem, aberturas: () => aberturas };
}

test('cliente: texto digitado sem cliente escolhido é reaproveitado no cadastro', () => {
    const t = tela({ cadastro: true });
    let texto;
    t.origem.addEventListener('autocomplete-novo', (e) => { texto = e.detail.texto; });
    t.botao.dispatchEvent(new Event('click'));
    assert.equal(texto, 'Cliente digitado');
});
test('cliente: botão aciona o mesmo modal e origem do autocomplete sem resetar OS', () => {
    const t = tela({ cliente: '7', descricao: 'Não liga', cadastro: true });
    let texto;
    t.origem.addEventListener('autocomplete-novo', (e) => { texto = e.detail.texto; });
    t.botao.dispatchEvent(new Event('click'));
    assert.equal(texto, '', 'Cliente já escolhido não vira nome de um cadastro duplicado.');
    assert.equal(t.aberturas(), 1);
    assert.equal(t.d.value, 'Não liga');
    assert.equal(t.c.value, '7');
});
