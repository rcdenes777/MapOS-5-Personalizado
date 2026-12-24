import { test } from 'node:test';
import assert from 'node:assert/strict';

import { fraseConfere, valorEmReais, valorEnvolvido } from '../../assets/js/modules/componentes/confirmacao-digitada.js';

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
