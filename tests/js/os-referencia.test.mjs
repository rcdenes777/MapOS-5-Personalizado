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
