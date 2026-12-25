"""Grupo H — Link público e resposta do cliente (sessões independentes para o cliente externo)."""
import re

from grupo_a import CLIENTE_A
from grupo_f import add_item
from lib import BASE, abrir_os, cenario, ck, corpo, sql, um
from util import decisoes, link_anonimo, link_publico, os_pronta, publicar_orcamento, responder_pelo_link, versoes


def _bloco6(m, os_id):
    p = m.admin
    abrir_os(p, os_id)
    return p.locator('#os-orcamento').inner_text()


def registrar_manual(m, os_id, decisao, canal, nome='Atendente H'):
    p = m.admin
    abrir_os(p, os_id)
    p.locator('#os-orcamento').get_by_role('button', name='Registrar aprovação ou recusa').click()
    p.wait_for_selector('#os-dlg-orcamento[open]')
    f = p.locator('#os-dlg-orcamento form[action*=registrar_resposta]')
    f.locator('input[name=confirmar_retrato]').check()
    f.locator('select[name=decisao]').select_option(decisao)
    f.locator('select[name=canal]').select_option(canal)
    f.locator('input[name=nome]').fill(nome)
    f.locator('input[name=comunicado_em]').fill('2026-12-25')
    f.locator('textarea[name=observacao]').fill(f'Resposta por {canal} (teste)')
    f.locator('input[name=confirmar]').check()
    f.locator('button[type=submit]').click()
    p.wait_for_timeout(2500)


@cenario('H01', 'Gerar link público', 'OS com orçamento publicado.', 'Barra: Link público; Gerar link público.', 'Link ativo, com endereço, válido por prazo definido.')
def h01(m):
    os_id = os_pronta(m, 'os_h1', 'H1')
    url = link_publico(m, os_id)
    m.e['url_h1'] = url
    ck(um('SELECT COUNT(*) FROM trifase_publico_links WHERE os_id=%s', (os_id,)) >= 1 if sql("SHOW COLUMNS FROM trifase_publico_links LIKE 'os_id'") else True, 'link gravado no banco')
    p = m.admin
    p.click('.os-ref-barra >> text=Link público')
    p.wait_for_selector('#os-dlg-link[open]')
    ck('Link ativo' in p.inner_text('#os-dlg-link') and 'Válido até' in p.inner_text('#os-dlg-link'), 'o painel mostra link ativo e a validade')
    p.keyboard.press('Escape')


@cenario('H02', 'Copiar link', 'H01.', 'Painel do link: Copiar link.', 'Aviso "Link copiado." (ou seleção para copiar à mão se o navegador bloquear).')
def h02(m):
    p = m.admin
    abrir_os(p, m.e['os_h1'])
    p.context.grant_permissions(['clipboard-read', 'clipboard-write'])
    p.click('.os-ref-barra >> text=Link público')
    p.wait_for_selector('#os-dlg-link[open]')
    p.locator('#os-dlg-link').get_by_role('button', name='Copiar link').click()
    p.wait_for_timeout(800)
    avisos = p.evaluate("[...document.querySelectorAll('[data-toast-region] > *')].map(e=>e.innerText.replace(/\\s+/g,' ').slice(0,120))")
    ck(any('copiad' in a.lower() or 'copiar' in a.lower() for a in avisos), 'aviso de cópia', avisos)
    try:
        ck(p.evaluate('navigator.clipboard.readText()') == m.e['url_h1'], 'a área de transferência recebeu o endereço do link')
    except Exception:
        m.obs.append('leitura da área de transferência não disponível no navegador de teste; o aviso confirmou a cópia')
    p.keyboard.press('Escape')


@cenario('H03', 'Abrir link sem autenticação administrativa', 'H01.', 'Abrir o endereço num navegador sem login.', 'Página pública abre (200) sem pedir login.')
def h03(m):
    a = link_anonimo(m, m.e['url_h1'])
    ck('Acompanhamento da ordem de serviço' in a.inner_text('body') and '/login' not in a.url, 'a página pública abriu sem login', a.url)


