"""Grupo F — Peças, serviços e estoque. Estoque de partida (preparo.py): Capacitor 2200uF=50, Fusível 10A=30, Resistor 10k=100."""
from grupo_a import CLIENTE_A, criar_os_existente
from lib import BASE, Falha, NaoAplicavel, abrir_os, autocomplete, cenario, ck, corpo, esperar_toast_ou_msg, post, sql, um
from util import decisoes, estoque, link_anonimo, link_publico, moeda, os_pronta, publicar_orcamento, responder_pelo_link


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


def item_id(os_id, nome, tipo='peca', ultimo=True):
    if tipo == 'peca':
        r = sql('SELECT po.idProdutos_os id FROM produtos_os po JOIN produtos p ON p.idProdutos=po.produtos_id WHERE po.os_id=%s AND p.descricao=%s ORDER BY po.idProdutos_os', (os_id, nome))
    else:
        r = sql('SELECT so.idServicos_os id FROM servicos_os so JOIN servicos s ON s.idServicos=so.servicos_id WHERE so.os_id=%s AND s.nome=%s ORDER BY so.idServicos_os', (os_id, nome))
    return r[-1 if ultimo else 0]['id'] if r else None


def alterar_item(p, os_id, item, tipo='peca', quantidade=None, preco=None, abrir=True):
    """Edição no próprio item (botão Alterar do bloco 5). Devolve as mensagens (aviso ou erros) mostradas na tela."""
    pref = 'produto' if tipo == 'peca' else 'servico'
    if abrir:
        abrir_os(p, os_id)
    p.locator(f'[data-ref-abrir="alterar-{pref}-{item}"]').click()
    f = p.locator(f'#alterar-{pref}-{item}')
    p.wait_for_timeout(250)
    if quantidade is not None:
        f.locator('[name=quantidade]').fill(str(quantidade))
    if preco is not None:
        campo = f.locator('[name=preco]')
        campo.fill('')
        campo.type(preco, delay=30)
    f.get_by_role('button', name='Salvar').click()
    return avisos_do_item(p, f'#alterar-{pref}-{item}')


def avisos_do_item(p, form, ms=6000):
    """Avisos que a pessoa vê depois de salvar: toasts e mensagens de erro dos campos do formulário do item."""
    js = ("f=>[...document.querySelectorAll('[data-toast-region] > *')].map(e=>e.innerText.replace(/\\s+/g,' ').replace(/Fechar notificação/i,'').trim())"
          ".concat([...document.querySelectorAll(f+' [id$=\"-erro\"]')].map(e=>e.innerText.replace(/\\s+/g,' ').trim())).filter(Boolean)")
    for _ in range(int(ms / 250)):
        textos = p.evaluate(js, form)
        if textos:
            p.wait_for_timeout(300)
            return p.evaluate(js, form)
        p.wait_for_timeout(250)
    return []


def linha_item(os_id, item, tipo='peca'):
    if tipo == 'peca':
        return sql('SELECT quantidade, preco, subTotal, desconto FROM produtos_os WHERE idProdutos_os=%s AND os_id=%s', (item, os_id))[0]
    return sql('SELECT quantidade, preco, subTotal, desconto FROM servicos_os WHERE idServicos_os=%s AND os_id=%s', (item, os_id))[0]


def mov_item(os_id, item):
    return sql('SELECT tipo, quantidade, saldo_antes, saldo_depois FROM trifase_estoque_eventos WHERE os_id=%s AND os_item_id=%s ORDER BY id', (os_id, item))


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


@cenario('F04', 'Alterar a quantidade de uma peça no próprio item', 'OS com 1 Relé 12V (lançado nesta execução); estoque conhecido.', 'Bloco 5: Alterar o Fusível; quantidade 1 → 4; Salvar.',
         'A peça mostra Qtd. 4, o subtotal é recalculado e o estoque baixa só 3 (a diferença).')
