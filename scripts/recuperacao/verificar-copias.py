from pathlib import Path
import hashlib, subprocess, sys, tarfile
from decimal import Decimal
lab=Path.cwd()
origem=tarfile.open(sys.argv[1], 'r')
def db(sql):
    return subprocess.check_output(['docker','exec','-i','mapos-v5-trabalho-mysql-1','sh','-ec','test "$MYSQL_DATABASE" = mapos_ensaio; MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -N -B'],input=sql,text=True).splitlines()
def rows(schema, table, cols, where=''):
    sel=','.join(f'HEX(CAST(`{c}` AS BINARY))' for c in cols)
    raw=db(f'SELECT {sel} FROM `{schema}`.`{table}` {where};')
    return sorted(tuple(None if x=='NULL' else bytes.fromhex(x).decode() for x in line.split('\t')) for line in raw)
cobertura={
 'os':('idOs dataInicial dataFinal garantia descricaoProduto defeito status observacoes laudoTecnico valorTotal desconto valor_desconto tipo_desconto clientes_id usuarios_id faturado garantias_id', ('valorTotal','desconto','valor_desconto')),
 'clientes':('idClientes nomeCliente documento email telefone celular',()),
 'produtos':('idProdutos descricao precoCompra precoVenda estoque',('precoCompra','precoVenda','estoque')),
 'permissoes':('idPermissao nome permissoes situacao',()),
 'usuarios':('idUsuarios email senha permissoes_id situacao',()),
 'lancamentos':('idLancamentos descricao valor desconto valor_desconto tipo baixado data_vencimento data_pagamento clientes_id',('valor','desconto','valor_desconto')),
 'os_financeiro':('os_id total vencimento pendente_id criado_em',('total',)),
 'os_recebimentos':('id os_id valor data_recebimento forma_pgto lancamento_id usuario_id criado_em chave estornado_em estornado_por motivo_estorno',('valor',)),
}
for tabela,(colunas,decimais) in cobertura.items():
    campos=colunas.split()
    def normalizar(registros):
        return [tuple(Decimal(v) if c in decimais and v is not None else v for c,v in zip(campos,linha)) for linha in registros]
    antiga=normalizar(rows('mapos_volta',tabela,campos))
    where='WHERE idLancamentos IN (SELECT idLancamentos FROM mapos_volta.lancamentos)' if tabela=='lancamentos' else ''
    nova=normalizar(rows('mapos_ensaio',tabela,campos,where))
    assert antiga==nova, f'Divergência em {tabela}'
    print(f'{tabela}: {len(antiga)} registros preservados nos campos comparados.')
def sha(p):
    if p.is_relative_to(lab/'storage'):
        arquivo='/private-storage/'+str(p.relative_to(lab/'storage'))
        return hashlib.sha256(subprocess.check_output(['docker','exec','-u','www-data','mapos-v5-trabalho-php-fpm-1','cat','--',arquivo])).digest()
    return hashlib.sha256(p.read_bytes()).digest()
antiga=rows('mapos_volta','anexos',['idAnexos','path','anexo','thumb'])
nova={x[0]:x for x in rows('mapos_ensaio','anexos',['idAnexos','path','anexo','thumb'])}
qt_thumbs=0
assert len(antiga)==len(nova)
for i,old,nome,thumb in antiga:
    pasta=old.replace('\\','/').split('assets/anexos/',1)[1].strip('/')
    _,novo,nome_novo,thumb_novo=nova[i]
    assert novo=='anexos/'+pasta and nome==nome_novo and thumb==thumb_novo
    destino=lab/'storage'/novo
    assert hashlib.sha256(origem.extractfile(f'anexos/{pasta}/{nome}').read()).digest()==sha(destino/nome)
    if thumb:
        assert hashlib.sha256(origem.extractfile(f'anexos/{pasta}/thumbs/{thumb}').read()).digest()==sha(destino/'thumbs'/thumb)
        qt_thumbs+=1
print(f'Anexos: {len(antiga)} arquivos e {qt_thumbs} miniaturas conferidos por SHA-256.')
assert db('SELECT COUNT(*) FROM mapos_ensaio.trifase_publico_links;') == ['0']
print('A v5 começa sem links públicos emitidos.')