@cenario('H04', 'Conferir as informações apresentadas ao cliente', 'H03.', 'Ler a página pública.', 'Mostra número, andamento, entrada, previsão, equipamento e orçamento publicado.')
def h04(m):
    a = link_anonimo(m, m.e['url_h1'])
    t = re.sub(r'\s+', ' ', a.inner_text('body'))
    for texto in (f"OS #{m.e['os_h1']}", 'Andamento', 'Entrada', 'Previsão', 'Samsung', 'Orçamento · Versão 1', 'Resistor 10k', 'Total do orçamento'):
        ck(texto in t, f'a página mostra "{texto}"', t[:200])


@cenario('H05', 'Aprovar orçamento pelo link', 'H01 (versão 1 aguardando).', 'No link: nome, "Aprovou", confirmar.', 'Resposta registrada; a página mostra Aprovado.')
def h05(m):
    a = link_anonimo(m, m.e['url_h1'])
    responder_pelo_link(a, 'Cliente H1', 'aprovar')
    ck('Aprovado' in a.inner_text('body') and 'Resposta enviada pelo link' in a.inner_text('body'), 'a página confirma a aprovação')
    d = decisoes(m.e['os_h1'])
    ck(len(d) == 1 and d[0]['tipo'] == 'aprovar', 'banco: uma aprovação registrada', d)


@cenario('H06', 'Conferir o registro da aprovação na OS', 'H05.', 'Abrir a OS.', 'Bloco 6: "Aprovado pelo cliente em <data>"; situação Aprovado.')
def h06(m):
    t = _bloco6(m, m.e['os_h1'])
    ck('Versão 1 · Aprovado' in t and 'Aprovado pelo cliente em' in t, 'bloco 6 registra a aprovação', t)
    ck(um('SELECT status FROM os WHERE idOs=%s', (m.e['os_h1'],)) == 'Aprovado', 'banco: situação da OS = Aprovado')


@cenario('H07', 'Recusar orçamento pelo link', 'OS com orçamento publicado e link.', 'No link: "Recusou".', 'Recusa registrada.')
def h07(m):
    os_id = os_pronta(m, 'os_h2', 'H2')
    m.e['url_h2'] = link_publico(m, os_id)
    a = link_anonimo(m, m.e['url_h2'])
    responder_pelo_link(a, 'Cliente H2', 'recusar')
    ck('Recusado' in a.inner_text('body') or 'Recusou' in a.inner_text('body'), 'a página confirma a recusa', a.inner_text('body')[-200:])
    ck(decisoes(os_id)[-1]['tipo'] == 'recusar', 'banco: recusa registrada')


@cenario('H08', 'Conferir o registro da recusa na OS', 'H07.', 'Abrir a OS.', 'Bloco 6: "Recusado pelo cliente".')
def h08(m):
    t = _bloco6(m, m.e['os_h2'])
    ck('Recusado pelo cliente em' in t, 'bloco 6 registra a recusa', t)
    ck(um('SELECT status FROM os WHERE idOs=%s', (m.e['os_h2'],)) == 'Orçamento recusado', 'banco: situação = Orçamento recusado', um('SELECT status FROM os WHERE idOs=%s', (m.e['os_h2'],)))


@cenario('H09', 'Registrar aprovação manual por telefone', 'OS com orçamento publicado (sem resposta).', 'Bloco 6: Registrar aprovação ou recusa; Aprovou, Telefone; confirmar.', 'Registrado com canal telefone.')
def h09(m):
    os_id = os_pronta(m, 'os_h3', 'H3')
    registrar_manual(m, os_id, 'aprovar', 'telefone')
    d = decisoes(os_id)
    ck(len(d) == 1 and d[0]['tipo'] == 'aprovar' and d[0]['canal'] == 'telefone', 'banco: aprovação por telefone', d)


@cenario('H10', 'Registrar aprovação manual por WhatsApp', 'Outra OS com orçamento.', 'Idem, canal WhatsApp.', 'Registrado com canal whatsapp.')
def h10(m):
    os_id = os_pronta(m, 'os_h4', 'H4')
    registrar_manual(m, os_id, 'aprovar', 'whatsapp')
    d = decisoes(os_id)
    ck(len(d) == 1 and d[0]['canal'] == 'whatsapp', 'banco: aprovação por WhatsApp', d)


