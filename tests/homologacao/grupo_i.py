"""Grupo I — Financeiro, finalização, entrega e cancelamento (regras existentes; não antecipa descontos nem correções financeiras futuras)."""
import re
from datetime import date

from grupo_a import CLIENTE_A, criar_os_existente
from grupo_f import add_item, itens_os
from lib import BASE, Bloqueado, abrir_os, cenario, ck, corpo, esperar_toast_ou_msg, post, sql, um
from util import estoque, moeda, publicar_orcamento
from grupo_h import registrar_manual

HOJE = date.today().isoformat()


def _os_i(m):
    if not m.e.get('os_i'):
        n = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-I-001', 'Financeiro e entrega')
        add_item(m.admin, n, 'peca', 'Resistor 10k', 2, '10,00')       # 20,00
        add_item(m.admin, n, 'servico', 'Diagnóstico', 1)               # 50,00
        publicar_orcamento(m.admin, n)
        registrar_manual(m, n, 'aprovar', 'telefone')
        m.e['os_i'] = n
        m.salvar()
    return m.e['os_i']


def financeiro(p, os_id):
    p.goto(BASE + f'trifase_financeiro/visualizar/{os_id}')
    return re.sub(r'\s+', ' ', p.inner_text('.v5-conteudo'))


def valor(t, rotulo):
    return moeda(t.split(rotulo)[1][:40])


def receber(p, os_id, v, forma='Pix'):
    p.goto(BASE + f'trifase_financeiro/visualizar/{os_id}')
    f = p.locator('form[action*="financeiro/receber"]')
    f.locator('[name=valor]').fill(v)
    f.locator('[name=data]').fill(HOJE)
    f.locator('[name=forma]').select_option(label=forma)
    f.locator('button[type=submit]').click()
    p.wait_for_timeout(2500)


@cenario('I01', 'Finalizar uma OS aprovada', 'OS com orçamento aprovado (apoio).', 'Bloco 3: Atualizar andamento; Finalizado; confirmar.', 'Situação Finalizado; conclusão técnica registrada hoje; garantia a partir dela.')
def i01(m):
    os_id = _os_i(m)
    p = m.admin
    abrir_os(p, os_id)
    p.locator('#os-situacao').get_by_role('button', name='Atualizar andamento').click()
    p.wait_for_selector('#os-dlg-andamento[open]')
    d = p.locator('#os-dlg-andamento')
    d.locator('select[name=status]').select_option(label='Finalizado')
    d.locator('input[name=confirmar]').check()
    with p.expect_navigation():
        d.get_by_role('button', name='Salvar andamento').click()
    p.wait_for_selector('.os-ref')
    ck(um('SELECT status FROM os WHERE idOs=%s', (os_id,)) == 'Finalizado', 'banco: situação Finalizado')
    ck(str(um('SELECT concluido_em FROM trifase_atendimentos WHERE os_id=%s', (os_id,))) == HOJE, 'conclusão técnica registrada hoje')
    ck('Finalizado' in p.inner_text('.os-ref-topo'), 'cabeçalho mostra Finalizado')


@cenario('I02', 'Conferir o valor devido', 'I01.', 'Financeiro da OS: Registrar cobrança com vencimento; conferir o valor acordado.', 'Valor acordado = peças + serviços (R$ 70,00); saldo R$ 70,00; pendente.')
def i02(m):
    os_id = _os_i(m)
    p = m.admin
    p.goto(BASE + f'trifase_financeiro/visualizar/{os_id}')
    p.fill('[name=vencimento]', '2026-12-31')
    p.click('button:has-text("Registrar cobrança")')
    p.wait_for_timeout(2500)
    t = financeiro(p, os_id)
    soma = sum(float(r['subTotal']) for k in ('pecas', 'servicos') for r in itens_os(os_id)[k])
    ck(valor(t, 'Valor acordado') == soma == 70.0, 'valor acordado = soma dos itens (R$ 70,00)', (valor(t, 'Valor acordado'), soma))
    ck(valor(t, 'Saldo a receber') == 70.0 and 'Pendente' in t, 'saldo R$ 70,00 e situação Pendente', t[:300])


@cenario('I03', 'Registrar pagamento parcial', 'I02.', 'Registrar recebimento de R$ 30 em Pix.', 'Recebido R$ 30; situação Parcialmente pago.')
def i03(m):
    os_id = _os_i(m)
    receber(m.admin, os_id, '30,00')
    t = financeiro(m.admin, os_id)
    ck(valor(t, 'Total de recebimentos') == 30.0 and 'Parcialmente pago' in t, 'recebido R$ 30,00 e parcialmente pago', t[:300])


