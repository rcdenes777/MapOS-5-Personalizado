"""Base da homologação funcional de ponta a ponta (navegador + banco do laboratório).

Cada cenário do roteiro (docs/trifase/ROTEIRO-HOMOLOGACAO-FUNCIONAL.md) é uma função registrada com @cenario. O mesmo registro gera o
documento do roteiro e executa os testes, então os dois nunca divergem. Cada cenário confere o estado anterior, executa pela interface,
confere o resultado na tela, a persistência depois de recarregar e, quando cabe, o banco (SQL somente leitura de conferência).

Ambiente (variáveis): HOMOLOG_BASE (URL com /index.php/), HOMOLOG_DB_HOST/PORT, HOMOLOG_EVID (pasta das capturas), HOMOLOG_SAIDA.
Só usa dados fictícios do laboratório. Nunca aponte para produção.
"""
import json
import os
import pathlib
import re
import sys
import traceback
from datetime import date

import pymysql
from playwright.sync_api import sync_playwright

BASE = os.environ.get('HOMOLOG_BASE', 'http://127.0.0.1:18972/index.php/')
SENHA = os.environ.get('HOMOLOG_SENHA', '123456')
EVID = pathlib.Path(os.environ.get('HOMOLOG_EVID', '/evidencias'))
SAIDA = pathlib.Path(os.environ.get('HOMOLOG_SAIDA', '/saida'))
HOJE = date.today().isoformat()
GRUPOS = {'A': 'Abertura da ordem de serviço', 'B': 'Correções de cliente e equipamento', 'C': 'Recepção do equipamento', 'D': 'Fotografias e anexos',
          'E': 'Situação e análise técnica', 'F': 'Peças, serviços e estoque', 'G': 'Orçamento', 'H': 'Link público e resposta do cliente',
          'I': 'Financeiro, finalização e entrega', 'J': 'Interface, navegação e permissões'}
STATUS = ('APROVADO', 'REPROVADO', 'BLOQUEADO', 'NÃO EXECUTADO', 'NÃO APLICÁVEL')


class Falha(Exception):
    """Resultado diferente do esperado (REPROVADO)."""


class Bloqueado(Exception):
    """Não foi possível executar (pré-condição ou limite do laboratório)."""


class NaoAplicavel(Exception):
    """A regra do sistema torna o cenário inaplicável (justificativa obrigatória)."""


REGISTRO = []


def cenario(id, titulo, pre='', proc='', esperado='', fonte=''):
    def deco(f):
        REGISTRO.append({'id': id, 'titulo': titulo, 'pre': pre, 'proc': proc, 'esperado': esperado, 'f': f, 'fonte': fonte})
        return f
    return deco


def sql(consulta, args=None):
    with pymysql.connect(host=os.environ.get('HOMOLOG_DB_HOST', '127.0.0.1'), port=int(os.environ.get('HOMOLOG_DB_PORT', '13306')), user='root',
                         password=os.environ.get('HOMOLOG_DB_SENHA', 'labroot'), database=os.environ.get('HOMOLOG_DB_NOME', 't001lab'), charset='utf8mb4',
                         autocommit=True, cursorclass=pymysql.cursors.DictCursor) as c:
        with c.cursor() as cur:
            cur.execute(consulta, args)
            return list(cur.fetchall()) if cur.description else []


def um(consulta, args=None):
    linhas = sql(consulta, args)
    return next(iter(linhas[0].values())) if linhas else None


class Mundo:
    """Estado compartilhado entre cenários (ids criados pela própria suíte) e as sessões de navegador."""

    def __init__(self, pw, estado_arquivo):
        self.pw = pw
        self.browser = pw.chromium.launch()
        self.estado_arquivo = pathlib.Path(estado_arquivo)
        self.e = json.loads(self.estado_arquivo.read_text()) if self.estado_arquivo.exists() else {}
        self.sessoes = {}
        self.obs = []
        self.erros_console = []

    def salvar(self):
        self.estado_arquivo.write_text(json.dumps(self.e, ensure_ascii=False, indent=1))

    def sessao(self, quem, largura=1280, altura=900, escuro=False):
        chave = (quem, largura, altura, escuro)
        if chave not in self.sessoes:
            ctx = self.browser.new_context(viewport={'width': largura, 'height': altura}, ignore_https_errors=True, color_scheme='dark' if escuro else 'light')
            p = ctx.new_page()
            p.on('console', lambda m: self.erros_console.append(m.text[:160]) if m.type == 'error' else None)
            p.on('pageerror', lambda e: self.erros_console.append('PAGEERR ' + str(e)[:160]))
            if quem != 'anonimo':
                p.goto(BASE + 'login')
                p.fill('input[name=email]', f'{quem}@example.invalid')
                p.fill('input[name=senha]', SENHA)
                p.press('input[name=senha]', 'Enter')
                p.wait_for_timeout(2200)
                if '/login' in p.url:
                    raise Bloqueado(f'não foi possível entrar com o perfil {quem}')
            self.sessoes[chave] = p
        return self.sessoes[chave]

    def nova_aba(self, quem='admin'):
        """Outra aba na mesma sessão (mesmo login), para formulários que precisam ficar abertos ao mesmo tempo."""
        p = self.sessao(quem).context.new_page()
        p.on('console', lambda m: self.erros_console.append(m.text[:160]) if m.type == 'error' else None)
        return p

    @property
    def admin(self):
        return self.sessao('admin')

    def fechar(self):
        self.browser.close()


