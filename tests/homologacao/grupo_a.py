"""Grupo A — Abertura da ordem de serviço."""
import re
import time

from lib import BASE, Falha, autocomplete, cenario, ck, corpo, abrir_os, sql, um
from preparo import COND, base

CLIENTE_A = 'Cliente Homolog A'


def _preencher_equipamento_novo(p, marca='Samsung', pn='DB92-05593L', linha='WindFree', tipo='Condensadora'):
    autocomplete(p, '#nova-os-categoria', 'climat', 'Climatização')
    autocomplete(p, '#nova-os-tipo', tipo[:5], tipo)
    p.click('#nova-os-escolha-novo')
    p.wait_for_selector('[data-ident-corpo-novo]:not([hidden])', timeout=6000)
    p.fill('#nova-os-tec-marca', marca)
    if linha:
        p.fill('#nova-os-tec-linha', linha)
    p.fill('[name=equipamento_codigo_pn]', pn)


def _criar(p):
    p.evaluate("()=>{const d=document.querySelector('[name=dataFinal]'); if(d && !d.value){d.value='2026-12-30'; d.dispatchEvent(new Event('input',{bubbles:true})); d.dispatchEvent(new Event('change',{bubbles:true}));}}")
    autocomplete(p, '#campo-tecnico', 'A', None)
    p.click('button:has-text("Criar OS")')
    try:
        p.wait_for_url(re.compile(r'/os/visualizar/\d+'), timeout=20000)
    except Exception:
        pass
    ck('/os/adicionar' not in p.url, 'a OS foi criada', p.evaluate("[...document.querySelectorAll('[role=alert],[data-toast-region] > *,.text-danger-ink')].map(e=>e.innerText.replace(/\\s+/g,' ').trim()).filter(t=>t.length>3)"))
    p.wait_for_selector('.os-ref', timeout=9000)
    return int(p.url.rstrip('/').split('/')[-1])


@cenario('A01', 'Cadastrar novo cliente', 'Laboratório limpo; perfil administrador.', 'Clientes > Novo cliente; preencher nome, e-mail e celular; cadastrar.',
         'Cliente criado, listado e gravado no banco com os dados informados.')
def a01(m):
    base(m)
    p = m.admin
    p.goto(BASE + 'clientes/adicionar')
    p.fill('[name=nomeCliente]', CLIENTE_A)
    p.fill('[name=email]', 'homolog.a@example.invalid')
    p.fill('[name=celular]', '(11) 90000-0001')
    p.click('button:has-text("Cadastrar cliente")')
    p.wait_for_timeout(2000)
    linha = sql('SELECT idClientes, email, celular FROM clientes WHERE nomeCliente=%s', (CLIENTE_A,))
    ck(len(linha) == 1 and linha[0]['email'] == 'homolog.a@example.invalid', 'cliente gravado no banco', linha)
    m.e['cliente_a'] = linha[0]['idClientes']
    p.goto(BASE + 'clientes')
    ck(CLIENTE_A in corpo(p), 'o cliente aparece na listagem')
    m.obs.append(f"cliente #{linha[0]['idClientes']}")


@cenario('A02', 'Pesquisar e selecionar cliente existente', 'Cliente do A01.', 'Nova OS: pesquisar o cliente pelo nome no campo Cliente e escolher.',
         'O cliente escolhido fica selecionado (id correto no formulário).')
def a02(m):
    ck(m.e.get('cliente_a'), 'pré-condição: A01 cadastrou o cliente')
    p = m.nova_aba()
    p.goto(BASE + 'os/adicionar')
    p.wait_for_selector('#campo-cliente')
    autocomplete(p, '#campo-cliente', 'Homolog', CLIENTE_A)
    ck(p.input_value('[name=clientes_id]') == str(m.e['cliente_a']), 'o id do cliente selecionado confere', p.input_value('[name=clientes_id]'))
    m.form = p


