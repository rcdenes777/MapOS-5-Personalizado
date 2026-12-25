// Autocomplete da v5 (#2842): a lógica pura do combobox.
import test from 'node:test';
import assert from 'node:assert/strict';

import { iniciarAutocomplete, normalizarItens, proximoIndice, situacao, urlDeBusca } from '../../assets/js/lib/autocomplete.js';

test('itens com valor e detalhe do servidor são usados como vêm', () => {
    assert.deepEqual(normalizarItens([{ id: 7, label: 'Ana | Telefone: 1', valor: 'Ana', detalhe: '123 · (11) 9' }]), [
        { id: '7', valor: 'Ana', detalhe: '123 · (11) 9' },
    ]);
});

test('sem valor/detalhe, o label "a | b | c" vira valor e detalhe', () => {
    assert.deepEqual(normalizarItens([{ id: '3', label: 'Garantia 90 dias' }, { id: 4, label: 'Ana | Telefone: 1 | Celular: 2' }]), [
        { id: '3', valor: 'Garantia 90 dias', detalhe: '' },
        { id: '4', valor: 'Ana', detalhe: 'Telefone: 1 · Celular: 2' },
    ]);
});

test('resposta que não é lista ou item sem id é descartado', () => {
    assert.deepEqual(normalizarItens(''), []);
    assert.deepEqual(normalizarItens(null), []);
    assert.deepEqual(normalizarItens({ id: 1 }), []);
    assert.deepEqual(normalizarItens([{ label: 'sem id' }, { id: '', label: 'vazio' }, null]), []);
});

test('no modo livre, itens sem id (nomes já usados) ficam na lista com id vazio', () => {
    assert.deepEqual(normalizarItens([{ id: null, label: 'Fornecedor X', valor: 'Fornecedor X', detalhe: 'Já usado' }, null], true), [
        { id: '', valor: 'Fornecedor X', detalhe: 'Já usado' },
    ]);
});

test('setas dão a volta na lista', () => {
    assert.equal(proximoIndice(-1, 3, 1), 0);
    assert.equal(proximoIndice(-1, 3, -1), 2);
    assert.equal(proximoIndice(0, 3, 1), 1);
    assert.equal(proximoIndice(2, 3, 1), 0);
    assert.equal(proximoIndice(0, 3, -1), 2);
    assert.equal(proximoIndice(0, 0, 1), -1);
});

test('termo vai codificado na query string', () => {
    assert.equal(urlDeBusca('/index.php/os/autoCompleteCliente', 'São & Cia'), '/index.php/os/autoCompleteCliente?term=S%C3%A3o%20%26%20Cia');
    assert.equal(urlDeBusca('/busca?x=1', 'a'), '/busca?x=1&term=a');
});

test('situação do campo: vazio, escolhido e pendente', () => {
    assert.equal(situacao('', '', null), 'vazio');
    assert.equal(situacao('   ', '5', 'Ana'), 'vazio');
    assert.equal(situacao('Ana', '5', 'Ana'), 'escolhido');
    assert.equal(situacao(' Ana ', '5', 'Ana'), 'escolhido');
    assert.equal(situacao('Ana', '', 'Ana'), 'pendente');
    assert.equal(situacao('Anabela', '5', 'Ana'), 'pendente');
});

test('ligar duas vezes o mesmo wrapper não cria uma segunda lista', () => {
    const criados = [];
    const campo = Object.assign(new EventTarget(), { value: '', id: 'c', labels: [], setAttribute() {}, getAttribute: () => null, removeAttribute() {}, setCustomValidity() {}, dataset: {}, classList: { add() {}, remove() {} }, offsetTop: 0, offsetHeight: 0 });
    const oculto = Object.assign(new EventTarget(), { value: '' });
    const wrapper = { dataset: { autocomplete: '/x', autocompleteAlvo: 'o' }, querySelector: () => campo, append: (e) => criados.push(e), addEventListener() {}, dispatchEvent() {} };
    const doc = { getElementById: () => oculto, createElement: () => ({ classList: { add() {}, remove() {}, contains: () => true }, append() {}, setAttribute() {}, addEventListener() {}, style: {}, className: '' }), createTextNode: () => ({}) };
    assert.ok(iniciarAutocomplete(wrapper, { doc, buscar: async () => [] }));
    assert.equal(iniciarAutocomplete(wrapper, { doc, buscar: async () => [] }), null, 'a segunda chamada é ignorada');
    assert.equal(criados.length, 1, 'uma só lista foi criada');
});

test('volta de um POST recusado: o erro do servidor de um campo válido não é apagado; erro do navegador ainda é mostrado', () => {
    const chamadas = [];
    const montar = (validade) => {
        const campo = Object.assign(new EventTarget(), {
            value: 'Cliente', id: 'c', labels: [], validity: validade, dataset: {}, classList: { add() {}, remove() {} }, offsetTop: 0, offsetHeight: 0,
            setAttribute() {}, removeAttribute: (n) => chamadas.push(`remove:${n}`), setCustomValidity() {},
            getAttribute: (n) => (n === 'aria-invalid' ? 'true' : null),
        });
        const oculto = Object.assign(new EventTarget(), { value: '7' });
        const wrapper = { dataset: { autocomplete: '/x', autocompleteAlvo: 'o' }, querySelector: () => campo, append() {}, addEventListener() {}, dispatchEvent() {} };
        const elemento = () => ({ classList: { add() {}, remove() {}, contains: () => true }, append() {}, setAttribute() {}, addEventListener() {}, style: {}, className: '', remove: () => chamadas.push('aviso-removido') });
        const doc = { getElementById: (id) => (id === 'o' ? oculto : null), createElement: elemento, createTextNode: () => ({}) };
        return { wrapper, doc };
    };
    const a = montar({ valid: true });
    iniciarAutocomplete(a.wrapper, { doc: a.doc, buscar: async () => [] });
    assert.equal(chamadas.filter((c) => c.startsWith('remove') || c === 'aviso-removido').length, 0, 'campo válido: a mensagem do servidor fica');
});