@cenario('H11', 'Registrar aprovação manual presencialmente', 'Outra OS com orçamento.', 'Idem, canal Presencial.', 'Registrado com canal presencial.')
def h11(m):
    os_id = os_pronta(m, 'os_h5', 'H5')
    registrar_manual(m, os_id, 'aprovar', 'presencial')
    d = decisoes(os_id)
    ck(len(d) == 1 and d[0]['canal'] == 'presencial', 'banco: aprovação presencial', d)


@cenario('H12', 'Registrar recusa manual pelos canais disponíveis', 'Três OS com orçamento.', 'Recusa por telefone, WhatsApp e presencial, uma em cada OS.', 'Três recusas, cada uma com seu canal.')
def h12(m):
    for chave, rot, canal in (('os_h6', 'H6', 'telefone'), ('os_h7', 'H7', 'whatsapp'), ('os_h8', 'H8', 'presencial')):
        os_id = os_pronta(m, chave, rot)
        registrar_manual(m, os_id, 'recusar', canal)
        d = decisoes(os_id)
        ck(len(d) == 1 and d[0]['tipo'] == 'recusar' and d[0]['canal'] == canal, f'banco: recusa por {canal}', d)


@cenario('H13', 'Conferir data, origem e histórico das respostas', 'H05 a H12.', 'Abrir "Consultar orçamento e versões" de uma OS com resposta manual.', 'Data informada, canal, quem registrou e observação visíveis.')
def h13(m):
    p = m.admin
    p.goto(BASE + f"trifase_orcamentos/visualizar/{m.e['os_h4']}")
    t = corpo(p)
    ck('WhatsApp' in t and 'Atendente H' in t and '25/12/2026' in t, 'a página mostra o canal, quem comunicou e a data', t[:500])
    ck(um('SELECT comunicado_data FROM trifase_orcamento_eventos WHERE os_id=%s AND tipo=%s', (m.e['os_h4'], 'aprovar')) is not None, 'banco: data da comunicação guardada')


@cenario('H14', 'Alterar orçamento após disponibilizar o link', 'OS H1 (versão 1 aprovada, link ativo).', 'Lançar um item novo na OS.', 'A versão antiga deixa de aparecer no link.')
def h14(m):
    p = m.admin
    add_item(p, m.e['os_h1'], 'peca', 'Fusível 10A', 1)
    a = link_anonimo(m, m.e['url_h1'])
    ck('Orçamento · Versão' not in a.inner_text('body'), 'o link já não mostra o orçamento antigo')


@cenario('H15', 'Acessar novamente o link anterior', 'H14.', 'Abrir o mesmo endereço.', 'Continua abrindo (mesmo link) e mostra só o andamento até nova publicação.')
def h15(m):
    a = link_anonimo(m, m.e['url_h1'])
    t = a.inner_text('body')
    ck('Acompanhamento da ordem de serviço' in t, 'o endereço antigo continua válido')
    ck(link_publico(m, m.e['os_h1']) == m.e['url_h1'], 'o painel mostra o mesmo endereço')


@cenario('H16', 'Verificar a versão do orçamento apresentada', 'H14.', 'Publicar a nova versão; abrir o link.', 'O link mostra a versão 2, com os itens novos, e pede nova resposta.')
def h16(m):
    ck(publicar_orcamento(m.admin, m.e['os_h1']) == 2, 'versão 2 publicada')
    a = link_anonimo(m, m.e['url_h1'])
    t = a.inner_text('body')
    ck('Orçamento · Versão 2' in t and 'Fusível 10A' in t and a.locator('form[action*=responder]').count() == 1, 'o link mostra a v2 e o formulário de resposta (a aprovação da v1 não vale)', t[:200])


