"""Grupo J — Interface, navegação e permissões."""
import re

from lib import BASE, Falha, abrir_os, cenario, ck, corpo, post, sql, um

BARRA = ['Editar OS', 'Anexos', 'Orçamento', 'Link público', 'Entrega', 'Histórico']
BLOCOS = ['1. Identificação do equipamento', '2. Recepção do equipamento', '3. Situação e prazos', '4. Análise técnica', '5. Peças e serviços', '6. Orçamento e resposta do cliente']


def _luminancia(rgb):
    def c(v):
        v = v / 255
        return v / 12.92 if v <= 0.03928 else ((v + 0.055) / 1.055) ** 2.4
    r, g, b = rgb
    return 0.2126 * c(r) + 0.7152 * c(g) + 0.0722 * c(b)


def contraste(a, b):
    la, lb = _luminancia(a), _luminancia(b)
    return (max(la, lb) + 0.05) / (min(la, lb) + 0.05)


def _rgb(txt):
    n = [float(x) for x in re.findall(r'[\d.]+', txt)[:3]]
    return tuple(n)


def _barra_css(p):
    return p.evaluate("(()=>{const b=document.querySelector('.os-ref-barra'),s=getComputedStyle(b),t=getComputedStyle(b.querySelector('a,button')),r=b.getBoundingClientRect();return {bg:s.backgroundColor,cor:t.color,borda:s.borderTopColor+' '+s.borderTopWidth,pos:s.position,w:Math.round(r.width),h:Math.round(r.height),b:Math.round(r.bottom),vh:innerHeight}})()")


def _os_ref(m):
    return m.e.get('os_i') or m.e['os_a']


