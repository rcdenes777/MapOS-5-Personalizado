"""Preparação do laboratório (idempotente): catálogo de equipamentos, produtos com estoque conhecido e serviços. Dados fictícios."""
from lib import BASE, Falha, autocomplete, sql, um

COND = 'Placa eletrônica — Condensadora'
EVAP = 'Placa eletrônica — Evaporadora'
PRODUTOS = {  # descricao: (estoque inicial, preço de venda)
    'Capacitor 2200uF': (50, 5.00), 'Fusível 10A': (30, 2.50), 'Resistor 10k': (100, 0.50), 'Relé 12V': (40, 8.00)}
SERVICOS = {'Troca de capacitor': 80.00, 'Diagnóstico': 50.00}


def novo_modelo(p, tipo, marca, pn='', pcb='', linha='', modelo_placa=''):
    p.goto(BASE + 'trifase_cadastros/novo')
    p.wait_for_selector('[data-catalogo-tecnico][data-pronto="1"]', state='attached', timeout=9000)
    p.select_option('#novo-tipo-equipamento', label=tipo)
    p.wait_for_selector('[data-grupo="tecnica"] [name^="attr["]:not([type=hidden])', timeout=7000)
    p.fill('#novo-marca', marca)
    for sel, v in (('#novo-linha', linha), ('#novo-codigo-pn', pn), ('#novo-codigo-pcb', pcb), ('#novo-codigo-modelo-placa', modelo_placa)):
        if v:
            p.fill(sel, v)
    with p.expect_navigation():
        p.click('button[type=submit]:has-text("Cadastrar equipamento ou placa")')
    return int(p.url.rstrip('/').split('/')[-1])


def base(m):
    """Cria uma vez: modelo LG (evaporadora), produtos e serviços com quantidades conhecidas."""
    if m.e.get('base'):
        return
    p = m.admin
    m.e['modelo_lg'] = novo_modelo(p, EVAP, 'LG', pcb='EBR80236601', modelo_placa='EBR8023', linha='Dual Inverter')
    for d, (est, preco) in PRODUTOS.items():
        if not um('SELECT idProdutos FROM produtos WHERE descricao=%s', (d,)):
            sql("INSERT INTO produtos (codDeBarra, descricao, unidade, precoCompra, precoVenda, estoque, estoqueMinimo, saida, entrada) VALUES (%s,%s,'UN',1,%s,%s,1,1,1)",
                ('789' + str(abs(hash(d)))[:10], d, preco, est))
    for s, preco in SERVICOS.items():
        if not um('SELECT idServicos FROM servicos WHERE nome=%s', (s,)):
            sql('INSERT INTO servicos (nome, descricao, preco) VALUES (%s,%s,%s)', (s, s, preco))
    m.e['base'] = True
    m.salvar()
