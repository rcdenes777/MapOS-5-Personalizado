"""Grupo B — Correções de cliente e equipamento."""
import hashlib
import json

from lib import BASE, Falha, autocomplete, cenario, ck, corpo, abrir_os, sql, um, esperar_toast_ou_msg
from grupo_a import CLIENTE_A, criar_os_existente
from preparo import base

CLIENTE_B = 'Cliente Homolog B'


def _hash_ref(os_id):
    return hashlib.sha256((um('SELECT referencia FROM trifase_os_equipamentos WHERE os_id=%s', (os_id,)) or '').encode()).hexdigest()[:12]


def _apoio(m):
    """Cliente B e uma segunda OS com o mesmo cadastro Samsung (para provar que as demais OS ficam preservadas)."""
    if not m.e.get('cliente_b'):
        p = m.admin
        p.goto(BASE + 'clientes/adicionar')
        p.fill('[name=nomeCliente]', CLIENTE_B)
        p.fill('[name=email]', 'homolog.b@example.invalid')
        p.click('button:has-text("Cadastrar cliente")')
        p.wait_for_timeout(2000)
        m.e['cliente_b'] = um('SELECT idClientes FROM clientes WHERE nomeCliente=%s', (CLIENTE_B,))
        ck(m.e['cliente_b'], 'cliente B cadastrado')
    if not m.e.get('os_samsung2'):
        m.e['os_samsung2'] = criar_os_existente(m, CLIENTE_B, 'DB92', 'Samsung', 'SELO-S2-001', 'Segunda OS do mesmo cadastro')
        m.e['ref_s2_antes'] = _hash_ref(m.e['os_samsung2'])
    m.e['modelo_samsung'] = um('SELECT m.id FROM trifase_os_equipamentos v JOIN trifase_equipamentos u ON u.id=v.equipamento_id JOIN trifase_equipamento_modelos m ON m.id=u.modelo_id WHERE v.os_id=%s', (m.e['os_a'],))
    m.salvar()


def _ficha(m, os_id):
    p = m.admin
    abrir_os(p, os_id)
    with p.expect_navigation():
        p.locator('#os-identificacao a', has_text='Cadastro técnico do equipamento').click()
    return p


def _salvar_tecnico(p, campos, motivo, voltar=False):
    f = p.locator('form[action*="trifase_cadastros/tecnico"]')
    for rotulo, valor in campos.items():
        p.get_by_label(rotulo, exact=True).select_option(label=valor)
    f.locator('[name=motivo]').fill(motivo)
    f.locator('[name=confirmar]').check()
    with p.expect_navigation():
        f.locator('button:has-text("Salvar e voltar à OS de origem")' if voltar else 'button:has-text("Salvar características")').click()


def _cancelar_com_justificativa(m, os_id):
    """Cancelamento completo da OS (pedido com motivo, conferência técnica e acerto financeiro), como a regra de negócio manda."""
    from grupo_i import conferencia_tecnica, concluir_acerto, solicitar_cancelamento
    p = m.admin
    solicitar_cancelamento(p, os_id, 'Cliente identificado incorretamente na abertura (teste)')
    conferencia_tecnica(p)
    concluir_acerto(p)


@cenario('B01', 'Cliente incorreto: a OS é cancelada com justificativa e uma nova OS é aberta com o cliente certo', 'OS aberta no nome do cliente A com equipamento; o correto era o cliente B (regra do proprietário).',
         'Tentar trocar o cliente em Editar OS (a mensagem explica o caminho); cancelar a OS com a justificativa; abrir nova OS para o cliente B.',
         'A troca é recusada com a mensagem da regra; a OS errada fica Cancelada com a justificativa no histórico; a nova OS nasce no cliente B.')
def b01(m):
    ck(m.e.get('os_a'), 'pré-condição: OS do grupo A')
    base(m)
    _apoio(m)
    p = m.admin
    p.goto(BASE + f"os/editar/{m.e['os_a']}")
    p.wait_for_selector('#campo-cliente')
    autocomplete(p, '#campo-cliente', 'Homolog B', CLIENTE_B)
    p.click('button:has-text("Salvar alterações")')
    p.wait_for_timeout(2500)
    ck(um('SELECT clientes_id FROM os WHERE idOs=%s', (m.e['os_a'],)) == m.e['cliente_a'], 'a troca direta foi recusada: a OS continua no cliente A')
    ck('cancele esta OS com a justificativa e abra uma nova OS' in corpo(p), 'a mensagem diz o caminho (cancelar com justificativa e abrir nova OS)', corpo(p)[:300])
    _cancelar_com_justificativa(m, m.e['os_a'])
    ck(um('SELECT status FROM os WHERE idOs=%s', (m.e['os_a'],)) == 'Cancelado', 'a OS errada ficou Cancelada')
    ck('Cliente identificado incorretamente' in (um('SELECT motivo FROM trifase_cancelamentos WHERE os_id=%s ORDER BY id LIMIT 1', (m.e['os_a'],)) or ''), 'a justificativa ficou registrada no pedido de cancelamento')
    m.e['os_a_errada'] = m.e['os_a']
    m.e['os_a'] = criar_os_existente(m, CLIENTE_B, 'DB92', 'Samsung', 'SELO-CORRETA', 'Reinicia sozinha')
    m.salvar()
    m.obs.append(f"OS cancelada #{m.e['os_a_errada']}; nova OS #{m.e['os_a']}")


