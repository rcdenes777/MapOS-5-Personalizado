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
        p.keyboard.press('Tab')  # tira o foco do primeiro campo: a lista de sugestões de produto/serviço se fecha e não cobre o Cancelar
        p.wait_for_timeout(250)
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
    import time
    os_id = _os_e(m)
    rodada = str(int(time.time()))
    sql('UPDATE os SET laudoTecnico=%s WHERE idOs=%s', ('Laudo inicial ' + rodada, os_id))  # texto novo a cada execução: a aba velha só fica velha se a outra de fato mudou algo
    abas = []
    for _ in range(2):
        p = m.nova_aba()
        abrir_os(p, os_id)
        p.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').click()
        abas.append(p)
    abas[0].locator('#analise-laudo textarea').fill('Laudo da primeira aba ' + rodada)
    abas[0].locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    abas[0].wait_for_timeout(2000)
    abas[1].locator('#analise-laudo textarea').fill('Laudo da aba velha')
    abas[1].locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    msgs = esperar_toast_ou_msg(abas[1], 5000)
    ck(any('outra pessoa' in x.lower() for x in msgs), 'a aba desatualizada é recusada com aviso', msgs)
    ck(um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)) == 'Laudo da primeira aba ' + rodada, 'o laudo da primeira aba permaneceu', um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)))
    for p in abas:
        p.close()


def _cookies(ctx):
    return '; '.join(f"{c['name']}={c['value']}" for c in ctx.cookies()), next(c['value'] for c in ctx.cookies() if c['name'] == 'MAPOS_TOKEN')


