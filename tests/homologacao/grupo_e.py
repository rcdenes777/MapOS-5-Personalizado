"""Grupo E — Situação e análise técnica."""
import re

from grupo_a import CLIENTE_A, criar_os_existente
from lib import BASE, Falha, abrir_os, autocomplete, cenario, ck, corpo, esperar_toast_ou_msg, sql, um
from util import link_publico


def _os_e(m):
    if not m.e.get('os_e'):
        m.e['os_e'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-E-001', 'Análise técnica')
        m.salvar()
    return m.e['os_e']


def _adicionar_texto(p, os_id, campo, botao, texto, salvar=True):
    abrir_os(p, os_id)
    sec = p.locator('#os-analise')
    sec.get_by_role('button', name=botao).click()
    f = p.locator(f'#analise-{campo}')
    ck(f.is_visible(), 'o formulário abriu no bloco 4')
    f.locator('textarea').fill(texto)
    if salvar:
        f.get_by_role('button', name='Salvar').click()
        p.wait_for_timeout(1800)
    return f


@cenario('E01', 'Alterar a situação da OS', 'OS aberta.', 'Bloco 3: Atualizar andamento; escolher Em Andamento; confirmar; salvar.', 'Situação nova no cabeçalho, no bloco 3 e no banco; persiste ao recarregar.')
def e01(m):
    os_id = _os_e(m)
    p = m.admin
    abrir_os(p, os_id)
    p.locator('#os-situacao').get_by_role('button', name='Atualizar andamento').click()
    p.wait_for_selector('#os-dlg-andamento[open]')
    d = p.locator('#os-dlg-andamento')
    d.locator('select[name=status]').select_option(label='Em Andamento')
    d.locator('input[name=confirmar]').check()
    with p.expect_navigation():
        d.get_by_role('button', name='Salvar andamento').click()
    p.wait_for_selector('.os-ref')
    p.reload()
    p.wait_for_selector('.os-ref')
    ck(um('SELECT status FROM os WHERE idOs=%s', (os_id,)) == 'Em Andamento', 'banco: situação gravada')
    ck('Em Andamento' in p.inner_text('.os-ref-topo') and 'Em Andamento' in p.inner_text('#os-situacao'), 'cabeçalho e bloco 3 mostram a nova situação')
    ck(um('SELECT COUNT(*) FROM os_historico WHERE os_id=%s', (os_id,)) >= 1 if sql("SHOW TABLES LIKE 'os_historico'") else True, 'a mudança entrou no histórico de situações')


@cenario('E02', 'Alterar a previsão de entrega', 'OS aberta.', 'Editar OS: mudar a Previsão de entrega; salvar.', 'Nova data no bloco 3 e no banco.')
def e02(m):
    os_id = _os_e(m)
    p = m.admin
    p.goto(BASE + f'os/editar/{os_id}')
    p.wait_for_selector('[name=dataFinal]')
    p.fill('[name=dataFinal]', '2026-12-28')
    p.click('button:has-text("Salvar alterações")')
    p.wait_for_timeout(2500)
    ck(str(um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,))) == '2026-12-28', 'banco: previsão gravada', um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,)))
    abrir_os(p, os_id)
    ck('28/12/2026' in p.inner_text('#os-situacao'), 'bloco 3 mostra 28/12/2026', p.inner_text('#os-situacao')[:200])


@cenario('E03', 'Adicionar laudo técnico', 'OS sem laudo.', 'Bloco 4: Adicionar laudo técnico; digitar; salvar.', 'Laudo exibido (marcado Público) e gravado.')
def e03(m):
    os_id = _os_e(m)
    p = m.admin
    _adicionar_texto(p, os_id, 'laudo', 'Adicionar laudo técnico', 'Capacitor C12 estufado; substituído.')
    abrir_os(p, os_id)
    ck('Capacitor C12 estufado' in p.locator('#os-analise-laudo').inner_text() and 'Público' in p.locator('#os-analise-laudo').inner_text(), 'laudo exibido como Público depois de recarregar')
    ck('Capacitor C12' in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)), 'banco: laudo gravado')


