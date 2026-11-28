"""Isolated lab only. MAPOS_MEDIA_FIXTURE, MAPOS_AUTH_FIXTURE and MAPOS_LAB_CREDENTIALS
are required JSON paths; MAPOS_LAB_URL defaults to http://127.0.0.1:8234.
Media fixture: token_a, token_b, os_a, os_a2, video.mp4, image.png, private.mp4.
Auth fixture: auth_video (published for logged-in customer), auth_private (unpublished).
Credentials: email and password for that synthetic customer.
Never print credentials or bearer URLs: the capability token only travels inside
urllib, never in argv (ps) and never in output.
"""
import http.cookiejar
from html.parser import HTMLParser
import urllib.error
import urllib.parse
import urllib.request
import json
import os
import sys
from urllib.parse import urlparse


def require(condition, message):
    """Falha explícita: `assert` some sob python3 -O e o script imprimiria PASS sem verificar nada."""
    if not condition:
        print(f'FAIL: {message}', file=sys.stderr)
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


def fetch(url, session, head=False, byte_range=None, method='GET', data=None):
    headers = {'Range': byte_range} if byte_range else {}
    request = urllib.request.Request(url, headers=headers, method='HEAD' if head else method, data=data)
    try:
        response = session.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    except OSError as error:
        # Só o motivo; a URL carrega o token de capacidade.
        raise SystemExit(f'FAIL: transport error: {error}')
    with response:
        return response.status, response.headers, response.read()


base = os.environ.get('MAPOS_LAB_URL', 'http://127.0.0.1:8234').rstrip('/')
require(urlparse(base).hostname in ('127.0.0.1', 'localhost', '::1'), 'lab URL must be loopback')
with open(os.environ['MAPOS_MEDIA_FIXTURE'], encoding='utf-8') as source:
    fixture = json.load(source)

publico = opener()


def check(label, action, token, order, attachment, expected, head=False, byte_range=None, method='GET', data=None):
    url = f'{base}/index.php/publico_cliente/{action}/{token}/{order}/{attachment}'
    status, fields, body = fetch(url, publico, head, byte_range, method, data)
    print(f'{label}: {status}; bytes={len(body)}; content-range={fields.get("Content-Range")}; accept-ranges={fields.get("Accept-Ranges")}')
    require(status == expected, label)
    return fields, body


a, b = fixture['token_a'], fixture['token_b']
oa, oa2 = fixture['os_a'], fixture['os_a2']
video, image, private = fixture['video.mp4'], fixture['image.png'], fixture['private.mp4']

# Um anexo só é entregue pelo id numérico >= 1 de uma OS do cliente: id inválido
# ou tentativa de traversal no lugar do id nunca chega ao storage.
invalids = ['-1', '0', 'abc', '..%2F..%2Fetc', '%2e%2e%2f1']
for action, valid in [('video', video), ('imagem', image), ('miniatura', image), ('anexo', video)]:
    check(action + ' positive', action, a, oa, valid, 200)
    check(action + ' other customer', action, b, oa, valid, 404)
    check(action + ' wrong OS', action, a, oa2, valid, 404)
    check(action + ' unpublished', action, a, oa, private, 404)
    for invalid in invalids:
        check(action + ' invalid id ' + invalid, action, a, oa, invalid, 404)
check('video non-video MIME', 'video', a, oa, image, 404)
headers, body = check('video HEAD', 'video', a, oa, video, 200, head=True)
require(not body and headers.get('Accept-Ranges') == 'bytes', 'video HEAD must be bodyless with Accept-Ranges')
headers, body = check('video range', 'video', a, oa, video, 206, byte_range='bytes=0-15')
require(len(body) == 16 and headers.get('Content-Range', '').startswith('bytes 0-15/'), 'video range must return 16 bytes')

# POST não é rota do portal. Quem recusa primeiro é o CSRF do CI Security
# (csrf_protection=true, MY_Security::csrf_verify) com 403 "The action you have
# requested is not allowed."; o controller só aceita GET/HEAD e responde 404
# para qualquer outro método (verificado com PUT). Nenhum byte de mídia sai.
for action in ['miniatura', 'video']:
    label = action + ' POST'
    headers, body = check(label, action, a, oa, video, 403, method='POST', data=b'')
    require(headers.get('Content-Type', '').startswith('text/html'), label + ' must not return media')
    require(b'\x00' not in body and len(body) < 4096, label + ' must not leak media bytes')


class TokenParser(HTMLParser):
    token = None

    def handle_starttag(self, tag, attrs):
        attrs = dict(attrs)
        if tag == 'input' and attrs.get('name') == 'MAPOS_TOKEN':
            self.token = attrs.get('value')


with open(os.environ['MAPOS_LAB_CREDENTIALS'], encoding='utf-8') as source:
    credentials = json.load(source)
with open(os.environ['MAPOS_AUTH_FIXTURE'], encoding='utf-8') as source:
    auth_fixture = json.load(source)
client = opener(com_cookies=True)
parser = TokenParser()
parser.feed(client.open(base + '/index.php/mine', timeout=15).read().decode())
require(parser.token, 'login CSRF token missing')
form = urllib.parse.urlencode({'email': credentials['email'], 'senha': credentials['password'], 'MAPOS_TOKEN': parser.token}).encode()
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
auth_check('authenticated wrong customer', video, 404)
auth_check('authenticated unpublished', auth_fixture['auth_private'], 404)
print('PASS aggregate and authenticated media routes')