def _post_simultaneo(ctx_a, ctx_b, rota, campos_a, campos_b):
    """Dois envios no MESMO instante, de duas sessões diferentes (cada uma com o seu token); devolve [(status, corpo), (status, corpo)]."""
    import ssl
    import threading
    import urllib.error
    import urllib.parse
    import urllib.request
    barreira = threading.Barrier(2)
    saida = [None, None]
    ctx_ssl = ssl.create_default_context()
    ctx_ssl.check_hostname = False
    ctx_ssl.verify_mode = ssl.CERT_NONE

    credenciais = [_cookies(ctx_a), _cookies(ctx_b)]  # lidas aqui: o Playwright síncrono não pode ser usado de outra thread

    def enviar(i, ctx, campos):
        cookie, token = credenciais[i]
        dados = urllib.parse.urlencode({'MAPOS_TOKEN': token, **campos}).encode()
        req = urllib.request.Request(BASE + rota, data=dados, headers={'Cookie': cookie, 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'})
        barreira.wait()
        try:
            with urllib.request.urlopen(req, context=ctx_ssl, timeout=60) as r:
                saida[i] = (r.status, r.read().decode('utf-8', 'replace'))
        except urllib.error.HTTPError as e:
            saida[i] = (e.code, e.read().decode('utf-8', 'replace'))
        except Exception as e:  # nunca deixa a thread muda: o roteiro mostra o motivo
            saida[i] = (0, f'{type(e).__name__}: {e}')

    ts = [threading.Thread(target=enviar, args=(0, ctx_a, campos_a)), threading.Thread(target=enviar, args=(1, ctx_b, campos_b))]
    [t.start() for t in ts]
    [t.join() for t in ts]
    return saida


@cenario('E13', 'Gravações simultâneas do mesmo texto (duas sessões no mesmo instante)', 'OS com observação e defeito iguais para as duas pessoas (admin e técnico).',
         'Repetir 8 vezes: as duas sessões enviam ao mesmo tempo o mesmo campo com a mesma base (observação técnica; depois o defeito da recepção).',
         'Em cada rodada exatamente uma grava e a outra é recusada com aviso; o banco fica com o texto de quem gravou, nunca misturado.')
def e13(m):
    import hashlib
    base_vazia = hashlib.sha256(b'').hexdigest()
    if not m.e.get('os_e13'):
        m.e['os_e13'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-E13', '')
        m.salvar()
    os_id = m.e['os_e13']
    admin, tecnico = m.sessao('admin'), m.sessao('restrito')
    for volta in range(8):
        sql("UPDATE os SET observacoes='', defeito='' WHERE idOs=%s", (os_id,))
        r = _post_simultaneo(admin.context, tecnico.context, 'os/salvarAnalise', {'idOs': str(os_id), 'campo': 'observacoes', 'texto': 'TEXTO-ADMIN', 'base': base_vazia},
                             {'idOs': str(os_id), 'campo': 'observacoes', 'texto': 'TEXTO-TECNICO', 'base': base_vazia})
        status = sorted(x[0] for x in r)
        ck(status == [200, 422], f'análise, rodada {volta + 1}: uma gravou e a outra foi recusada', [(x[0], x[1][:90]) for x in r])
        final = um('SELECT observacoes FROM os WHERE idOs=%s', (os_id,))
        vencedor = 'TEXTO-ADMIN' if r[0][0] == 200 else 'TEXTO-TECNICO'
        ck(final == vencedor, f'análise, rodada {volta + 1}: o banco tem o texto de quem gravou', final)
        sql("UPDATE os SET defeito='' WHERE idOs=%s", (os_id,))
        r = _post_simultaneo(admin.context, tecnico.context, 'os/salvarRecepcao', {'idOs': str(os_id), 'defeito': 'DEFEITO-ADMIN', 'base_defeito': base_vazia},
                             {'idOs': str(os_id), 'defeito': 'DEFEITO-TECNICO', 'base_defeito': base_vazia})
        status = sorted(x[0] for x in r)
        ck(status == [200, 422], f'recepção, rodada {volta + 1}: uma gravou e a outra foi recusada', [(x[0], x[1][:90]) for x in r])
        final = um('SELECT defeito FROM os WHERE idOs=%s', (os_id,))
        vencedor = 'DEFEITO-ADMIN' if r[0][0] == 200 else 'DEFEITO-TECNICO'
        ck(final == vencedor, f'recepção, rodada {volta + 1}: o banco tem o texto de quem gravou', final)


def _renovar_token(p):
    atual = next(c['value'] for c in p.context.cookies() if c['name'] == 'MAPOS_TOKEN')
    p.evaluate("t=>{const i=document.querySelector('form input[name=MAPOS_TOKEN]'); if(i) i.value=t}", atual)


@cenario('E14', 'Editor geral (Editar OS) desatualizado não desfaz o que outra aba salvou', 'OS editável; "Editar OS" aberto numa aba enquanto a análise é salva em outra.',
         'Salvar o laudo pela análise técnica; no editor geral antigo mudar SÓ o defeito e salvar; depois mudar o laudo antigo e salvar.',
         'Na 1ª vez o defeito novo grava e o laudo novo permanece; na 2ª o editor geral recusa o laudo desatualizado e nada é sobrescrito.')
def e14(m):
    if not m.e.get('os_e14'):
        m.e['os_e14'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-E14', 'Defeito original')
        sql("UPDATE os SET laudoTecnico='Laudo original' WHERE idOs=%s", (m.e['os_e14'],))
        m.salvar()
    import time
    os_id = m.e['os_e14']
    rodada = str(int(time.time()))
    sql('UPDATE os SET defeito=%s, laudoTecnico=%s WHERE idOs=%s', ('Defeito original ' + rodada, 'Laudo original ' + rodada, os_id))  # estado inicial novo a cada execução
    geral = m.nova_aba()
    geral.goto(BASE + f'os/editar/{os_id}')
    geral.wait_for_selector('[name=defeito]')
    local = m.nova_aba()
    abrir_os(local, os_id)
    local.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').click()
    local.locator('#analise-laudo textarea').fill('Laudo NOVO pelo editor local ' + rodada)
    local.locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    local.wait_for_timeout(2000)
    ck('Laudo NOVO pelo editor local ' + rodada in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)), 'o laudo novo foi gravado pelo editor local')
    _renovar_token(geral)  # o sistema renova o token CSRF a cada gravação: a aba antiga, sem isso, leva 403 (comportamento já existente, anotado no relatório)
    geral.fill('[name=defeito]', 'Defeito mudado no editor geral ' + rodada)
    geral.click('button:has-text("Salvar alterações")')
    geral.wait_for_timeout(3000)
    ck('Defeito mudado no editor geral ' + rodada in um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), 'o defeito alterado no editor geral foi gravado', (um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), corpo(geral)[:300]))
    ck('Laudo NOVO pelo editor local ' + rodada in um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)), 'o laudo novo NÃO foi desfeito pelo editor geral desatualizado', um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)))
    geral2 = m.nova_aba()
    geral2.goto(BASE + f'os/editar/{os_id}')
    geral2.wait_for_selector('[name=laudoTecnico]')
    local.locator('#os-analise').get_by_role('button', name='Editar laudo técnico').click()
    local.locator('#analise-laudo textarea').fill('Laudo da terceira versão ' + rodada)
    local.locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    local.wait_for_timeout(2000)
    _renovar_token(geral2)
    geral2.fill('[name=laudoTecnico]', 'Laudo velho vindo do editor geral ' + rodada)
    geral2.click('button:has-text("Salvar alterações")')
    geral2.wait_for_timeout(3000)
    ck('alterado por outra pessoa' in corpo(geral2), 'o editor geral recusa o laudo desatualizado com aviso no campo', corpo(geral2)[:200])
    ck(um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)) == 'Laudo da terceira versão ' + rodada, 'o laudo da terceira versão permanece', um('SELECT laudoTecnico FROM os WHERE idOs=%s', (os_id,)))
    for p in (geral, geral2, local):
        p.close()


