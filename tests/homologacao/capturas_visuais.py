"""Capturas para revisão visual (somente leitura): barra fixa e telas novas, claro/escuro, computador/celular. Uso: após executar.py, com HOMOLOG_EVID."""
import json
import pathlib
import sys

from playwright.sync_api import sync_playwright

sys.path.insert(0, str(pathlib.Path(__file__).parent))
from lib import BASE, EVID, SAIDA  # noqa: E402

E = json.loads((SAIDA / 'estado.json').read_text())
EVID.mkdir(parents=True, exist_ok=True)


def modo(p, m):
    p.evaluate("m=>{const r=document.documentElement;r.setAttribute('data-tema-modo',m);r.classList.toggle('dark',m==='escuro')}", m)
    p.wait_for_timeout(250)


with sync_playwright() as pw:
    b = pw.chromium.launch()
    for nome, (w, h) in (('computador', (1280, 900)), ('celular', (390, 844))):
        c = b.new_context(viewport={'width': w, 'height': h}, ignore_https_errors=True)
        p = c.new_page()
        p.goto(BASE + 'login')
        p.fill('input[name=email]', 'admin@example.invalid')
        p.fill('input[name=senha]', '123456')
        p.press('input[name=senha]', 'Enter')
        p.wait_for_timeout(2200)
        p.goto(BASE + f"os/visualizar/{E['os_a']}")
        p.wait_for_selector('.os-ref')
        for m in ('claro', 'escuro'):
            modo(p, m)
            p.screenshot(path=str(EVID / f'visual-pagina-{nome}-{m}.png'), full_page=True)
            for rot, f in (('topo', 0), ('meio', .5), ('fim', 1)):
                p.evaluate('f=>window.scrollTo(0,(document.documentElement.scrollHeight-innerHeight)*f)', f)
                p.wait_for_timeout(200)
                p.screenshot(path=str(EVID / f'visual-barra-{rot}-{nome}-{m}.png'))
            p.evaluate('window.scrollTo(0,0)')
            # barra com uma ação aberta (destaque) e desativada (perfil técnico, em outra sessão abaixo)
            p.click('.os-ref-barra >> text=Anexos')
            p.wait_for_selector('#os-dlg-anexos[open]')
            p.screenshot(path=str(EVID / f'visual-acao-selecionada-{nome}-{m}.png'))
            p.keyboard.press('Escape')
        modo(p, 'claro')
        if nome == 'computador':
            p.locator('#os-recepcao').get_by_role('button', name='Editar recepção').click()
            p.wait_for_timeout(300)
            p.screenshot(path=str(EVID / 'visual-editar-recepcao.png'))
            p.locator('#editar-recepcao').get_by_role('button', name='Cancelar').click()
            for rot, acao, dlg in (('orcamento', 'Orçamento', 'os-dlg-orcamento'), ('link', 'Link público', 'os-dlg-link'), ('historico', 'Histórico', 'os-dlg-historico')):
                p.click(f'.os-ref-barra >> text={acao}')
                p.wait_for_selector(f'#{dlg}[open]')
                p.screenshot(path=str(EVID / f'visual-painel-{rot}.png'))
                p.keyboard.press('Escape')
            p.goto(BASE + f"trifase_cadastros/modelo/{E['modelo_samsung']}?os={E['os_a']}")
            p.screenshot(path=str(EVID / 'visual-ficha-com-contexto.png'))
        c.close()
    # perfil técnico: ações desativadas na barra
    c = b.new_context(viewport={'width': 1280, 'height': 900}, ignore_https_errors=True)
    p = c.new_page()
    p.goto(BASE + 'login')
    p.fill('input[name=email]', 'restrito@example.invalid')
    p.fill('input[name=senha]', '123456')
    p.press('input[name=senha]', 'Enter')
    p.wait_for_timeout(2200)
    p.goto(BASE + f"os/visualizar/{E['os_a']}")
    p.wait_for_selector('.os-ref')
    p.screenshot(path=str(EVID / 'visual-barra-perfil-tecnico.png'))
    b.close()
print('capturas visuais ok')