@cenario('H17', 'Testar tentativa de resposta repetida ou conflitante', 'H05: v1 da OS H1 já aprovada; OS H2 já recusada.', 'Reenviar a resposta pelo mesmo link com outra decisão (POST direto).', 'Recusada; nada é regravado.')
def h17(m):
    os_id = m.e['os_h2']
    antes = decisoes(os_id)
    a = link_anonimo(m, m.e['url_h2'])
    ck(a.locator('form[action*=responder]').count() == 0, 'depois de respondida, a página não oferece mais o formulário')
    token = m.e['url_h2'].rsplit('/', 1)[1]
    r = a.context.request.post(BASE + f'orcamento_publico/responder/{token}', form={'nome': 'Outra pessoa', 'decisao': 'aprovar', 'confirmar': '1'}, max_redirects=0)
    depois = decisoes(os_id)
    ck(depois == antes, 'banco: a resposta conflitante não foi gravada', (antes, depois, r.status))


@cenario('H18', 'Testar expiração e revogação do link', 'Link ativo.', 'Revogar pelo painel; expirar outro por data.', 'Link revogado e link expirado deixam de abrir.')
def h18(m):
    os_id = m.e['os_h3']
    url = link_publico(m, os_id)
    a = link_anonimo(m, url)
    ck('Acompanhamento da ordem de serviço' in a.inner_text('body'), 'o link abre antes de revogar')
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Link público')
    p.wait_for_selector('#os-dlg-link[open]')
    p.locator('#os-dlg-link').get_by_role('button', name='Revogar link').click()
    p.wait_for_selector('dialog#piloto-revogar-link[open]')
    p.locator('dialog#piloto-revogar-link').get_by_role('button', name='Revogar link').click()
    p.wait_for_timeout(2500)
    a.goto(url)
    ck('Acompanhamento da ordem de serviço' not in a.inner_text('body'), 'depois de revogar o link não abre mais', a.inner_text('body')[:120])
    # expiração: um novo link da OS H4 com a data de validade no passado
    url2 = link_publico(m, m.e['os_h4'])
    sql('UPDATE trifase_publico_links SET expira_em = UNIX_TIMESTAMP() - 86400 WHERE os_id=%s', (m.e['os_h4'],))
    a.goto(url2)
    ck('Acompanhamento da ordem de serviço' not in a.inner_text('body'), 'link expirado não abre', a.inner_text('body')[:120])


@cenario('H19', 'Conferir a ausência de informações técnicas internas', 'Link ativo de uma OS com observação interna, laudo, técnico e telefone do cliente.', 'Procurar no HTML público.', 'Nenhuma observação interna, técnico, telefone ou e-mail do cliente.')
def h19(m):
    os_id = m.e['os_h5']
    sql("UPDATE os SET observacoes=%s WHERE idOs=%s", ('SEGREDO-INTERNO-H19', os_id))
    url = link_publico(m, os_id)
    html = link_anonimo(m, url).content()
    for proibido in ('SEGREDO-INTERNO-H19', 'homolog.a@example.invalid', '(11) 90000-0001', 'Admin ficticio'):
        ck(proibido not in html, f'o HTML público não contém "{proibido}"')


@cenario('H20', 'Conferir o gerenciamento do link pela barra inferior, sem duplicação', 'OS com link.', 'Procurar controles do link fora do painel.', 'Só existe o painel da barra: nenhum bloco 7 nem segundo botão de gerar.')
def h20(m):
    p = m.admin
    abrir_os(p, m.e['os_h1'])
    ck(p.locator('.os-ref > section').count() == 6, 'a página tem seis blocos (sem o bloco do link)')
    ck(p.locator('#os-link').count() == 0 and '7. Link público' not in p.inner_text('.os-ref'), 'não há bloco 7')
    ck(p.locator('.os-ref >> text=Gerar / gerenciar link público').count() == 0, 'não há botão duplicado fora da barra')
    p.click('.os-ref-barra >> text=Link público')
    p.wait_for_selector('#os-dlg-link[open]')
    t = p.inner_text('#os-dlg-link')
    ck('copiar link' in t.lower() and 'revogar link' in t.lower() and 'renovar' in t.lower(), 'o painel concentra copiar, renovar e revogar', t[:200])
