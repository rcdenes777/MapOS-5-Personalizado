"""Isolated lab only. MAPOS_MEDIA_FIXTURE, MAPOS_AUTH_FIXTURE and MAPOS_LAB_CREDENTIALS
are required JSON paths; MAPOS_LAB_URL defaults to http://127.0.0.1:8234.
Media fixture: token_a, token_b, os_a, os_a2, video.mp4, image.png, private.mp4.
Auth fixture: auth_video (published for logged-in customer), auth_private (unpublished).
Credentials: email and password for that synthetic customer.
Never print credentials or bearer URLs.
"""
import http.cookiejar
from html.parser import HTMLParser
import urllib.error
import urllib.parse
import urllib.request
import json
import os
import subprocess
from urllib.parse import urlparse

base = os.environ.get('MAPOS_LAB_URL', 'http://127.0.0.1:8234').rstrip('/')
assert urlparse(base).hostname in ('127.0.0.1', 'localhost', '::1')
with open(os.environ['MAPOS_MEDIA_FIXTURE'], encoding='utf-8') as source:
    fixture = json.load(source)


def check(label, action, token, order, attachment, expected, head=False, byte_range=None):
    url = f'{base}/index.php/publico_cliente/{action}/{token}/{order}/{attachment}'
    command = ['curl', '--silent', '--show-error', '--include', '--max-time', '15']
    if head:
        command.append('--head')
    if byte_range:
        command.extend(['--header', f'Range: {byte_range}'])
    response = subprocess.run(command + [url], check=True, stdout=subprocess.PIPE).stdout
    headers, _, body = response.partition(b'\r\n\r\n')
    lines = headers.decode('iso-8859-1').split('\r\n')
    status = int(lines[0].split()[1])
    fields = dict(line.split(': ', 1) for line in lines[1:] if ': ' in line)
    print(f'{label}: {status}; bytes={len(body)}; content-range={fields.get("Content-Range")}; accept-ranges={fields.get("Accept-Ranges")}')
    assert status == expected, label
    return fields, body


a, b = fixture['token_a'], fixture['token_b']
oa, oa2 = fixture['os_a'], fixture['os_a2']
video, image, private = fixture['video.mp4'], fixture['image.png'], fixture['private.mp4']
for action, valid in [('video', video), ('imagem', image), ('miniatura', image), ('anexo', video)]:
    check(action + ' positive', action, a, oa, valid, 200)
    check(action + ' other customer', action, b, oa, valid, 404)
    check(action + ' wrong OS', action, a, oa2, valid, 404)
    check(action + ' unpublished', action, a, oa, private, 404)
check('video non-video MIME', 'video', a, oa, image, 404)
headers, body = check('video HEAD', 'video', a, oa, video, 200, head=True)
assert not body and headers.get('Accept-Ranges') == 'bytes'
headers, body = check('video range', 'video', a, oa, video, 206, byte_range='bytes=0-15')
assert len(body) == 16 and headers.get('Content-Range', '').startswith('bytes 0-15/')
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
client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
parser = TokenParser()
parser.feed(client.open(base + '/index.php/mine', timeout=15).read().decode())
assert parser.token, 'login CSRF token missing'
form = urllib.parse.urlencode({'email': credentials['email'], 'senha': credentials['password'], 'MAPOS_TOKEN': parser.token}).encode()
login = json.load(client.open(base + '/index.php/mine/login', data=form, timeout=15))
assert login.get('result') is True, 'customer login failed'


def auth_check(label, attachment, expected, byte_range=None):
    request = urllib.request.Request(base + '/index.php/mine/videoanexo/' + str(attachment),
                                     headers={'Range': byte_range} if byte_range else {})
    try:
        response = client.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    with response:
        status, headers, body = response.status, response.headers, response.read()
    print(f'{label}: {status}; bytes={len(body)}; content-range={headers.get("Content-Range")}')
    assert status == expected, label
    return headers, body


auth_check('authenticated video', auth_fixture['auth_video'], 200)
headers, body = auth_check('authenticated video range', auth_fixture['auth_video'], 206, 'bytes=0-15')
assert len(body) == 16 and headers.get('Content-Range', '').startswith('bytes 0-15/')
auth_check('authenticated wrong customer', video, 404)
auth_check('authenticated unpublished', auth_fixture['auth_private'], 404)
print('PASS aggregate and authenticated media routes')
