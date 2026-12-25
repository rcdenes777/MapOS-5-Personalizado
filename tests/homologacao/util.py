"""Apoio comum aos grupos: link público, OS de apoio, estoque."""
import re

from lib import BASE, abrir_os, ck, sql, um


def link_publico(m, os_id):
    """Garante um link público ativo da OS (pelo painel da barra) e devolve o endereço."""
    p = m.admin
    abrir_os(p, os_id)
    p.click('.os-ref-barra >> text=Link público')
    p.wait_for_selector('#os-dlg-link[open]')
    if p.locator('#os-dlg-link #piloto-link-publico').count() == 0:
        p.locator('#os-dlg-link').get_by_role('button', name='Gerar link público').click()
        p.wait_for_load_state()
        p.wait_for_selector('.os-ref')
        p.wait_for_selector('#os-dlg-link[open]')
    url = p.input_value('#os-dlg-link #piloto-link-publico')
    p.keyboard.press('Escape')
    ck(url.startswith('http'), 'link público gerado', url)
    return url


def estoque(produto):
    return um('SELECT estoque FROM produtos WHERE descricao=%s', (produto,))


def eventos_estoque(os_id=None):
    if os_id is None:
        return um('SELECT COUNT(*) FROM trifase_estoque_eventos')
    return um('SELECT COUNT(*) FROM trifase_estoque_eventos WHERE os_id=%s', (os_id,)) if sql("SHOW COLUMNS FROM trifase_estoque_eventos LIKE 'os_id'") else um('SELECT COUNT(*) FROM trifase_estoque_eventos')


def moeda(txt):
    """'R$ 1.234,56' -> 1234.56"""
    m_ = re.search(r'R\$\s*([\d\.]+,\d{2})', txt)
    return float(m_.group(1).replace('.', '').replace(',', '.')) if m_ else None


SENHA_CLIENTE = 'homolog123'
HASH_SENHA_CLIENTE = '$2y$12$zVZuWg/hieRW9CN8SHZQAu4Y4p8VJKVZqJ8B7IpLYpq1dkjOXlZN.'


def entrar_portal(m, cliente_id, email):
    """Sessão do CLIENTE no portal (/mine), com senha de teste gravada só no laboratório."""
    sql('UPDATE clientes SET senha=%s, email=%s WHERE idClientes=%s', (HASH_SENHA_CLIENTE, email, cliente_id))
    ctx = m.browser.new_context(viewport={'width': 1280, 'height': 900}, ignore_https_errors=True)
    p = ctx.new_page()
    p.goto(BASE + 'mine')
    p.fill('input[name=email]', email)
    p.fill('input[name=senha]', SENHA_CLIENTE)
    p.press('input[name=senha]', 'Enter')
    p.wait_for_timeout(2500)
    return p


def publicar_orcamento(p, os_id):
    """Publica uma nova versão do orçamento pela página de orçamento (prévia confirmada)."""
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    f = p.locator('form[action*="orcamentos/publicar"]')
    f.locator('input[name=confirmar]').check()
    f.get_by_role('button', name=re.compile('Publicar', re.I)).click()
    p.wait_for_timeout(2500)
    return um('SELECT MAX(numero) FROM trifase_orcamento_versoes WHERE os_id=%s', (os_id,))


def versoes(os_id):
    return sql('SELECT numero FROM trifase_orcamento_versoes WHERE os_id=%s ORDER BY numero', (os_id,))


def decisoes(os_id):
    return sql("SELECT e.tipo, e.canal, e.nome, e.comunicado_data, e.ator_tipo, v.numero FROM trifase_orcamento_eventos e LEFT JOIN trifase_orcamento_versoes v ON v.id=e.versao_id WHERE e.os_id=%s AND e.tipo IN ('aprovar','recusar') ORDER BY e.id", (os_id,))


def link_anonimo(m, url):
    """Página do cliente externo: contexto sem login administrativo."""
    ctx = m.browser.new_context(viewport={'width': 1280, 'height': 900}, ignore_https_errors=True)
    p = ctx.new_page()
    p.goto(url)
    p.wait_for_timeout(1200)
    return p


def responder_pelo_link(p, nome, decisao):
    p.fill('input[name=nome]', nome)
    p.select_option('select[name=decisao]', value=decisao)
    p.check('input[name=confirmar]')
    p.locator('form[action*=responder] button').click()
    p.wait_for_timeout(2500)


def os_pronta(m, chave, rotulo, itens=(('peca', 'Resistor 10k', 2, '10,00'),)):
    """OS de apoio com itens lançados e orçamento publicado (versão 1)."""
    from grupo_a import CLIENTE_A, criar_os_existente
    from grupo_f import add_item
    if not m.e.get(chave):
        n = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-' + rotulo, 'Defeito ' + rotulo)
        for tipo, nome, qtd, preco in itens:
            add_item(m.admin, n, tipo, nome, qtd, preco)
        publicar_orcamento(m.admin, n)
        m.e[chave] = n
        m.salvar()
    return m.e[chave]