def ck(condicao, descricao, detalhe=''):
    """Conferência: a descrição diz o que foi verificado; falhando, o cenário é REPROVADO."""
    if not condicao:
        raise Falha(f'{descricao}' + (f' — observado: {str(detalhe)[:300]}' if detalhe != '' else ''))


def corpo(p):
    return re.sub(r'\s+', ' ', p.inner_text('body'))


def esperar_toast_ou_msg(p, ms=8000):
    """Avisos (toasts) mostrados ao usuário: espera o primeiro aparecer (até ms) e devolve todos os textos."""
    js = "[...document.querySelectorAll('[data-toast-region] > *')].map(e=>e.innerText.replace(/\\s+/g,' ').replace(/Fechar notificação/i,'').trim().slice(0,260)).filter(Boolean)"
    for _ in range(int(ms / 250)):
        textos = p.evaluate(js)
        if textos:
            p.wait_for_timeout(300)
            return p.evaluate(js)
        p.wait_for_timeout(250)
    return []


def autocomplete(p, seletor, texto, opcao=None, indice=None):
    p.fill(seletor, '')
    p.click(seletor)
    if texto:
        p.keyboard.type(texto, delay=50)
    p.wait_for_selector('[role=listbox]:visible [role=option]', timeout=7000)
    p.wait_for_timeout(500)
    opcoes = p.locator('[role=listbox]:visible [role=option]')
    alvo = opcoes.filter(has_text=opcao).first if opcao else opcoes.nth(indice or 0)
    alvo.click()
    p.wait_for_timeout(400)


def abrir_os(p, n, extra=''):
    r = p.goto(BASE + f'os/visualizar/{n}{extra}')
    p.wait_for_selector('.os-ref', timeout=9000)
    return r


def csrf(p):
    return next(x['value'] for x in p.context.cookies() if x['name'] == 'MAPOS_TOKEN')


def post(p, rota, **campos):
    return p.context.request.post(BASE + rota, form={'MAPOS_TOKEN': csrf(p), **campos}, headers={'X-Requested-With': 'XMLHttpRequest'}, max_redirects=0)


def evidencia(p, id):
    EVID.mkdir(parents=True, exist_ok=True)
    try:
        p.screenshot(path=str(EVID / f'{id}.png'), full_page=False)
        return f'{id}.png'
    except Exception:
        return ''


def executar(ids=None, grupos=None, estado='/saida/estado.json'):
    resultados = []
    SAIDA.mkdir(parents=True, exist_ok=True)
    with sync_playwright() as pw:
        m = Mundo(pw, estado)
        try:
            for c in sorted(REGISTRO, key=lambda x: (x['id'][0], int(re.sub(r'\D', '', x['id'][1:])))):
                if (ids and c['id'] not in ids) or (grupos and c['id'][0] not in grupos):
                    continue
                m.obs = []
                status, observado, pagina = 'APROVADO', '', None
                try:
                    try:
                        retorno = c['f'](m)
                    except Exception as e:  # falha de infraestrutura do navegador/rede (nunca de resultado): uma única repetição
                        if isinstance(e, (Falha, Bloqueado, NaoAplicavel)) or not any(t in str(e) for t in ('Execution context was destroyed', 'Target closed', 'net::ERR', 'Timeout')):
                            raise
                        m.obs = []
                        retorno = c['f'](m)
                    observado = '; '.join(m.obs) or (retorno if isinstance(retorno, str) else '')
                except Falha as e:
                    status, observado = 'REPROVADO', '; '.join(m.obs + [str(e)])
                except Bloqueado as e:
                    status, observado = 'BLOQUEADO', '; '.join(m.obs + [str(e)])
                except NaoAplicavel as e:
                    status, observado = 'NÃO APLICÁVEL', '; '.join(m.obs + [str(e)])
                except Exception as e:  # erro do próprio roteiro/ambiente: nunca conta como aprovado
                    status, observado = 'BLOQUEADO', f'erro de execução do roteiro: {type(e).__name__}: {str(e)[:260]}'
                    traceback.print_exc()
                try:
                    pagina = next(iter(m.sessoes.values()), None)
                    ev = evidencia(m.sessoes.get(('admin', 1280, 900, False)) or pagina, c['id']) if pagina else ''
                except Exception:
                    ev = ''
                resultados.append({'id': c['id'], 'titulo': c['titulo'], 'status': status, 'observado': observado, 'evidencia': ev})
                print(f"{c['id']:4} {status:14} {c['titulo'][:60]} | {observado[:170]}", flush=True)
                m.salvar()
        finally:
            m.fechar()
    (SAIDA / 'resultados.json').write_text(json.dumps(resultados, ensure_ascii=False, indent=1))
    return resultados


