"""Grupo G — Orçamento (versionado). Regra existente observada: alterar os itens depois de publicar tira a versão do link do cliente; a aprovação
de uma versão não vale para valores alterados depois; uma nova versão exige nova resposta."""
import re

from grupo_a import CLIENTE_A, criar_os_existente
from grupo_f import add_item, itens_os, remover_item
from lib import BASE, abrir_os, cenario, ck, corpo, sql, um
from util import decisoes, estoque, link_anonimo, link_publico, moeda, publicar_orcamento, responder_pelo_link, versoes


def _os_g(m):
    if not m.e.get('os_g'):
        m.e['os_g'] = criar_os_existente(m, CLIENTE_A, 'DB92', 'Samsung', 'SELO-G-001', 'Orçamento')
        m.salvar()
    return m.e['os_g']


def previa(p, os_id):
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    return re.sub(r'\s+', ' ', p.inner_text('.v5-conteudo'))


def total_previa(t):
    return moeda(t.split('Total do orçamento')[1])


@cenario('G01', 'Gerar orçamento', 'OS com peças e serviço lançados (uma peça com valor errado, R$ 100).', 'Lançar itens; abrir a página de orçamento da OS.',
         'A prévia lista todos os itens atuais, com valores.')
def g01(m):
    os_id = _os_g(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Capacitor 2200uF', 2)
    add_item(p, os_id, 'servico', 'Troca de capacitor', 1)
    add_item(p, os_id, 'peca', 'Fusível 10A', 1, '100,00')
    t = previa(p, os_id)
    ck('Capacitor 2200uF' in t and 'Troca de capacitor' in t and 'Fusível 10A' in t, 'a prévia lista as peças e o serviço', t[:300])


@cenario('G02', 'Conferir individualmente peças, serviços e valores', 'G01.', 'Comparar cada linha da prévia com os itens da OS.', 'Mesmos itens, quantidades e valores.')
def g02(m):
    os_id = _os_g(m)
    t = previa(m.admin, os_id)
    for tipo, linhas in (('Peça', itens_os(os_id)['pecas']), ('Serviço', itens_os(os_id)['servicos'])):
        for r in linhas:
            nome = r.get('descricao') or r.get('servico')
            ck(re.search(re.escape(nome) + r' ' + tipo + r' · Qtd\. ' + str(int(r['quantidade'])) + r' · R\$ ' + f"{float(r['preco']):,.2f}".replace(',', 'X').replace('.', ',').replace('X', '.'), t), f'linha "{nome}" confere (qtd e valor)', t[:400])


@cenario('G03', 'Conferir o valor total', 'G01.', 'Ler o total da prévia.', 'Total = soma dos subtotais (R$ 10 + R$ 80 + R$ 100 = R$ 190).')
def g03(m):
    os_id = _os_g(m)
    t = previa(m.admin, os_id)
    soma = sum(float(r['subTotal']) for k in ('pecas', 'servicos') for r in itens_os(os_id)[k])
    ck(total_previa(t) == soma == 190.0, 'total da prévia = R$ 190,00', (total_previa(t), soma))


@cenario('G04', 'Corrigir orçamento com valor lançado incorretamente', 'G03 (Fusível a R$ 100 por engano; o certo é R$ 10).', 'Remover o Fusível e lançar de novo a R$ 10.', 'A prévia passa a R$ 100 no total.')
def g04(m):
    os_id = _os_g(m)
    p = m.admin
    remover_item(p, os_id, 'Fusível 10A')
    add_item(p, os_id, 'peca', 'Fusível 10A', 1, '10,00')
    t = previa(p, os_id)
    ck(total_previa(t) == 100.0, 'total corrigido para R$ 100,00', total_previa(t))


@cenario('G05', 'Remover peça incorreta do orçamento', 'G04.', 'Lançar o Resistor 10k por engano e remover.', 'A peça some da prévia e do banco.')
def g05(m):
    os_id = _os_g(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Resistor 10k', 2)
    ck('Resistor 10k' in previa(p, os_id), 'o Resistor entrou na prévia')
    remover_item(p, os_id, 'Resistor 10k')
    ck('Resistor 10k' not in previa(p, os_id), 'o Resistor saiu da prévia')


@cenario('G06', 'Adicionar a peça correta', 'G05.', 'Lançar o Resistor 10k, quantidade 4.', 'Peça correta na prévia; total R$ 102,00 (4 × R$ 0,50 + R$ 100).')
def g06(m):
    os_id = _os_g(m)
    p = m.admin
    add_item(p, os_id, 'peca', 'Resistor 10k', 4)
    t = previa(p, os_id)
    ck('Resistor 10k' in t and total_previa(t) == 102.0, 'peça correta e total R$ 102,00', total_previa(t))


@cenario('G07', 'Conferir o reflexo no estoque', 'G01 a G06.', 'Conferir saldo e movimentos dos produtos usados.', 'Saldos coerentes com o que está na OS; sem eventos duplicados.')
def g07(m):
    os_id = _os_g(m)
    for produto in ('Capacitor 2200uF', 'Fusível 10A', 'Resistor 10k'):
        pid = um('SELECT idProdutos FROM produtos WHERE descricao=%s', (produto,))
        ev = sql('SELECT saldo_antes, saldo_depois FROM trifase_estoque_eventos WHERE produto_id=%s ORDER BY id', (pid,))
        cadeia = ev[0]['saldo_antes'] if ev else estoque(produto)
        for e in ev:
            ck(e['saldo_antes'] == cadeia, f'{produto}: cadeia de saldos íntegra', ev)
            cadeia = e['saldo_depois']
        ck(cadeia == estoque(produto), f'{produto}: saldo final = último evento', (cadeia, estoque(produto)))


@cenario('G08', 'Alterar orçamento antes da aprovação', 'Versão 1 publicada, sem resposta.', 'Publicar v1; alterar um item; publicar a nova versão.', 'Nova versão (v2); a v1 permanece registrada.')
def g08(m):
    os_id = _os_g(m)
    p = m.admin
    ck(publicar_orcamento(p, os_id) == 1, 'versão 1 publicada')
    add_item(p, os_id, 'servico', 'Diagnóstico', 1)
    ck(publicar_orcamento(p, os_id) == 2, 'versão 2 publicada com o item novo')
    ck([v['numero'] for v in versoes(os_id)] == [1, 2], 'banco: as duas versões estão guardadas')


@cenario('G09', 'Alterar orçamento após o envio ao cliente', 'Versão 2 publicada e link público ativo.', 'Abrir o link; alterar um item da OS; abrir o link de novo.',
         'Depois da alteração o link deixa de mostrar o orçamento antigo (regra existente: versão indisponível); o endereço do link não muda.')
def g09(m):
    os_id = _os_g(m)
    p = m.admin
    url = link_publico(m, os_id)
    m.e['url_g'] = url
    a = link_anonimo(m, url)
    ck('Orçamento · Versão 2' in a.inner_text('body'), 'o link mostra a versão 2')
    add_item(p, os_id, 'peca', 'Resistor 10k', 1)
    a.goto(url)
    a.wait_for_timeout(1000)
    ck('Orçamento · Versão' not in a.inner_text('body'), 'depois da alteração, o link não mostra mais o orçamento publicado (indisponível)')
    ck(link_publico(m, os_id) == url, 'o endereço do link é o mesmo (não foi trocado)')
    m.salvar()


@cenario('G10', 'Alterar orçamento anteriormente aprovado', 'Nova versão (v3) aprovada pelo cliente no link.', 'Publicar v3; o cliente aprova; alterar um item.',
         'A aprovação continua registrada na v3, mas a OS avisa que é de versão alterada; não vale para os valores novos.')
def g10(m):
    os_id = _os_g(m)
    p = m.admin
    ck(publicar_orcamento(p, os_id) == 3, 'versão 3 publicada')
    a = link_anonimo(m, m.e['url_g'])
    ck('Orçamento · Versão 3' in a.inner_text('body'), 'o link volta a mostrar o orçamento (v3)')
    responder_pelo_link(a, 'Cliente G', 'aprovar')
    ck(decisoes(os_id)[-1]['tipo'] == 'aprovar' and decisoes(os_id)[-1]['numero'] == 3, 'aprovação registrada na versão 3', decisoes(os_id))
    add_item(p, os_id, 'servico', 'Diagnóstico', 1)
    abrir_os(p, os_id)
    t = p.locator('#os-orcamento').inner_text()
    ck('Aprovado pelo cliente' in t and 'versão indisponível ou alterada' in t, 'a OS mostra a aprovação antiga marcada como de versão alterada', t[:300])


@cenario('G11', 'Conferir o versionamento e a preservação dos registros anteriores', 'G08 a G10.', 'Conferir as versões e as respostas no banco.', 'v1, v2 e v3 preservadas; a decisão da v3 mantida.')
def g11(m):
    os_id = _os_g(m)
    ck([v['numero'] for v in versoes(os_id)] == [1, 2, 3], 'versões 1, 2 e 3 preservadas')
    ck(len(decisoes(os_id)) == 1 and decisoes(os_id)[0]['numero'] == 3, 'a decisão antiga continua ligada à versão 3', decisoes(os_id))
    p = m.admin
    p.goto(BASE + f'trifase_orcamentos/visualizar/{os_id}')
    ck('Versão 3' in corpo(p) or 'versões' in corpo(p).lower(), 'a página de orçamento permite consultar as versões')


@cenario('G12', 'Verificar quando uma nova aprovação é necessária', 'G10.', 'Publicar a v4 depois da alteração; conferir a resposta exibida.', 'A v4 aguarda resposta; a aprovação da v3 não é aplicada a ela.')
def g12(m):
    os_id = _os_g(m)
    p = m.admin
    ck(publicar_orcamento(p, os_id) == 4, 'versão 4 publicada')
    abrir_os(p, os_id)
    t = p.locator('#os-orcamento').inner_text()
    ck('Versão 4' in t and 'Aguardando resposta' in t, 'a versão 4 aguarda nova resposta', t[:300])
    ck(len([d for d in decisoes(os_id) if d['numero'] == 4]) == 0, 'banco: nenhuma decisão na versão 4')


@cenario('G13', 'Conferir o comportamento do link público após alteração do orçamento', 'G09, G10 e G12.', 'Resumir o que o cliente vê em cada situação.',
         'Regra documentada: o link mantém o mesmo endereço; mostra o orçamento só enquanto a versão publicada confere com os itens da OS.')
def g13(m):
    os_id = _os_g(m)
    a = link_anonimo(m, m.e['url_g'])
    ck('Orçamento · Versão 4' in a.inner_text('body'), 'o link mostra a versão 4 e o formulário de resposta')
    ck(a.locator('form[action*=responder]').count() == 1, 'o cliente pode responder à versão atual')
    m.obs.append('regra observada: item alterado ⇒ versão publicada some do link até nova publicação; aprovação anterior não vale para valores novos')
