"""Grupo F — Peças, serviços e estoque. Estoque de partida (preparo.py): Capacitor 2200uF=50, Fusível 10A=30, Resistor 10k=100."""
from grupo_a import CLIENTE_A, criar_os_existente
from lib import BASE, Falha, NaoAplicavel, abrir_os, autocomplete, cenario, ck, corpo, esperar_toast_ou_msg, sql, um
from util import estoque, moeda


def _os_f(m):
    if not m.e.get('os_f'):
        m.e['os_f'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-F-001', 'Peças e serviços')
        m.salvar()
    return m.e['os_f']


def add_item(p, os_id, tipo, nome, qtd, preco=None):
    abrir_os(p, os_id)
    sec = p.locator('#os-pecas-servicos')
    rotulo, pref = ('Adicionar peça', 'produto') if tipo == 'peca' else ('Adicionar serviço', 'servico')
    sec.get_by_role('button', name=rotulo).click()
    f = sec.locator(f'#adicionar-{pref}')
    p.wait_for_timeout(300)
    autocomplete(p, f'#piloto-{pref}-nome', nome[:5], nome)
    f.locator('[name=quantidade]').fill(str(qtd))
    if preco is not None:
        campo = f.locator('[name=preco]')
        campo.fill('')
        campo.type(preco, delay=30)
    f.get_by_role('button', name='Adicionar').click()
    return esperar_toast_ou_msg(p, 6000)


def remover_item(p, os_id, nome):
    abrir_os(p, os_id)
    sec = p.locator('#os-pecas-servicos')
    sec.get_by_role('button', name=f'Remover {nome}').last.click()
    p.wait_for_selector('dialog[open]')
    p.locator('dialog[open]').get_by_role('button', name='Remover').last.click()
    return esperar_toast_ou_msg(p, 6000)


def subtotais(p):
    t = p.locator('#os-pecas-servicos').inner_text()
    return moeda(t.split('Subtotal das peças')[1]) if 'Subtotal das peças' in t else 0.0, moeda(t.split('Subtotal dos serviços')[1]) if 'Subtotal dos serviços' in t else 0.0


def itens_os(os_id):
    return {'pecas': sql('SELECT p.descricao, po.quantidade, po.preco, po.subTotal FROM produtos_os po JOIN produtos p ON p.idProdutos=po.produtos_id WHERE po.os_id=%s ORDER BY po.idProdutos_os', (os_id,)),
            'servicos': sql('SELECT s.nome AS servico, so.quantidade, so.preco, so.subTotal FROM servicos_os so JOIN servicos s ON s.idServicos=so.servicos_id WHERE so.os_id=%s ORDER BY so.idServicos_os', (os_id,))}


def eventos(os_id):
    return um('SELECT COUNT(*) FROM trifase_estoque_eventos WHERE os_id=%s', (os_id,))


@cenario('F01', 'Adicionar peça à OS', 'Estoque: Capacitor 2200uF = 50.', 'Bloco 5: Adicionar peça; Capacitor 2200uF, quantidade 2; Adicionar.', 'Peça na lista, subtotal, estoque baixado de 50 para 48.')
def f01(m):
    os_id = _os_f(m)
    p = m.admin
    m.e['est_cap_antes'] = estoque('Capacitor 2200uF')
    ck(m.e['est_cap_antes'] == 50, 'estado anterior: estoque 50', m.e['est_cap_antes'])
    add_item(p, os_id, 'peca', 'Capacitor 2200uF', 2)
    abrir_os(p, os_id)
    ck('Capacitor 2200uF' in p.locator('#os-pecas-servicos').inner_text() and subtotais(p)[0] == 10.0, 'peça listada e subtotal R$ 10,00', p.locator('#os-pecas-servicos').inner_text()[:240])
    ck(itens_os(os_id)['pecas'][0]['quantidade'] == 2, 'banco: item gravado com quantidade 2')
    m.salvar()


@cenario('F02', 'Conferir a movimentação correspondente no estoque', 'F01.', 'Conferir saldo do produto e o histórico de movimentações.', 'Saldo 48 e um evento de saída da OS no histórico.')
def f02(m):
    os_id = _os_f(m)
    ck(estoque('Capacitor 2200uF') == 48, 'saldo do produto baixou para 48', estoque('Capacitor 2200uF'))
    ev = sql('SELECT tipo, quantidade, saldo_antes, saldo_depois FROM trifase_estoque_eventos WHERE os_id=%s ORDER BY id', (os_id,))
    ck(len(ev) == 1 and ev[0]['saldo_antes'] == 50 and ev[0]['saldo_depois'] == 48, 'um evento de movimentação com saldo 50→48', ev)


@cenario('F03', 'Adicionar uma segunda peça', 'Fusível 10A = 30.', 'Adicionar Fusível 10A, quantidade 3.', 'Duas peças na lista; Fusível baixa para 27.')
def f03(m):
    os_id = _os_f(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Fusível 10A', 3)
    ck(estoque('Fusível 10A') == 27, 'Fusível baixou para 27', estoque('Fusível 10A'))
    abrir_os(p, os_id)
    ck('Fusível 10A' in p.locator('#os-pecas-servicos').inner_text() and len(itens_os(os_id)['pecas']) == 2, 'duas peças na OS')


@cenario('F04', 'Alterar a quantidade de uma peça', 'F03.', 'Procurar, na lista de peças, um controle para editar a quantidade.', 'A quantidade é alterada no próprio item.')
def f04(m):
    os_id = _os_f(m)
    p = m.admin
    abrir_os(p, os_id)
    botoes = [b.get_attribute('aria-label') or b.inner_text().strip() for b in p.locator('#os-pecas-servicos ul li button').all()]
    editar = [b for b in botoes if 'editar' in (b or '').lower() or 'alterar' in (b or '').lower()]
    if not editar:
        raise NaoAplicavel(f'o sistema não tem edição de quantidade no próprio item (só Remover: {botoes}); o equivalente suportado é remover e lançar de novo, coberto em F06 a F09. Decisão do proprietário: criar edição no lugar?')


@cenario('F05', 'Conferir o ajuste correspondente no estoque', 'F04.', 'Conferir o saldo depois da alteração de quantidade.', 'Estoque ajustado pela diferença.')
def f05(m):
    raise NaoAplicavel('depende da edição de quantidade no item (F04), que o sistema não oferece; o ajuste de estoque por remoção e novo lançamento é conferido em F07 e F09')


@cenario('F06', 'Retirar uma peça lançada incorretamente', 'F03.', 'Remover o Fusível 10A e confirmar.', 'Peça sai da lista e do banco; o estoque volta a 30.')
def f06(m):
    os_id = _os_f(m)
    p = m.admin
    remover_item(p, os_id, 'Fusível 10A')
    abrir_os(p, os_id)
    ck('Fusível 10A' not in p.locator('#os-pecas-servicos').inner_text(), 'a peça saiu da lista')
    ck(len(itens_os(os_id)['pecas']) == 1, 'banco: uma peça restante')


@cenario('F07', 'Conferir a devolução da quantidade ao estoque', 'F06.', 'Conferir saldo e movimentações do Fusível.', 'Saldo 30; movimentos de saída e de devolução.')
def f07(m):
    os_id = _os_f(m)
    ck(estoque('Fusível 10A') == 30, 'Fusível voltou a 30', estoque('Fusível 10A'))
    tipos = [r['tipo'] for r in sql('SELECT e.tipo FROM trifase_estoque_eventos e JOIN produtos p ON p.idProdutos=e.produto_id WHERE e.os_id=%s AND p.descricao=%s ORDER BY e.id', (os_id, 'Fusível 10A'))]
    ck(len(tipos) == 2 and tipos[0] != tipos[1], 'dois eventos (saída e devolução)', tipos)


@cenario('F08', 'Adicionar a peça correta', 'F06.', 'Adicionar Resistor 10k, quantidade 5.', 'Peça na lista; Resistor baixa de 100 para 95.')
def f08(m):
    os_id = _os_f(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Resistor 10k', 5)
    ck(estoque('Resistor 10k') == 95, 'Resistor baixou para 95', estoque('Resistor 10k'))
    abrir_os(p, os_id)
    ck('Resistor 10k' in p.locator('#os-pecas-servicos').inner_text(), 'peça correta listada')


@cenario('F09', 'Conferir a nova movimentação de estoque', 'F08.', 'Conferir o evento do Resistor.', 'Um evento de saída 100→95.')
def f09(m):
    os_id = _os_f(m)
    ev = sql('SELECT e.saldo_antes, e.saldo_depois FROM trifase_estoque_eventos e JOIN produtos p ON p.idProdutos=e.produto_id WHERE e.os_id=%s AND p.descricao=%s', (os_id, 'Resistor 10k'))
    ck(len(ev) == 1 and (ev[0]['saldo_antes'], ev[0]['saldo_depois']) == (100, 95), 'evento 100→95', ev)


@cenario('F10', 'Corrigir o valor de uma peça lançada por R$ 100 para R$ 120', 'OS aberta.', 'Lançar peça a R$ 100; corrigir: remover e lançar de novo a R$ 120 (não há edição no lugar).',
         'Subtotal passa de R$ 100 para R$ 120 e o estoque fica coerente.')
def f10(m):
    os_id = _os_f(m)
    p = m.admin
    antes = estoque('Capacitor 2200uF')
    add_item(p, os_id, 'peca', 'Capacitor 2200uF', 1, '100,00')
    abrir_os(p, os_id)
    sub1 = subtotais(p)[0]
    remover_item(p, os_id, 'Capacitor 2200uF')
    abrir_os(p, os_id)
    # remove só a última linha do Capacitor? O sistema remove a escolhida: conferir o que sobrou
    add_item(p, os_id, 'peca', 'Capacitor 2200uF', 1, '120,00')
    abrir_os(p, os_id)
    sub2 = subtotais(p)[0]
    m.obs.append(f'subtotal das peças: {sub1} → {sub2}')
    ck(round(sub2 - sub1, 2) == 20.0, 'o subtotal das peças subiu exatamente R$ 20 (de R$ 100 para R$ 120)', (sub1, sub2))
    precos = [float(r['preco']) for r in itens_os(os_id)['pecas'] if r['descricao'] == 'Capacitor 2200uF']
    ck(120.0 in precos and 100.0 not in precos, 'banco: a peça ficou com o valor de R$ 120 e sem a de R$ 100', precos)


@cenario('F11', 'Conferir o recálculo do orçamento', 'F10.', 'Abrir a página de orçamento e conferir o total.', 'O total do orçamento reflete os itens atuais.')
def f11(m):
    os_id = _os_f(m)
    p = m.admin
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    t = corpo(p)
    soma = sum(float(r['subTotal']) for k in ('pecas', 'servicos') for r in itens_os(os_id)[k])
    ck(moeda(t.split('Total do orçamento')[1]) == soma, f'total do orçamento = soma dos itens ({soma})', t.split('Total do orçamento')[1][:60])


@cenario('F12', 'Adicionar serviço', 'Serviço "Troca de capacitor" R$ 80.', 'Bloco 5: Adicionar serviço; Troca de capacitor; quantidade 1.', 'Serviço listado e subtotal dos serviços R$ 80,00.')
def f12(m):
    os_id = _os_f(m)
    p = m.admin
    add_item(p, os_id, 'servico', 'Troca de capacitor', 1)
    abrir_os(p, os_id)
    ck('Troca de capacitor' in p.locator('#os-pecas-servicos').inner_text() and subtotais(p)[1] == 80.0, 'serviço listado e subtotal R$ 80,00')


@cenario('F13', 'Corrigir o valor de um serviço', 'F12.', 'Remover o serviço e lançar de novo com valor R$ 95 (não há edição no lugar).', 'O serviço fica com o valor corrigido.')
def f13(m):
    os_id = _os_f(m)
    p = m.admin
    remover_item(p, os_id, 'Troca de capacitor')
    add_item(p, os_id, 'servico', 'Troca de capacitor', 1, '95,00')
    abrir_os(p, os_id)
    ck(subtotais(p)[1] == 95.0, 'subtotal dos serviços R$ 95,00', subtotais(p))
    ck([float(r['preco']) for r in itens_os(os_id)['servicos']] == [95.0], 'banco: serviço a R$ 95')


@cenario('F14', 'Remover serviço lançado incorretamente', 'F13.', 'Remover o serviço.', 'Serviço sai da lista e do banco.')
def f14(m):
    os_id = _os_f(m)
    p = m.admin
    remover_item(p, os_id, 'Troca de capacitor')
    abrir_os(p, os_id)
    ck('Troca de capacitor' not in p.locator('#os-pecas-servicos').inner_text() and itens_os(os_id)['servicos'] == [], 'serviço removido da tela e do banco')
    add_item(p, os_id, 'servico', 'Diagnóstico', 1)


@cenario('F15', 'Conferir o total de peças e serviços', 'F01 a F14.', 'Comparar subtotais da tela com a soma dos itens no banco.', 'Iguais.')
def f15(m):
    os_id = _os_f(m)
    p = m.admin
    abrir_os(p, os_id)
    it = itens_os(os_id)
    pecas = sum(float(r['subTotal']) for r in it['pecas'])
    servs = sum(float(r['subTotal']) for r in it['servicos'])
    ck(subtotais(p) == (pecas, servs), 'subtotais da tela = soma do banco', (subtotais(p), pecas, servs))


@cenario('F16', 'Recarregar a página e conferir os dados', 'F15.', 'Recarregar.', 'Mesmos itens e subtotais.')
def f16(m):
    os_id = _os_f(m)
    p = m.admin
    abrir_os(p, os_id)
    a = (p.locator('#os-pecas-servicos').inner_text(), subtotais(p))
    p.reload()
    p.wait_for_selector('.os-ref')
    ck((p.locator('#os-pecas-servicos').inner_text(), subtotais(p)) == a, 'a tela é igual depois de recarregar')


@cenario('F17', 'Verificar se não existem movimentações duplicadas de estoque', 'F01 a F16.', 'Conferir saldos e eventos de cada produto.', 'Saldo = inicial − saídas + devoluções, sem eventos repetidos.')
def f17(m):
    os_id = _os_f(m)
    for produto, inicial in (('Capacitor 2200uF', 50), ('Fusível 10A', 30), ('Resistor 10k', 100)):
        pid = um('SELECT idProdutos FROM produtos WHERE descricao=%s', (produto,))
        ev = sql('SELECT tipo, quantidade, saldo_antes, saldo_depois FROM trifase_estoque_eventos WHERE produto_id=%s ORDER BY id', (pid,))
        cadeia = inicial
        for e in ev:
            ck(e['saldo_antes'] == cadeia, f'{produto}: cadeia de saldos sem salto nem repetição', ev)
            cadeia = e['saldo_depois']
        ck(cadeia == estoque(produto), f'{produto}: saldo final = último evento', (cadeia, estoque(produto)))
    em_uso = sum(int(r['quantidade']) for r in itens_os(os_id)['pecas'] if r['descricao'] == 'Capacitor 2200uF')
    ck(estoque('Capacitor 2200uF') == 50 - em_uso, 'saldo do capacitor = inicial − o que está na OS', (estoque('Capacitor 2200uF'), em_uso))


@cenario('F18', 'Conferir o histórico das operações', 'F01 a F16.', 'Abrir "Consultar custos internos do reparo".', 'Lista as peças, serviços e os custos registrados.')
def f18(m):
    os_id = _os_f(m)
    p = m.admin
    p.goto(BASE + f'trifase_estoque/os/{os_id}')
    t = corpo(p)
    ck('Resistor 10k' in t and 'Capacitor 2200uF' in t, 'a página de custos lista as peças da OS', t[:200])
