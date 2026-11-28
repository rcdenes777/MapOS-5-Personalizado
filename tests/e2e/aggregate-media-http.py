"""Isolated lab only. MAPOS_MEDIA_FIXTURE, MAPOS_AUTH_FIXTURE and MAPOS_LAB_CREDENTIALS
are required JSON paths; MAPOS_LAB_URL defaults to http://127.0.0.1:8234.
Media fixture: token_a, token_b, os_a, os_a2, video.mp4, image.png, private.mp4.
Auth fixture: auth_video (published for logged-in customer), auth_private (unpublished).
Credentials: email and password for that synthetic customer.
Never print credentials or bearer URLs: the capability token only travels inside
urllib, never in argv (ps) and never in output.

Toda recusa é a página de erro HTML da aplicação, nunca mídia: o 404 de
show_404('', false) tem 1303 bytes e o 403 do CSRF do CI tem 1274 bytes.
"""
import http.cookiejar
from html.parser import HTMLParser
import contextlib
import io
import urllib.error
import urllib.parse
import urllib.request
import json
import os
import sys
from urllib.parse import urlparse

# Valores que nunca podem aparecer numa mensagem de falha (preenchido após os fixtures).
SENSIVEIS: list[str] = []


def sanitizar(texto):
    """Remove token de capacidade, URL completa e credenciais de qualquer falha."""
    for segredo in [globals().get('base', ''), *SENSIVEIS]:
        if segredo:
            texto = texto.replace(str(segredo), '<omitido>')
    return texto


def require(condition, message):
    """Falha explícita: `assert` some sob python3 -O e o script imprimiria PASS sem verificar nada."""
    if not condition:
        print(f'FAIL: {sanitizar(message)}', file=sys.stderr)
        raise SystemExit(1)


class SemRedirecionar(urllib.request.HTTPRedirectHandler):
    """Mesmo contrato do curl sem --location: 3xx é resposta observada, não seguida."""

    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


