"""Laboratório isolado C2: decisão do orçamento na área do cliente autenticado.

Só roda contra o laboratório descartável (URL loopback, banco mapos_hgt016_lab,
conteineres sintéticos). Nunca imprime credenciais, cookies ou tokens de link:
a fixture devolve apenas ids e fatos; o POST leva o token CSRF do próprio HTML.

Uso:
  MAPOS_CUSTOMER_CREDENTIALS=/caminho/customer-credentials-host.json \
  MAPOS_LAB_URL=http://127.0.0.1:8234 \
  python3 tests/e2e/portal-orcamento-autenticado.py

Variáveis opcionais: MAPOS_LAB_PHP (conteiner PHP, padrão mapos-hgt016-lab-php),
MAPOS_FIXTURE_PHP (caminho dentro do conteiner).
"""
import http.cookiejar
from html.parser import HTMLParser
import json
import os
import random
import string
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
from urllib.parse import urlparse

SENSIVEIS: list[str] = []
CHECKS: list[str] = []


def sanitizar(texto):
    for segredo in [globals().get('base', ''), *SENSIVEIS]:
        if segredo:
            texto = texto.replace(str(segredo), '<omitido>')
    return texto


def require(condicao, mensagem):
    if not condicao:
        print(f'FAIL: {sanitizar(mensagem)}', file=sys.stderr)
        raise SystemExit(1)


def ok(nome):
    CHECKS.append(nome)
    print('PASS ' + nome)


