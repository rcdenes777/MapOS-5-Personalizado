import re
from playwright.sync_api import sync_playwright
U='file:///p/index.html'; E='/ev/'; ok=bad=0
def ck(c,n,o=''):
    global ok,bad
    ok+=bool(c); bad+=not c; print('PASS' if c else 'FAIL',n,'' if c else str(o)[:240],flush=True)
BARRA=['A0','A1','A2','B0','B1','B2','C0','X0','X1','CL0','CL1','CL2','CL3','IMP','RA','RB','LST','REL']
with sync_playwright() as pw:
    b=pw.chromium.launch(); c=b.new_context(viewport={'width':1280,'height':900}); p=c.new_page(); erros=[]
    p.on('requestfailed',lambda r:erros.append('FALHA '+r.url[:100])); p.on('pageerror',lambda e:erros.append(str(e)[:150])); p.on('console',lambda m:erros.append(m.text[:150]) if m.type=='error' else None)
    p.goto(U); p.wait_for_timeout(500)
    def est(k): p.click(f'#proto-barra [data-estado={k}]'); p.wait_for_timeout(450)
    def tema(m): p.evaluate("m=>{const r=document.documentElement;r.setAttribute('data-tema-modo',m);r.classList.toggle('dark',m==='escuro')}",m); p.wait_for_timeout(300)
    txt=lambda: p.inner_text('#proto-main')
    def frame_txt(i=0): return p.query_selector_all('#proto-main iframe')[i].content_frame().inner_text('body')
    def cap(modal,estado):
        for w,h in ((1280,900),(390,844)):
            p.set_viewport_size({'width':w,'height':h}); p.wait_for_timeout(500); p.screenshot(path=f'{E}{modal}-confirmacao-{estado}-{w}-claro.png')
        p.set_viewport_size({'width':1280,'height':900}); p.wait_for_timeout(300)
    def entrar_e_confirmar(sel_btn, modal, motivo='Motivo de teste'):
        p.click(sel_btn); p.wait_for_timeout(250); ck(p.evaluate(f"document.getElementById('{modal}').open"),f'{modal}: abre')
        cf=f'#{modal} [data-proto-confirmar]'; ck(p.is_disabled(cf),f'{modal}: confirmar começa desabilitado'); cap(modal,'desabilitado')
        p.fill(f'#{modal}-motivo',motivo); ck(p.is_disabled(cf),f'{modal}: só justificativa: continua desabilitado')
        p.fill(f'#{modal}-frase','sim'); ck(p.is_disabled(cf),f'{modal}: frase errada: desabilitado')
        p.fill(f'#{modal}-frase','SIM, CONFIRMO'); p.wait_for_timeout(350); ck(not p.is_disabled(cf),f'{modal}: justificativa + frase liberam'); cap(modal,'habilitado')
        return cf
    # 1) capturas e layout de todos os estados
    for k in BARRA:
        est(k); admin=k in ('A0','A1','A2','B0','B1','B2','C0','X0','X1')
        ck(p.evaluate("document.querySelectorAll('#proto-main h1').length")==(1 if not admin else 1),f'{k}: título h1')
        if admin:
            dup=p.evaluate("(()=>{const v={};document.querySelectorAll('[id]').forEach(e=>v[e.id]=(v[e.id]||0)+1);return Object.keys(v).filter(k=>v[k]>1)})()"); ck(not dup,f'{k}: sem ids duplicados',dup)
        for w,h in ((1280,900),(390,844)):
            p.set_viewport_size({'width':w,'height':h}); p.wait_for_timeout(500)
            for m in ('claro','escuro'):
                tema(m); p.screenshot(path=f'{E}{k}-{w}-{m}.png',full_page=True)
            tema('claro'); ck(p.evaluate('document.documentElement.scrollWidth<=document.documentElement.clientWidth'),f'{k}: sem rolagem lateral em {w}px')
            ck(p.is_visible('#proto-barra') and p.evaluate("parseFloat(getComputedStyle(document.getElementById('proto-barra')).borderTopWidth)>=2"),f'{k}: barra de demonstração visível e com borda em {w}px')
        p.set_viewport_size({'width':1280,'height':900})
    # 2) A0: validações do desconto
    est('A0'); ck(p.is_disabled('#btn-desconto'),'A0: botão começa desabilitado')
    casos=[('abc','formato'),('0','maior que zero'),('-5','maior que zero'),('10,005','2 casas'),('11,00','passar do saldo'),('10,01','passar do saldo')]
    for v,esperado in casos:
        p.fill('#desconto-valor',v); er=p.inner_text('#desconto-valor-erro'); ck(p.is_disabled('#btn-desconto') and esperado in er,f'A0: "{v}" bloqueia ({esperado})',er)
    p.fill('#desconto-valor','11,00'); p.wait_for_timeout(300); p.locator('#sec-desconto').screenshot(path=E+'A0-validacao-erro-1280-claro.png'); p.set_viewport_size({'width':390,'height':844}); p.wait_for_timeout(400); p.locator('#sec-desconto').screenshot(path=E+'A0-validacao-erro-390-claro.png'); p.set_viewport_size({'width':1280,'height':900}); p.wait_for_timeout(300)
    p.fill('#desconto-valor','4,00'); ck(not p.is_disabled('#btn-desconto'),'A0: 4,00 habilita'); pv=p.inner_text('#desconto-previa'); ck('Parcialmente pago' in pv and 'Valor final R$ 46,00' in pv,'A0: prévia de 4,00',pv)
    p.fill('#desconto-valor','10,00'); p.wait_for_timeout(300); p.locator('#sec-desconto').screenshot(path=E+'A0-previa-valida-1280-claro.png'); pv=p.inner_text('#desconto-previa'); ck(not p.is_disabled('#btn-desconto') and all(x in pv for x in ('Valor original R$ 50,00','Desconto R$ 10,00','Valor final R$ 40,00','Saldo R$ 0,00','Quitado')),'A0: prévia de 10,00 (OS 39)',pv)
    cf=entrar_e_confirmar('#btn-desconto','m-desconto','Desconto acordado com o cliente após a entrega'); p.screenshot(path=E+'A0-confirmacao-habilitado-1280-claro.png')
    p.click(cf); p.wait_for_timeout(400); t=txt()
    ck(all(x in t for x in ('Desconto concedido','R$ 10,00','Valor devido: R$ 50,00 → R$ 40,00','Saldo: R$ 10,00 → R$ 0,00')),'A1: após confirmar aparece o desconto com valor devido e saldo antes/depois')
    ck(re.search(r'Saldo a receber\s*R\$ 0,00',t) is not None,'A1: saldo R$ 0,00'); ck('Registrar recebimento' not in t,'A1: sem "Registrar recebimento" (sem saldo)')
    ck(p.is_disabled('#sec-desconto-bloq button') and p.is_disabled('#sec-desconto-bloq input'),'A1: desconto desabilitado sem saldo'); ck('Não há saldo a receber' in t,'A1: motivo do bloqueio visível')
    ck('Justificativa: desconto acordado' in t and 'Operador #1' in t,'A1: histórico administrativo traz justificativa e operador')
    # reversão volta
    p.click('[data-proto-abrir=m-rev-17]'); p.fill('#m-rev-17-motivo','Teste de reversão'); p.fill('#m-rev-17-frase','SIM, CONFIRMO'); p.wait_for_timeout(350); p.click('#m-rev-17 [data-proto-confirmar]'); p.wait_for_timeout(400)
    ck(p.query_selector('#sec-desconto') is not None and 'Desconto concedido' not in txt().split('Histórico financeiro')[1],'A1→A0: reversão do desconto restaura o estado anterior')
    # 3) A2: descontos sucessivos
    est('A2'); t=txt(); ck(p.query_selector('[data-proto-abrir=m-rev-17]') is None and p.query_selector('[data-proto-abrir=m-rev-18]') is not None,'A2: só o último desconto é reversível')
    ck('reverta primeiro o desconto #18' in t,'A2: motivo do bloqueio do #17')
    # 4) B0 → B1: forma
    est('B0'); ck(p.is_disabled('#btn-forma'),'B0: botão de forma desabilitado'); ck(p.is_disabled('#sec-desconto-bloq input'),'B0: desconto desabilitado (sem saldo)')
    p.select_option('#forma-nova',label='Dinheiro'); ck(not p.is_disabled('#btn-forma'),'B0: Dinheiro habilita'); det=p.evaluate("document.getElementById('m-forma-detalhe').textContent"); ck('Pix → Dinheiro' in det and 'R$ 150,00' in det and '24/12/2026' in det,'B0: detalhe da confirmação',det)
    ck('Pix' not in [o.inner_text() for o in p.query_selector_all('#forma-nova option')],'B0: Pix não é oferecido como nova forma')
    ck('Transferência' in [o.inner_text() for o in p.query_selector_all('#forma-nova option')],'B0: Transferência disponível')
    ck('#14' not in p.inner_text('#forma-recebimento'),'B0: recebimento #14 (estornado) inelegível e fora da lista')
    cf=entrar_e_confirmar('#btn-forma','m-forma','O cliente pagou em dinheiro; o Pix foi lançado por engano'); p.click(cf); p.wait_for_timeout(400); t=txt()
    ck(all(x in t for x in ('Forma de pagamento corrigida','Forma original: Pix · Forma corrigida: Dinheiro','Justificativa: o cliente pagou em dinheiro','Operador #1','25/12/2026')),'B1: histórico preserva forma original, corrigida, justificativa, responsável e data')
    ck(re.search(r'Saldo a receber\s*R\$ 0,00',t) is not None and re.search(r'Recebido líquido\s*R\$ 150,00',t) is not None and 'Devolução' not in t,'B1: saldo, recebido e sem devolução fictícia')
    ck('reverter correção da forma' in t.lower(),'B1: reversão disponível')
    p.click('[data-proto-abrir=m-rev-18]'); p.fill('#m-rev-18-motivo','Teste'); p.fill('#m-rev-18-frase','SIM, CONFIRMO'); p.wait_for_timeout(350); p.click('#m-rev-18 [data-proto-confirmar]'); p.wait_for_timeout(400)
    ck('Forma de pagamento corrigida' not in txt(),'B1→B0: reversão da forma restaura o estado anterior')
    # 5) B2, C0, X0
    est('B2'); t=txt(); ck(p.is_disabled('#sec-forma-bloq select') and p.is_disabled('#sec-forma-bloq button'),'B2: correção da forma bloqueada com ajuste vigente'); ck('ajuste monetário vigente' in t,'B2: motivo do bloqueio')
    ck('Reverter correção da forma indisponível' in t and p.query_selector('[data-proto-abrir=m-rev-18]') is None,'B2: reversão da forma bloqueada'); ck('Forma própria da devolução' in t,'B2: devolução com forma própria')
    est('C0'); p.fill('#desconto-valor','80,00'); p.wait_for_timeout(300); p.locator('#sec-desconto').screenshot(path=E+'C0-validacao-cancelar-1280-claro.png'); er=p.inner_text('#desconto-valor-erro'); ck(p.is_disabled('#btn-desconto') and 'Cancelar cobrança' in er,'C0: sem recebimento não zera o total (usar Cancelar cobrança)',er)
    p.fill('#desconto-valor','30,00'); pv=p.inner_text('#desconto-previa'); ck(not p.is_disabled('#btn-desconto') and 'Pendente' in pv and 'Valor final R$ 50,00' in pv,'C0: 30,00 permitido (Pendente)',pv)
    ck('Cancelar cobrança' in txt(),'C0: seção real Cancelar cobrança presente')
    cf=entrar_e_confirmar('#btn-desconto','m-desconto'); p.click(cf); p.wait_for_timeout(300); ck(p.query_selector('#proto-aviso') is not None,'C0: aviso de demonstração')
    est('X0'); t=txt(); ck(p.is_disabled('#sec-desconto-bloq button') and p.is_disabled('#sec-forma-bloq button'),'X0: operações indisponíveis com cobrança cancelada'); ck('cobrança está cancelada' in t and 'reativar cobrança' in t.lower(),'X0: motivo e reativação')
    # 6) perfil técnico
    est('A1'); p.select_option('#proto-perfil',value='tecnico'); p.wait_for_timeout(200)
    ck(not p.is_visible('#sec-desconto-bloq') and not p.is_visible('#sec-forma') and not p.is_visible('[data-proto-abrir=m-rev-17]'),'Técnico: controles novos e reversão ocultos')
    ck(sum(1 for e in p.query_selector_all('.sem-perm') if e.is_visible())>=2 and 'somente administradores' in p.inner_text('#proto-main').lower(),'Técnico: aviso "somente administradores"'); p.screenshot(path=E+'A1-tecnico-1280-claro.png',full_page=True)
    p.select_option('#proto-perfil',value='admin')
    # 7) documentos do cliente
    est('CL0'); t=txt(); ck('Total cobrado' in t and 'Desconto concedido' not in t and 'Parcialmente paga' in t,'CL0: sem desconto, bloco como hoje')
    est('CL1'); t=txt(); ck(all(x in t for x in ('Valor original','Desconto concedido','Valor final','R$ 50,00','R$ 10,00','R$ 40,00','Quitada','Descontos concedidos','Total cobrado')),'CL1: valor original, desconto e valor final; resumo com original, descontos e total cobrado')
    ck(not re.search(r'Justificativa|Operador|registro #|Reverter|Reverso',t),'CL1: nada interno (justificativa, operador, registro) ao cliente')
    est('IMP'); n=len(p.query_selector_all('#proto-main iframe')); ck(n==3,'IMP: 3 documentos',n); a=frame_txt(1); ck(all(x in a for x in ('VALOR ORIGINAL','DESCONTO CONCEDIDO','VALOR FINAL','R$ 10,00','Quitado')),'IMP: A4 depois do desconto',a[:150]); ck('Desconto' in frame_txt(2) and 'Valor final' in frame_txt(2),'IMP: cupom')
    est('RA'); r=frame_txt(0); ck(all(x in r for x in ('Dinheiro','Valor original','R$ 50,00','Desconto concedido','R$ 10,00','Valor final','R$ 40,00','Saldo a pagar','R$ 0,00','Quitado','24/12/2026')) and 'Pix' not in r,'RA: recibo com desconto discriminado e forma efetiva',r[:200]); ck(not re.search(r'Justificativa|Operador',r) and 'situação em 25/12/2026' in r,'RA: sem dados internos e com a situação datada da emissão')
    est('RB'); r=frame_txt(0); ck('Dinheiro' in r and 'R$ 150,00' in r and '24/12/2026' in r and 'Pix' not in r and 'R$ 0,00' in r,'RB: recibo reemitido com forma efetiva, valor e data originais',r[:200])
    # 8) D12, D13a, D06 e composição com garantia (v4)
    est('X1'); t=txt(); ck(p.is_disabled('#sec-desconto-bloq button') and p.is_disabled('#sec-forma-bloq button'),'X1: OS cancelada: operações indisponíveis'); ck('a OS está cancelada' in t and 'retificação financeira' in t,'X1: motivo da OS cancelada e caminho da T001')
    ck('reativar cobrança indisponível' in t.lower() and p.query_selector('[data-proto-abrir]') is None,'X1: sem reversão em OS cancelada')
    est('CL2'); t=txt(); ck(all(x in t for x in ('Valor original','Desconto concedido','Abatimento de garantia','Valor final','R$ 80,00','R$ 10,00','R$ 20,00','R$ 50,00')) and 80-10-20==50,'CL2: composição com garantia fecha (80 − 10 − 20 = 50)')
    a4=frame_txt(0); ck(all(x in a4 for x in ('VALOR ORIGINAL','DESCONTO CONCEDIDO','ABATIMENTO DE GARANTIA','VALOR FINAL','R$ 50,00')),'CL2: A4 com as mesmas parcelas',a4[:150]); ck(not re.search(r'Justificativa|Operador',t+a4),'CL2: nada interno')
    est('RB'); r=frame_txt(0); ck('forma corrigida em 25/12/2026' in r and 'Pix' not in r and not re.search(r'Justificativa|Operador|engano',r),'RB: indicação de correção sem forma original nem justificativa (D13a)',r[:200])
    est('RA'); ck('forma corrigida' not in frame_txt(0),'RA: recibo sem correção não traz indicação')
    est('LST'); hs=p.evaluate("[...document.querySelectorAll('#proto-main table thead th')].map(e=>e.textContent.trim())"); ck('Descontos' in hs and hs.index('Descontos')==hs.index('Total')+1,'LST: coluna Descontos logo após Total',hs)
    lin=p.evaluate("[...document.querySelectorAll('#proto-main table tbody tr')].map(r=>[...r.children].map(c=>c.textContent.trim().replace(/\\s+/g,' ')))"); l39=[l for l in lin if l[0]=='39']; ck(len(l39)==1 and 'R$ 10,00' in l39[0] and 'R$ 40,00' in l39[0] and 'Quitado' in l39[0] and any('Sem pendência' in c for c in l39[0]),'LST: linha da OS 39 com desconto 10,00, total 40,00 e Quitado',l39)
    ck(all('—' in l[hs.index('Descontos')] for l in lin if l[0]!='39'),'LST: OS sem desconto mostram traço')
    rot=p.evaluate("[...document.querySelector('#proto-main table tbody tr').children].map(e=>e.getAttribute('data-label'))"); ck(rot.count('Total')==1 and 'Descontos' in rot,'LST: rótulo do cartão móvel da coluna nova é Descontos (sem segundo Total)',rot)
    exc=p.evaluate("(()=>{const t=document.querySelector('#proto-main table');return t.scrollWidth-t.parentElement.clientWidth})()"); ck(exc<=0,'LST: a tabela com a coluna nova cabe no contêiner a 1280 px',exc)
    est('REL'); p.set_viewport_size({'width':390,'height':844}); p.wait_for_timeout(400); ck(p.evaluate("[...document.querySelectorAll('#proto-main p')].some(e=>/role para o lado/.test(e.textContent)&&getComputedStyle(e).display!=='none')"),'REL: dica de rolagem lateral visível em 390 px'); p.set_viewport_size({'width':1280,'height':900}); p.wait_for_timeout(300); rl=frame_txt(0); ck(all(x in rl for x in ('Relatório Financeiro','Total receitas:','R$ 190,00','Descontos concedidos (informativo)','Total de descontos concedidos:','R$ 10,00','não alteram')),'REL: totais dos lançamentos intactos e bloco informativo de descontos',rl[:200])
    ck(rl.index('Total receitas')<rl.index('Descontos concedidos (informativo)'),'REL: bloco de descontos vem depois dos totais')
    est('CL3'); t=txt()
    ck(all(x in t for x in ('Abatimento de garantia','R$ 20,00','R$ 60,00','Cobrança cancelada','R$ 80,00','R$ 0,00')),'CL3: garantia sem desconto (80 − 20 = 60) e cobrança cancelada (80 − 80 = 0) mostram a composição')
    ck('Desconto concedido' not in t and 80-20==60 and 80-80==0,'CL3: sem desconto não aparece a linha de desconto e as contas fecham')
    ck('fonte confiável' in t and 'Total cobrado' in t and 'R$ 50,00' in t,'CL3: obrigação legada preserva o bloco atual (Total cobrado, Pago, Saldo)')
    ck(t.count('Valor original')==2,'CL3: valor original só nos dois blocos com fonte confiável',t.count('Valor original'))
    ck(not re.search(r'Justificativa|Operador|registro #',t),'CL3: nada interno')
    est('LST'); ck('somente nesta lista' in txt() and 'continua na lista Ordens de serviço' in txt(),'LST: nota sobre Num. Garantia oculta só no contexto financeiro e garantia preservada nos outros locais')
    ck('v4.1' in p.inner_text('#proto-barra'),'Barra identifica a versão v4.1')
    # recibo a partir do histórico
    est('A1'); p.click('[data-proto-doc=RA]'); p.wait_for_timeout(500); ck('Recibo reemitido' in txt(),'A1: link do histórico abre o recibo')
    ck(not erros,'console e rede sem erros',erros[:3])
    print('TOTAL',ok,'PASS',bad,'FAIL'); b.close()
