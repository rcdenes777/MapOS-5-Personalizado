"""Grupo C — Recepção do equipamento (Editar recepção, bloco 2)."""
import json

from grupo_a import CLIENTE_A, criar_os_existente
from lib import BASE, abrir_os, cenario, ck, corpo, sql, um


def _nl(t):
    return t.replace('\r\n', '\n')


def efetivo(os_id):
    """Identificação efetiva da OS: o vínculo da entrada com a última correção por cima (como a tela calcula)."""
    v = sql('SELECT selo, serie, imei, itens_recebidos, estado_entrada FROM trifase_os_equipamentos WHERE os_id=%s', (os_id,))[0]
    c = sql('SELECT depois FROM trifase_equipamento_correcoes WHERE os_id=%s ORDER BY id DESC LIMIT 1', (os_id,))
    if c:
        v.update({k: x for k, x in json.loads(c[0]['depois']).items() if k in v})
    return {k: _nl(x) if isinstance(x, str) else x for k, x in v.items()}


def editar_recepcao(p, os_id, motivo=None, **campos):
    abrir_os(p, os_id)
    sec = p.locator('#os-recepcao')
    sec.get_by_role('button', name='Editar recepção').click()
    f = sec.locator('#editar-recepcao')
    ck(f.is_visible(), 'o formulário abriu dentro do bloco Recepção')
    for nome, valor in campos.items():
        f.locator(f'[name={nome}]').fill(valor)
    if motivo:
        f.locator('[name=motivo]').fill(motivo)
    f.get_by_role('button', name='Salvar').click()
    p.wait_for_timeout(2200)
    return f


def _os_c(m):
    if not m.e.get('os_c'):
        m.e['os_c'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', '', 'Defeito inicial')
        m.salvar()
    return m.e['os_c']


def _recarregado(p, os_id):
    abrir_os(p, os_id)
    return p.locator('#os-recepcao').inner_text()


@cenario('C01', 'Adicionar selo de garantia', 'OS sem selo (aberta com equipamento cadastrado).', 'Bloco 2: Editar recepção; informar o selo; salvar.',
         'O selo aparece no bloco, persiste ao recarregar e fica no banco; fica no histórico das correções.')
def c01(m):
    os_id = _os_c(m)
    p = m.admin
    ck(efetivo(os_id)['selo'] == '', 'estado anterior: sem selo')
    editar_recepcao(p, os_id, selo='SELO-C-001')
    t = _recarregado(p, os_id)
    ck('SELO-C-001' in t, 'o selo aparece no bloco depois de recarregar', t[:200])
    ck(efetivo(os_id)['selo'] == 'SELO-C-001', 'banco: selo gravado')
    ck(um('SELECT COUNT(*) FROM trifase_equipamento_correcoes WHERE os_id=%s', (os_id,)) == 1, 'a correção ficou no histórico')


@cenario('C02', 'Corrigir selo de garantia', 'C01.', 'Editar recepção; trocar o selo, informando o motivo; salvar.', 'Selo novo exibido e gravado; o anterior fica no histórico com o motivo.')
def c02(m):
    os_id = _os_c(m)
    p = m.admin
    editar_recepcao(p, os_id, motivo='Selo digitado errado', selo='SELO-C-002')
    ck('SELO-C-002' in _recarregado(p, os_id), 'o selo corrigido aparece')
    ck(efetivo(os_id)['selo'] == 'SELO-C-002', 'banco: selo corrigido')
    c = sql('SELECT antes, depois, motivo FROM trifase_equipamento_correcoes WHERE os_id=%s ORDER BY id DESC LIMIT 1', (os_id,))[0]
    ck('SELO-C-001' in c['antes'] and 'SELO-C-002' in c['depois'] and c['motivo'] == 'Selo digitado errado', 'o histórico guarda antes, depois e motivo', c)


@cenario('C03', 'Adicionar número de série', 'OS sem série.', 'Editar recepção; informar a série; salvar.', 'Série exibida e gravada.')
def c03(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, serie='SER-C-100')
    ck('SER-C-100' in _recarregado(m.admin, os_id), 'série exibida depois de recarregar')
    ck(efetivo(os_id)['serie'] == 'SER-C-100', 'banco: série gravada')


@cenario('C04', 'Corrigir número de série', 'C03.', 'Editar recepção; trocar a série; salvar.', 'Série nova exibida e gravada; a anterior no histórico.')
def c04(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, motivo='Série lida errado', serie='SER-C-200')
    t = _recarregado(m.admin, os_id)
    ck('SER-C-200' in t and 'SER-C-100' not in t, 'série corrigida exibida', t[:200])
    ck(efetivo(os_id)['serie'] == 'SER-C-200', 'banco: série corrigida')


@cenario('C05', 'Adicionar acessórios recebidos', 'OS sem acessórios.', 'Editar recepção; informar acessórios; salvar.', 'Acessórios exibidos (com quebras de linha) e gravados.')
def c05(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, itens_recebidos='Chicote\nDisplay')
    t = _recarregado(m.admin, os_id)
    ck('Chicote' in t and 'Display' in t, 'acessórios exibidos', t[:200])
    ck(efetivo(os_id)['itens_recebidos'] == 'Chicote\nDisplay', 'banco: acessórios gravados', efetivo(os_id)['itens_recebidos'])


@cenario('C06', 'Alterar acessórios recebidos', 'C05.', 'Editar recepção; alterar a lista; salvar.', 'Nova lista exibida e gravada.')
def c06(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, itens_recebidos='Chicote\nDisplay\nControle remoto')
    ck('Controle remoto' in _recarregado(m.admin, os_id), 'acessório novo exibido')
    ck('Controle remoto' in efetivo(os_id)['itens_recebidos'], 'banco: lista atualizada')


@cenario('C07', 'Informar estado do equipamento na entrada', 'OS sem estado.', 'Editar recepção; informar o estado; salvar.', 'Estado exibido e gravado.')
def c07(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, estado_entrada='Conector oxidado')
    ck('Conector oxidado' in _recarregado(m.admin, os_id), 'estado exibido')
    ck(efetivo(os_id)['estado_entrada'] == 'Conector oxidado', 'banco: estado gravado')


@cenario('C08', 'Complementar o defeito relatado pelo cliente', 'OS com defeito inicial.', 'Editar recepção; acrescentar ao defeito; salvar.', 'Defeito completo exibido no bloco e gravado na OS.')
def c08(m):
    os_id = _os_c(m)
    editar_recepcao(m.admin, os_id, defeito='Defeito inicial. Cliente informou também que desliga após 10 minutos.')
    t = _recarregado(m.admin, os_id)
    ck('desliga após 10 minutos' in t, 'defeito complementado exibido')
    ck('desliga após 10 minutos' in um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), 'banco: defeito gravado na OS')