def gerar_roteiro(destino):
    """Escreve o documento permanente do roteiro a partir do registro dos cenários."""
    linhas = ['# Roteiro de homologação funcional da OS (ponta a ponta)', '',
              'Documento permanente do projeto, independente do agente executor e da tarefa em andamento. É **gerado** a partir dos próprios cenários',
              'automatizados (`tests/homologacao/`), então o roteiro e o teste nunca divergem. Não substitui os testes unitários e de integração.', '',
              '## Como usar', '',
              '1. Suba o laboratório (aplicação completa, MySQL de teste, usuários `admin`, `restrito`, `leitura`): `tests/homologacao/executar.sh`.',
              '2. A suíte executa pelo **navegador**, confere a tela, recarrega a página e confere a persistência e os efeitos nos módulos relacionados.',
              '3. O resultado de cada cenário é gravado em `resultados.json` e resumido no relatório da rodada (`docs/trifase/homologacao/`).', '',
              '## Método por operação', '',
              '1. Estado anterior. 2. Execução pelo navegador. 3. Resultado na interface. 4. Persistência após salvar e recarregar.',
              '5. Efeitos nos módulos relacionados. 6. Histórico e auditoria, quando houver.',
              'Sucesso do servidor ou clique no botão **não** aprovam um cenário: vale o resultado efetivo da operação.', '',
              '## Classificação', '',
              '**APROVADO** · **REPROVADO** · **BLOQUEADO** (não foi possível executar) · **NÃO EXECUTADO** · **NÃO APLICÁVEL** (com justificativa).',
              'Cenário bloqueado ou não executado **nunca** conta como aprovado.', '']
    por_grupo = {}
    for c in REGISTRO:
        por_grupo.setdefault(c['id'][0], []).append(c)
    for g in sorted(por_grupo):
        linhas += [f'## Grupo {g} — {GRUPOS[g]}', '']
        for c in sorted(por_grupo[g], key=lambda x: int(re.sub(r'\D', '', x['id'][1:]))):
            linhas += [f"### {c['id']} — {c['titulo']}", '', f"- **Pré-condições:** {c['pre'] or 'Laboratório limpo e usuários de teste.'}",
                       f"- **Procedimento:** {c['proc'] or c['titulo'] + '.'}", f"- **Resultado esperado:** {c['esperado'] or 'Operação concluída e persistida após recarregar.'}", '']
    pathlib.Path(destino).write_text('\n'.join(linhas) + '\n')


def gerar_relatorio(resultados, destino, titulo, ambiente):
    cont = {s: sum(1 for r in resultados if r['status'] == s) for s in STATUS}
    linhas = [f'# {titulo}', '', f'Rodada de {HOJE}. Ambiente: {ambiente}', '', '## Resumo', '', '| Situação | Cenários |', '| --- | ---: |']
    linhas += [f'| {s} | {cont[s]} |' for s in STATUS] + [f'| **Total** | **{len(resultados)}** |', '']
    linhas += ['## Resultado por cenário', '', '| ID | Cenário | Situação | Observado | Evidência |', '| --- | --- | --- | --- | --- |']
    for r in resultados:
        obs = r['observado'].replace('|', '\\|').replace('\n', ' ')[:420]
        linhas.append(f"| {r['id']} | {r['titulo']} | {r['status']} | {obs} | {r['evidencia']} |")
    pathlib.Path(destino).write_text('\n'.join(linhas) + '\n')