@cenario('A03', 'Cadastrar novo equipamento (pela abertura da OS)', 'Formulário do A02 aberto.',
         'Escolher categoria Climatização e tipo Condensadora; "Novo equipamento ou placa"; marca Samsung, linha WindFree, P/N DB92-05593L.',
         'Campos aceitos; o equipamento será cadastrado ao criar a OS.')
def a03(m):
    p = getattr(m, 'form', None)
    ck(p is not None, 'pré-condição: formulário do A02 aberto')
    _preencher_equipamento_novo(p)
    ck(p.input_value('[name=equipamento_origem_cadastro]') == 'novo' and p.input_value('#nova-os-tec-marca') == 'Samsung', 'marca e origem "novo" preenchidas')
    ck(p.locator('#recepcao-imei').is_hidden(), 'placa de ar-condicionado: o campo IMEI (inaplicável) não aparece')


@cenario('A04', 'Pesquisar e selecionar equipamento existente', 'Modelo LG já cadastrado no cadastro de equipamentos.',
         'Nova OS: escolher o cliente; "Equipamento ou placa já cadastrado"; pesquisar LG e escolher; criar a OS.',
         'OS criada vinculada ao cadastro existente (sem criar outro modelo).')
def a04(m):
    base(m)
    p = m.nova_aba()
    antes = um('SELECT COUNT(*) FROM trifase_equipamento_modelos')
    p.goto(BASE + 'os/adicionar')
    p.wait_for_selector('#campo-cliente')
    autocomplete(p, '#campo-cliente', 'Homolog', CLIENTE_A)
    p.click('#nova-os-modelo')
    p.keyboard.type('EBR8023', delay=50)
    p.wait_for_selector('[role=listbox]:visible [role=option]', timeout=7000)
    p.locator('[role=listbox]:visible [role=option]', has_text='LG').first.click()
    p.wait_for_timeout(500)
    ck(p.input_value('[name=equipamento_modelo_id]') == str(m.e['modelo_lg']), 'o modelo LG existente foi selecionado', p.input_value('[name=equipamento_modelo_id]'))
    p.fill('#recepcao-selo', 'SELO-LG-001')
    p.fill('[name=defeito]', 'Não liga')
    os_lg = _criar(p)
    ck(um('SELECT COUNT(*) FROM trifase_equipamento_modelos') == antes, 'nenhum modelo duplicado foi criado')
    ck(um('SELECT m.id FROM trifase_os_equipamentos v JOIN trifase_equipamentos u ON u.id=v.equipamento_id JOIN trifase_equipamento_modelos m ON m.id=u.modelo_id WHERE v.os_id=%s', (os_lg,)) == m.e['modelo_lg'], 'a OS está vinculada ao modelo LG existente')
    m.e['os_lg'] = os_lg
    p.close()
    m.obs.append(f'OS #{os_lg}')


@cenario('A05', 'Preencher os dados de recepção', 'Formulário do A03.', 'Informar selo, série, acessórios, estado na entrada e defeito relatado.',
         'Campos aceitos, na ordem da recepção.')
def a05(m):
    p = getattr(m, 'form', None)
    ck(p is not None, 'pré-condição: formulário do A03 aberto')
    p.fill('#recepcao-selo', 'SELO-A-0001')
    p.fill('#recepcao-serie', 'SER-A-0001')
    p.fill('#recepcao-itens', 'Placa e chicote')
    p.fill('#recepcao-estado', 'Conector com folga')
    p.fill('[name=defeito]', 'Reinicia sozinha')
    p.fill('[name=laudoTecnico]', 'Laudo inicial público')
    p.fill('[name=observacoes]', 'Observação INTERNA inicial')


@cenario('A06', 'Abrir a OS', 'Formulário preenchido (A03 e A05).', 'Selecionar o técnico responsável e clicar em Criar OS.',
         'OS criada, com número, e a tela da OS é aberta.')
def a06(m):
    p = getattr(m, 'form', None)
    ck(p is not None, 'pré-condição: formulário preenchido')
    m.e['os_a'] = _criar(p)
    m.obs.append(f"OS #{m.e['os_a']}")