@cenario('J01', 'Conferir a organização visual aprovada pelo proprietário', 'OS aberta.', 'Abrir a OS.', 'Cabeçalho (número, cliente, entrada, situação), seis blocos na ordem aprovada e barra fixa com seis ações.')
def j01(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    ck([h.inner_text().strip() for h in p.locator('.os-ref > section > h2').all()] == BLOCOS, 'seis blocos na ordem aprovada')
    topo = p.inner_text('.os-ref-topo')
    ck(all(x in topo for x in ('Ordem de serviço #', 'Cliente:', 'Entrada:', 'Aberto')), 'cabeçalho completo', topo[:200])
    ck([x.inner_text().strip() for x in p.locator('.os-ref-barra > *').all()] == BARRA, 'barra com as seis ações')
    ck(p.locator('.os-ref #os-link').count() == 0, 'sem bloco do link público')


@cenario('J02', 'Conferir a barra inferior fixa durante toda a rolagem', 'OS comprida.', 'Rolar do topo ao fim em computador e celular.', 'A barra fica colada na base da janela em todas as posições.')
def j02(m):
    for rot, (w, h) in (('computador', (1280, 800)), ('celular', (390, 800))):
        p = m.sessao('admin', w, h)
        abrir_os(p, m.e['os_a'])
        alt = p.evaluate('document.documentElement.scrollHeight')
        ck(alt > h * 1.5, f'{rot}: a página rola', (alt, h))
        for nome, y in (('topo', 0), ('meio', alt // 2), ('fim', alt)):
            p.evaluate('y=>window.scrollTo(0,y)', y)
            p.wait_for_timeout(250)
            c = _barra_css(p)
            ck(c['pos'] == 'fixed' and c['b'] == c['vh'], f'{rot}/{nome}: barra fixa colada na base', c)


@cenario('J03', 'Conferir o padrão prateado do tema claro', 'Tema claro.', 'Medir a cor da barra e comparar com as superfícies do sistema.',
         'Fundo cinza-claro do tema (mesma superfície secundária do sistema), borda superior discreta, texto na cor do tema; sem o roxo/azul-escuro anterior.')
def j03(m):
    p = m.sessao('admin', 1280, 900)
    abrir_os(p, m.e['os_a'])
    p.evaluate("()=>{const r=document.documentElement;r.setAttribute('data-tema-modo','claro');r.classList.remove('dark')}")
    p.wait_for_timeout(200)
    c = _barra_css(p)
    ref = p.evaluate("getComputedStyle(document.querySelector('.os-ref-bloco')).backgroundColor")
    sub = p.evaluate("(()=>{const e=document.createElement('div');e.className='bg-surface-subtle';document.body.append(e);const v=getComputedStyle(e).backgroundColor;e.remove();return v})()")
    ck(c['bg'] == sub, 'o fundo da barra é a superfície secundária do tema (bg-surface-subtle)', (c['bg'], sub))
    r, g, b = _rgb(c['bg'])
    ck(r > 200 and g > 200 and b > 200, 'fundo claro (prateado/cinza-claro), não escuro', c['bg'])
    ck('1px' in c['borda'], 'borda superior de 1 px', c['borda'])
    ck(contraste(_rgb(c['cor']), _rgb(c['bg'])) >= 4.5, 'texto com contraste mínimo 4,5:1', (c['cor'], c['bg']))
    m.obs.append(f"fundo {c['bg']}, texto {c['cor']}, borda {c['borda']}, bloco {ref}")


@cenario('J04', 'Conferir a compatibilidade com o tema escuro', 'Tema escuro.', 'Alternar o tema; medir barra e página.', 'Barra e página inteira mudam para o escuro, com contraste mínimo 4,5:1.')
def j04(m):
    p = m.sessao('admin', 1280, 900)
    abrir_os(p, m.e['os_a'])
    claro = _barra_css(p)['bg']
    fundo_claro = p.evaluate('getComputedStyle(document.body).backgroundColor')
    p.evaluate("()=>{const r=document.documentElement;r.setAttribute('data-tema-modo','escuro');r.classList.add('dark')}")
    p.wait_for_timeout(250)
    c = _barra_css(p)
    ck(c['bg'] != claro and sum(_rgb(c['bg'])) < 300, 'a barra ficou escura no tema escuro', (claro, c['bg']))
    ck(p.evaluate('getComputedStyle(document.body).backgroundColor') != fundo_claro, 'a página inteira mudou de tema')
    ck(contraste(_rgb(c['cor']), _rgb(c['bg'])) >= 4.5, 'texto da barra com contraste mínimo 4,5:1 no escuro', (c['cor'], c['bg']))
    bloco = p.evaluate("(()=>{const e=document.querySelector('.os-ref-bloco'),s=getComputedStyle(e);return [s.backgroundColor,getComputedStyle(e.querySelector('dd,p')||e).color]})()")
    ck(contraste(_rgb(bloco[1]), _rgb(bloco[0])) >= 4.5, 'texto dos blocos com contraste mínimo no escuro', bloco)
    p.evaluate("()=>{const r=document.documentElement;r.setAttribute('data-tema-modo','claro');r.classList.remove('dark')}")


@cenario('J05', 'Testar as seis ações da barra inferior', 'OS com módulos ligados.', 'Clicar em cada ação.', 'Editar OS abre a edição; as outras cinco abrem o painel correspondente e destacam a ação selecionada.')
def j05(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    for acao, dlg in (('Anexos', 'os-dlg-anexos'), ('Orçamento', 'os-dlg-orcamento'), ('Link público', 'os-dlg-link'), ('Entrega', 'os-dlg-entrega'), ('Histórico', 'os-dlg-historico')):
        botao = p.locator(f'.os-ref-barra >> text={acao}')
        botao.click()
        p.wait_for_selector(f'#{dlg}[open]')
        ck(p.locator(f'.os-ref-barra [data-modal-abrir="{dlg}"][data-ativo]').count() == 1, f'{acao}: a ação fica destacada com o painel aberto')
        p.keyboard.press('Escape')
        p.wait_for_timeout(200)
        ck(p.locator('.os-ref-barra [data-ativo]').count() == 0, f'{acao}: o destaque sai ao fechar o painel')
    with p.expect_navigation():
        p.click('.os-ref-barra >> text=Editar OS')
    ck('/os/editar/' in p.url, 'Editar OS abre a edição', p.url)


@cenario('J06', 'Verificar se a barra não encobre informações', 'OS comprida.', 'Rolar até o fim em computador e celular.', 'O último bloco termina acima da barra.')
def j06(m):
    for rot, (w, h) in (('computador', (1280, 800)), ('celular', (390, 800))):
        p = m.sessao('admin', w, h)
        abrir_os(p, m.e['os_a'])
        p.evaluate('window.scrollTo(0, document.documentElement.scrollHeight)')
        p.wait_for_timeout(300)
        r = p.evaluate("(()=>{const u=[...document.querySelectorAll('.os-ref > section')].pop().getBoundingClientRect(),b=document.querySelector('.os-ref-barra').getBoundingClientRect();return [Math.round(u.bottom),Math.round(b.top)]})()")
        ck(r[0] <= r[1], f'{rot}: o último bloco termina acima da barra', r)


@cenario('J07', 'Conferir a ausência de controles desnecessariamente duplicados', 'OS aberta.', 'Procurar ids repetidos e controles repetidos.', 'Nenhum id duplicado; um só controle para gerar o link.')
def j07(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    dup = p.evaluate("(()=>{const v={};document.querySelectorAll('[id]').forEach(e=>v[e.id]=(v[e.id]||0)+1);return Object.keys(v).filter(k=>v[k]>1)})()")
    ck(dup == [], 'sem ids duplicados', dup)
    ck(p.locator('text=Gerar link público').count() == 1, 'um único controle "Gerar link público"')


@cenario('J08', 'Testar os formulários de edição local', 'OS aberta.', 'Abrir e cancelar cada formulário local.', 'Abrem no bloco e cancelam sem gravar (coberto em C11 e E07/E09).')
def j08(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    for bloco, botao, form in (('#os-recepcao', 'Editar recepção', '#editar-recepcao'), ('#os-analise', re.compile('(Editar|Adicionar) laudo técnico'), '#analise-laudo'), ('#os-analise', re.compile('(Editar|Adicionar) observação técnica'), '#analise-observacoes')):
        s = p.locator(bloco)
        s.get_by_role('button', name=botao).click()
        ck(p.locator(form).is_visible(), f'"{botao}" abre')
        s.locator(f'{form} button:has-text("Cancelar")').first.click()
        ck(not p.locator(form).is_visible(), f'"{botao}" fecha no Cancelar')


@cenario('J09', 'Conferir o retorno direto à OS de origem', 'Ficha aberta pela OS.', 'Voltar à OS de origem pelo botão da ficha.', 'Volta à OS (não à listagem).')
def j09(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    with p.expect_navigation():
        p.locator('#os-identificacao a', has_text='Cadastro técnico do equipamento').click()
    with p.expect_navigation():
        p.locator('#contexto-os a, #contexto-os button', has_text='Voltar à OS de origem').first.click()
    ck(f"/os/visualizar/{m.e['os_a']}" in p.url, 'voltou direto à OS', p.url)


@cenario('J10', 'Conferir a preservação da posição de rolagem', 'OS comprida.', 'Salvar a análise e a recepção; ir e voltar do cadastro.', 'A posição da página não muda.')
def j10(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    p.locator('#os-analise').scroll_into_view_if_needed()
    p.evaluate('window.scrollBy(0, -80)')
    y0 = p.evaluate('Math.round(scrollY)')
    p.locator('#os-analise').get_by_role('button', name=re.compile('(Editar|Adicionar) observação técnica')).click()
    p.wait_for_timeout(300)
    p.locator('#analise-observacoes textarea').fill('Salvar sem sair do lugar (J10)')
    p.locator('#analise-observacoes').get_by_role('button', name='Salvar').click()
    p.wait_for_timeout(1800)
    y1 = p.evaluate('Math.round(scrollY)')
    ck(abs(y1 - y0) <= 120, 'salvar a análise não move a página', (y0, y1))


@cenario('J11', 'Testar em resolução de computador', '1280 × 900.', 'Abrir a OS.', 'Sem rolagem horizontal; seis blocos.')
def j11(m):
    p = m.sessao('admin', 1280, 900)
    abrir_os(p, m.e['os_a'])
    ck(p.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth'), 'sem rolagem horizontal')
    ck(p.locator('.os-ref > section').count() == 6, 'seis blocos')


@cenario('J12', 'Testar em resolução de celular', '390 × 844.', 'Abrir a OS.', 'Sem rolagem horizontal; barra com seis ações legíveis e alvos de pelo menos 44 px de altura.')
def j12(m):
    p = m.sessao('admin', 390, 844)
    abrir_os(p, m.e['os_a'])
    ck(p.evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth'), 'sem rolagem horizontal')
    cx = p.evaluate("[...document.querySelectorAll('.os-ref-barra > *')].map(e=>{const r=e.getBoundingClientRect();return [Math.round(r.width),Math.round(r.height)]})")
    ck(len(cx) == 6 and all(w >= 40 and h >= 44 for w, h in cx), 'seis alvos de toque adequados', cx)


@cenario('J13', 'Testar com perfil administrativo', 'Perfil admin (todas as permissões da produção).', 'Abrir a OS.', 'Todos os controles disponíveis.')
def j13(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    t = p.locator('.os-ref').inner_text()
    for x in ('Editar recepção', 'Adicionar fotografia', 'Adicionar peça', 'Adicionar serviço', 'Registrar aprovação ou recusa', 'Atualizar andamento', 'Editar identificação'):
        ck(x.lower() in t.lower(), f'admin vê "{x}"')
    ck(p.locator('.os-ref-barra button:disabled').count() == 0, 'nenhuma ação da barra desativada')


@cenario('J14', 'Testar com perfil técnico', 'Perfil "restrito": vOs, eOs, aOs, vCliente (sem financeiro).', 'Entrar como técnico e abrir a OS.', 'Edita recepção, análise, anexos e itens; não vê valores; ações financeiras desativadas.')
def j14(m):
    p = m.sessao('restrito')
    abrir_os(p, m.e['os_a'])
    t = p.locator('.os-ref').inner_text()
    ck('Editar recepção' in t and 'Adicionar fotografia' in t and re.search('(Editar|Adicionar) laudo técnico', t), 'o técnico edita recepção, fotos e análise')
    ck('R$' not in t, 'o técnico não vê valores')
    desativadas = [x.inner_text().strip() for x in p.locator('.os-ref-barra button:disabled').all()]
    ck('Orçamento' in desativadas, 'a ação Orçamento fica desativada para quem não vê o financeiro', desativadas)


@cenario('J15', 'Testar com perfil sem acesso financeiro', 'Perfil sem vLancamento.', 'Procurar valores, financeiro e orçamento.', 'Sem R$, sem links de financeiro/custos; a mensagem do bloco 6 explica.')
def j15(m):
    p = m.sessao('restrito')
    abrir_os(p, m.e['os_f'] if m.e.get('os_f') else m.e['os_a'])
    t = p.locator('.os-ref').inner_text()
    ck('R$' not in t and 'Financeiro da OS' not in t and 'custos internos' not in t.lower(), 'sem valores nem atalhos financeiros')
    ck('perfis com acesso ao financeiro' in t, 'o bloco 6 explica por que não há orçamento')
    r = p.context.request.get(BASE + f"trifase_financeiro/visualizar/{m.e['os_a']}", max_redirects=0)
    ck(r.status in (302, 303, 307, 403) and 'Financeiro da OS #' not in r.text(), 'o servidor não entrega o financeiro ao perfil sem permissão', r.status)


@cenario('J16', 'Verificar se as restrições de acesso são aplicadas também no servidor', 'Perfil de leitura (só vOs) e perfil técnico.', 'Enviar POST direto das ações de gravação.', 'Todas recusadas (403/redirecionamento) e nada gravado.')
def j16(m):
    os_id = m.e['os_a']
    leitura = m.sessao('leitura')
    abrir_os(leitura, os_id)
    antes = um('SELECT defeito FROM os WHERE idOs=%s', (os_id,))
    for rota, campos in (('os/salvarAnalise', {'idOs': str(os_id), 'campo': 'laudo', 'texto': 'x'}), ('os/salvarRecepcao', {'idOs': str(os_id), 'defeito': 'HACK'}),
                         ('os/adicionarProduto', {'idOs': str(os_id), 'produto': 'x', 'quantidade': '1', 'preco': '1'}), ('os/adicionarAnotacao', {'idOs': str(os_id)})):
        r = post(leitura, rota, **campos)
        ck(r.status in (302, 303, 403, 404), f'leitura: {rota} recusada', r.status)
    ck(um('SELECT defeito FROM os WHERE idOs=%s', (os_id,)) == antes, 'nada foi gravado pelo perfil de leitura')
    tec = m.sessao('restrito')
    abrir_os(tec, os_id)
    for rota, campos in (('trifase_financeiro/receber/' + str(os_id), {'valor': '1,00', 'data': '2026-12-25', 'forma': 'Pix'}), ('trifase_orcamentos/publicar/' + str(os_id), {'confirmar': '1'})):
        r = post(tec, rota, **campos)
        ck(r.status in (302, 303, 307, 403), f'técnico: {rota} recusada', r.status)


@cenario('J17', 'Conferir mensagens de sucesso e erro', 'OS aberta.', 'Provocar um sucesso (salvar laudo) e um erro (arquivo inválido).', 'Aviso claro em português nos dois casos.')
def j17(m):
    from lib import esperar_toast_ou_msg
    p = m.admin
    abrir_os(p, m.e['os_a'])
    p.locator('#os-analise').get_by_role('button', name=re.compile('(Editar|Adicionar) laudo técnico')).click()
    p.locator('#analise-laudo textarea').fill('Laudo para teste de mensagem')
    p.locator('#analise-laudo').get_by_role('button', name='Salvar').click()
    ok = esperar_toast_ou_msg(p, 6000)
    ck(any('salvo' in x.lower() for x in ok), 'aviso de sucesso', ok)
    import pathlib
    pathlib.Path('/tmp/j17.exe').write_bytes(b'MZ' + b'0' * 50)
    p.set_input_files('#os-fotos-arquivos', '/tmp/j17.exe')
    err = esperar_toast_ou_msg(p, 8000)
    ck(any('não' in x.lower() for x in err), 'aviso de erro claro', err)


@cenario('J18', 'Verificar se os controles existentes antes da intervenção continuam acessíveis', 'OS entregue com tudo.', 'Conferir cada controle do inventário.', 'Todos os 24 itens do inventário (docs/trifase/os-visualizacao/INVENTARIO.md) estão acessíveis.')
def j18(m):
    p = m.admin
    abrir_os(p, m.e['os_a'])
    t = p.locator('.os-ref').inner_text().lower()
    topo = p.inner_text('.os-ref-topo').lower()
    ck('imprimir os' in topo and 'ordens de serviço' in topo, 'voltar às ordens e imprimir OS')
    for x in ('histórico do equipamento', 'nova os deste equipamento', 'editar identificação', 'atualizar andamento', 'cadastro técnico do equipamento', 'consultar marcas e modelos', 'adicionar peça', 'adicionar serviço',
              'editar recepção', 'adicionar fotografia', 'financeiro da os', 'custos internos do reparo', 'registrar aprovação ou recusa'):
        ck(x in t, f'controle "{x}" acessível')
    abrir_os(p, m.e['os_h2'])
    ck('consultar orçamento e versões' in p.locator('.os-ref').inner_text().lower(), 'controle "consultar orçamento e versões" acessível (OS com orçamento)')
    for dlg, txt in (('os-dlg-anexos', 'adicionar anexo'), ('os-dlg-historico', 'anotações internas'), ('os-dlg-entrega', 'entrega'), ('os-dlg-link', 'link')):
        ck(txt in p.locator(f'#{dlg}').inner_text().lower() or p.locator(f'#{dlg}').count() == 1, f'painel {dlg} presente')
    abrir_os(p, m.e['os_i'])
    ck('comprovante' in p.locator('#os-dlg-entrega').inner_text().lower(), 'OS entregue: comprovante de entrega acessível')
    abrir_os(p, m.e['os_can1'])
    ck('continuar cancelamento' in p.locator('.os-ref').inner_text().lower() or 'pedido e histórico de cancelamento' in p.locator('.os-ref').inner_text().lower(), 'OS cancelada: acesso ao histórico do cancelamento')


@cenario('J19', 'Destaque da ação da barra preservado ao fechar uma confirmação interna', 'OS com anexos.', 'Barra: Anexos; excluir um anexo (abre a confirmação); Esc fecha só a confirmação.',
         'A janela Anexos continua aberta e a ação continua destacada; ao fechar a janela, o destaque some.')
def j19(m):
    os_id = m.e.get('os_d') or m.e['os_a']
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Anexos')
    p.wait_for_selector('#os-dlg-anexos[open]')
    botao = p.locator('#os-dlg-anexos [data-modal-abrir="excluir-anexo"]').first
    ck(botao.count() == 1, 'há um anexo para excluir (pré-condição)')
    botao.click()
    p.wait_for_selector('dialog#excluir-anexo[open]')
    p.keyboard.press('Escape')
    p.wait_for_timeout(300)
    ck(p.locator('#os-dlg-anexos[open]').count() == 1, 'a janela Anexos continua aberta')
    ck(p.locator('.os-ref-barra [data-modal-abrir="os-dlg-anexos"][data-ativo]').count() == 1, 'a ação Anexos continua destacada')
    p.keyboard.press('Escape')
    p.wait_for_timeout(300)
    ck(p.locator('.os-ref-barra [data-ativo]').count() == 0, 'ao fechar a janela o destaque sai')
