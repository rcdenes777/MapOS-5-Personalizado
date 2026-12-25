import test from 'node:test';
import assert from 'node:assert/strict';
import {
    descricaoDoNovo, escolhaContinuaValida, imeiAplicavel, modoDaEscolha, resumoDoNovo, urlDeModelos, urlDeTipos, urlDeUnidades,
} from '../../assets/js/modules/trifase/identificacao.js';

test('escolhas: cada forma de identificar vira o modo e a origem que o servidor entende', () => {
    assert.deepEqual(modoDaEscolha('cadastrado'), { modo: 'novo', origem: 'cadastrado' });
    assert.deepEqual(modoDaEscolha('novo'), { modo: 'novo', origem: 'novo' });
    assert.deepEqual(modoDaEscolha('unidade'), { modo: 'existente', origem: 'cadastrado' });
    assert.deepEqual(modoDaEscolha('depois'), { modo: '', origem: 'cadastrado' });
    assert.deepEqual(modoDaEscolha('qualquer'), { modo: 'novo', origem: 'cadastrado' }, 'valor desconhecido cai no padrão seguro');
});
test('IMEI: só para tipos recebidos como celular; sem tipo conhecido não se pede', () => {
    assert.equal(imeiAplicavel('celular'), true);
    for (const r of ['placa', 'outro', '', undefined]) assert.equal(imeiAplicavel(r), false);
});
test('busca de equipamentos: o tipo vale sozinho; a categoria só quando ainda não há tipo', () => {
    assert.equal(urlDeModelos('/modelos', { categoria: '3', tipo: '' }), '/modelos?categoria_id=3');
    assert.equal(urlDeModelos('/modelos', { categoria: '3', tipo: '9' }), '/modelos?tipo_id=9');
    assert.equal(urlDeModelos('/modelos?x=1', { categoria: '', tipo: '' }), '/modelos?x=1');
    assert.equal(urlDeModelos('/modelos?categoria_id=3', { categoria: '', tipo: '' }), '/modelos', 'trocar a categoria não deixa o filtro anterior na URL');
});
test('tipos e aparelhos: só ids numéricos positivos viram parâmetro', () => {
    assert.equal(urlDeTipos('/tipos', '4'), '/tipos?categoria_id=4');
    assert.equal(urlDeTipos('/tipos', ''), '/tipos');
    assert.equal(urlDeUnidades('/unidades', '7'), '/unidades?cliente_id=7');
    for (const id of ['', '0', '-1', 'abc', '7&cliente_id=8']) assert.equal(urlDeUnidades('/unidades', id), '/unidades');
});
test('revalidação: a escolha só continua se combinar com a nova categoria e tipo; cadastro antigo sem tipo sempre vale', () => {
    const ref = { tipo_id: '9', categoria_id: '3' };
    assert.equal(escolhaContinuaValida(ref, { categoria: '3', tipo: '9' }), true);
    assert.equal(escolhaContinuaValida(ref, { categoria: '3', tipo: '' }), true);
    assert.equal(escolhaContinuaValida(ref, { categoria: '4', tipo: '' }), false);
    assert.equal(escolhaContinuaValida(ref, { categoria: '3', tipo: '10' }), false);
    assert.equal(escolhaContinuaValida(ref, { categoria: '', tipo: '' }), true);
    assert.equal(escolhaContinuaValida({ tipo_id: '', categoria_id: '' }, { categoria: '4', tipo: '10' }), true);
    assert.equal(escolhaContinuaValida(null, { categoria: '4', tipo: '10' }), true);
});
test('resumo e descrição do equipamento novo usam só o que foi digitado', () => {
    assert.equal(resumoDoNovo({ categoria: 'Climatização', tipo: 'Placa — Condensadora', marca: 'Samsung', linha: 'WindFree', pn: 'DB92-05593L', revisao: 'R2' }),
        'Climatização · Placa — Condensadora · Samsung · WindFree · P/N DB92-05593L · Rev. R2');
    assert.equal(resumoDoNovo({}), '');
    assert.equal(descricaoDoNovo({ marca: 'Samsung', pn: 'DB92-05593L', pcb: 'X' }), 'Samsung · DB92-05593L');
    assert.equal(descricaoDoNovo({ marca: 'LG', pcb: 'EBR1' }), 'LG · EBR1');
    assert.equal(descricaoDoNovo({ marca: 'LG' }), 'LG');
});

test('geração: só a resposta da escolha vigente pode alterar a tela (A→B resolvida B depois A)', async () => {
    const { criarGeracao } = await import('../../assets/js/modules/trifase/identificacao.js');
    const g = criarGeracao();
    const a = g.nova();
    const b = g.nova();
    assert.equal(g.vigente(a), false, 'a resposta de A chegou depois da escolha de B e é descartada');
    assert.equal(g.vigente(b), true);
    g.invalidar();
    assert.equal(g.vigente(b), false, 'limpar ou reabrir invalida o que ainda estava a caminho');
    const c = g.nova();
    assert.equal(g.vigente(c), true);
});