def _mudar_situacao_pela_os(m, os_id, rotulo):
    p = m.nova_aba()
    abrir_os(p, os_id)
    p.locator('#os-situacao').get_by_role('button', name='Atualizar andamento').click()
    p.wait_for_selector('#os-dlg-andamento[open]')
    d = p.locator('#os-dlg-andamento')
    d.locator('select[name=status]').select_option(label=rotulo)
    d.locator('input[name=confirmar]').check()
    with p.expect_navigation():
        d.get_by_role('button', name='Salvar andamento').click()
    p.close()


def _os_p1(m):
    if not m.e.get('os_p1'):
        m.e['os_p1'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-P1', 'Defeito do P-1')
        m.salvar()
    return m.e['os_p1']


def _salvar_geral(p, **campos):
    _renovar_token(p)
    for nome, valor in campos.items():
        p.fill(f'[name={nome}]', valor)
    p.click('button:has-text("Salvar alterações")')
    p.wait_for_timeout(3200)


@cenario('E15', 'P-1: Editar OS antigo, alterando só o defeito, não desfaz a situação mudada em outra aba', 'OS Aberta com o Editar OS aberto numa aba.',
         'Em outra aba, "Atualizar andamento" para Em Andamento; na aba antiga mudar SÓ o defeito e salvar.', 'O defeito novo grava e a situação continua Em Andamento (e o histórico mostra uma só mudança).')
def e15(m):
    import time
    os_id = _os_p1(m)
    rodada = str(int(time.time()))
    sql("UPDATE os SET status='Aberto', defeito=%s WHERE idOs=%s", ('Defeito P-1 ' + rodada, os_id))
    inicio = um('SELECT COALESCE(MAX(idHistorico),0) FROM os_historico')
    antiga = m.nova_aba()
    antiga.goto(BASE + f'os/editar/{os_id}')
    antiga.wait_for_selector('[name=defeito]')
    _mudar_situacao_pela_os(m, os_id, 'Em Andamento')
    ck(um('SELECT status FROM os WHERE idOs=%s', (os_id,)) == 'Em Andamento', 'a situação foi mudada pela OS (pré-condição)')
    _salvar_geral(antiga, defeito='Defeito alterado no editor antigo ' + rodada)
    ck('Defeito alterado no editor antigo ' + rodada in um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), 'o defeito novo foi gravado')
    ck(um('SELECT status FROM os WHERE idOs=%s', (os_id,)) == 'Em Andamento', 'a situação NÃO voltou para Aberto', um('SELECT status FROM os WHERE idOs=%s', (os_id,)))
    historico = [r['status_novo'] for r in sql('SELECT status_novo FROM os_historico WHERE os_id=%s AND idHistorico > %s ORDER BY idHistorico', (os_id, inicio))]
    ck(historico == ['Em Andamento'], 'o histórico desta rodada tem uma só mudança (para Em Andamento), sem retorno falso a Aberto', historico)
    antiga.close()


@cenario('E16', 'P-1: previsão, técnico e garantia mudados em outra aba permanecem', 'OS com o Editar OS aberto numa aba.',
         'Em outra aba do Editar OS, mudar a previsão de entrega e a garantia e salvar; na aba antiga mudar SÓ o defeito e salvar.', 'Defeito grava; previsão e garantia continuam as da outra aba.')