@cenario('C09', 'Salvar e recarregar a página', 'C01 a C08.', 'Recarregar a OS (F5) depois das edições.', 'A tela volta idêntica, sem perder dados.')
def c09(m):
    os_id = _os_c(m)
    p = m.admin
    abrir_os(p, os_id)
    antes = p.locator('#os-recepcao').inner_text()
    p.reload()
    p.wait_for_selector('.os-ref')
    ck(p.locator('#os-recepcao').inner_text() == antes, 'o bloco é igual depois de recarregar')


@cenario('C10', 'Conferir a persistência de todos os campos', 'C01 a C08.', 'Conferir no banco e na tela cada campo da recepção.', 'Todos os valores esperados presentes.')
def c10(m):
    os_id = _os_c(m)
    e = efetivo(os_id)
    ck(e == {'selo': 'SELO-C-002', 'serie': 'SER-C-200', 'imei': e['imei'], 'itens_recebidos': 'Chicote\nDisplay\nControle remoto', 'estado_entrada': 'Conector oxidado'}, 'campos de identificação no banco', e)
    ck('desliga após 10 minutos' in um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), 'defeito no banco')
    ck(um('SELECT COUNT(*) FROM trifase_equipamento_correcoes WHERE os_id=%s', (os_id,)) == 7, 'sete correções registradas, uma por gravação que mudou a identificação (C01 a C07)', um('SELECT COUNT(*) FROM trifase_equipamento_correcoes WHERE os_id=%s', (os_id,)))


@cenario('C11', 'Cancelar uma edição e verificar se os dados originais foram preservados', 'OS do C10.', 'Editar recepção; alterar campos; Cancelar; reabrir.',
         'Nada é gravado; o formulário reaberto mostra os dados originais.')