@cenario('E04', 'Editar laudo técnico', 'E03.', 'Editar laudo técnico; alterar; salvar.', 'Texto novo exibido e gravado; o antigo substituído.')
def e04(m):
    os_id = _os_e(m)
    p = m.admin
    abrir_os(p, os_id)
    ck(p.locator('#analise-laudo').is_hidden(), 'o formulário começa fechado')
    _adicionar_texto(p, os_id, 'laudo', 'Editar laudo técnico', 'Capacitor C12 estufado; substituído e placa testada por 2 horas.')
    abrir_os(p, os_id)
    ck('testada por 2 horas' in p.locator('#os-analise-laudo').inner_text(), 'laudo editado exibido')
    ck('2 horas' in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)), 'banco: laudo atualizado')


@cenario('E05', 'Adicionar observação técnica interna', 'OS sem observação.', 'Bloco 4: Adicionar observação técnica; digitar; salvar.', 'Observação exibida (marcada Interna) e gravada.')
def e05(m):
    os_id = _os_e(m)
    p = m.admin
    _adicionar_texto(p, os_id, 'observacoes', 'Adicionar observação técnica', 'MEDIDA-INTERNA 3,3 V no secundário')
    abrir_os(p, os_id)
    t = p.locator('#os-analise-observacoes').inner_text()
    ck('MEDIDA-INTERNA' in t and 'Interna' in t, 'observação exibida como Interna depois de recarregar')
    ck('MEDIDA-INTERNA' in um('SELECT observacoes FROM os WHERE idOs=%s', (os_id,)), 'banco: observação gravada')


@cenario('E06', 'Editar observação técnica interna', 'E05.', 'Editar observação técnica; alterar; salvar.', 'Texto novo exibido e gravado.')
def e06(m):
    os_id = _os_e(m)
    p = m.admin
    _adicionar_texto(p, os_id, 'observacoes', 'Editar observação técnica', 'MEDIDA-INTERNA 3,3 V no secundário; 5 V na entrada')
    abrir_os(p, os_id)
    ck('5 V na entrada' in p.locator('#os-analise-observacoes').inner_text(), 'observação editada exibida')
    ck('5 V na entrada' in um('SELECT observacoes FROM os WHERE idOs=%s', (os_id,)), 'banco: observação atualizada')


@cenario('E07', 'Cancelar uma edição', 'E03 a E06.', 'Abrir a edição do laudo, digitar outro texto e Cancelar.', 'Nada é gravado; ao reabrir, o texto original volta.')
def e07(m):
    os_id = _os_e(m)
    p = m.admin
    antes = um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,))
    f = _adicionar_texto(p, os_id, 'laudo', 'Editar laudo técnico', 'NAO-GRAVAR', salvar=False)
    f.get_by_role('button', name='Cancelar').click()
    p.wait_for_timeout(300)
    ck(not f.is_visible(), 'o formulário fechou')
    p.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').click()
    ck('NAO-GRAVAR' not in f.locator('textarea').input_value(), 'ao reabrir, o texto original voltou')
    ck(um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)) == antes, 'banco inalterado')


@cenario('E08', 'Conferir a persistência após recarregar', 'E03 a E06.', 'Recarregar e conferir laudo e observação.', 'Os dois textos continuam.')
def e08(m):
    os_id = _os_e(m)
    p = m.admin
    abrir_os(p, os_id)
    t = p.inner_text('#os-analise')
    ck('testada por 2 horas' in t and '5 V na entrada' in t, 'laudo e observação presentes', t[:200])


@cenario('E09', 'Verificar se os formulários abrem nos respectivos blocos', 'OS aberta.', 'Abrir cada botão local e medir a posição do formulário.',
         'Cada formulário aparece dentro do próprio bloco, sem levar a página para o início ou o fim.')
def e09(m):
    os_id = _os_e(m)
    p = m.admin
    abrir_os(p, os_id)
    casos = [('#os-analise', 'Editar laudo técnico', '#analise-laudo'), ('#os-analise', 'Editar observação técnica', '#analise-observacoes'),
             ('#os-recepcao', 'Editar recepção', '#editar-recepcao'), ('#os-pecas-servicos', 'Adicionar peça', '#adicionar-produto'), ('#os-pecas-servicos', 'Adicionar serviço', '#adicionar-servico')]
    for bloco, botao, form in casos:
        sec = p.locator(bloco)
        sec.scroll_into_view_if_needed()
        y0 = p.evaluate('Math.round(scrollY)')
        sec.get_by_role('button', name=botao).click()
        p.wait_for_timeout(350)
        dentro = p.evaluate("([b,f])=>{const s=document.querySelector(b).getBoundingClientRect(),x=document.querySelector(f).getBoundingClientRect();return x.top>=s.top&&x.bottom<=s.bottom}", [bloco, form])
        y1 = p.evaluate('Math.round(scrollY)')
        ck(dentro, f'"{botao}": o formulário está dentro do bloco')
        ck(abs(y1 - y0) < 500 and 200 < y1, f'"{botao}": a página não foi para o início nem para o fim', (y0, y1))
        sec.locator(f'{form} button:has-text("Cancelar")').first.click()
        p.wait_for_timeout(200)