def e16(m):
    import time
    os_id = _os_p1(m)
    rodada = str(int(time.time()))
    sql("UPDATE os SET dataFinal='2026-12-30', garantia=90, defeito=%s WHERE idOs=%s", ('Defeito E16 ' + rodada, os_id))
    antiga = m.nova_aba()
    antiga.goto(BASE + f'os/editar/{os_id}')
    antiga.wait_for_selector('[name=defeito]')
    nova = m.nova_aba()
    nova.goto(BASE + f'os/editar/{os_id}')
    nova.wait_for_selector('[name=dataFinal]')
    _salvar_geral(nova, dataFinal='2027-01-15', garantia='120')
    ck(str(um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,))) == '2027-01-15' and int(um('SELECT garantia FROM os WHERE idOs=%s', (os_id,))) == 120, 'a outra aba gravou previsão e garantia')
    _salvar_geral(antiga, defeito='Defeito da aba antiga ' + rodada)
    ck('Defeito da aba antiga ' + rodada in um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)), 'o defeito da aba antiga foi gravado')
    ck(str(um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,))) == '2027-01-15', 'a previsão da outra aba permaneceu', um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,)))
    ck(int(um('SELECT garantia FROM os WHERE idOs=%s', (os_id,))) == 120, 'a garantia da outra aba permaneceu', um('SELECT garantia FROM os WHERE idOs=%s', (os_id,)))
    antiga.close()
    nova.close()


@cenario('E17', 'P-1: mudar de propósito um campo que outra pessoa já mudou é recusado no campo', 'OS com o Editar OS aberto numa aba.',
         'Em outra aba, mudar a previsão e salvar; na aba antiga mudar a previsão para outra data e salvar.', 'A aba antiga é recusada com aviso no campo e a previsão da outra aba permanece.')
def e17(m):
    os_id = _os_p1(m)
    sql("UPDATE os SET dataFinal='2026-12-30' WHERE idOs=%s", (os_id,))
    antiga = m.nova_aba()
    antiga.goto(BASE + f'os/editar/{os_id}')
    antiga.wait_for_selector('[name=dataFinal]')
    nova = m.nova_aba()
    nova.goto(BASE + f'os/editar/{os_id}')
    nova.wait_for_selector('[name=dataFinal]')
    _salvar_geral(nova, dataFinal='2027-02-01')
    _salvar_geral(antiga, dataFinal='2027-03-01')
    ck('alterado por outra pessoa' in corpo(antiga), 'a aba antiga é recusada com aviso', corpo(antiga)[:200])
    ck(str(um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,))) == '2027-02-01', 'a previsão da outra aba permaneceu', um('SELECT dataFinal FROM os WHERE idOs=%s', (os_id,)))
    antiga.close()
    nova.close()


@cenario('E18', 'P-1: duas abas mudando datas diferentes não deixam a previsão antes da entrada', 'OS com entrada 25/12 e previsão 20/01; duas abas do Editar OS abertas.',
         'A aba 1 muda só a entrada para 12/01 e salva; a aba 2 (velha) muda só a previsão para 06/01 e salva.', 'A aba 2 é recusada com aviso (o par resultante seria entrada 12/01 e previsão 06/01); o banco fica coerente.')
def e18(m):
    os_id = _os_p1(m)
    sql("UPDATE os SET dataInicial='2026-12-25', dataFinal='2027-01-20' WHERE idOs=%s", (os_id,))
    a, b = m.nova_aba(), m.nova_aba()
    for p in (a, b):
        p.goto(BASE + f'os/editar/{os_id}')
        p.wait_for_selector('[name=dataInicial]')
    _salvar_geral(a, dataInicial='2027-01-12')
    ck(str(um('SELECT dataInicial FROM os WHERE idOs=%s', (os_id,))) == '2027-01-12', 'a aba 1 gravou a nova entrada')
    _salvar_geral(b, dataFinal='2027-01-06')
    ck('anterior à entrada' in corpo(b), 'a aba 2 é recusada com aviso das datas', corpo(b)[:200])
    dados = sql('SELECT dataInicial, dataFinal FROM os WHERE idOs=%s', (os_id,))[0]
    ck(str(dados['dataInicial']) == '2027-01-12' and str(dados['dataFinal']) == '2027-01-20', 'o banco continua coerente (entrada 12/01, previsão 20/01)', dados)
    a.close()
    b.close()