def c11(m):
    os_id = _os_c(m)
    p = m.admin
    abrir_os(p, os_id)
    antes_db = (efetivo(os_id), um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), um('SELECT COUNT(*) FROM trifase_equipamento_correcoes WHERE os_id=%s', (os_id,)))
    sec = p.locator('#os-recepcao')
    sec.get_by_role('button', name='Editar recepção').click()
    f = sec.locator('#editar-recepcao')
    f.locator('[name=selo]').fill('NAO-GRAVAR')
    f.locator('[name=defeito]').fill('NAO-GRAVAR defeito')
    f.get_by_role('button', name='Cancelar').click()
    p.wait_for_timeout(300)
    ck(not f.is_visible(), 'o formulário fechou')
    sec.get_by_role('button', name='Editar recepção').click()
    ck(f.locator('[name=selo]').input_value() == 'SELO-C-002' and 'NAO-GRAVAR' not in f.locator('[name=defeito]').input_value(), 'ao reabrir, os valores originais voltaram')
    depois_db = (efetivo(os_id), um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), um('SELECT COUNT(*) FROM trifase_equipamento_correcoes WHERE os_id=%s', (os_id,)))
    ck(antes_db == depois_db, 'banco inalterado')


@cenario('C12', 'Edição simultânea da recepção em duas abas (aba desatualizada não sobrescreve)', 'OS do C10; três abas com "Editar recepção" abertas antes de qualquer gravação.',
         'Aba 1 grava o defeito; aba 2 grava só a série; aba 3 (desatualizada) tenta gravar o defeito e, em outra tentativa, o selo.',
         'A aba 2 NÃO desfaz o defeito da aba 1; a aba 3 é recusada com aviso claro nos dois campos que outra pessoa já mudou, e nada é regravado.')
def c12(m):
    import time
    os_id = _os_c(m)
    rodada = str(int(time.time()))
    sql('UPDATE os SET defeito=%s WHERE idOs=%s', ('Defeito inicial ' + rodada, os_id))  # novo a cada execução
    abas = []
    for _ in range(3):
        p = m.nova_aba()
        abrir_os(p, os_id)
        p.locator('#os-recepcao').get_by_role('button', name='Editar recepção').click()
        abas.append(p)
    f1, f2, f3 = (p.locator('#editar-recepcao') for p in abas)
    f1.locator('[name=defeito]').fill('Defeito gravado pela aba 1 ' + rodada)
    f1.get_by_role('button', name='Salvar').click()
    abas[0].wait_for_timeout(2200)
    f2.locator('[name=serie]').fill('SER-C-CONC')
    f2.get_by_role('button', name='Salvar').click()
    abas[1].wait_for_timeout(2200)
    ck(um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)) == 'Defeito gravado pela aba 1 ' + rodada, 'a aba 2 (só série) NÃO sobrescreveu o defeito da aba 1', um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)))
    ck(efetivo(os_id)['serie'] == 'SER-C-CONC', 'a série da aba 2 foi gravada')
    from lib import esperar_toast_ou_msg
    f3.locator('[name=defeito]').fill('Defeito vindo da aba velha')
    f3.get_by_role('button', name='Salvar').click()
    msgs = esperar_toast_ou_msg(abas[2], 5000)
    ck(any('outra pessoa' in x.lower() for x in msgs), 'a aba desatualizada é recusada ao mudar o defeito', msgs)
    ck(um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)) == 'Defeito gravado pela aba 1 ' + rodada, 'o defeito continua o da aba 1')
    f3.locator('[name=defeito]').fill(um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)).replace('<br>', ''))
    sql("UPDATE trifase_equipamento_correcoes SET motivo=motivo WHERE os_id=%s LIMIT 1", (os_id,))
    f3.locator('[name=selo]').fill('SELO-VELHO-ABA3-' + rodada)
    f3.get_by_role('button', name='Salvar').click()
    msgs = esperar_toast_ou_msg(abas[2], 5000)
    ck(any(('outra' in x.lower() or 'recarregue' in x.lower()) for x in msgs), 'a aba desatualizada é recusada ao mudar o selo (identificação já mudou)', msgs)
    ck(efetivo(os_id)['selo'] == 'SELO-C-002', 'o selo não foi regravado', efetivo(os_id)['selo'])
    for p in abas:
        p.close()