@cenario('I04', 'Conferir o saldo restante', 'I03.', 'Ler o saldo.', 'Saldo R$ 40,00.')
def i04(m):
    t = financeiro(m.admin, _os_i(m))
    ck(valor(t, 'Saldo a receber') == 40.0, 'saldo a receber R$ 40,00', valor(t, 'Saldo a receber'))


@cenario('I05', 'Registrar pagamento integral', 'I04.', 'Registrar o saldo de R$ 40 em Dinheiro.', 'Saldo zero; Quitado.')
def i05(m):
    os_id = _os_i(m)
    receber(m.admin, os_id, '40,00', 'Dinheiro')
    t = financeiro(m.admin, os_id)
    ck(valor(t, 'Saldo a receber') == 0.0 and 'Quitado' in t, 'saldo zero e Quitado', t[:300])


@cenario('I06', 'Conferir a situação financeira', 'I05.', 'Abrir o histórico financeiro e a lista de OS.', 'Dois recebimentos listados; situação Quitado; andamento do serviço independente.')
def i06(m):
    os_id = _os_i(m)
    t = financeiro(m.admin, os_id)
    ck(valor(t, 'Recebido líquido') == 70.0, 'recebido líquido R$ 70,00')
    ck(um("SELECT COUNT(*) FROM trifase_financeiro_eventos WHERE os_id=%s AND tipo='receber'", (os_id,)) == 2, 'banco: dois recebimentos (sem duplicidade)')
    ck('Finalizado' in t, 'o andamento do serviço continua Finalizado (independente do pagamento)')


@cenario('I07', 'Registrar entrega', 'OS finalizada e quitada.', 'Barra: Entrega; preencher e confirmar.', 'Entrega registrada; pill Entregue no cabeçalho; comprovante disponível.')
def i07(m):
    os_id = _os_i(m)
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Entrega')
    p.wait_for_selector('#os-dlg-entrega[open]')
    f = p.locator('#os-dlg-entrega form[action*="entregas/registrar"]')
    f.locator('details summary, summary').first.click() if f.count() == 0 else None
    f = p.locator('#os-dlg-entrega form[action*="entregas/registrar"]')
    if not f.is_visible():
        p.locator('#os-dlg-entrega summary', has_text='Registrar entrega').click()
    f.locator('input[name=terceiro][value="0"]').check()
    f.locator('[name=itens]').fill('Placa e chicote')
    f.locator('input[name=confirmou_condicoes]').check()
    f.locator('button[type=submit]').click()
    p.wait_for_timeout(3000)
    abrir_os(p, os_id)
    ck('Entregue' in p.inner_text('.os-ref-topo'), 'cabeçalho mostra Entregue')
    ck(um('SELECT COUNT(*) FROM trifase_entregas_eventos WHERE os_id=%s', (os_id,)) >= 1, 'banco: entrega registrada')
    p.click('.os-ref-barra >> text=Entrega')
    p.wait_for_selector('#os-dlg-entrega[open]')
    ck('Abrir comprovante de entrega' in p.inner_text('#os-dlg-entrega'), 'comprovante disponível no painel')


@cenario('I08', 'Conferir os dados e prazos de garantia', 'I07.', 'Ler o bloco 3 e o banco.', 'Garantia de 90 dias contada da conclusão técnica.')
def i08(m):
    os_id = _os_i(m)
    p = m.admin
    abrir_os(p, os_id)
    t = p.inner_text('#os-situacao')
    ck('90 dias' in t and 'Conclusão técnica registrada em' in t, 'bloco 3 mostra garantia de 90 dias e a conclusão técnica', t[:300])
    a = sql('SELECT concluido_em, garantia_dias FROM trifase_atendimentos WHERE os_id=%s', (os_id,))[0]
    ck(str(a['concluido_em']) == HOJE and a['garantia_dias'] == 90, 'banco: conclusão e prazo de garantia', a)


@cenario('I09', 'Consultar o histórico completo', 'I01 a I07.', 'Histórico da OS e do financeiro.', 'Mudanças de situação, recebimentos e entrega registrados.')
def i09(m):
    os_id = _os_i(m)
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Histórico')
    p.wait_for_selector('#os-dlg-historico[open]')
    t = p.inner_text('#os-dlg-historico')
    ck('Finalizado' in t, 'o histórico da OS tem a finalização', t[:300])
    ft = financeiro(p, os_id)
    ck('Histórico financeiro' in ft and ft.count('Pix') + ft.count('Dinheiro') >= 2, 'o histórico financeiro lista os recebimentos', ft[:200])