@cenario('A07', 'Visualizar a OS recém-criada', 'OS do A06.', 'Abrir a OS pela listagem e pelo endereço.',
         'Cabeçalho (número, cliente, entrada, situação) e os seis blocos na ordem aprovada; barra fixa com seis ações.')
def a07(m):
    ck(m.e.get('os_a'), 'pré-condição: A06 criou a OS')
    p = m.admin
    abrir_os(p, m.e['os_a'])
    titulos = [h.inner_text().strip() for h in p.locator('.os-ref > section > h2').all()]
    ck(titulos == ['1. Identificação do equipamento', '2. Recepção do equipamento', '3. Situação e prazos', '4. Análise técnica', '5. Peças e serviços', '6. Orçamento e resposta do cliente'],
       'seis blocos na ordem aprovada', titulos)
    topo = p.inner_text('.os-ref-topo')
    ck(CLIENTE_A in topo and 'Entrada:' in topo and 'Aberto' in topo, 'cabeçalho com cliente, entrada e situação', topo[:160])
    ck([x.inner_text().strip() for x in p.locator('.os-ref-barra > *').all()] == ['Editar OS', 'Anexos', 'Orçamento', 'Link público', 'Entrega', 'Histórico'], 'barra com as seis ações')


@cenario('A08', 'Conferir todos os dados registrados', 'OS do A06.', 'Conferir na tela e no banco: cliente, equipamento, recepção, defeito, laudo e observação.',
         'Tudo o que foi informado está gravado e exibido; observação interna só no painel.')
def a08(m):
    os_id = m.e.get('os_a')
    ck(os_id, 'pré-condição: OS criada')
    p = m.admin
    abrir_os(p, os_id)
    t = corpo(p)
    for texto in ('Samsung', 'DB92-05593L', 'SELO-A-0001', 'SER-A-0001', 'Placa e chicote', 'Conector com folga', 'Reinicia sozinha', 'Laudo inicial público', 'Observação INTERNA inicial'):
        ck(texto in t, f'a tela mostra "{texto}"')
    os_ = sql('SELECT clientes_id, defeito, laudoTecnico, observacoes FROM os WHERE idOs=%s', (os_id,))[0]
    v = sql('SELECT selo, serie, itens_recebidos, estado_entrada, marca, modelo FROM trifase_os_equipamentos WHERE os_id=%s', (os_id,))[0]
    ck(os_['clientes_id'] == m.e['cliente_a'] and 'Reinicia sozinha' in os_['defeito'], 'OS gravada com o cliente e o defeito', os_)
    ck(v['selo'] == 'SELO-A-0001' and v['serie'] == 'SER-A-0001' and v['marca'] == 'Samsung' and v['modelo'] == 'DB92-05593L', 'identificação gravada na OS', v)
    ck(os_['observacoes'] and 'INTERNA' in os_['observacoes'], 'observação interna gravada no painel')


def criar_os_existente(m, cliente, termo_modelo, rotulo_modelo, selo, defeito='Defeito de teste'):
    """OS de apoio dos grupos seguintes: cliente existente + equipamento já cadastrado."""
    p = m.nova_aba()
    p.goto(BASE + 'os/adicionar')
    p.wait_for_selector('#campo-cliente')
    autocomplete(p, '#campo-cliente', cliente[:10], cliente)
    p.click('#nova-os-modelo')
    p.keyboard.type(termo_modelo, delay=50)
    p.wait_for_selector('[role=listbox]:visible [role=option]', timeout=7000)
    p.locator('[role=listbox]:visible [role=option]', has_text=rotulo_modelo).first.click()
    p.wait_for_timeout(500)
    if selo:  # o selo é único por unidade: cada execução usa o seu
        selo = f'{selo}-{int(time.time()) % 100000}'
        p.fill('#recepcao-selo', selo)
    p.fill('[name=defeito]', defeito)
    n = _criar(p)
    p.close()
    return n