def opener(com_cookies=False):
    handlers: list[urllib.request.BaseHandler] = [SemRedirecionar()]
    if com_cookies:
        handlers.insert(0, urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    return urllib.request.build_opener(*handlers)


def fetch(url, session, head=False, byte_range=None, method='GET', data=None, headers=None):
    enviados = dict(headers or {})
    if byte_range:
        enviados['Range'] = byte_range
    request = urllib.request.Request(url, headers=enviados, method='HEAD' if head else method, data=data)
    try:
        response = session.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    except OSError as error:
        # Só o motivo; a URL carrega o token de capacidade.
        raise SystemExit(f'FAIL: transport error: {sanitizar(str(error))}')
    with response:
        status = int(response.status or 0)
        fields = response.headers
        body = response.read()
    if 300 <= status < 400:
        # Location relativo continua no mesmo host, e `base` já foi exigido loopback.
        host = urlparse(fields.get('Location') or '').hostname
        require(host in (None, '127.0.0.1', 'localhost', '::1'), f'redirect {status} must stay on loopback')
    return status, fields, body


base = os.environ.get('MAPOS_LAB_URL', 'http://127.0.0.1:8234').rstrip('/')
require(urlparse(base).hostname in ('127.0.0.1', 'localhost', '::1'), 'lab URL must be loopback')
with open(os.environ['MAPOS_MEDIA_FIXTURE'], encoding='utf-8') as source:
    fixture = json.load(source)

publico = opener()

APP_404_BYTES = 1303  # application/errors/html/error_404.php servido por show_404('', false)
CSRF_403_BYTES = 1274  # página do CI Security para POST sem token válido
CSRF_403_MARCA = b'The action you have requested is not allowed.'


def negar_url(label, url, expected=404, method='GET', data=None, session=None, headers=None):
    """Recusa sem bytes de mídia: status 404/403, página de erro HTML, nunca o anexo."""
    status, fields, body = fetch(url, session or publico, method=method, data=data, headers=headers)
    print(f'{label}: {status}; bytes={len(body)}; content-type={fields.get("Content-Type")}')
    require(status == expected, label + ' must be rejected with ' + str(expected))
    require(expected in (403, 404), label + ' expectation must be a rejection status')
    require((fields.get('Content-Type') or '').startswith('text/html'), label + ' must be an HTML error page, not media')
    require(len(body) < 4096, label + ' must not carry media bytes')
    require(b'\x00' not in body, label + ' must not carry binary media')
    if expected == 404:
        require(len(body) == APP_404_BYTES, label + ' must be the 1303-byte application 404 page')
        require(CSRF_403_MARCA not in body, label + ' must come from the route/controller guard, not CSRF')
    else:
        require(len(body) == CSRF_403_BYTES, label + ' must be the 1274-byte CSRF rejection page')
        require(CSRF_403_MARCA in body, label + ' must come from CSRF')
    return fields, body


def negar(label, action, token, order, attachment, expected=404, **kwargs):
    return negar_url(label, f'{base}/index.php/publico_cliente/{action}/{token}/{order}/{attachment}', expected, **kwargs)


def check(label, action, token, order, attachment, expected, head=False, byte_range=None, method='GET', data=None):
    url = f'{base}/index.php/publico_cliente/{action}/{token}/{order}/{attachment}'
    status, fields, body = fetch(url, publico, head, byte_range, method, data)
    print(f'{label}: {status}; bytes={len(body)}; content-range={fields.get("Content-Range")}; accept-ranges={fields.get("Accept-Ranges")}')
    require(status == expected, label)
    return fields, body


a, b = fixture['token_a'], fixture['token_b']
oa, oa2 = fixture['os_a'], fixture['os_a2']
video, image, private = fixture['video.mp4'], fixture['image.png'], fixture['private.mp4']
SENSIVEIS.extend([a, b])

# A guarda de login redireciona (307) para /index.php/mine: o handler sem-redirect
# acima deixa observar o 3xx e o destino não pode sair do loopback.
status, fields, _ = fetch(base + '/index.php/mine/videoanexo', publico)
require(status in (301, 302, 303, 307, 308), 'login guard must redirect with 3xx so the loopback rule is exercised')
print(f'redirect loopback probe: {status}; location-host={urlparse(fields.get("Location") or "").hostname}')

# Um anexo só é entregue pelo id numérico >= 1 de uma OS do cliente: id inválido
# ou tentativa de traversal no lugar do id nunca chega ao storage.
invalids = ['-1', '0', 'abc', '..%2F..%2Fetc', '%2e%2e%2f1']
for action, valid in [('video', video), ('imagem', image), ('miniatura', image), ('anexo', video)]:
    check(action + ' positive', action, a, oa, valid, 200)
    negar(action + ' other customer', action, b, oa, valid)
    negar(action + ' wrong OS', action, a, oa2, valid)
    negar(action + ' unpublished', action, a, oa, private)
    for invalid in invalids:
        negar(action + ' invalid id ' + invalid, action, a, oa, invalid)
negar('video non-video MIME', 'video', a, oa, image)
headers, body = check('video HEAD', 'video', a, oa, video, 200, head=True)
require(not body and headers.get('Accept-Ranges') == 'bytes', 'video HEAD must be bodyless with Accept-Ranges')
headers, body = check('video range', 'video', a, oa, video, 206, byte_range='bytes=0-15')
require(len(body) == 16 and headers.get('Content-Range', '').startswith('bytes 0-15/'), 'video range must return 16 bytes')


class TokenParser(HTMLParser):
    token = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name') == 'MAPOS_TOKEN':
            self.token = attrs.get('value')


def csrf_valido(sessao):
    """Token e cookie do CSRF nascem juntos: o POST com token precisa do mesmo cookie."""
    parser = TokenParser()
    parser.feed(sessao.open(base + '/index.php/mine', timeout=15).read().decode())
    require(parser.token, 'CSRF token missing on /index.php/mine')
    return parser.token


def post_csrf(action, expected, method='POST'):
    corpo = urllib.parse.urlencode({'MAPOS_TOKEN': csrf_valido(csrf)}).encode()
    return negar(action + ' ' + method + ' valid token', action, a, oa, video, expected,
                 method=method, data=corpo, session=csrf,
                 headers={'Content-Type': 'application/x-www-form-urlencoded'})


# CSRF x guarda de método. O CI Security roda antes do controller e recusa com
# 403 (1274 bytes) quando o POST não traz MAPOS_TOKEN. Com token válido o CSRF
# passa e quem recusa é o __construct de Publico_cliente, que só aceita
# GET/HEAD: 404 (1303 bytes), a mesma página de anexo inexistente. PUT não é
# verificado pelo CSRF e cai direto na guarda de método. Nenhum byte de mídia sai.
csrf = opener(com_cookies=True)
for action in ['miniatura', 'video']:
    post_csrf(action, 404)
for action in ['miniatura', 'video']:
    negar(action + ' POST no token', action, a, oa, video, 403, method='POST', data=b'')
post_csrf('video', 404, method='PUT')

with open(os.environ['MAPOS_LAB_CREDENTIALS'], encoding='utf-8') as source:
    credentials = json.load(source)
with open(os.environ['MAPOS_AUTH_FIXTURE'], encoding='utf-8') as source:
    auth_fixture = json.load(source)
SENSIVEIS.extend([credentials['email'], credentials['password']])


def probe_falha_sanitizada():
    """Prova, também sob python3 -O, que uma falha deliberada não vaza segredo."""
    destino = io.StringIO()
    vazamento = f'{base}/index.php/publico_cliente/video/{a}/{oa}/{video} {credentials["email"]} {credentials["password"]}'
    try:
        with contextlib.redirect_stderr(destino):
            require(False, vazamento)
    except SystemExit as falha:
        require(falha.code == 1, 'deliberate failure must exit 1, never PASS')
    else:
        require(False, 'deliberate failure must exit 1, never PASS')
    texto = destino.getvalue()
    require(texto.startswith('FAIL: '), 'deliberate failure must print a FAIL line')
    for segredo in (a, base, credentials['email'], credentials['password']):
        require(segredo not in texto, 'failure message must not expose token, URL or credentials')
    print(f'failure probe: sanitized=yes; optimize={sys.flags.optimize}; bytes={len(texto)}')


probe_falha_sanitizada()

client = opener(com_cookies=True)
form = urllib.parse.urlencode({'email': credentials['email'], 'senha': credentials['password'], 'MAPOS_TOKEN': csrf_valido(client)}).encode()
login = json.load(client.open(base + '/index.php/mine/login', data=form, timeout=15))
require(login.get('result') is True, 'customer login failed')


def auth_check(label, attachment, expected, byte_range=None):
    url = base + '/index.php/mine/videoanexo/' + str(attachment)
    status, headers, body = fetch(url, client, byte_range=byte_range)
    print(f'{label}: {status}; bytes={len(body)}; content-range={headers.get("Content-Range")}')
    require(status == expected, label)
    return headers, body


auth_check('authenticated video', auth_fixture['auth_video'], 200)
headers, body = auth_check('authenticated video range', auth_fixture['auth_video'], 206, 'bytes=0-15')
require(len(body) == 16 and headers.get('Content-Range', '').startswith('bytes 0-15/'), 'authenticated video range must return 16 bytes')
negar_url('authenticated wrong customer', base + '/index.php/mine/videoanexo/' + str(video), 404, session=client)
negar_url('authenticated unpublished', base + '/index.php/mine/videoanexo/' + str(auth_fixture['auth_private']), 404, session=client)
print('PASS aggregate and authenticated media routes')
