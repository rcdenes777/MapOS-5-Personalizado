import { test } from 'node:test';
import assert from 'node:assert/strict';

import { CAMPOS_DADOS, CAMPOS_IDENTIDADE, preencherDados, valoresIdentidade } from '../../assets/js/lib/catalogo-referencia.js';

const formulario = (valores) => {
    const campos = Object.fromEntries(CAMPOS_DADOS.map((nome) => [nome, { value: valores[nome] ?? 'antigo' }]));
    return (nome) => campos[nome] ?? null;
};

test('catálogo: escolher uma referência preenche os dados técnicos e limpa o que ela não tem', () => {
    const obter = formulario({});
    preencherDados(obter, { revisao: 'V1.5', categoria: 'climatizacao' });
    assert.equal(obter('revisao').value, 'V1.5');
    assert.equal(obter('categoria').value, 'climatizacao');
    assert.equal(obter('tecnologia').value, '', 'campo ausente na referência não herda valor anterior');
});

test('catálogo: revisão e variante compõem a identidade que desanexa a referência escolhida', () => {
    assert.deepEqual(CAMPOS_IDENTIDADE, ['revisao', 'variante']);
    const obter = formulario({ revisao: ' V2 ', variante: '' });
    assert.deepEqual(valoresIdentidade(obter), ['V2', '']);
    assert.deepEqual(valoresIdentidade(() => null), ['', '']);
});