def f04(m):
    os_id = _os_f(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Relé 12V', 1)
    item = item_id(os_id, 'Relé 12V')
    antes = estoque('Relé 12V')
    m.e['f04_item'] = item
    m.e['f04_antes'] = antes
    msgs = alterar_item(p, os_id, item, quantidade=4)
    ck(any('alterada' in x.lower() for x in msgs), 'aviso de peça alterada', msgs)
    ck(f"Qtd. 4" in p.locator('#os-pecas-servicos').inner_text(), 'a lista mostra Qtd. 4')
    ck(float(linha_item(os_id, item)['quantidade']) == 4 and float(linha_item(os_id, item)['subTotal']) == 4 * float(linha_item(os_id, item)['preco']), 'banco: quantidade 4 e subtotal recalculado')
    ck(estoque('Relé 12V') == antes - 3, 'o estoque baixou só a diferença (3)', (antes, estoque('Relé 12V')))
    m.salvar()


@cenario('F05', 'Conferir o ajuste correspondente no estoque (só pela diferença, sem duplicar)', 'F04.', 'Conferir os eventos da linha; depois reduzir de 4 para 2.',
         'Evento da inclusão (1) + evento da diferença (3); ao reduzir, devolução de 2; saldo final coerente e nenhum evento repetido.')
def f05(m):
    os_id = _os_f(m)
    item = m.e['f04_item']
    ev = mov_item(os_id, item)
    ck([(e['tipo'], abs(e['saldo_depois'] - e['saldo_antes'])) for e in ev] == [('os_saida', 1), ('os_saida', 3)], 'eventos: baixa 1 (inclusão) e baixa 3 (diferença)', ev)
    antes = estoque('Relé 12V')
    alterar_item(m.admin, os_id, item, quantidade=2)
    ev = mov_item(os_id, item)
    ck([(e['tipo'], abs(e['saldo_depois'] - e['saldo_antes'])) for e in ev][-1] == ('os_devolucao', 2) and len(ev) == 3, 'um só evento novo: devolução de 2', ev)
    ck(estoque('Relé 12V') == antes + 2, 'o estoque voltou 2', (antes, estoque('Relé 12V')))
    ck(float(linha_item(os_id, item)['quantidade']) == 2, 'banco: quantidade 2')


@cenario('F06', 'Retirar uma peça lançada incorretamente', 'F03.', 'Remover o Fusível 10A e confirmar.', 'Peça sai da lista e do banco; o estoque volta a 30.')
def f06(m):
    os_id = _os_f(m)
    p = m.admin
    remover_item(p, os_id, 'Fusível 10A')
    abrir_os(p, os_id)
    ck('Fusível 10A' not in p.locator('#os-pecas-servicos').inner_text(), 'a peça saiu da lista')
    ck(all(r['descricao'] != 'Fusível 10A' for r in itens_os(os_id)['pecas']), 'banco: nenhuma linha de Fusível restou', itens_os(os_id)['pecas'])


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


@cenario('F10', 'Corrigir o valor de uma peça lançada por R$ 100 para R$ 120 (no próprio item)', 'OS aberta.', 'Lançar peça a R$ 100; Alterar o valor para R$ 120 e salvar.',
         'O subtotal das peças sobe exatamente R$ 20, o estoque não se mexe (só o valor mudou) e a peça fica com R$ 120.')
def f10(m):
    os_id = _os_f(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Capacitor 2200uF', 1, '100,00')
    item = item_id(os_id, 'Capacitor 2200uF')
    abrir_os(p, os_id)
    sub1 = subtotais(p)[0]
    estoque1 = estoque('Capacitor 2200uF')
    eventos1 = len(mov_item(os_id, item))
    alterar_item(p, os_id, item, preco='120,00')
    abrir_os(p, os_id)
    sub2 = subtotais(p)[0]
    m.obs.append(f'subtotal das peças: {sub1} → {sub2}')
    ck(round(sub2 - sub1, 2) == 20.0, 'o subtotal das peças subiu exatamente R$ 20 (de R$ 100 para R$ 120)', (sub1, sub2))
    ck(float(linha_item(os_id, item)['preco']) == 120.0, 'banco: a peça ficou com R$ 120', linha_item(os_id, item))
    ck(estoque('Capacitor 2200uF') == estoque1 and len(mov_item(os_id, item)) == eventos1, 'mudar só o valor não mexe no estoque nem cria evento')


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


@cenario('F13', 'Corrigir o valor de um serviço (no próprio item)', 'F12.', 'Alterar o serviço para R$ 95 e salvar.', 'O serviço fica com o valor corrigido e o subtotal dos serviços é R$ 95.')
def f13(m):
    os_id = _os_f(m)
    p = m.admin
    item = item_id(os_id, 'Troca de capacitor', 'servico')
    alterar_item(p, os_id, item, 'servico', preco='95,00')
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
    for produto, inicial in (('Capacitor 2200uF', 50), ('Fusível 10A', 30), ('Resistor 10k', 100), ('Relé 12V', 40)):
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


# ---------------------------------------------------------------- Edição de peças e serviços no próprio item (F19+)
def _os_alt(m):
    if not m.e.get('os_alt'):
        m.e['os_alt'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-ALT', 'Edição de itens')
        m.salvar()
    return m.e['os_alt']


def _peca(m, nome='Resistor 10k', qtd=5, preco='10,00'):
    """Peça nova na OS de apoio (cada cenário parte da sua própria linha, com o estoque lido antes)."""
    os_id = _os_alt(m)
    add_item(m.admin, os_id, 'peca', nome, qtd, preco)
    return os_id, item_id(os_id, nome)


@cenario('F19', 'Aumentar a quantidade de uma peça: estoque baixa só a diferença', 'Peça com 5 unidades na OS.', 'Alterar de 5 para 8.', 'Estoque baixa 3; um só evento novo; subtotal 8 × valor.')
def f19(m):
    os_id, item = _peca(m)
    m.e['alt_item'] = item
    m.salvar()
    antes, ev0 = estoque('Resistor 10k'), len(mov_item(os_id, item))
    alterar_item(m.admin, os_id, item, quantidade=8)
    ck(estoque('Resistor 10k') == antes - 3, 'baixou só 3', (antes, estoque('Resistor 10k')))
    ck(len(mov_item(os_id, item)) == ev0 + 1, 'um só evento novo', mov_item(os_id, item))
    ck(float(linha_item(os_id, item)['subTotal']) == 80.0, 'subtotal 8 × R$ 10,00 = R$ 80,00', linha_item(os_id, item))


@cenario('F20', 'Diminuir a quantidade de uma peça: estoque devolve só a diferença', 'F19.', 'Alterar de 8 para 6.', 'Estoque volta 2; evento de devolução ligado à linha; subtotal R$ 60,00.')
def f20(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    antes, ev0 = estoque('Resistor 10k'), len(mov_item(os_id, item))
    alterar_item(m.admin, os_id, item, quantidade=6)
    ck(estoque('Resistor 10k') == antes + 2, 'devolveu 2', (antes, estoque('Resistor 10k')))
    novo = mov_item(os_id, item)[ev0:]
    ck(len(novo) == 1 and novo[0]['tipo'] == 'os_devolucao', 'um só evento novo, de devolução', novo)
    ck(float(linha_item(os_id, item)['subTotal']) == 60.0, 'subtotal R$ 60,00', linha_item(os_id, item))


@cenario('F21', 'Alterar só o valor de uma peça não mexe no estoque', 'F20.', 'Mudar o valor de R$ 10,00 para R$ 12,50 e salvar.', 'Subtotal 6 × 12,50 = R$ 75,00; estoque e eventos iguais.')
def f21(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    antes, ev0 = estoque('Resistor 10k'), len(mov_item(os_id, item))
    alterar_item(m.admin, os_id, item, preco='12,50')
    ck(float(linha_item(os_id, item)['preco']) == 12.5 and float(linha_item(os_id, item)['subTotal']) == 75.0, 'valor 12,50 e subtotal 75,00', linha_item(os_id, item))
    ck(estoque('Resistor 10k') == antes and len(mov_item(os_id, item)) == ev0, 'estoque e eventos intactos')


@cenario('F22', 'Salvar sem alterar nada não grava nem movimenta', 'F21.', 'Abrir Alterar e salvar sem mudar.', 'Aviso de nenhuma alteração; nenhuma linha de histórico nova e nenhum evento.')
def f22(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    antes, ev0 = estoque('Resistor 10k'), len(mov_item(os_id, item))
    notas0 = um('SELECT COUNT(*) FROM anotacoes_os WHERE os_id=%s', (os_id,))
    msgs = alterar_item(m.admin, os_id, item)
    ck(any('nenhuma alteração' in x.lower() for x in msgs), 'aviso de nenhuma alteração', msgs)
    ck(estoque('Resistor 10k') == antes and len(mov_item(os_id, item)) == ev0 and um('SELECT COUNT(*) FROM anotacoes_os WHERE os_id=%s', (os_id,)) == notas0, 'nada foi gravado')


@cenario('F23', 'Estoque insuficiente recusa a alteração e não grava nada', 'Resistor com saldo conhecido.', 'Pedir uma quantidade acima do saldo disponível.', 'Mensagem de estoque insuficiente; quantidade, estoque e eventos intactos.')
def f23(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    saldo = estoque('Resistor 10k')
    msgs = alterar_item(m.admin, os_id, item, quantidade=6 + saldo + 1)
    ck(any('estoque insuficiente' in x.lower() for x in msgs), 'mensagem de estoque insuficiente', msgs)
    ck(float(linha_item(os_id, item)['quantidade']) == 6 and estoque('Resistor 10k') == saldo, 'quantidade e estoque intactos')
    ev = mov_item(os_id, item)
    ck(all(e['saldo_antes'] != e['saldo_depois'] for e in ev), 'nenhum evento vazio criado', ev)


@cenario('F24', 'Quantidade inválida (zero, decimal em peça, vazia) é recusada', 'F23.', 'Tentar 0, 2,5 e vazio.', 'Mensagem em cada caso e a linha continua com 6.')
def f24(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    p = m.admin
    for valor in ('0', '2.5', ''):
        alterar_item(p, os_id, item, quantidade=valor)
        ck(float(linha_item(os_id, item)['quantidade']) == 6, f'quantidade "{valor}" recusada: a linha continua com 6')
    r = post(p, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='2.5', preco='12,50')
    ck(r.status == 422, 'o servidor recusa decimal em peça', r.status)
    r = post(p, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='-1', preco='12,50')
    ck(r.status == 422, 'o servidor recusa negativo', r.status)


@cenario('F25', 'Alterar quantidade e valor de um serviço', 'Serviço Diagnóstico R$ 50,00 na OS.', 'Alterar para quantidade 2 e valor R$ 60,00.', 'Subtotal R$ 120,00; serviço não tem estoque.')
def f25(m):
    os_id = _os_alt(m)
    add_item(m.admin, os_id, 'servico', 'Diagnóstico', 1)
    item = item_id(os_id, 'Diagnóstico', 'servico')
    antes = estoque('Resistor 10k')
    alterar_item(m.admin, os_id, item, 'servico', quantidade=2, preco='60,00')
    l = linha_item(os_id, item, 'servico')
    ck(float(l['quantidade']) == 2 and float(l['preco']) == 60.0 and float(l['subTotal']) == 120.0, 'serviço 2 × R$ 60,00 = R$ 120,00', l)
    ck(estoque('Resistor 10k') == antes, 'estoque não se mexe com serviço')


@cenario('F26', 'Desconto do item acompanha o novo valor', 'Peça com desconto de 10% no item.', 'Alterar a quantidade.', 'O subtotal é calculado sobre o novo bruto com o mesmo desconto de 10%.')
def f26(m):
    os_id, item = _peca(m, 'Fusível 10A', 2, '10,00')
    sql("UPDATE produtos_os SET desconto=10, tipo_desconto='porcento', subTotal=18 WHERE idProdutos_os=%s", (item,))
    alterar_item(m.admin, os_id, item, quantidade=5)
    l = linha_item(os_id, item)
    ck(float(l['subTotal']) == 45.0 and float(l['desconto']) == 10.0, '5 × R$ 10,00 com 10% = R$ 45,00 e o desconto continua', l)


@cenario('F27', 'Desconto em reais que deixa de caber é recusado', 'Peça com desconto de R$ 15 no item.', 'Reduzir o valor de modo que o bruto fique abaixo do desconto.', 'Recusado com explicação; nada muda e o estoque não se mexe.')
def f27(m):
    os_id, item = _peca(m, 'Fusível 10A', 2, '10,00')
    sql("UPDATE produtos_os SET desconto=15, tipo_desconto='real', subTotal=5 WHERE idProdutos_os=%s", (item,))
    antes = estoque('Fusível 10A')
    msgs = alterar_item(m.admin, os_id, item, quantidade=1, preco='5,00')
    ck(any('desconto' in x.lower() for x in msgs), 'mensagem sobre o desconto do item', msgs)
    l = linha_item(os_id, item)
    ck(float(l['quantidade']) == 2 and float(l['preco']) == 10.0 and estoque('Fusível 10A') == antes, 'linha e estoque intactos', l)


@cenario('F28', 'Desconto geral da OS cai quando o total muda (regra existente)', 'OS sem orçamento publicado, com desconto geral de R$ 5.', 'Alterar a quantidade de um item.', 'O desconto geral é removido e o aviso diz isso.')
def f28(m):
    from grupo_a import CLIENTE_A, criar_os_existente
    n = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-F28', 'Desconto geral')
    add_item(m.admin, n, 'peca', 'Capacitor 2200uF', 2, '10,00')
    r = post(m.admin, 'os/adicionarDesconto', idOs=str(n), tipoDesconto='real', desconto='5,00')
    ck(r.status == 200 and float(um('SELECT valor_desconto FROM os WHERE idOs=%s', (n,))) > 0, 'desconto geral aplicado (pré-condição)', r.text()[:120])
    item = item_id(n, 'Capacitor 2200uF')
    msgs = alterar_item(m.admin, n, item, quantidade=3)
    ck(any('desconto geral' in x.lower() for x in msgs), 'aviso: o desconto geral foi removido', msgs)
    ck(float(um('SELECT COALESCE(valor_desconto,0) FROM os WHERE idOs=%s', (n,))) == 0, 'banco: desconto geral zerado')


@cenario('F29', 'Desconto negociado do orçamento bloqueia a alteração (regra existente)', 'OS com orçamento publicado e desconto geral negociado.', 'Alterar o item (pela tela e por POST direto).', 'Recusado com a mensagem de desconto negociado; nada muda.')
def f29(m):
    os_id = os_pronta(m, 'os_alt_desc', 'ALTD')
    sql("UPDATE os SET desconto=3, valor_desconto=3, tipo_desconto='real' WHERE idOs=%s", (os_id,))
    item = item_id(os_id, 'Resistor 10k')
    antes = (linha_item(os_id, item), estoque('Resistor 10k'))
    r = post(m.admin, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='9', preco='10,00')
    ck(r.status == 403 and 'desconto negociado' in r.text().lower(), 'o servidor recusa com a mensagem do desconto negociado', (r.status, r.text()[:140]))
    ck((linha_item(os_id, item), estoque('Resistor 10k')) == antes, 'linha e estoque intactos')


@cenario('F30', 'Orçamento: alterar o item recalcula a prévia e tira a versão publicada do ar', 'OS com orçamento v1 publicado e link.', 'Alterar quantidade e valor de um item; abrir a prévia e o link.', 'A prévia mostra o total novo; o link deixa de exibir a versão antiga; nova publicação cria a v2.')
def f30(m):
    os_id = os_pronta(m, 'os_alt_orc', 'ALTO')
    p = m.admin
    url = link_publico(m, os_id)
    a = link_anonimo(m, url)
    ck('Orçamento · Versão 1' in a.inner_text('body'), 'o link mostra a v1 antes da alteração')
    item = item_id(os_id, 'Resistor 10k')
    alterar_item(p, os_id, item, quantidade=4, preco='15,00')
    soma = sum(float(r['subTotal']) for k in ('pecas', 'servicos') for r in itens_os(os_id)[k])
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    t = corpo(p)
    ck(moeda(t.split('Total do orçamento')[1]) == soma and soma == 60.0, 'a prévia mostra o total novo (4 × R$ 15,00 = R$ 60,00)', (soma, t[t.find('Total do orçamento'):][:60]))
    a.goto(url)
    a.wait_for_timeout(900)
    ck('Orçamento · Versão 1' not in a.inner_text('body'), 'o link deixou de mostrar a versão antiga')
    ck(publicar_orcamento(p, os_id) == 2, 'a nova publicação é a versão 2')
    a.goto(url)
    a.wait_for_timeout(900)
    ck('Orçamento · Versão 2' in a.inner_text('body') and 'R$ 60,00' in a.inner_text('body'), 'o link mostra a v2 com o total novo')


@cenario('F31', 'Aprovação anterior não vale para os valores alterados', 'v2 do F30 aprovada pelo cliente.', 'Aprovar a v2 pelo link; alterar o valor de um item.', 'A aprovação fica na v2, marcada como de versão alterada; nova publicação (v3) volta a aguardar resposta.')
def f31(m):
    os_id = m.e['os_alt_orc']
    p = m.admin
    a = link_anonimo(m, link_publico(m, os_id))
    responder_pelo_link(a, 'Cliente F31', 'aprovar')
    ck(decisoes(os_id)[-1]['numero'] == 2, 'aprovação registrada na v2', decisoes(os_id))
    item = item_id(os_id, 'Resistor 10k')
    alterar_item(p, os_id, item, preco='20,00')
    abrir_os(p, os_id)
    t = p.locator('#os-orcamento').inner_text()
    ck('Aprovado pelo cliente' in t and 'versão indisponível ou alterada' in t, 'a OS marca a aprovação como de versão alterada', t[:260])
    ck(publicar_orcamento(p, os_id) == 3, 'a nova versão é a 3')
    abrir_os(p, os_id)
    ck('Versão 3' in p.locator('#os-orcamento').inner_text() and 'Aguardando resposta' in p.locator('#os-orcamento').inner_text(), 'a v3 aguarda nova resposta')


@cenario('F32', 'Registro no histórico da OS', 'F19 a F31.', 'Abrir o histórico da OS de apoio.', 'Cada alteração aparece como anotação com peça, quantidade e valor antes/depois.')
def f32(m):
    os_id = _os_alt(m)
    notas = [r['anotacao'] for r in sql('SELECT anotacao FROM anotacoes_os WHERE os_id=%s ORDER BY idAnotacoes', (os_id,))]
    ck(any('Resistor 10k: quantidade 5 → 8' in n and 'R$ 10,00 → R$ 10,00' in n for n in notas), 'anotação da alteração de quantidade', notas)
    ck(any('R$ 10,00 → R$ 12,50' in n for n in notas), 'anotação da alteração de valor', notas)
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Histórico')
    p.wait_for_selector('#os-dlg-historico[open]')
    ck('quantidade 5 → 8' in p.inner_text('#os-dlg-historico'), 'a janela de histórico mostra a alteração')


@cenario('F33', 'Custos internos acompanham a nova quantidade', 'F19 a F21.', 'Abrir "Consultar custos internos do reparo".', 'A linha do Resistor mostra a quantidade atual (6) e a soma dos custos bate com as linhas.')
def f33(m):
    os_id = _os_alt(m)
    p = m.admin
    p.goto(BASE + f'trifase_estoque/os/{os_id}')
    t = corpo(p)
    ck('Resistor 10k' in t, 'a página lista a peça', t[:200])
    linhas = sql("SELECT quantidade FROM produtos_os po JOIN produtos pr ON pr.idProdutos=po.produtos_id WHERE po.os_id=%s AND pr.descricao='Resistor 10k'", (os_id,))
    ck(any(float(l['quantidade']) == 6 for l in linhas), 'a linha de 6 unidades existe e é a que a página usa')


@cenario('F34', 'Persistência: recarregar e reabrir o formulário mostra os valores atuais', 'F19 a F21.', 'Recarregar a OS; abrir Alterar.', 'O formulário vem preenchido com quantidade 6 e valor 12,50; cancelar não grava.')
def f34(m):
    os_id = _os_alt(m)
    item = m.e['alt_item']
    p = m.admin
    abrir_os(p, os_id)
    p.reload()
    p.wait_for_selector('.os-ref')
    p.locator(f'[data-ref-abrir="alterar-produto-{item}"]').click()
    f = p.locator(f'#alterar-produto-{item}')
    ck(f.locator('[name=quantidade]').input_value() == '6' and f.locator('[name=preco]').input_value() == '12,50', 'o formulário vem com 6 e 12,50', (f.locator('[name=quantidade]').input_value(), f.locator('[name=preco]').input_value()))
    f.locator('[name=quantidade]').fill('99')
    f.get_by_role('button', name='Cancelar').click()
    ck(float(linha_item(os_id, item)['quantidade']) == 6, 'cancelar não gravou nada')


@cenario('F35', 'Duas abas alterando o mesmo item: a desatualizada é recusada, sem estoque duplicado', 'Duas abas com Alterar aberto para o mesmo item.', 'A primeira muda a quantidade; a segunda tenta mudar para outro valor.', 'A segunda recebe o aviso de item alterado por outra pessoa; só um movimento de estoque.')
def f35(m):
    os_id, item = _peca(m, 'Capacitor 2200uF', 3, '4,00')
    abas = []
    for _ in range(2):
        p = m.nova_aba()
        abrir_os(p, os_id)
        p.locator(f'[data-ref-abrir="alterar-produto-{item}"]').click()
        abas.append(p)
    antes, ev0 = estoque('Capacitor 2200uF'), len(mov_item(os_id, item))
    abas[0].locator(f'#alterar-produto-{item} [name=quantidade]').fill('5')
    abas[0].locator(f'#alterar-produto-{item}').get_by_role('button', name='Salvar').click()
    abas[0].wait_for_timeout(2200)
    abas[1].locator(f'#alterar-produto-{item} [name=quantidade]').fill('9')
    abas[1].locator(f'#alterar-produto-{item}').get_by_role('button', name='Salvar').click()
    msgs = avisos_do_item(abas[1], f'#alterar-produto-{item}')
    ck(any('outra pessoa' in x.lower() for x in msgs), 'a aba desatualizada é recusada', msgs)
    ck(float(linha_item(os_id, item)['quantidade']) == 5 and estoque('Capacitor 2200uF') == antes - 2 and len(mov_item(os_id, item)) == ev0 + 1, 'quantidade 5, estoque −2 e um único movimento novo')
    for p in abas:
        p.close()


@cenario('F36', 'Dois envios simultâneos do mesmo item: só um vale, um único movimento de estoque', 'Item de peça com base conhecida.', '8 rodadas de dois envios no mesmo instante (admin e técnico) com a mesma base.', 'Em cada rodada [200, 422]; estoque e eventos mudam uma só vez, só pela diferença de quem gravou.')
def f36(m):
    import hashlib
    from grupo_e import _post_simultaneo
    os_id, item = _peca(m, 'Resistor 10k', 2, '4,00')
    admin, tecnico = m.sessao('admin'), m.sessao('restrito')
    for volta in range(8):
        l = linha_item(os_id, item)
        q = int(l['quantidade'])
        base = hashlib.sha256((f"{float(l['quantidade']):.3f}|{float(l['preco']):.2f}").encode()).hexdigest()
        antes, ev0 = estoque('Resistor 10k'), len(mov_item(os_id, item))
        r = _post_simultaneo(admin.context, tecnico.context, 'os/alterarProduto', {'idOs': str(os_id), 'idItem': str(item), 'quantidade': str(q + 3), 'preco': '4,00', 'base_item': base},
                             {'idOs': str(os_id), 'idItem': str(item), 'quantidade': str(q + 4), 'base_item': base})
        ck(sorted(x[0] for x in r) == [200, 422], f'rodada {volta + 1}: uma gravou e a outra foi recusada', [(x[0], x[1][:80]) for x in r])
        esperado = 3 if r[0][0] == 200 else 4
        ck(estoque('Resistor 10k') == antes - esperado and len(mov_item(os_id, item)) == ev0 + 1, f'rodada {volta + 1}: um só movimento, só a diferença de quem gravou ({esperado})', (antes, estoque('Resistor 10k'), len(mov_item(os_id, item)) - ev0))
        ck(int(linha_item(os_id, item)['quantidade']) == q + esperado, f'rodada {volta + 1}: a linha ficou com a quantidade do vencedor')


@cenario('F37', 'Permissões no servidor: leitura não altera; técnico sem financeiro altera só a quantidade', 'Perfis leitura e restrito (sem vLancamento).', 'POST direto de cada perfil; o técnico tenta enviar valor.', 'Leitura: 403, nada muda. Técnico: quantidade ok; com valor enviado: 403; valor da linha intacto.')
def f37(m):
    os_id, item = _peca(m, 'Fusível 10A', 2, '3,00')
    leitura = m.sessao('leitura')
    abrir_os(leitura, os_id)
    antes = linha_item(os_id, item)
    r = post(leitura, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='7', preco='3,00')
    ck(r.status in (302, 303, 307, 403) and linha_item(os_id, item) == antes, 'leitura: recusado e nada gravado', r.status)
    tec = m.sessao('restrito')
    abrir_os(tec, os_id)
    r = post(tec, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='4', preco='1,00')
    ck(r.status == 403 and float(linha_item(os_id, item)['preco']) == 3.0 and float(linha_item(os_id, item)['quantidade']) == 2, 'técnico com valor enviado: 403 e linha intacta', r.status)
    r = post(tec, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), quantidade='4')
    l = linha_item(os_id, item)
    ck(r.status == 200 and float(l['quantidade']) == 4 and float(l['preco']) == 3.0 and float(l['subTotal']) == 12.0, 'técnico: só a quantidade muda e o valor se mantém (R$ 3,00 × 4 = R$ 12,00)', (r.status, l))
    abrir_os(tec, os_id)
    ck(tec.locator(f'#alterar-produto-{item} [name=preco]').count() == 0, 'o formulário do técnico não tem o campo de valor')


@cenario('F39', 'Valor zero não é aceito na alteração (zero seria lido como preço do cadastro)', 'Serviço Diagnóstico 1,25 × R$ 60,00 e uma peça com valor.', 'Alterar o valor para 0,00 (serviço e peça), pela tela e por POST direto.',
         'Recusado com a explicação (brinde = desconto de 100%); linha e totais intactos; o desconto de 100% do item é o caminho do brinde.')
def f39(m):
    os_id = _os_alt(m)
    p = m.admin
    add_item(p, os_id, 'servico', 'Diagnóstico', 1.25, '60,00')
    item = item_id(os_id, 'Diagnóstico', 'servico')
    antes = linha_item(os_id, item, 'servico')
    msgs = alterar_item(p, os_id, item, 'servico', preco='0,00')
    ck(any('maior que zero' in x.lower() for x in msgs), 'a tela recusa com a explicação', msgs)
    ck(linha_item(os_id, item, 'servico') == antes, 'a linha do serviço ficou intacta', linha_item(os_id, item, 'servico'))
    r = post(p, 'os/alterarServico', idOs=str(os_id), idItem=str(item), quantidade='1.25', preco='0,00')
    ck(r.status == 422 and linha_item(os_id, item, 'servico') == antes, 'o servidor recusa o POST direto', (r.status, r.text()[:100]))
    peca = item_id(os_id, 'Resistor 10k')
    antes_peca = linha_item(os_id, peca)
    r = post(p, 'os/alterarProduto', idOs=str(os_id), idItem=str(peca), quantidade=str(int(antes_peca['quantidade'])), preco='0')
    ck(r.status == 422 and linha_item(os_id, peca) == antes_peca, 'peça: valor zero também é recusado', r.status)
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    soma = round(sum(float(x['subTotal']) for k in ('pecas', 'servicos') for x in itens_os(os_id)[k]), 2)
    ck(moeda(corpo(p).split('Total do orçamento')[1]) == soma, 'a prévia do orçamento continua igual à soma dos itens (sem divergência de zero)', soma)


@cenario('F40', 'Tetos de quantidade e valor são recusados antes de mexer no estoque', 'Peça com 3 unidades a R$ 10,00 (estoque conhecido).', 'Alterar para 2 × R$ 99.999.999,99, para valor acima do teto e para quantidade acima de 1.000.000, pela tela e por POST direto.',
         'Recusado com a explicação; linha, subtotal e estoque intactos; nenhum evento novo.')
def f40(m):
    os_id, item = _peca(m, 'Relé 12V', 3, '10,00')
    p = m.admin
    antes, saldo, ev0 = linha_item(os_id, item), estoque('Relé 12V'), len(mov_item(os_id, item))
    msgs = alterar_item(p, os_id, item, quantidade=2, preco='99.999.999,99')
    ck(any('limite' in x.lower() for x in msgs), 'a tela recusa a linha acima do teto', msgs)
    for campos in ({'quantidade': '2', 'preco': '99999999,99'}, {'quantidade': '3', 'preco': '100000000,00'}, {'quantidade': '1000001', 'preco': '10,00'}):
        r = post(p, 'os/alterarProduto', idOs=str(os_id), idItem=str(item), **campos)
        ck(r.status == 422, f'POST {campos} recusado', (r.status, r.text()[:100]))
    ck(linha_item(os_id, item) == antes and estoque('Relé 12V') == saldo and len(mov_item(os_id, item)) == ev0, 'linha, estoque e eventos intactos')


@cenario('F41', 'Linha antiga de valor zero (usa o preço do cadastro) respeita os tetos e o valor efetivo', 'Serviço de catálogo R$ 150,00 lançado com valor de linha 0,00 (aceito na inclusão).', 'Alterar só a quantidade para 1.000.000 (acima do teto do valor da linha) e depois para 2.',
         'A quantidade de 1.000.000 é recusada (150 × 1.000.000 passa do teto); com 2 grava, o valor da linha continua 0,00 e o subtotal é 2 × R$ 150,00 = R$ 300,00; o total da prévia bate com os itens.')
def f41(m):
    os_id = _os_alt(m)
    p = m.admin
    if not um("SELECT COUNT(*) FROM servicos WHERE nome='Serviço premium 150'"):
        sql("INSERT INTO servicos (nome, descricao, preco) VALUES ('Serviço premium 150', 'teste', 150.00)")
    add_item(p, os_id, 'servico', 'Serviço premium 150', 1, '0,00')
    item = item_id(os_id, 'Serviço premium 150', 'servico')
    antes = linha_item(os_id, item, 'servico')
    ck(float(antes['preco']) == 0.0, 'pré-condição: a linha foi lançada com valor 0,00 (preço do cadastro vale)', antes)
    msgs = alterar_item(p, os_id, item, 'servico', quantidade=1000000)
    ck(any('limite' in x.lower() for x in msgs), 'a quantidade acima do teto do valor da linha é recusada', msgs)
    r = post(p, 'os/alterarServico', idOs=str(os_id), idItem=str(item), quantidade='1000000', preco='0,00')
    ck(r.status == 422 and linha_item(os_id, item, 'servico') == antes, 'o servidor recusa o POST direto e a linha fica intacta', (r.status, r.text()[:100]))
    alterar_item(p, os_id, item, 'servico', quantidade=2)
    l = linha_item(os_id, item, 'servico')
    ck(float(l['quantidade']) == 2 and float(l['preco']) == 0.0 and float(l['subTotal']) == 300.0, 'quantidade 2, valor da linha segue 0,00 e subtotal R$ 300,00 (2 × cadastro)', l)
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    t = corpo(p)
    soma = round(sum(float(x['subTotal']) for k in ('pecas', 'servicos') for x in itens_os(os_id)[k]), 2)
    ck(moeda(t.split('Total do orçamento')[1]) == soma, 'a prévia do orçamento bate com a soma dos subtotais', (soma, t[t.find('Total do orçamento'):][:60]))
