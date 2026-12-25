"""Grupo D — Fotografias e anexos."""
import os
import pathlib

import imagens
from grupo_a import CLIENTE_A, criar_os_existente
from lib import BASE, Falha, abrir_os, cenario, ck, corpo, esperar_toast_ou_msg, sql, um

TMP = pathlib.Path('/tmp/homolog-fotos')


def _arquivo(nome, conteudo):
    TMP.mkdir(parents=True, exist_ok=True)
    (TMP / nome).write_bytes(conteudo)
    return str(TMP / nome)


def _os_d(m):
    if not m.e.get('os_d'):
        m.e['os_d'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-D-001', 'Fotos da recepção')
        m.salvar()
    return m.e['os_d']


def enviar_fotos(p, os_id, *arquivos):
    abrir_os(p, os_id)
    p.set_input_files('#os-fotos-arquivos', list(arquivos))
    return esperar_toast_ou_msg(p, 8000)


def n_anexos(os_id):
    return um('SELECT COUNT(*) FROM anexos WHERE os_id=%s', (os_id,))


def n_fotos_tela(p):
    return p.locator('#os-recepcao .os-ref-fotos li').count()


@cenario('D01', 'Adicionar uma fotografia da recepção', 'OS aberta; sem fotografias.', 'Bloco 2: + Adicionar fotografia; escolher um JPG.', 'Miniatura no bloco, aviso de sucesso, registro no banco.')
def d01(m):
    os_id = _os_d(m)
    p = m.admin
    msgs = enviar_fotos(p, os_id, _arquivo('foto1.jpg', imagens.jpeg()))
    ck(any('anexad' in x.lower() for x in msgs), 'aviso de sucesso', msgs)
    ck(n_fotos_tela(p) == 1 and n_anexos(os_id) == 1, 'uma miniatura na tela e um anexo no banco', (n_fotos_tela(p), n_anexos(os_id)))


@cenario('D02', 'Adicionar várias fotografias', 'D01.', 'Escolher três imagens de uma vez.', 'Todas aparecem e ficam gravadas.')
def d02(m):
    os_id = _os_d(m)
    p = m.admin
    antes = n_anexos(os_id)
    msgs = enviar_fotos(p, os_id, _arquivo('f2.png', imagens.png(60, 40, 10)), _arquivo('f3.png', imagens.png(60, 40, 90)), _arquivo('f4.jpg', imagens.jpeg()))
    ck(n_anexos(os_id) == antes + 3, 'três anexos gravados', (antes, n_anexos(os_id), msgs))
    ck(n_fotos_tela(p) == antes + 3, 'três miniaturas novas na tela', n_fotos_tela(p))


@cenario('D03', 'Testar os formatos de imagem oficialmente suportados', 'Formatos aceitos pelo sistema: JPG, JPEG, PNG, GIF (e vídeo MP4/WebM, PDF, DOCX, CDR, TXT como anexos).',
         'Enviar um arquivo de cada formato de imagem: JPG, PNG, GIF.', 'Os três são aceitos e exibidos.')
def d03(m):
    os_id = _os_d(m)
    p = m.admin
    antes = n_anexos(os_id)
    for nome, dados in (('g.gif', imagens.gif()), ('h.jpeg', imagens.jpeg()), ('i.png', imagens.png(30, 30))):
        msgs = enviar_fotos(p, os_id, _arquivo(nome, dados))
        m.obs.append(f'{nome}: ' + (' / '.join(msgs)[:120] or 'sem aviso'))
    ck(n_anexos(os_id) == antes + 3, 'GIF, JPEG e PNG aceitos', n_anexos(os_id) - antes)
    ext = sorted(r['anexo'].rsplit('.', 1)[-1] for r in sql('SELECT anexo FROM anexos WHERE os_id=%s ORDER BY idAnexos DESC LIMIT 3', (os_id,)))
    ck(ext == ['gif', 'jpg', 'png'] or ext == ['gif', 'jpeg', 'png'], 'extensões gravadas', ext)


@cenario('D04', 'Visualizar as fotografias adicionadas', 'D01 a D03.', 'Clicar numa miniatura.', 'Abre a imagem ampliada (galeria) sem sair da OS.')
def d04(m):
    os_id = _os_d(m)
    p = m.admin
    abrir_os(p, os_id)
    p.locator('#os-recepcao .os-ref-fotos li a').first.click()
    p.wait_for_timeout(800)
    ck(p.locator('dialog[open] img, #trifase-galeria[open] img, [role=dialog] img').count() >= 1, 'a imagem ampliada apareceu')
    p.keyboard.press('Escape')


@cenario('D05', 'Recarregar a página e conferir a persistência', 'D01 a D03.', 'Recarregar a OS.', 'As mesmas fotografias continuam.')
def d05(m):
    os_id = _os_d(m)
    p = m.admin
    abrir_os(p, os_id)
    a = n_fotos_tela(p)
    p.reload()
    p.wait_for_selector('.os-ref')
    ck(n_fotos_tela(p) == a == n_anexos(os_id), 'mesmo número de fotos depois de recarregar e igual ao banco', (a, n_fotos_tela(p), n_anexos(os_id)))


@cenario('D06', 'Remover uma fotografia lançada incorretamente', 'Perfil com permissão de edição.', 'Barra: Anexos; excluir uma imagem e confirmar.', 'A foto some da tela, do banco e deixa de ser servida.')
def d06(m):
    os_id = _os_d(m)
    p = m.admin
    abrir_os(p, os_id)
    antes = n_anexos(os_id)
    p.click('.os-ref-barra >> text=Anexos')
    p.wait_for_selector('#os-dlg-anexos[open]')
    alvo = p.locator('#os-dlg-anexos button[aria-label^="Excluir"], #os-dlg-anexos [data-modal-abrir="excluir-anexo"]').first
    idx = int(alvo.get_attribute('data-valor-id'))  # exatamente a foto que será removida
    ck(um('SELECT COUNT(*) FROM anexos WHERE idAnexos=%s', (idx,)) == 1, 'a foto escolhida existe antes de remover', idx)
    alvo.click()
    p.wait_for_selector('dialog#excluir-anexo[open]')
    p.locator('dialog#excluir-anexo button:has-text("Excluir")').last.click()
    p.wait_for_timeout(2200)
    ck(n_anexos(os_id) == antes - 1, 'banco: um anexo a menos', (antes, n_anexos(os_id)))
    ck(um('SELECT COUNT(*) FROM anexos WHERE idAnexos=%s', (idx,)) == 0, 'banco: o anexo removido não existe mais', idx)
    r = p.context.request.get(BASE + f'os/anexo/{idx}', max_redirects=0)
    ck(r.status in (302, 303, 307, 403, 404), 'o endereço antigo da foto removida deixou de ser servido', r.status)
    abrir_os(p, os_id)
    ck(n_fotos_tela(p) <= antes - 1, 'a foto saiu da tela')


@cenario('D07', 'Testar arquivo incompatível', 'OS aberta.', 'Enviar um executável (.exe) pelo botão de fotografia.', 'Recusado, com aviso claro na tela; nada é gravado.')
def d07(m):
    os_id = _os_d(m)
    p = m.admin
    antes = n_anexos(os_id)
    msgs = enviar_fotos(p, os_id, _arquivo('programa.exe', b'MZ\x90\x00' + b'0' * 200))
    ck(n_anexos(os_id) == antes, 'nada gravado')
    ck(msgs and any(('tipo' in x.lower() or 'extens' in x.lower() or 'permitid' in x.lower() or 'não' in x.lower()) for x in msgs), 'aviso claro na tela', msgs)
    m.obs.append('mensagem: ' + ' | '.join(msgs)[:200])


@cenario('D08', 'Testar arquivo acima do limite permitido', 'Limite do PHP e do sistema: 200 MB por arquivo.', 'Enviar um arquivo de 201 MB.', 'Recusado com aviso claro na tela; nada é gravado.')
def d08(m):
    os_id = _os_d(m)
    p = m.admin
    antes = n_anexos(os_id)
    caminho = _arquivo('gigante.jpg', imagens.jpeg())
    with open(caminho, 'r+b') as f:
        f.truncate(201 * 1024 * 1024)
    try:
        msgs = enviar_fotos(p, os_id, caminho)
    finally:
        os.remove(caminho)
    ck(n_anexos(os_id) == antes, 'nada gravado')
    ck(msgs and any(('tamanho' in x.lower() or 'excede' in x.lower() or 'limite' in x.lower()) for x in msgs), 'aviso claro na tela sobre o tamanho', msgs)
    m.obs.append('mensagem: ' + ' | '.join(msgs)[:200])


@cenario('D09', 'Verificar se as mensagens de erro são claras', 'D07 e D08.', 'Ler as mensagens mostradas.', 'Dizem qual arquivo falhou e por quê, em português.')
def d09(m):
    os_id = _os_d(m)
    p = m.admin
    msgs = enviar_fotos(p, os_id, _arquivo('programa2.exe', b'MZ\x90\x00' + b'0' * 100))
    texto = ' '.join(msgs)
    ck('programa2.exe' in texto and ('tipo' in texto.lower() or 'extens' in texto.lower() or 'permit' in texto.lower()), 'a mensagem cita o arquivo e o motivo', texto)


@cenario('D10', 'Conferir o acesso aos anexos pela barra inferior fixa', 'OS com anexos.', 'Barra: Anexos.', 'Abre a janela com a galeria e o envio de arquivos.')
def d10(m):
    os_id = _os_d(m)
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Anexos')
    p.wait_for_selector('#os-dlg-anexos[open]')
    t = p.inner_text('#os-dlg-anexos')
    ck('Adicionar anexo' in t and p.locator('#os-dlg-anexos [data-os-parte="pilotoanexos"] li').count() >= 1, 'galeria e envio presentes', t[:200])