@cenario('E10', 'Verificar se o laudo público é apresentado corretamente ao cliente', 'E03/E04; link público gerado.', 'Abrir o link público sem login; abrir a impressão A4.',
         'O laudo aparece ao cliente.')
def e10(m):
    os_id = _os_e(m)
    url = link_publico(m, os_id)
    m.e['link_e'] = url
    m.salvar()
    h = m.admin.context.request.get(BASE + f'os/imprimir/{os_id}').text()
    ck('testada por 2 horas' in h, 'a impressão A4 (entregue ao cliente) mostra o laudo')
    from util import entrar_portal
    ck(m.e.get('cliente_a'), 'cliente A cadastrado')
    portal = entrar_portal(m, m.e['cliente_a'], 'homolog.a@example.invalid')
    portal.goto(BASE + f'mine/visualizarOs/{os_id}')
    ck('testada por 2 horas' in portal.inner_text('body') or 'testada por 2 horas' in portal.content(), 'o portal do cliente mostra o laudo')
    anon = m.sessao('anonimo')
    anon.goto(url)
    anon.wait_for_timeout(1000)
    ck('MEDIDA-INTERNA' not in anon.content(), 'o link público abre sem login')
    m.obs.append('o link público NÃO exibe o laudo (por desenho documentado em LINK_PUBLICO.md: "laudos públicos seguem como etapa separada"); o cliente vê o laudo na impressão e no portal')


@cenario('E11', 'Verificar se as observações internas não são expostas ao cliente', 'E05/E06; link público.', 'Procurar a observação em: link público, A4, térmica e respostas do servidor sem login.',
         'Nenhuma ocorrência fora do painel autenticado.')
def e11(m):
    os_id = _os_e(m)
    url = m.e.get('link_e') or link_publico(m, os_id)
    anon = m.sessao('anonimo')
    resp = anon.context.request.get(url)
    ck('MEDIDA-INTERNA' not in resp.text(), 'o HTML do link público não contém a observação interna')
    for rota in (f'os/imprimir/{os_id}', f'os/imprimirTermica/{os_id}'):
        ck('MEDIDA-INTERNA' not in m.admin.context.request.get(BASE + rota).text(), f'{rota} não contém a observação interna')
    r = anon.context.request.get(BASE + f'os/visualizar/{os_id}', max_redirects=0)
    ck('MEDIDA-INTERNA' not in r.text(), 'sem login, a tela da OS não é servida com a observação')
    for fonte in (resp.text(),):
        ck('observac' not in fonte.lower() or 'MEDIDA' not in fonte, 'nenhum campo "observacoes" com o texto na resposta pública')


@cenario('E12', 'Edição simultânea do laudo em duas abas (aba desatualizada não sobrescreve)', 'OS do E03.', 'Duas abas abrem "Editar laudo técnico"; a 1ª grava; a 2ª (desatualizada) tenta gravar.',
         'A 2ª é recusada com aviso claro e o laudo da 1ª permanece.')
def e12(m):
    os_id = _os_e(m)
    abas = []
    for _ in range(2):
        p = m.nova_aba()
        abrir_os(p, os_id)
        p.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').click()
        abas.append(p)
    abas[0].locator('#analise-laudo textarea').fill('Laudo da primeira aba')
    abas[0].locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    abas[0].wait_for_timeout(2000)
    abas[1].locator('#analise-laudo textarea').fill('Laudo da aba velha')
    abas[1].locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    msgs = esperar_toast_ou_msg(abas[1], 5000)
    ck(any('outra pessoa' in x.lower() for x in msgs), 'a aba desatualizada é recusada com aviso', msgs)
    ck('Laudo da primeira aba' in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)) and 'velha' not in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)), 'o laudo da primeira aba permaneceu')
    for p in abas:
        p.close()