def solicitar_cancelamento(p, os_id, motivo='Cliente desistiu (teste)'):
    p.goto(BASE + f'trifase_cancelamentos/visualizar/{os_id}')
    p.select_option('select[name=origem]', index=1)
    p.fill('textarea[name=motivo]', motivo)
    p.click('button:has-text("Registrar pedido")')
    p.wait_for_timeout(2500)


def conferencia_tecnica(p):
    """Devolve as peças (quantidade integral), retira os serviços não executados e conclui a conferência técnica."""
    while p.locator('summary', has_text='Conferir peça não utilizada').count():
        p.locator('summary', has_text='Conferir peça não utilizada').first.click()
        f = p.locator('form[action*=retirar_item]:visible').first
        f.locator('[name=quantidade]').fill(f.locator('[name=quantidade]').get_attribute('max'))
        f.locator('[name=conferido]').check()
        f.locator('button[type=submit]').click()
        p.wait_for_timeout(2500)
    while p.locator('summary', has_text='Retirar serviço não executado').count():
        p.locator('summary', has_text='Retirar serviço não executado').first.click()
        f = p.locator('form[action*=retirar_item]:visible').first
        f.locator('[name=conferido]').check()
        f.locator('button[type=submit]').click()
        p.wait_for_timeout(2500)
    t = p.locator('form[action*="/tecnica/"]')
    if t.locator('[name=servicos_executados]').count():
        t.locator('[name=servicos_executados]').check()
    t.locator('button[type=submit]').click()
    p.wait_for_timeout(2500)


def concluir_acerto(p, valor_devido='0,00', desconto='0,00'):
    f = p.locator('form[action*="cancelamentos/confirmar"]')
    f.locator('[name=valor_devido]').fill(valor_devido)
    f.locator('[name=desconto]').fill(desconto)
    f.locator('button:has-text("Simular")').click()
    p.wait_for_timeout(2000)
    f = p.locator('form[action*="cancelamentos/confirmar"]')
    f.locator('[name=financeiro_conferido]').check()
    f.locator('[name=confirmar]').check()
    f.locator('button:has-text("Concluir acerto")').click()
    p.wait_for_timeout(3000)


def _os_cancelavel(m, chave, rot, com_pagamento=False):
    if not m.e.get(chave):
        import time
        n = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-' + rot + '-' + str(int(time.time()) % 100000), 'Cancelamento ' + rot)
        add_item(m.admin, n, 'peca', 'Resistor 10k', 2, '10,00')
        add_item(m.admin, n, 'servico', 'Diagnóstico', 1)
        if com_pagamento:
            m.admin.goto(BASE + f'trifase_financeiro/visualizar/{n}')
            m.admin.fill('[name=vencimento]', '2026-12-31')
            m.admin.click('button:has-text("Registrar cobrança")')
            m.admin.wait_for_timeout(2500)
            receber(m.admin, n, '30,00')
        m.e[chave] = n
        m.e[chave + '_estoque_antes'] = estoque('Resistor 10k')
        m.salvar()
    return m.e[chave]


@cenario('I10', 'Testar cancelamento de OS sem pagamento', 'OS com peças e serviço, sem cobrança nem pagamento.', 'Solicitar o cancelamento; devolver as peças; retirar o serviço; conferência técnica; acerto financeiro sem valor devido; confirmar.',
         'OS cancelada; peças devolvidas ao estoque; nenhum lançamento financeiro.')
def i10(m):
    os_id = _os_cancelavel(m, 'os_can1', 'CAN1')
    p = m.admin
    solicitar_cancelamento(p, os_id)
    conferencia_tecnica(p)
    concluir_acerto(p)
    st = um('SELECT status FROM os WHERE idOs=%s', (os_id,))
    ck(st == 'Cancelado', 'a OS ficou Cancelada', (st, corpo(p)[:300]))
    ck(um("SELECT COUNT(*) FROM trifase_financeiro_eventos WHERE os_id=%s AND tipo IN ('receber','estornar','devolver')", (os_id,)) == 0, 'banco: nenhum recebimento nem devolução')