class SemRedirecionar(urllib.request.HTTPRedirectHandler):
    """3xx é resposta observada, não seguida (mesmo contrato do curl sem -L)."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def abrir(com_cookies=False):
    handlers = [SemRedirecionar()]
    if com_cookies:
        handlers.insert(0, urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    return urllib.request.build_opener(*handlers)


def fetch(url, sessao, method='GET', data=None, headers=None):
    request = urllib.request.Request(url, headers=dict(headers or {}), method=method, data=data)
    try:
        response = sessao.open(request, timeout=20)
    except urllib.error.HTTPError as erro:
        response = erro
    except OSError as erro:
        raise SystemExit(f'FAIL: transport error: {sanitizar(str(erro))}')
    with response:
        return int(response.status or 0), response.headers, response.read()


def postar(url, sessao, campos, com_csrf=True):
    corpo = dict(campos)
    if com_csrf:
        corpo['MAPOS_TOKEN'] = csrf(sessao)
    return fetch(url, sessao, method='POST', data=urllib.parse.urlencode(corpo).encode(),
                 headers={'Content-Type': 'application/x-www-form-urlencoded'})


class Pagina(HTMLParser):
    """Inputs e formulários da página; nada de eval nem parser tolerante a falha."""

    def __init__(self):
        super().__init__()
        self.campos: dict[str, str] = {}
        self.nomes: list[str] = []
        self.acoes: list[str] = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'form' and a.get('action'):
            self.acoes.append(a['action'])
        if tag == 'input' and a.get('name'):
            self.nomes.append(a['name'])
            self.campos[a['name']] = a.get('value', '')
        elif tag in ('select', 'textarea') and a.get('name'):
            self.nomes.append(a['name'])
            self.campos.setdefault(a['name'], '')


def pagina(html):
    parser = Pagina()
    parser.feed(html)
    return parser


class Toasts(HTMLParser):
    def __init__(self):
        super().__init__()
        self.depth = 0
        self.role = None
        self.text = ''
        self.items = []

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'div' and self.depth:
            self.depth += 1
        elif tag == 'div' and a.get('data-module') == 'componentes/toast':
            self.depth = 1
            self.role = a.get('role')
            self.text = ''

    def handle_data(self, data):
        if self.depth:
            self.text += data

    def handle_endtag(self, tag):
        if tag == 'div' and self.depth:
            self.depth -= 1
            if not self.depth:
                self.items.append((self.role, self.text))


def toasts(html):
    parser = Toasts()
    parser.feed(html)
    return parser.items


def csrf(sessao):
    status, _, corpo = fetch(base + '/index.php/mine', sessao)
    require(status == 200, 'GET /index.php/mine must render the customer entry page')
    token = pagina(corpo.decode('utf-8')).campos.get('MAPOS_TOKEN')
    require(token, 'CSRF token missing on /index.php/mine')
    return token


def fixture(modo):
    ambiente = dict(os.environ, PORTAL_ORCAMENTO_MODE=modo)
    processo = subprocess.run(['docker', 'exec', '-e', f'PORTAL_ORCAMENTO_MODE={modo}', php_container,
                               'php', '-d', 'variables_order=EGPCS', fixture_php],
                              capture_output=True, text=True, env=ambiente, timeout=180)
    require(processo.returncode == 0, f'fixture {modo} failed: {sanitizar(processo.stderr[-400:])}')
    linhas = [linha for linha in processo.stdout.splitlines() if linha.strip().startswith('{')]
    require(linhas, f'fixture {modo} must print JSON ids')
    return json.loads(linhas[-1])


def localizacao(cabecalhos):
    alvo = urlparse(cabecalhos.get('Location') or '')
    require(alvo.hostname in (None, '127.0.0.1', 'localhost', '::1'), 'redirect must stay on loopback')
    return alvo


def exigir_redirect(status, cabecalhos, caminho, rotulo):
    require(status in (301, 302, 303, 307, 308), f'{rotulo}: expected redirect, got {status}')
    alvo = localizacao(cabecalhos)
    require(alvo.path == caminho, f'{rotulo}: expected {caminho}, got {alvo.path}')
    return alvo


def estado():
    return fixture('assert')


def decisoes(resumo):
    return [e for e in resumo['eventos'] if e['tipo'] in ('aprovar', 'recusar')]


base = os.environ.get('MAPOS_LAB_URL', 'http://127.0.0.1:8234').rstrip('/')
require(urlparse(base).hostname in ('127.0.0.1', 'localhost', '::1'), 'lab URL must be loopback')
php_container = os.environ.get('MAPOS_LAB_PHP', 'mapos-hgt016-lab-php')
fixture_php = os.environ.get('MAPOS_FIXTURE_PHP', '/var/www/html/tests/Support/trifase_orcamento_portal_cliente.php')
credenciais = json.load(open(os.environ['MAPOS_CUSTOMER_CREDENTIALS'], encoding='utf-8'))
SENSIVEIS.extend([credenciais['email'], credenciais['password']])
require(credenciais.get('email') and credenciais.get('password'), 'customer credentials fixture incomplete')

ids = fixture('create')
print(f"fixture: os={ids['os']} versao={ids['versao']} obsoleta={ids['obsoleta_os']} "
      f"entregue={ids['entregue_os']} outro_cliente={ids['outro_cliente_os']}")
require(ids['os'] > 0 and ids['outro_cliente_os'] > 0 and ids['cliente'] > 0, 'fixture must create the synthetic OS set')

cliente = abrir(com_cookies=True)
status, _, corpo = fetch(base + '/index.php/mine/login', cliente)
require(status == 200, 'login form must render')
form = dict(email=credenciais['email'], senha=credenciais['password'], MAPOS_TOKEN=csrf(cliente))
status, _, corpo = fetch(base + '/index.php/mine/login', cliente, method='POST',
                         data=urllib.parse.urlencode(form).encode(),
                         headers={'Content-Type': 'application/x-www-form-urlencoded'})
require(status == 200, f'customer login must answer 200, got {status}')
require(json.loads(corpo).get('result') is True, 'customer login failed')
ok('normal customer login')

# 1) A tela do orçamento publicado oferece a decisão sem nome nem token individual.
url_os = base + '/index.php/mine/visualizarOs/' + str(ids['os'])
status, _, corpo = fetch(url_os, cliente)
require(status == 200, 'customer OS page must render')
html = corpo.decode('utf-8')
require('Orçamento publicado' in html, 'published quote section missing')
require('id="orcamento"' in html, 'quote anchor missing')
require('Serviço sintético' in html or 'Diagnostico Sintetico LAB' in html, 'quote items missing')
require('Versão 1' in html, 'published version number missing')
campos = pagina(html)
require('nome' not in campos.nomes, 'quote form must not ask for a name')
require('orcamento_publico' not in html and 'publico/os/' not in html, 'page must not expose the individual link')
formacao = '/index.php/mine/responderOrcamento/' + str(ids['os'])
require(any(urlparse(a).path == formacao for a in campos.acoes), 'quote form must post to the authenticated route')
for campo in ('MAPOS_TOKEN', 'versao', 'operacao', 'decisao', 'confirmar'):
    require(campo in campos.campos, f'quote form missing {campo}')
require(campos.campos['versao'] == str(ids['versao']), 'quote form must carry the active version id')
require(len(campos.campos['operacao']) == 32 and all(c in string.hexdigits for c in campos.campos['operacao']),
        'operacao must be fresh hex')
ok('published quote offers authenticated decision without name or link token')

# 2) Aprovação: identidade vem da sessão/cadastro; nome do POST é ignorado.
operacao = campos.campos['operacao']
status, cabecalhos, _ = postar(url_os.replace('/visualizarOs/', '/responderOrcamento/'), cliente,
                               {'versao': str(ids['versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                'operacao': operacao, 'nome': 'Pessoa do Formulário', 'ator_cliente_id': '999'})
alvo = exigir_redirect(status, cabecalhos, '/index.php/mine/visualizarOs/' + str(ids['os']),
                       'approve')
require(alvo.fragment == 'orcamento', 'approve must return to #orcamento')
dados = estado()
principal = dados['principal']
require(principal['decisoes'] == 1, 'approve must record exactly one decision')
evento = decisoes(principal)[0]
require(evento['tipo'] == 'aprovar', 'decision must be an approval')
require(evento['ator_tipo'] == 'cliente_autenticado', 'decision must record ator_tipo=cliente_autenticado')
require(evento['ator_cliente_id'] == ids['cliente'], 'decision must record the session customer id')
require(evento['usuario_id'] is None, 'authenticated decision must not carry usuario_id')
require(evento['nome'] == dados['cliente_nome'], 'name must come from the customer record')
require(principal['status'] == 'Aprovado', 'approved decision must move the OS to Aprovado')
ok('approve records session customer, no operator, no POST name')

# 3) A tela passa a mostrar a resposta da área do cliente, sem formulário.
status, _, corpo = fetch(url_os, cliente)
html = corpo.decode('utf-8')
require(status == 200, 'decided OS page must render')
require('Resposta enviada pela área do cliente.' in html, 'decided quote must identify the customer area')
require('Resposta enviada pelo link' not in html, 'decided quote must not claim the public link')
require('Registrar minha resposta' not in html, 'decided quote must not offer the form')
require('name="nome"' not in html, 'decided quote must not render the name field')
ok('decided quote shows the customer-area response without the form')

# 4) Repetir a mesma operação não cria segundo evento.
status, cabecalhos, _ = postar(url_os.replace('/visualizarOs/', '/responderOrcamento/'), cliente,
                               {'versao': str(ids['versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                'operacao': operacao})
exigir_redirect(status, cabecalhos, '/index.php/mine/visualizarOs/' + str(ids['os']), 'replay')
dados_replay = estado()
require(dados_replay['principal']['decisoes'] == 1, 'replay must not create a second decision')
require(len(dados_replay['principal']['eventos']) == len(principal['eventos']), 'replay must not create events')
ok('replay of the same operacao has no second event')

# A mesma operação deixa de ser elegível após a retirada da publicação.
require(fixture('deactivate')['desativado'] is True, 'synthetic publication must deactivate')
antes_retirada = estado()['principal']
require(antes_retirada['ativo'] == 0, 'publication must be inactive before replay')
status, cabecalhos, _ = postar(url_os.replace('/visualizarOs/', '/responderOrcamento/'), cliente,
                               {'versao': str(ids['versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                'operacao': operacao})
exigir_redirect(status, cabecalhos, '/index.php/mine/visualizarOs/' + str(ids['os']), 'inactive replay')
status, _, corpo = fetch(url_os, cliente)
flash = toasts(corpo.decode('utf-8'))
require(status == 200 and any(role == 'alert' and 'Orçamento indisponível ou atualizado' in text for role, text in flash),
        'inactive replay must flash refusal')
require(not any('Resposta registrada.' in text for _, text in flash), 'inactive replay must not flash success')
require(estado()['principal'] == antes_retirada, 'inactive replay must not change state or events')
ok('replay after deactivation is refused without success flash or side effects')

# 5) Versão obsoleta depois de nova publicação: recusa sem efeito.
url_obsoleta = base + '/index.php/mine/visualizarOs/' + str(ids['obsoleta_os'])
status, _, corpo = fetch(url_obsoleta, cliente)
require(status == 200, 'stale OS page must render')
campos_obsoleta = pagina(corpo.decode('utf-8'))
require(campos_obsoleta.campos.get('versao') == str(ids['obsoleta_vigente']),
        'stale OS page must show the newest publication')
status, cabecalhos, _ = postar(url_obsoleta.replace('/visualizarOs/', '/responderOrcamento/'), cliente,
                               {'versao': str(ids['obsoleta_versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                'operacao': os.urandom(16).hex()})
exigir_redirect(status, cabecalhos, '/index.php/mine/visualizarOs/' + str(ids['obsoleta_os']), 'stale version')
status, _, corpo = fetch(url_obsoleta, cliente)
require('Orçamento indisponível ou atualizado' in corpo.decode('utf-8'), 'stale version must flash the refusal')
dados_obsoleta = estado()['obsoleta']
require(dados_obsoleta['decisoes'] == 0, 'stale version must not record a decision')
require(dados_obsoleta['versao_ativa'] == ids['obsoleta_vigente'], 'stale version must not change the active version')
require(len(dados_obsoleta['eventos']) == 2, 'stale version must not add events')
ok('stale version is rejected without side effects')

# 6) OS de outro cliente: mesma recusa genérica, sem evento.
antes_outro = estado()['outro_cliente']
status, cabecalhos, _ = postar(base + '/index.php/mine/responderOrcamento/' + str(ids['outro_cliente_os']), cliente,
                               {'versao': '1', 'decisao': 'aprovar', 'confirmar': '1', 'operacao': os.urandom(16).hex()})
exigir_redirect(status, cabecalhos, '/index.php/mine/os', 'other customer')
depois_outro = estado()['outro_cliente']
require(depois_outro['decisoes'] == antes_outro['decisoes'], 'other customer OS must not change')
require(depois_outro['eventos'] == antes_outro['eventos'], 'other customer OS must not record events')
ok("another customer's OS is denied")

# 7) OS entregue: recusa e consulta.
url_entregue = base + '/index.php/mine/visualizarOs/' + str(ids['entregue_os'])
status, _, corpo = fetch(url_entregue, cliente)
html_entregue = corpo.decode('utf-8')
require(status == 200, 'delivered OS page must render')
require('Equipamento entregue. Este orçamento está disponível somente para consulta.' in html_entregue,
        'delivered OS must show the consultation message')
require('Registrar minha resposta' not in html_entregue, 'delivered OS must not offer the form')
antes_entregue = estado()['entregue']
status, cabecalhos, _ = postar(url_entregue.replace('/visualizarOs/', '/responderOrcamento/'), cliente,
                               {'versao': str(ids['entregue_versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                'operacao': os.urandom(16).hex()})
exigir_redirect(status, cabecalhos, '/index.php/mine/visualizarOs/' + str(ids['entregue_os']), 'delivered OS')
status, _, corpo = fetch(url_entregue, cliente)
require(any(role == 'alert' and 'Equipamento entregue' in text for role, text in toasts(corpo.decode('utf-8'))),
        'delivered OS must flash the refusal')
dados_entregue = estado()['entregue']
require(dados_entregue['decisoes'] == antes_entregue['decisoes'] == 0, 'delivered OS must not record a decision')
require(len(dados_entregue['eventos']) == len(antes_entregue['eventos']), 'delivered OS must not add events')
require(dados_entregue['eventos'] == antes_entregue['eventos'], 'delivered OS events must not change')
require(dados_entregue['entrega_ativa'] == 1, 'delivered OS must keep its active delivery')
ok('delivered OS is rejected and stays consult-only')

# 8) GET na rota de resposta: 405, sem efeito.
status, cabecalhos, corpo = fetch(base + '/index.php/mine/responderOrcamento/' + str(ids['os']), cliente)
require(status == 405, f'GET on the response route must be 405, got {status}')
require('text/html' in (cabecalhos.get('Content-Type') or ''), 'GET rejection must be an HTML error page')
require(estado()['principal']['decisoes'] == 1, 'GET must not record a decision')
ok('GET on the response route is rejected with 405')

# 9) POST sem CSRF: 403 do framework, sem efeito.
antes_sem_csrf = estado()['principal']
url_resposta = base + '/index.php/mine/responderOrcamento/' + str(ids['os'])
status, cabecalhos, corpo = postar(url_resposta, cliente,
                                   {'versao': str(ids['versao']), 'decisao': 'aprovar', 'confirmar': '1',
                                    'operacao': os.urandom(16).hex()}, com_csrf=False)
require(status == 403, f'POST without CSRF must be 403, got {status}')
require(b'The action you have requested is not allowed.' in corpo, 'POST without CSRF must be the framework rejection')
depois_sem_csrf = estado()['principal']
require(depois_sem_csrf['decisoes'] == antes_sem_csrf['decisoes'], 'CSRF rejection must not add decisions')
require(depois_sem_csrf['eventos'] == antes_sem_csrf['eventos'], 'CSRF rejection must not add events')
ok('POST without CSRF is rejected with 403 and no side effects')

print(f'PASS portal-orcamento-autenticado ({len(CHECKS)} checks)')
