import test from 'node:test';
import assert from 'node:assert/strict';
import { deslocamentoParaRevelar, guardarRolagem, lerRolagem } from '../../assets/js/modules/trifase/os-referencia.js';

test('rolagem: guarda a posição e a janela aberta e devolve só para a mesma OS e dentro da validade', () => {
    const texto = guardarRolagem(40, 1234.6, 'os-dlg-entrega', 1_000);
    assert.deepEqual(lerRolagem(texto, '40', 5_000), { y: 1235, janela: 'os-dlg-entrega' });
    assert.equal(lerRolagem(texto, 41, 5_000), null, 'de outra OS não vale');
    assert.equal(lerRolagem(texto, 40, 1_000 + 61_000), null, 'vencida não vale');
});

test('rolagem: valor ausente, corrompido ou inválido nunca quebra a tela', () => {
    for (const ruim of [null, '', '{', 'null', '{"os":"1","y":"x","t":1}', '{"os":"1","t":1}']) assert.equal(lerRolagem(ruim, 1, 2), null);
    assert.deepEqual(lerRolagem(guardarRolagem(1, -50, undefined, 10), 1, 11), { y: 0, janela: '' });
});

test('revelar: nada a rolar quando o formulário já está acima da barra; o mínimo quando a barra o encobriria', () => {
    assert.equal(deslocamentoParaRevelar({ top: 200, bottom: 500 }, 800, 72), 0);
    assert.equal(deslocamentoParaRevelar({ top: 400, bottom: 780 }, 800, 72), 780 - (800 - 72 - 12));
    assert.equal(deslocamentoParaRevelar({ top: 100, bottom: 1200 }, 800, 72), 28, 'formulário maior que a janela: não esconde o topo');
    assert.equal(deslocamentoParaRevelar({ top: 40, bottom: 1200 }, 800, 72), 0, 'topo já no limite: não rola');
});

test('rolagem: o retorno do cadastro técnico vale por 30 minutos; a de recarga, 60 segundos', () => {
    const longa = guardarRolagem(7, 900, '', 1_000, 1_800_000);
    assert.deepEqual(lerRolagem(longa, 7, 1_000 + 1_700_000), { y: 900, janela: '' });
    assert.equal(lerRolagem(longa, 7, 1_000 + 1_900_000), null);
    assert.equal(lerRolagem(guardarRolagem(7, 900, '', 1_000), 7, 1_000 + 61_000), null);
});
