# EVID-REST — Evidência executada de backup, restauração e storage (2026-11-30)

**Estado:** V-LAB + V-PROD (migração de caminho executada, seção 8). Execução real em ambiente descartável, sem rede, no host de produção.
**Baseline:** [`d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b`](https://github.com/rcdenes777/MapOS-5-Personalizado/commit/d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b).
**Escopo:** verificar se os pacotes de backup do serviço realmente restauram banco, arquivos e
configuração; registrar o que continua sem prova; e registrar a execução da migração de
caminho do serviço em 2026-11-30 (seção 8). Nenhuma alteração de schema ou migration foi
executada.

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
| PD-01 | ~~Executar a migração de caminho do serviço em produção~~ | **CONCLUÍDO em 2026-11-30** — ver seção 8 |
| PD-02 | Confirmar o dump completo **após** qualquer mudança de caminho | o pacote de hoje antecede a mudança |
| PD-03 | Restauração em **outro host/máquina** | o ensaio foi local, no mesmo host, com a imagem local |
| PD-04 | MIG-S01..S05 (falhas de storage) | continuam cenários propostos, não executados |
| PD-05 | MIG-D01..D03 e ACH-052 (DDL/índices) | exigem runner e MySQL descartável com falha isolada |
| PD-06 | Upgrade 4.55.2 → v5 e downgrade | não cobertos por este ensaio |
| PD-07 | `down` da migration de storage | caminho de reversão não exercitado |
| PD-08 | Origem das quatro tabelas excedentes (`os_financeiro`, `os_recebimentos`, `os_revisoes_orcamento`, `os_tokens_publicos`) | LEG-T02 continua aberto |

## 5. Verificado após a migração (V-PROD, 2026-11-30)

1. `CreatedAt` do volume: `2026-11-12T11:01:50-03:00` — **inalterado**.
2. Contagens: 63 tabelas · 10 OS · 3 clientes · 1 usuário · 23 anexos — **iguais**.
3. Arquivos: `storage/anexos`=66, `storage`=68, `data/anexos`=11, `data/arquivos`=2,
   `data/uploads`=7, `data/userImage`=1, `data/os/editor`=5 — **iguais**.
4. `Source` dos mounts de `php-fpm` e `nginx` dentro de `/home/dragonblue/producao/mapos-v5`.
5. `curl /index.php/login` = 200 e `curl 8110` = 200; domínio respondeu HTTP/2 200.
6. Backup automático no caminho novo com exit 0.
7. Pendente: dump completo da meia-noite seguinte e restauração em outro host.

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

## 8. Migração de caminho executada (V-PROD, 2026-11-30)

Janela autorizada pelo proprietário; indisponibilidade real de ~1 minuto. Nenhum schema,
migration ou dado foi alterado — apenas o caminho do serviço.

| Item | Antes | Depois |
|---|---|---|
| Caminho | `…/work/virada-v5.7vVToq` | `/home/dragonblue/producao/mapos-v5` |
| Projeto Docker | `mapos-v5-trabalho` | `mapos-v5-trabalho` (fixado em `name:`) |
| Volume do banco | `mapos-v5-trabalho_banco` | mesmo volume, `CreatedAt` 2026-11-12T11:01:50-03:00 |
| Tabelas · OS · clientes · usuários · anexos | 63 · 10 · 3 · 1 · 23 | 63 · 10 · 3 · 1 · 23 |
| Arquivos (storage/anexos, storage, data/*) | 66 · 68 · 11/2/7/1/5 | iguais |
| Login 8100 · público 8110 · domínio | 200 · 200 · 200 | 200 · 200 · HTTP/2 200 |
| Backup automático | caminho antigo | caminho novo, exit 0 |

Sequência executada: parar e desabilitar a unit legada `mapos-trabalho-web.service`
(retry a cada 10 s); pausar o timer de backup; copiar e editar unit **e** drop-in do backup;
fixar `name:` no compose; `stop -t 60` com `ExitCode=0` do MySQL; `down` sem `-v`;
`mv -T` com inode preservado; subir MySQL e provar volume/contagens; subir aplicação com
`--wait`; religar o timer.

Salvaguardas: cópias `.pre-migracao-20261130` da unit, do drop-in e do compose; rollback
documentado no plano operacional. A unit legada permanece desabilitada (reversível com
`systemctl --user enable`).

## 9. Adendo — backup com `app/` (2026-11-30)

Implementado `app.tar` no `backup-v5.sh` e testado com o próprio script em sandbox (cópia
com hardlinks do app, banco/storage reais, destino externo simulado). Pacote resultante:
**365 MB** (antes ~254 MB). Verificações executadas:

- `sha256sum -c SHA256SUMS`: OK, incluindo `app.tar`.
- `tar -df app.tar -C <produção>`: árvore idêntica (**4.027 arquivos**).
- Restauração em stack isolada (portas 18242/18243): **63 tabelas, 10 OS, 23 anexos**,
  `storage/anexos`=66, `data/anexos`=11, login **200** e público **200**.
- Cópia externa simulada conferida por `cmp`.

Ressalvas operacionais observadas: (a) o `compose.yml` fixa `name: mapos-v5-trabalho`;
num restore é obrigatório renomear o projeto para não assumir o volume da produção;
(b) o dump deve ser importado com `docker exec -i` (sem `-i` o mysql não recebe STDIN).

Ainda pendente: primeira execução real do backup diário já com `app.tar`; restauração em
outro host (PD-03); injeção de falhas (app ausente/ilegível, disco cheio, gpg).