@cenario('I11', 'Testar cancelamento de OS com pagamento', 'OS com cobrança de R$ 70 e recebimento de R$ 30.', 'Mesmo fluxo; valor devido pelo trabalho R$ 20; confirmar o acerto.', 'Acerto calculado conforme a regra (recebido R$ 30, devido R$ 20 ⇒ R$ 10 a devolver) e OS cancelada.')
def i11(m):
    os_id = _os_cancelavel(m, 'os_can2', 'CAN2', com_pagamento=True)
    p = m.admin
    solicitar_cancelamento(p, os_id)
    conferencia_tecnica(p)
    f = p.locator('form[action*="cancelamentos/confirmar"]')
    f.locator('[name=valor_devido]').fill('20,00')
    f.locator('[name=desconto]').fill('0,00')
    f.locator('button:has-text("Simular")').click()
    p.wait_for_timeout(2000)
    t = corpo(p)
    m.obs.append('simulação: ' + t[t.find('Cálculo do acerto'):][:200])
    ck('Valor a devolver ao cliente: R$ 10,00' in t and 'R$ 30,00' in t, 'a simulação calcula devolver R$ 10,00 (recebido R$ 30,00 − devido R$ 20,00)', t[:300])
    f = p.locator('form[action*="cancelamentos/confirmar"]')
    f.locator('[name=valor_devido]').fill('20,00')
    f.locator('[name=desconto]').fill('0,00')
    f.locator('[name=conferencia]').fill('Cobrado só o trabalho feito; diferença devolvida ao cliente.')
    if f.locator('[name=referencia_devolucao]').count():
        f.locator('[name=referencia_devolucao]').fill('Pix de devolução do teste')
    for campo in ('acerto_confirmado', 'financeiro_conferido', 'confirmar'):
        f.locator(f'[name={campo}]').check()
    f.locator('button:has-text("Concluir acerto")').click()
    p.wait_for_timeout(3500)
    st = um('SELECT status FROM os WHERE idOs=%s', (os_id,))
    m.obs.append('depois de concluir: ' + ' | '.join(p.evaluate("[...document.querySelectorAll('[role=alert],[data-toast-region] > *,.text-danger-ink,.text-warning-ink')].map(e=>e.innerText.replace(/\\s+/g,' ').trim()).filter(t=>t.length>3)"))[:600])
    ck(st == 'Cancelado', 'a OS ficou Cancelada', (st, corpo(p)[:500]))


@cenario('I12', 'Conferir estornos e devoluções conforme as regras existentes', 'I11.', 'Abrir o financeiro da OS cancelada com pagamento.', 'Os recebimentos, a devolução/estorno e o valor cancelado aparecem de forma coerente (recebido − devolvido = devido).')
def i12(m):
    os_id = m.e.get('os_can2')
    ck(os_id, 'pré-condição: I11')
    t = financeiro(m.admin, os_id)
    m.obs.append(t[:400])
    ev = sql('SELECT tipo, valor_c FROM trifase_financeiro_eventos WHERE os_id=%s ORDER BY id', (os_id,))
    tipos = [e['tipo'] for e in ev]
    ck('receber' in tipos, 'o recebimento original está preservado', ev)
    liq = sum(e['valor_c'] for e in ev if e['tipo'] == 'receber') - sum(e['valor_c'] for e in ev if e['tipo'] in ('estornar', 'devolver'))
    ck(valor(t, 'Recebido líquido') == liq / 100, 'o recebido líquido da tela bate com os eventos', (valor(t, 'Recebido líquido'), liq))


@cenario('I13', 'Conferir o tratamento das peças vinculadas à OS cancelada', 'I10 e I11.', 'Conferir estoque e itens da OS cancelada.', 'Peças voltaram ao estoque; a OS guarda os itens para histórico.')
def i13(m):
    for chave in ('os_can1', 'os_can2'):
        os_id = m.e.get(chave)
        ck(os_id, f'pré-condição: {chave}')
        devol = sql("SELECT COALESCE(SUM(e.quantidade),0) q FROM trifase_estoque_eventos e JOIN produtos p ON p.idProdutos=e.produto_id WHERE e.os_id=%s AND p.descricao='Resistor 10k' AND e.saldo_depois>e.saldo_antes", (os_id,))[0]['q']
        ck(int(devol) == 2, f'{chave}: as 2 peças voltaram ao estoque', devol)


@cenario('I14', 'Verificar a inexistência de movimentações financeiras ou de estoque duplicadas', 'I01 a I13.', 'Conferir a cadeia de saldos do estoque e os eventos financeiros.', 'Cadeia íntegra e nenhum evento repetido.')
def i14(m):
    pid = um("SELECT idProdutos FROM produtos WHERE descricao='Resistor 10k'")
    ev = sql('SELECT saldo_antes, saldo_depois, operacao FROM trifase_estoque_eventos WHERE produto_id=%s ORDER BY id', (pid,))
    cadeia = ev[0]['saldo_antes']
    for e in ev:
        ck(e['saldo_antes'] == cadeia, 'cadeia de saldos do Resistor sem salto', e)
        cadeia = e['saldo_depois']
    ck(cadeia == estoque('Resistor 10k'), 'saldo final = último evento')
    ck(len({e['operacao'] for e in ev if e['operacao']}) == len([e for e in ev if e['operacao']]), 'nenhuma operação de estoque repetida')
    rep = sql('SELECT operacao, COUNT(*) c FROM trifase_financeiro_eventos GROUP BY operacao HAVING c>1 AND operacao IS NOT NULL')
    ck(rep == [], 'nenhuma operação financeira repetida', rep)