@cenario('B02', 'Conferir se o cliente correto aparece na nova OS e o histórico da errada foi preservado', 'B01 concluído.', 'Abrir a nova OS e a OS cancelada.',
         'A nova OS mostra o cliente B; a OS cancelada continua mostrando o cliente A como foi registrada.')
def b02(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    topo = p.inner_text('.os-ref-topo')
    ck(CLIENTE_B in topo and CLIENTE_A not in topo, 'a nova OS mostra o cliente B', topo[:200])
    p.reload()
    p.wait_for_selector('.os-ref')
    ck(CLIENTE_B in p.inner_text('.os-ref-topo'), 'persistiu após recarregar')
    abrir_os(p, m.e['os_a_errada'])
    ck(CLIENTE_A in p.inner_text('.os-ref-topo') and 'Cancelado' in p.inner_text('.os-ref-topo'), 'a OS cancelada preserva o cliente A e a situação Cancelado')


@cenario('B03', 'Complementar informações técnicas do equipamento (abrir o cadastro técnico a partir da OS)', 'OS do A06.',
         'Na OS, bloco 1: Cadastro técnico do equipamento.', 'Abre a ficha do equipamento com o contexto da OS de origem e o botão Voltar à OS de origem.')
def b03(m):
    p = _ficha(m, m.e['os_a'])
    ck(f"os={m.e['os_a']}" in p.url, 'o contexto da OS vai no endereço', p.url)
    faixa = p.locator('#contexto-os').inner_text().lower()
    ck('voltar à os de origem' in faixa and f"#{str(m.e['os_a']).zfill(3)}" in faixa, 'faixa com o número da OS e o botão Voltar', faixa)
    ck(p.get_by_label('Tensão', exact=True).input_value() == '' and p.get_by_label('Tecnologia', exact=True).input_value() == '', 'tensão e tecnologia ainda não informadas no cadastro')


@cenario('B04', 'Informar tensão anteriormente desconhecida', 'Ficha aberta pela OS (B03).', 'Escolher Tensão 220 V, informar o motivo, confirmar e salvar.',
         'Valor gravado no cadastro; a ficha continua com o contexto da OS; o histórico do cadastro registra a alteração.')
def b04(m):
    p = _ficha(m, m.e['os_a'])
    _salvar_tecnico(p, {'Tensão': '220 V'}, 'Tensão lida na etiqueta')
    ck(f"os={m.e['os_a']}" in p.url and p.locator('#contexto-os').count() == 1, 'depois de salvar, a ficha mantém o contexto da OS', p.url)
    ck(p.get_by_label('Tensão', exact=True).input_value() != '', 'tensão persistiu (recarregada)')
    ck(um("SELECT COUNT(*) FROM trifase_catalogo_valores v JOIN trifase_catalogo_atributos a ON a.id=v.atributo_id WHERE v.modelo_id=%s AND a.chave='tensao'", (m.e['modelo_samsung'],)) >= 1, 'banco: valor da tensão gravado')


@cenario('B05', 'Informar tecnologia anteriormente desconhecida', 'B04 concluído.', 'Escolher Tecnologia Inverter, informar o motivo e salvar.', 'Valor gravado no cadastro.')
def b05(m):
    p = _ficha(m, m.e['os_a'])
    _salvar_tecnico(p, {'Tecnologia': 'Inverter'}, 'Tecnologia confirmada')
    ck(p.get_by_label('Tecnologia', exact=True).input_value() != '', 'tecnologia persistiu')
    ck(um("SELECT COUNT(*) FROM trifase_catalogo_valores v JOIN trifase_catalogo_atributos a ON a.id=v.atributo_id WHERE v.modelo_id=%s AND a.chave='tecnologia'", (m.e['modelo_samsung'],)) >= 1, 'banco: valor da tecnologia gravado')


@cenario('B06', 'Salvar o cadastro e retornar diretamente à OS de origem', 'OS aberta e rolada até o fim; ficha aberta pela OS.',
         'Alterar as observações do cadastro e usar "Salvar e voltar à OS de origem".', 'Volta direto à OS (sem passar pela listagem), na mesma posição de rolagem.')
def b06(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    link = p.locator('#os-identificacao a', has_text='Cadastro técnico do equipamento')
    p.evaluate('window.scrollTo(0, 120)')  # a pessoa rola até o bloco 1 e clica no link (a posição guardada é a do clique)
    p.wait_for_timeout(300)
    y0 = p.evaluate('Math.round(scrollY)')
    ck(y0 >= 100, 'a OS foi rolada até o bloco do link', y0)
    with p.expect_navigation():
        link.click(position={'x': 5, 'y': 5}, no_wait_after=False)
    ficha = p.locator('form[action*="trifase_cadastros/tecnico"]')
    ficha.locator('[name=observacoes]').fill('Observação do cadastro registrada ao voltar para a OS')
    ficha.locator('[name=motivo]').fill('Teste de retorno')
    ficha.locator('[name=confirmar]').check()
    with p.expect_navigation():
        ficha.locator('button:has-text("Salvar e voltar à OS de origem")').click()
    p.wait_for_selector('.os-ref')
    p.wait_for_timeout(600)
    ck(f"/os/visualizar/{m.e['os_a']}" in p.url and '/os/gerenciar' not in p.url, 'voltou direto à OS de origem', p.url)
    y1 = p.evaluate('Math.round(scrollY)')
    ck(abs(y1 - y0) <= 80, 'a posição de rolagem foi preservada', (y0, y1))
    m.obs.append(f'rolagem {y0}→{y1}')


@cenario('B07', 'Aplicar as informações complementadas à OS atual, pela opção explícita', 'OS em atendimento (Aberto); cadastro com tensão e tecnologia novas.',
         'Na OS, bloco 1: conferir as diferenças e usar "Atualizar identificação técnica desta OS".',
         'A OS passa a mostrar Inverter e 220 V; a diferença some; o registro anterior e a alteração ficam no histórico; só esta OS muda.')
def b07(m):
    os_id = m.e['os_a']
    p = m.admin
    abrir_os(p, os_id)
    aviso = p.locator('#referencia-desatualizada')
    ck(aviso.count() == 1, 'a OS avisa que o cadastro mudou depois da entrada')
    ck('Tecnologia' in aviso.inner_text() and 'Inverter' in aviso.inner_text() and '220 V' in aviso.inner_text(), 'o aviso lista tecnologia e tensão', aviso.inner_text()[:200])
    ck('Inverter' not in p.locator('#os-identificacao details').inner_text(), 'antes da atualização a OS ainda não mostra Inverter (retrato da entrada)')
    antes = _hash_ref(os_id)
    aviso.get_by_role('button', name='Atualizar identificação técnica desta OS').click()
    p.wait_for_load_state()
    p.wait_for_selector('.os-ref')
    p.wait_for_timeout(800)
    p.reload()
    p.wait_for_selector('.os-ref')
    p.locator('#os-identificacao details summary').click()
    ck('Inverter' in p.locator('#os-identificacao').inner_text() and '220 V' in p.locator('#os-identificacao').inner_text(), 'a OS mostra Inverter e 220 V depois de recarregar')
    ck(p.locator('#referencia-desatualizada').count() == 0, 'a diferença não é mais exibida')
    ck(_hash_ref(os_id) != antes, 'banco: o retrato técnico da OS mudou')
    ck(um("SELECT COUNT(*) FROM trifase_cadastros_eventos WHERE tipo='ref_os' AND recurso_id=%s", (os_id,)) == 1, 'banco: o retrato anterior foi guardado no histórico')
    ck('Inverter' not in (um("SELECT antes FROM trifase_cadastros_eventos WHERE tipo='ref_os' AND recurso_id=%s", (os_id,)) or ''), 'o registro guardado é o retrato anterior (sem Inverter)')
    ck(um("SELECT COUNT(*) FROM anotacoes_os WHERE os_id=%s AND anotacao LIKE 'Identificação técnica atualizada%%' OR (os_id=%s AND anotacao LIKE '%%Identificação técnica atualizada%%')", (os_id, os_id)) >= 1, 'o histórico da OS registra a atualização')


@cenario('B08', 'Equipamento incorreto: a OS é cancelada com justificativa e uma nova OS é aberta com o equipamento certo', 'OS aberta com a placa LG (A04); o correto era a Samsung (regra do proprietário).',
         'Conferir que não há operação de trocar o equipamento; cancelar a OS com a justificativa; abrir nova OS com a placa Samsung.',
         'A OS da LG fica Cancelada com a justificativa; a nova OS nasce vinculada à Samsung.')
def b08(m):
    os_id = m.e.get('os_lg')
    ck(os_id, 'pré-condição: OS do A04')
    p = m.admin
    abrir_os(p, os_id)
    botoes = [b.inner_text().strip().lower() for b in p.locator('#os-identificacao button, #os-identificacao a').all()]
    ck(not [b for b in botoes if 'trocar' in b or 'substituir' in b], 'não existe operação de trocar o equipamento (regra: cancelar e abrir outra OS)', botoes)
    _cancelar_com_justificativa(m, os_id)
    ck(um('SELECT status FROM os WHERE idOs=%s', (os_id,)) == 'Cancelado', 'a OS da LG ficou Cancelada')
    ck('identificado incorretamente' in (um('SELECT motivo FROM trifase_cancelamentos WHERE os_id=%s ORDER BY id LIMIT 1', (os_id,)) or ''), 'a justificativa ficou registrada')
    m.e['os_equip_nova'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-EQUIP-CERTO', 'Equipamento correto')
    m.salvar()
    m.obs.append(f"OS cancelada #{os_id}; nova OS #{m.e['os_equip_nova']}")


@cenario('B09', 'Conferir códigos, marca, modelo e atributos da nova OS (equipamento correto)', 'B08.', 'Abrir a nova OS e conferir o bloco 1.', 'Marca, modelo e códigos da Samsung.')
def b09(m):
    p = m.admin
    abrir_os(p, m.e['os_equip_nova'])
    t = p.locator('#os-identificacao').inner_text()
    ck('Samsung' in t and 'DB92-05593L' in t, 'a nova OS mostra a placa Samsung', t[:300])
    v = sql('SELECT marca, modelo FROM trifase_os_equipamentos WHERE os_id=%s', (m.e['os_equip_nova'],))[0]
    ck((v['marca'], v['modelo']) == ('Samsung', 'DB92-05593L'), 'banco: vínculo da nova OS com a Samsung', v)


@cenario('B10', 'Verificar se a nova OS não traz atributos do equipamento incorreto', 'B08.', 'Procurar dados da LG na nova OS.', 'Nada da LG (marca, código PCB, linha).')
def b10(m):
    p = m.admin
    abrir_os(p, m.e['os_equip_nova'])
    p.locator('#os-identificacao details summary').click()
    t = p.locator('#os-identificacao').inner_text()
    ck('LG' not in t.split() and 'EBR80236601' not in t and 'Dual Inverter' not in t, 'sem dados da LG na nova OS', t[:300])
    antiga = abrir_os(p, m.e['os_lg'])
    ck('EBR80236601' in p.locator('#os-identificacao').inner_text() or 'LG' in p.locator('#os-identificacao').inner_text(), 'a OS cancelada preserva o equipamento como foi registrado')


@cenario('B11', 'Verificar se outras OS vinculadas ao cadastro anterior permaneceram preservadas', 'Segunda OS com o mesmo cadastro Samsung (apoio) e a OS LG.',
         'Depois das alterações de cadastro e da atualização da OS A, conferir a segunda OS.', 'A segunda OS mantém exatamente o retrato técnico da entrada.')
def b11(m):
    ck(m.e.get('os_samsung2'), 'pré-condição: OS de apoio')
    ck(_hash_ref(m.e['os_samsung2']) == m.e['ref_s2_antes'], 'banco: o retrato técnico da outra OS não mudou')
    p = m.admin
    abrir_os(p, m.e['os_samsung2'])
    p.locator('#os-identificacao details summary').click()
    ck('Inverter' not in p.locator('#os-identificacao details').inner_text(), 'a outra OS não mostra Inverter no retrato técnico (só o aviso de diferença)')
    ck(p.locator('#referencia-desatualizada').count() == 1, 'a outra OS apenas informa que o cadastro mudou (sem alterar nada sozinha)')


@cenario('B12', 'Conferir o registro das alterações no histórico', 'B04 a B07.', 'Abrir o histórico da OS e o histórico do cadastro.',
         'Atualização da OS no histórico da OS; alterações técnicas no histórico do cadastro, com motivo.')
def b12(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    p.click('.os-ref-barra >> text=Histórico')
    p.wait_for_selector('#os-dlg-historico[open]')
    ck('Identificação técnica atualizada' in p.inner_text('#os-dlg-historico'), 'o histórico da OS mostra a atualização da identificação', p.inner_text('#os-dlg-historico')[:300])
    p.keyboard.press('Escape')
    p.goto(BASE + f"trifase_cadastros/modelo/{m.e['modelo_samsung']}")
    p.locator('details:has(> summary:has-text("Histórico das alterações")) > summary').click()
    t = corpo(p)
    ck('Tecnologia confirmada' in t, 'o histórico do cadastro mostra a alteração da tecnologia com o motivo')
    ck(um("SELECT COUNT(*) FROM trifase_cadastros_eventos WHERE tipo='modelo' AND recurso_id=%s AND motivo='Tensão lida na etiqueta'", (m.e['modelo_samsung'],)) == 1, 'banco: a alteração da tensão está registrada com o motivo')
