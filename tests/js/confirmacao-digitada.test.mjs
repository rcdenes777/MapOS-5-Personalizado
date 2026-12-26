import { test } from 'node:test';
import assert from 'node:assert/strict';

import iniciar, { fraseConfere, valorEmReais, valorEnvolvido } from '../../assets/js/modules/componentes/confirmacao-digitada.js';

test('confirmação: aceita caixa e espaços externos, recusa variações', () => {
    for (const texto of ['SIM, CONFIRMO', '  sim, confirmo ', 'Sim, Confirmo\u00a0']) assert.equal(fraseConfere(texto), true);
    for (const texto of ['', null, 'SIM', 'SIM CONFIRMO', 'SIM,  CONFIRMO']) assert.equal(fraseConfere(texto), false);
});

test('confirmação: mostra o valor digitado ou todo o disponível do registro', () => {
    assert.equal(valorEmReais('1.234,5'), 'R$ 1.234,50');
    assert.equal(valorEmReais('30.50'), 'R$ 30,50');
    assert.equal(valorEmReais('1.234'), null);
    const formulario = (valor) => ({ elements: { valor: { value: valor }, evento_id: { value: '7' } } });
    assert.equal(valorEnvolvido(formulario('30'), { 7: 'R$ 120,00' }), 'R$ 30,00');
    assert.equal(valorEnvolvido(formulario(''), { 7: 'R$ 120,00' }), 'R$ 120,00');
    assert.equal(valorEnvolvido(formulario('abc'), {}), 'Valor inválido');
});

test('confirmação: cancelar, editar ou enviar dados diferentes exige nova confirmação', () => {
    const frase = { value: '' };
    const motivo = { value: '', focus() {} };
    const valor = { tagName: 'INPUT', name: 'valor', value: '10,00' };
    const botao = {};
    const dialogo = Object.assign(new EventTarget(), {
        open: false, querySelector: () => botao,
        contains: (campo) => campo === frase || campo === motivo,
    });
    const formulario = Object.assign(new EventTarget(), { elements: [valor, frase, motivo] });
    const area = Object.assign(new EventTarget(), {
        dataset: { formulario: 'desconto' }, closest: () => dialogo,
        querySelectorAll: () => [frase, motivo],
        querySelector: (s) => ({ '[name="confirmacao"]': frase, '[name="motivo"]': motivo })[s],
    });
    iniciar(area, { getElementById: () => formulario });
    const abrir = () => { dialogo.open = true; dialogo.dispatchEvent(new Event('modal-aberto')); };
    const confirmar = () => {
        frase.value = 'SIM, CONFIRMO'; motivo.value = 'Teste'; area.dispatchEvent(new Event('input'));
        assert.equal(botao.disabled, false);
    };
    abrir(); confirmar();
    dialogo.open = false; dialogo.dispatchEvent(new Event('close'));
    valor.value = '1,00'; abrir();
    assert.deepEqual([frase.value, motivo.value, botao.disabled], ['', '', true]);
    confirmar();
    valor.value = '2,00'; formulario.dispatchEvent(new Event('change'));
    assert.deepEqual([frase.value, motivo.value, botao.disabled], ['', '', true]);
    confirmar();
    valor.value = '3,00'; // Mudança programática não dispara eventos de edição.
    assert.equal(formulario.dispatchEvent(new Event('submit', { cancelable: true })), false);
});