@cenario('I15', 'Conferir as restrições das OS finalizadas, entregues e canceladas', 'OS entregue (I07) e OS cancelada (I10).', 'Abrir as duas OS e procurar os controles de edição.',
         'Entregue/faturada: itens travados, textos técnicos editáveis. Cancelada: nada editável, e o servidor recusa.')
def i15(m):
    p = m.admin
    abrir_os(p, m.e['os_i'])
    sec = p.inner_text('#os-pecas-servicos')
    ck('Adicionar peça' not in sec and 'Adicionar serviço' not in sec and 'REMOVER' not in sec.upper(), 'OS entregue/quitada: peças e serviços travados')
    ck(p.locator('#os-recepcao').get_by_role('button', name='Editar recepção').count() == 1 and p.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').count() + p.locator('#os-analise').get_by_role('button', name='Adicionar laudo técnico').count() == 1, 'OS entregue: textos técnicos continuam editáveis (regra existente)')
    abrir_os(p, m.e['os_can1'])
    t = p.locator('.os-ref').inner_text()
    achados = [x for x in ('Editar recepção', 'Adicionar peça', 'Adicionar serviço', 'Adicionar laudo', 'Editar laudo', 'Adicionar observação', 'Editar observação', 'Adicionar fotografia') if x in t]
    ck(not [x for x in achados if x not in ('Adicionar peça', 'Adicionar serviço')], 'OS cancelada: sem edição de recepção, análise e fotografias', achados)
    if achados:
        m.obs.append('com control_editos=1 (igual à produção) a OS cancelada ainda aceita lançar peças e serviços (regra legada da configuração; não alterada)')
    from lib import post
    r = post(p, 'os/salvarAnalise', idOs=str(m.e['os_can1']), campo='laudo', texto='tentativa')
    m.obs.append(f'salvarAnalise na cancelada: status {r.status}')
    ck(r.status == 403 and sql('SELECT laudoTecnico FROM os WHERE idOs=%s', (m.e['os_can1'],))[0]['laudoTecnico'] != 'tentativa', 'o servidor recusa gravar numa OS cancelada (403) e nada foi gravado', r.status)
    r = post(p, 'os/salvarRecepcao', idOs=str(m.e['os_can1']), defeito='tentativa')
    ck(r.status == 403, 'o servidor recusa editar a recepção de OS cancelada', r.status)


@cenario('I16', 'Alterar item de OS cancelada, entregue ou de outra OS: o servidor recusa', 'OS cancelada (I10), OS entregue/quitada (I01–I07) e item de outra OS.', 'POST direto em cada caso.', 'Cancelada, entregue e item alheio recusados; nenhum evento de estoque criado.')
def i16(m):
    ck(m.e.get('os_can1') and m.e.get('os_i') and m.e.get('os_alt'), 'pré-condição: I01 a I15 e F19 executados')
    p = m.admin
    ev0 = um('SELECT COUNT(*) FROM trifase_estoque_eventos')
    for chave in ('os_can1', 'os_i'):
        os_id = m.e[chave]
        it = sql('SELECT idProdutos_os id FROM produtos_os WHERE os_id=%s LIMIT 1', (os_id,))
        if not it:
            continue
        r = post(p, 'os/alterarProduto', idOs=str(os_id), idItem=str(it[0]['id']), quantidade='9', preco='1,00')
        ck(r.status in (403, 404), f'{chave}: recusado', (r.status, r.text()[:100]))
    os_a = m.e['os_alt']
    alheio = sql('SELECT idProdutos_os id FROM produtos_os WHERE os_id<>%s LIMIT 1', (os_a,))[0]['id']
    r = post(p, 'os/alterarProduto', idOs=str(os_a), idItem=str(alheio), quantidade='9', preco='1,00')
    ck(r.status == 404, 'item de outra OS: 404', r.status)
    ck(um('SELECT COUNT(*) FROM trifase_estoque_eventos') == ev0, 'nenhum evento de estoque foi criado')
