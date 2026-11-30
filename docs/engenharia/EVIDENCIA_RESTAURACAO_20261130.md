# EVID-REST — Evidência executada de backup, restauração e storage (2026-11-30)

**Estado:** V-LAB. Execução real em ambiente descartável, sem rede, no host de produção.
**Baseline:** [`d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`](https://github.com/rcdenes777/MapOS-5-Personalizado/commit/d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b).
**Escopo:** verificar se os pacotes de backup do serviço realmente restauram banco, arquivos e
configuração; e registrar o que continua sem prova. **Nenhuma alteração de produção, schema,
migration ou caminho foi executada.**

## 1. O que foi executado

Script do próprio projeto [`testar-restauracao-backup.sh`](../../testar-restauracao-backup.sh),
exit code 0, com:

- descriptografia do pacote v5 do dia (`mapos-v5-2026-11-30.tar.gpg`, 254.268.976 bytes) e do
  pacote final da 4.55.2 (`mapos-4.55.2-final-20261112-110821.tar.gpg`, 21 MB);
- `sha256sum -c SHA256SUMS` nos dois pacotes;
- confirmação de `private-storage/anexos/` dentro de `arquivos.tar`;
- importação dos dois bancos em MySQL 8.4 descartável (`--network none`, `tmpfs`);
- contagens por tabela nas bases restauradas.

## 2. Provado (V-LAB)

| ID | Prova | Resultado |
|---|---|---|
| EV-01 | Integridade do pacote v5 | `banco.sql`, `arquivos.tar`, `config/.env`, `config/aplicacao.env`, `config/compose.yml`, `config/mysql.env`, `config/nginx.conf`, `config/php.ini`, `config/release-git.txt` — **SUCESSO** |
| EV-02 | Integridade do pacote 4.55.2 | `banco.sql` e `arquivos.tar` — **SUCESSO** |
| EV-03 | Storage no pacote | `private-storage/anexos/` presente em `arquivos.tar` |
| EV-04 | Restauração v5 | 10 OS · 23 anexos · 4 eventos financeiros |
| EV-05 | Restauração 4.55.2 | 3 OS · 3 anexos · 2 recebimentos |
| EV-06 | Configuração no backup | o pacote inclui `.env`, `aplicacao.env`, `compose.yml`, `mysql.env`, `nginx.conf`, `php.ini` e `release-git.txt`, permitindo reconstrução em outro host |
| EV-07 | Sem rede | importação em contêiner `--network none`, sem contato com o serviço em uso |

As contagens de EV-04 coincidem com a produção no momento do ensaio (10 OS, 23 anexos), o que
reforça que o pacote não é apenas “um arquivo que abre”: ele reconstrói o estado.

## 3. Verificado por inspeção somente leitura (V-PROD, sem execução)

- `STORAGE_PATH=/private-storage` em `app/application/.env` (caminho **de contêiner**).
- Caminhos de anexos no banco são **relativos** (`anexos/10-2026/...`), não absolutos do host.
- `storage/`: 68 arquivos (66 em `storage/anexos/`), 229 MB; tabela `anexos`: 23 linhas.
- Projeto Docker do serviço: `mapos-v5-trabalho`; banco no volume nomeado
  `mapos-v5-trabalho_banco` (229,9 MB; `CreatedAt` 2026-11-12T11:01:50-03:00).
- Em cópia descartável do compose: sem `name:` o projeto assume o nome do diretório e cria
  volume novo; com `name: mapos-v5-trabalho` o volume resolve para
  `mapos-v5-trabalho_banco`; após `mv -T`, nome e volume permanecem iguais e apenas os
  caminhos absolutos dos mounts mudam.

## 4. Ainda falta (PENDENTE)

| ID | Pendência | Por que importa |
|---|---|---|
| PD-01 | Executar a migração de caminho do serviço em produção | nenhuma alteração foi feita; o plano existe, mas não foi executado |
| PD-02 | Confirmar o dump completo **após** qualquer mudança de caminho | o pacote de hoje antecede a mudança |
| PD-03 | Restauração em **outro host/máquina** | o ensaio foi local, no mesmo host, com a imagem local |
| PD-04 | MIG-S01..S05 (falhas de storage) | continuam cenários propostos, não executados |
| PD-05 | MIG-D01..D03 e ACH-052 (DDL/índices) | exigem runner e MySQL descartável com falha isolada |
| PD-06 | Upgrade 4.55.2 → v5 e downgrade | não cobertos por este ensaio |
| PD-07 | `down` da migration de storage | caminho de reversão não exercitado |
| PD-08 | Origem das quatro tabelas excedentes (`os_financeiro`, `os_recebimentos`, `os_revisoes_orcamento`, `os_tokens_publicos`) | LEG-T02 continua aberto |

## 5. Precisa verificar após a migração de caminho

1. `CreatedAt` do volume do banco igual ao baseline (2026-11-12T11:01:50-03:00).
2. Contagens: 63 tabelas · 10 OS · 3 clientes · 1 usuário · 23 anexos; 66 arquivos em
   `storage/anexos`.
3. `Source` dos mounts de `php-fpm` e `nginx` dentro do novo caminho.
4. `curl /index.php/login` = 200 e `curl 8110` = 200.
5. Backup automático com exit 0 no caminho novo e dump completo no dia seguinte.

## 6. Limites desta evidência

- Contêiner descartável **local**, `--network none`; não prova restauração em outra máquina,
  desempenho, nem consistência sob carga concorrente.
- Não substitui os cenários de falha MIG-S01..S05 e MIG-D01..D03.
- O backup do painel continua sendo ZIP só de SQL (ADM-003); a recuperação completa depende
  do pacote externo criptografado exercitado aqui.

## 7. Reprodução

```sh
cd <diretório do serviço>
bash testar-restauracao-backup.sh
```

O script usa diretório temporário próprio, contêiner MySQL `--network none` e `trap` de
limpeza; não escreve no banco em uso.
