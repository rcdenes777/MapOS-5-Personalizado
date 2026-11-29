# Registro de achados técnicos — auditoria da documentação

Baseline d2f9b2e0aaa7c04e66edbd10de7082997f0e9e6b; schema [DOC-DB-01](banco/README.md). Status: diagnóstico estático; nenhuma correção, teste de exploração ou alteração de produção. Classificação provisória por impacto provável, não CVSS. Reproduzir apenas em laboratório sintético autorizado; separar comportamento comprovado de requisito a confirmar. IDs estáveis para revisão posterior pelo Supervisor.

## ACH-001 — Quantidade fracionária de serviço truncada no custo interno

**Prioridade alta para validação. Inconsistência aritmética confirmada na leitura de fonte; alcance no ambiente real ainda não medido.**

Cadeia de evidência:
1. [osItemDoFormulario L372–390](../../application/helpers/os_helper.php#L372-L390) só exige inteiro para produto; serviço é convertido a float.
2. [Schema físico servicos_os](banco/CADASTROS_OS.md#servicos_os) quantidade DOUBLE nullable; [trifase_os_custos](banco/OPERACOES.md#trifase_os_custos) quantidade INT NOT NULL.
3. [capturarItem L128–129](../../application/models/Trifase_estoque_model.php#L128-L129) trunca a quantidade na captura; [registrarCustoItem L209–210](../../application/models/Trifase_estoque_model.php#L209-L210) repete truncamento na correção.
4. [resumoOs L165–175](../../application/models/Trifase_estoque_model.php#L156-L182) multiplica custo em centavos por (int) quantidade atual, e devolve quantidade truncada na linha.
5. [TrifaseEstoqueTest](../../tests/Unit/TrifaseEstoqueTest.php#L16-L28) fixture serviço quantidade INTEGER=1; [teste de snapshot](../../tests/Unit/TrifaseEstoqueTest.php#L92-L100) usa essa quantidade, portanto não cobre frações.

6. [CobrancaValorTest::testServicoComQuantidadeFracionadaCobraOTotalDaOs](../../tests/Unit/CobrancaValorTest.php#L104-L109) contém assert real de 1,5 × R$ 150 = R$ 225, com mensagem sobre erro de cobrança antigo. Confirma intenção funcional de aceitar frações; não comprova regra de custo nem execução atual.

Com custo unitário de 8000 centavos:
| Quantidade | Resultado matemático esperado se custo por unidade | Resultado derivado da expressão atual | Diferença |
|---:|---:|---:|---:|
| 0,5 | R$ 40,00 | R$ 0,00 | R$ 40,00 |
| 1 | R$ 80,00 | R$ 80,00 | R$ 0,00 |
| 1,5 | R$ 120,00 | R$ 80,00 | R$ 40,00 |
| 2,75 | R$ 220,00 | R$ 160,00 | R$ 60,00 |

O efeito calculado é subestimação de custo e possível superestimação de margem, não erro comprovado de faturamento ou caixa. Serviço fracionário com custo conhecido pode ser exibido como custo zero conhecido. Não sabemos se existem linhas reais fracionárias ou se a intenção comercial é custo por unidade ou por execução. O código multiplica quantidade, sustentando interpretação unitária.

Reprodução pedida para futura missão: em lab MySQL isolado, criar serviço sintético com custo 8000c, OS não cancelada, adicionar quantidade 0,5/1/1,5/2,75 por formulário normal (sem forçar banco), conferir quantidade persistida, histórico e resumo; comparar correção explícita; repetir com custo desconhecido e cancelamento. Confirmar consumidores da margem e regra de arredondamento para frações de centavo. Se confirmado, propor correção completa de representação, snapshots, leitura, migração compatível e regressão; não simplesmente trocar int por float em um ponto. Não inventar precisão nova antes de decisão.

## ACH-002 — Ordem de autorização e replay por canal de orçamento

**Prioridade alta para revisão de segurança.** [registrarResposta L402–430](../../application/models/Trifase_orcamento_model.php#L402-L430): cliente autenticado verifica posse, entrega e versão vigente antes do replay. Outros canais verificam replay antes de publicadoSobTrava/versaoVigente. Isso não significa nova decisão indevida; um reenvio exato pode retornar sucesso sem escrever. Testar canais e respostas reais após revogação/expiração, troca de cliente, versão retirada e entrega; confirmar ausência de vazamento, gravação ou efeito novo. Preservar compatibilidade legítima de idempotência. [Contrato](ORCAMENTO_DECISAO.md).

## ACH-003 — Rotação de refresh em operações distintas

**Prioridade média para teste de falha.** [Refresh_token](../../application/libraries/Refresh_token.php) marca consumo com UPDATE condicional e emite sucessor em chamada distinta; falha entre etapas pode impedir renovação. Concorrência, tolerância de replay e efeitos de falha precisam ser reproduzidos; não presumir que seja bypass ou perda definitiva de acesso. [API](API_V1.md).

## ACH-004 — Política de senha inicial do cliente baseada em documento

**Prioridade alta para desenho de segurança do MapOS 7 e revisão da configuração atual.** [clienteDadosDoFormulario L37–46](../../application/helpers/clientes_helper.php#L37-L46) e [cadastroRapido L174–196](../../application/controllers/Clientes.php#L174-L196): novo cliente sem senha recebe hash de documento normalizado quando presente. É comportamento legado intencional documentado, mas uma credencial previsível. Não assumir que toda conta esteja nessa condição, que API esteja ativa ou que haja acesso indevido ocorrido. Testar exclusivamente conta sintética e confirmar exigência (ou ausência) de troca no primeiro acesso. Proposta conceitual para MapOS 7: ativação explícita por token curto de uso único ou senha aleatória segura, sem senha derivada de documento; decidir migração sem bloquear clientes atuais.

## ACH-005 — Desativação de grupo versus delegabilidade

**Prioridade alta para revisão de autorização administrativa.** [Permissoes::editar L47–60](../../application/controllers/Permissoes.php#L47-L60) recusa grupo com permissões acima do operador. [formulario L83–98](../../application/controllers/Permissoes.php#L83-L98) protege grupo atual/Administrador e verifica delegação. Já [desativar L133–155](../../application/controllers/Permissoes.php#L133-L155) recusa grupo atual/ID 1, mas não chama podeDelegar; [permissions_map](../../application/config/permissions_map.php#L250-L256) exige cPermissao. Divergência estática verificada; ainda não testada de ponta a ponta. Em lab, operador limitado com cPermissao e grupo não administrador superior devem ser avaliados em edição e desativação, confirmando guardas globais e ausência de alteração no banco quando não autorizado. Não confundir desativar grupo com ganhar suas permissões; impacto provável é disponibilidade de acesso. Confirmar política desejada antes de corrigir.


## ACH-006 — Estoque de venda condicionado à configuração atual, não à baixa histórica

**Prioridade alta — inconsistência condicional derivada da lógica; exposição real e transição de configuração ainda não verificadas.**

[Vendas::movimentarEstoque](../../application/controllers/Vendas.php#L267-L277) consulta control_estoque atual. [adicionarProduto](../../application/controllers/Vendas.php#L631-L645) baixa quando ligado, [excluirProduto](../../application/controllers/Vendas.php#L748-L757) devolve quando ligado; cancelamento/reabertura [L223–241](../../application/controllers/Vendas.php#L223-L241) segue regra semelhante. [Produtos_model::updateEstoque](../../application/models/Produtos_model.php#L156-L196) usa razão de baixa quando há linha_os, mas a venda passa apenas tipo, origem e motivo. Não há identidade da linha de venda na tabela trifase_estoque_eventos.

Cenários sintéticos, saldo inicial 10:
| Inclusão de 2 | Cancelamento/retirada | Saldo derivado após inclusão | Saldo derivado final | Saldo sem movimento líquido |
|---|---|---:|---:|---:|
| controle ligado | ligado | 8 | 10 | 10 |
| desligado | ligado | 10 | 12 | 10 |
| ligado | desligado | 8 | 8 | 10 |

As duas últimas linhas mostram desequilíbrio se a mudança de configuração for permitida sem conciliação correspondente. Não demonstram que a configuração efetiva mudou ou que existe divergência real. [Teste de remoção](../../tests/Unit/VendasTelaTest.php#L474-L503) usa chamada simulada e configuração fixa, não a sequência com mudança.

Oráculo: lab MySQL, verificar se alteração de configuração é bloqueada/conciliada, inclusão, remoção, cancelamento, reabertura e exclusão, por linha com controle inicialmente ligado/desligado. Verificar saldo, razão e rollback; nunca alterar flag em produção para testar. Para MapOS 7, preferir identidade de movimento por linha e reversão da baixa comprovada, não de intenção inferida pelo status.

## ACH-007 — Venda, lançamento e cobrança podem divergir após alteração comercial

**Prioridade alta — comportamento estático comprovado, alcance condicionado à configuração/estado e política comercial.** [Vendas_model::isEditable](../../application/models/Vendas_model.php#L129-L137) permite Faturado/Cancelado/faturado=1 quando control_edit_vendas='1'. [Vendas::faturar](../../application/controllers/Vendas.php#L859-L893) captura total e cliente em receita e vincula venda. [salvarVenda](../../application/controllers/Vendas.php#L223-L247), [descontoProduto](../../application/controllers/Vendas.php#L661-L711) e [adicionarDesconto](../../application/controllers/Vendas.php#L790-L820) alteram venda/itens/desconto sem atualização equivalente do lançamento ou da cobrança nesses métodos. Cobrança existente também não aparece como bloqueio em vendaParaAlterar. O financeiro nativo permite editar lançamento não gerido e, ao excluir fatura, força venda/OS a Finalizado.

Exemplo: venda faturada em R$ 300,00, desconto posterior autorizado de R$ 30,00. O total vivo passa a R$ 270,00, enquanto a receita capturada pode continuar R$ 300,00. Se houver cobrança externa ela pode manter o valor original. Não inferir prejuízo real nem pressupor que documentos históricos devam ser reescritos: a política pode exigir bloqueio ou ajuste explícito com histórico. Verificar também troca de cliente e alteração de status, inclusive status Faturado selecionado manualmente com faturado=0. Testar fixtures em lab com flag ligada/desligada e cobrança fake. Garantir que identidade do credor, obrigação, recibos, saldo e estoque não divergem silenciosamente. Nenhuma correção automática.

## ACH-008 — Fronteira não atômica de cobrança externa

**Prioridade alta se gateways estiverem em uso.** [Cobrancas::adicionar](../../application/controllers/Cobrancas.php#L54-L84) consulta existência e depois chama gateway. [Asaas](../../application/libraries/Gateways/Asaas.php#L199-L239) e [MercadoPago](../../application/libraries/Gateways/MercadoPago.php#L209-L265) criam remotamente antes de INSERT local. O schema não possui UNIQUE de charge_id nem os_id/vendas_id em cobrancas. Não foi localizada uma reserva local/garantia de idempotência por operação nesses caminhos. Uma falha entre criação e persistência pode deixar cobrança remota sem registro; duas requisições podem observar ausência ao mesmo tempo. Provedor/SDK podem ter proteções adicionais não verificadas; não afirmar duplicação comprovada.

Teste somente com stub de gateway, injetar falha local depois de sucesso remoto, timeout ambíguo, duas requisições simultâneas, recuperação/reconciliação por referência e retry. Verificar uma operação lógica, sem nova cobrança indevida. Não contatar gateways reais. MapOS 7: intenção persistida e chave idempotente estável, resultado remoto conciliável, histórico e recuperação explícitos.

## ACH-009 — Conversão de unidade de moeda na captura MercadoPago

**Prioridade alta para revisão se o ramo for alcançável; erro dimensional condicional identificado.** [MercadoPago::gerarCobrancaBoleto](../../application/libraries/Gateways/MercadoPago.php#L241-L251) armazena total em centavos; [CobrancaValorTest](../../tests/Unit/CobrancaValorTest.php#L181-L205) verifica getMoneyAsCents. [confirmarPagamento](../../application/libraries/Gateways/MercadoPago.php#L145-L175) divide por 100 apenas quando total>1000 no ramo authorized. Se captura espera reais, 500c vira 500 em vez de 5,00, 1000c vira 1000 em vez de 10,00, e 1001c vira 10,01. O salto de unidade é incompatível com um contrato fixo de centavos. O ramo de boleto bolbradesco/aprovado retorna antes de capture; geração atual cria boleto e link não suportado. Portanto alcance normal da captura e contrato exato do SDK ainda não comprovados. Não afirmar cobrança indevida em produção.

Teste de contrato com SDK instalado e fake: confirmar unidade do argumento capture e valores de limite, estados/forma de pagamento, erros e ausência de efeito remoto; se ramo não alcançável no produto, decidir remover código morto ou implementar contrato explícito, não alterar unidade sem confirmar legado.

## ACH-010 — Pagamento externo e baixa contábil são registros separados

**Limitação confirmada nos métodos lidos; prioridade conforme uso e requisito.** [Asaas::atualizarDados](../../application/libraries/Gateways/Asaas.php#L115-L135) e [GerencianetSdk::atualizarDados](../../application/libraries/Gateways/GerencianetSdk.php#L108-L128) têm TODO explícito para baixar lançamento quando pago. [MercadoPago::atualizarDados](../../application/libraries/Gateways/MercadoPago.php#L93-L116) atualiza só status e não verifica retorno de edit. A interface pode mostrar Paga sem que a receita vinculada esteja baixada. Não concluir que não exista procedimento manual ou outro consumidor fora dos trechos. Verificar todos callbacks, conciliação e documentação de uso; reproduzir no lab com fake, inclusive erro de persistência. Para MapOS 7 exigir decisão explícita sobre automação e idempotência, não simplesmente converter status externo em pagamento.

## ACH-011 — Validação desigual de entrada parcelada e parcelas de valor zero

**Prioridade média — casos de borda derivados de funções puras, não executados nesta revisão.** [financeiroLancamentoDoFormulario](../../application/helpers/financeiro_helper.php#L256-L272) exige forma e data compatível com control_baixa quando baixado. [financeiroParcelamentoDoFormulario](../../application/helpers/financeiro_helper.php#L307-L350) exige parcela em aberto, entrada menor que líquido e data válida, mas não recebe contexto de controle de baixa nem exige forma na entrada. [financeiroLinhasDoParcelamento](../../application/helpers/financeiro_helper.php#L375-L411) gera entrada baixada=1 usando a forma opcional do lançamento original. Teste existente [L184–199](../../tests/Unit/FinanceiroLancamentoTest.php#L184-L199) verifica baixa comum; [L221–259](../../tests/Unit/FinanceiroLancamentoTest.php#L221-L259) cobre entrada/parcelas, mas não cruza as duas políticas.

Também não há teste de líquido restante >= número de parcelas no helper: se restam 2 centavos e há 3 parcelas, divisão produz 1,1,0 centavos; cria parcela zero embora lançamento comum exija valor positivo. Validar via formulário real, controle de baixa ligado e desligado, entrada com data divergente e forma vazia, parcelas com resíduo pequeno; conferir persistência e relatórios. Definir política de entrada histórica e mínimo de parcela antes de corrigir.



## ACH-012 — Consumo de token de recuperação e troca de senha não são atômicos

**Prioridade alta — inconsistência de garantia de uso único na fonte; corrida e impacto operacional a confirmar.** [Mine::senhaSalvar L63–102](../../application/controllers/Mine.php#L63-L102) verifica token vigente antes de gravar senha, depois marca utilizado. [ResetSenhas_model::edit L31–40](../../application/models/ResetSenhas_model.php#L31-L40) atualiza apenas por ID e aceita affected_rows>=0. [Conecte_model::edit L174–190](../../application/models/Conecte_model.php#L174-L190) muda senha e incrementa versão de API. Não há transação comum/consumo condicional nos trechos. Se a segunda gravação falha, senha pode ter mudado sem token consumido; requisições concorrentes podem validar o mesmo token antes de uma o consumir. Emissão também invalida anteriores e insere novo em comandos separados. Não afirmar acesso indevido nem que framework/lock de sessão não possa reduzir concorrência em uma situação particular.

Validar em laboratório com conta sintética, duas sessões independentes e falha injetada de persistência; exigir um único consumo bem-sucedido, senha e versão coerentes e rollback em erro. Testar emissão concorrente e invalidação. [TokenRecuperacaoTest](../../tests/Unit/TokenRecuperacaoTest.php) cobre hash/validade/invalidação na fonte, não foi executado nesta etapa. MapOS 7: identidade imutável do titular, consumo condicional e mudança de credencial na mesma transação.

## ACH-013 — Token de recuperação também está no corpo de e-mail persistido

**Prioridade alta — armazenamento secundário confirmado; exposição a terceiros não demonstrada.** [Mine L193–205](../../application/controllers/Mine.php#L193-L205) persiste hash na tabela de reset e envia token original para composição do email. [Template L156–164](../../application/views/conecte/emails/clientenovasenha.php#L156-L164) incorpora token no link e código manual. [Mine L1221–1244](../../application/controllers/Mine.php#L1221-L1244) insere HTML em email_queue.message. [MY_Email::send_queue](../../application/libraries/MY_Email.php#L132-L169) altera status e date, não limpa corpo após envio. [Mapos::backup](../../application/controllers/Mapos.php#L450-L478) exclui resets_de_senha, ci_sessions, login_attempts, api_refresh_tokens e api_rate_limit, mas não email_queue.

Portanto o banco completo e, conforme comportamento do dbutil, o ZIP de backup podem incluir mensagem contendo token original ainda vigente. Hash na tabela própria não resolve cópias em fila/backup. O token tem prazo de uma hora; não presumir que todo dump contém token válido. A presença de token no path do link também requer revisão de logs/referer/cache, independentemente do portal agregado.

Validar dump sintético, visibilidade de corpo da fila por perfil e política de retenção/redação; sem ler mensagens ou tokens reais. Backup confidencial, acesso mínimo e criptografia; para MapOS 7 definir ciclo de vida de payload sensível, expiração, entrega/retry e remoção de segredo sem comprometer restauração. Não remover toda a fila nem desabilitar backups automaticamente.

## ACH-014 — Incremento não atômico no limite de tentativas de autenticação

**Prioridade alta para verificação de segurança — risco condicional de perda de incrementos.** [Limite_login L134–178](../../application/libraries/Limite_login.php#L134-L178) lê contador, calcula novo valor e grava UPDATE/INSERT separadamente, sem lock ou incremento SQL atômico nesse método. Requisições simultâneas podem sobrescrever o mesmo contador calculado; primeira criação concorrente pode colidir. O limite geral API tem implementação distinta com incremento SQL [REST_Controller L450–477](../../application/libraries/REST_Controller.php#L450-L477). Ausência de tabela desabilita limite de login; configuração de proxy também influencia IP percebido. Não afirmar possibilidade prática de contornar proteção em produção sem validar concorrência e controles externos.

Teste limitado de concorrência em MySQL local com relógio e credenciais fictícios; verificar número de falhas contabilizado, bloqueio correto, ausência de erro inesperado, sucesso que não limpa contador de IP. Não testar contra domínio público.

## ACH-015 — Reserva concorrente de e-mails e falha durante envio

**Prioridade média/alta conforme volume e natureza das mensagens — janela de corrida comprovada na fonte.** [MY_Email L132–169](../../application/libraries/MY_Email.php#L132-L169): seleciona todos pending, marca todas linhas pending como sending, envia lista lida anteriormente. Dois workers podem ler a mesma lista e enviar ambas; inserção entre SELECT e UPDATE pode ser marcada sending sem estar na lista. [retry L178–189](../../application/libraries/MY_Email.php#L178-L189) retorna failed/sending antigo de 5 min a pending; se o envio remoto ocorreu mas o registro final falhou, retry pode duplicar. Não afirmar entrega exatamente uma vez, nem que dois workers estejam ativos.

Validar com transporte fake e concorrência controlada, interrupções entre reserva, envio e confirmação, inserção durante reserva e retry. Para MapOS 7: reserva por item com lease/identidade de worker, estados explícitos, retry com política de idempotência e registro de resultado ambíguo. E-mail externo não permite prometer exactly-once sem cooperação do provedor.

## ACH-016 — Arquivo e metadados podem ficar dessincronizados

**Prioridade média — falhas de consistência condicionais.** [Arquivos L121–149](../../application/controllers/Arquivos.php#L121-L149) grava upload antes do INSERT; se INSERT não salva, não há limpeza explícita nesse caminho. [L200–209](../../application/controllers/Arquivos.php#L200-L209) exclui linha antes do unlink e não verifica retorno de unlink. Resultado possível: arquivo órfão e sucesso informado apesar de falha de remoção física. Não comprova acesso público ou perda de documentos de outras OS.

Testar falha controlada do banco e do filesystem em diretório descartável; verificar compensação, relatórios de inconsistência, retenção e limpeza segura. Não executar limpeza de storage real. Auditar anexos e imagens por caminho, sem generalizar.

## ACH-017 — Sessão web do cliente não possui a mesma revalidação do painel

**Prioridade alta — diferença de proteção observada, efeito de revogação ainda a confirmar.** [Mine::clienteLogado L862–869](../../application/controllers/Mine.php#L862-L869) verifica existência de sessão, conectado e cliente_id, retornando ID. [login L259–271](../../application/controllers/Mine.php#L259-L271) não captura versão de credencial. [Conecte_model L174–190](../../application/models/Conecte_model.php#L174-L190) incrementa token_versao API ao trocar senha, mas não encerra outras sessões web nesse método. Já [MY_Controller L41–87](../../application/core/MY_Controller.php#L41-L87) revalida versão/conta do operador. Não confundir titularidade de recursos com revogação de sessão. Investigar demais guardas de cada ação.

Teste com cliente fictício em dois navegadores, trocar senha/recuperar senha por um, verificar que a sessão anterior recebe o comportamento definido; testar conta excluída e novo login. MapOS 7 deve especificar revogação coerente entre painel, portal autenticado e API; decidir se sessão atual permanece.

## ACH-018 — Configuração administrativa sem garantia explícita de atualização integral

**Prioridade média, alta para configurações de segurança/estoque — falhas parciais e concorrência a verificar.** [Mapos::gravarEnv L747–752](../../application/controllers/Mapos.php#L747-L752) lê e reescreve arquivo sem lock/troca atômica explícita; [Mapos_model::saveConfiguracao L523–545](../../application/models/Mapos_model.php#L523-L545) executa consulta e UPDATE/INSERT por chave sem transação própria ou conferência de cada resultado. Abas podem gravar valores independentes; não inferir que toda aba mistura banco/env. Duas alterações concorrentes podem se sobrescrever; falha parcial pode deixar configuração inconsistente ou sucesso indevido. Confirmar tratamento do driver em erro e modo de implantação. Não alterar env/DB real.

**Complemento ACH-006:** [configuracaoCampos L90–93](../../application/helpers/configuracoes_helper.php#L90-L93), [Mapos::configurar L717–729](../../application/controllers/Mapos.php#L717-L729) e saveConfiguracao mostram que alteração control_estoque é admitida por formulário cSistema sem conciliação específica nesses métodos. Aumenta força do achado anterior; validar efeitos de outros hooks/runtime e histórico de movimentos antes de correção.


## ACH-019 — Receitas do MEI com critérios de desconto divergentes

**Prioridade alta — divergência de cálculo confirmada estaticamente; incidência e política fiscal pendentes.** [Rápido L491–504](../../application/models/Relatorios_model.php#L491-L504) usa valor − desconto para descrições Fatura de OS/Venda; [custom L544–560](../../application/models/Relatorios_model.php#L544-L560) usa valor. Ambos devolvem totalMes dessas classes, indústria zero. Mesma população sintética de recebimento de OS valor=100, desconto=20, valor_desconto=80, baixado=1, tipo receita, vencimento no período: rápido deriva R$80 e custom R$100. [Trifase_financeiro_model L654–658](../../application/models/Trifase_financeiro_model.php#L654-L658) grava descrição e desconto em reais compatíveis; confirmar fixture admitida e mesma janela SQL em MySQL.

Adicionalmente totalOutros não compõe totalMes, todas as OS classificadas como serviços, NF/indústria recebem zero, período por vencimento. Não inferir obrigação fiscal ou erro fiscal apenas do código. Testar mês idêntico, desconto fixo/zero, receita manual, OS com peça, devolução e pagamento fora de vencimento; conferir PDF/DOCX. Definir política fiscal com responsável, não eleger um dos modos por aparência. MapOS 7: classificação explícita, regra temporal e fórmula única rastreável ao ledger.

## ACH-020 — UNION do SKU pode eliminar linhas comerciais distintas

**Prioridade alta — perda de multiplicidade dedutível do SQL, reprodução pelo fluxo normal pendente.** [skuRapid L198–216](../../application/models/Relatorios_model.php#L198-L216) e [skuCustom L224–245](../../application/models/Relatorios_model.php#L224-L245) usam UNION distinto, sem identidade da linha. Projetam cliente/produto/quantidade/documento/data/preço/origem. [Schema produtos_os](banco/CADASTROS_OS.md#produtos_os) tem PK idProdutos_os e não impõe unicidade de par OS/produto. [Os::adicionarItem L1403–1458](../../application/controllers/Os.php#L1403-L1458) faz INSERT de linha e captura insert_id, não agrega linhas iguais no caminho examinado.

Fixture: duas linhas da mesma OS com produto, quantidade 1, preço 100 e demais atributos projetados iguais; IDs diferentes. UNION retorna uma tupla, soma projetada R$100 em vez de R$200. Origem diferencia OS e venda, portanto não é conflito entre IDs de documentos de origens distintas. Validar duas inserções normais em OS editável com estoque suficiente, IDs persistidos, SQL/retorno model, PDF/XLSX rápido e custom; controles: outra OS, outra quantidade/preço. Se o objetivo for agregar, somar quantidades/subtotais por dimensão; UNION distinto não é agregação comercial. Não afirmar alteração de estoque ou faturamento.

## ACH-021 — Ordem de Tipo Desconto e Valor Com Desc. invertida na exportação financeira

**Prioridade alta — incompatibilidade posicional comprovada no código e biblioteca lockada, artefato real ainda não gerado.** [Rápido L664–701](../../application/controllers/Relatorios.php#L664-L701) e [custom L736–772](../../application/controllers/Relatorios.php#L736-L772) montam a linha valor_desconto (E) seguido de tipo_desconto (F), mas cabeçalho E=Tipo Desconto/string e F=Valor Com Desc./price. [planilhaCelulasSeguras L193–203](../../application/helpers/relatorios_helper.php#L193-L203) usa array_map e mantém ordem. [composer.lock L864–887](../../composer.lock#L864-L887) fixa mk-j/php_xlsxwriter 0.38, SHA 00579529fea072851789505b2dec0d14cdfffe60. [writeSheetRow L270–278](https://github.com/mk-j/PHP_XLSXWriter/blob/00579529fea072851789505b2dec0d14cdfffe60/xlsxwriter.class.php#L270-L278) itera valores em ordem e usa tipo por posição, não por chave associativa.

Fixture: lançamento válido valor=100, desconto=20, valor_desconto=80, tipo_desconto=real. Oráculo E2=real como texto e F2=80 numérico. Expressão atual envia E2=80 e F2=real; representação/conversão efetiva depende de writeCell. Gerar ambos os XLSX em lab, inspecionar XML e leitor, comparar com PDF. Usar controle com outro desconto e sem desconto; verificar todos os cabeçalhos e tipos. Não confundir segurança de fórmula com ordem da coluna.

## ACH-022 — Preço total SKU não utiliza subtotal líquido da linha

**Prioridade média/alta conforme significado de negócio — divergência de métrica estática; requisito a decidir.** [SKU L198–216](../../application/models/Relatorios_model.php#L198-L216) e [L224–239](../../application/models/Relatorios_model.php#L224-L239) calculam preco × quantidade. [osItemDoFormulario L390–406](../../application/helpers/os_helper.php#L390-L406) calcula subTotal com desconto individual. [PDF SKU L9–29](../../application/views/relatorios/imprimir/imprimirSKU.php#L9-L29) rotula Preço total, não bruto/líquido. Exemplo quantidade 2, preço 100, desconto 20 reais: SKU 200, subtotal 180. Pode ser intencional relatório de preço bruto; não chamar de receita líquida. Validar por inserção normal com desconto e sem desconto, comparar SKU, OS e faturamento. Definir métrica e rótulo para MapOS 7, distinguir desconto global da linha. Não propor patch sem decisão.

## ACH-023 — Política de visualização de valores diverge entre relatórios OS e SKU

**Prioridade alta para revisão de autorização, violação de política não comprovada.** [permissions_map L282–290](../../application/config/permissions_map.php#L282-L290) e [controller SKU L223–244](../../application/controllers/Relatorios.php#L223-L244), [custom L286–292](../../application/controllers/Relatorios.php#L286-L292) exigem rVenda+rOs; relatório OS exige rOs+vLancamento ([L387–405](../../application/controllers/Relatorios.php#L387-L405), [L512–519](../../application/controllers/Relatorios.php#L512-L519)). SKU inclui preço unitário/total, cliente e ID OS. A diferença existe na fonte, mas rVenda+rOs pode ser autorização comercial deliberada; não equiparar ausência de vLancamento a acesso indevido sem regra de produto.

Validar matriz com operador sintético rVenda+rOs sem vLancamento e perfil controle com vLancamento; URL direta, PDF e XLSX, confirmar regras de criação dos grupos e autorização efetiva. Se perfil for destinado a operar sem valores comerciais, confirmar exposição e especificar contrato por campo, inclusive serviços e vendas. Separar vCustoInterno de preços comerciais.

## ACH-024 — Busca rápida e completa aplicam critérios diferentes aos preços

**Prioridade alta para revisão de autorização por campo — divergência de implementação comprovada, política de acesso a confirmar.** [Mapos::buscaRapida L423–436](../../application/controllers/Mapos.php#L423-L436) inclui preço de produto/serviço somente com vLancamento. [Mapos::pesquisar L370–393](../../application/controllers/Mapos.php#L370-L393) filtra grupos por vProduto/vServico, mas não transmite guarda financeira própria; [view pesquisa L49–78](../../application/views/mapos/pesquisa.php#L49-L78) renderiza preço de venda/serviço incondicionalmente dentro do grupo permitido. [BuscaGlobalTest L59–110](../../tests/Unit/BuscaGlobalTest.php#L59-L110) verifica detalhe vazio para serviço sem permissão financeira na busca rápida, não paridade com busca completa.

Fixture: operador sintético com vProduto/vServico e sem vLancamento, catálogo com preços distintos e conhecidos; consultar Ctrl+K e busca completa e abrir detalhes/listagem autorizados. Controle positivo com vLancamento; negativo sem vProduto/vServico. Verificar HTML/JSON e matriz de intenção. Se preço comercial é permitido para quem vê catálogo, a busca rápida pode estar restritiva demais; se não, a completa pode expor dados indevidos. Não confundir preço de venda com custo interno. [Mapos_model L115–174](../../application/models/Mapos_model.php#L115-L174) consulta todos os grupos antes de filtrar, inclusive negados; não prova exposição na resposta. Para MapOS 7, autorização antes da consulta e projeção coerente por campo.

## ACH-025 — Dashboard API retorna contagens globais fora das guardas de módulos

**Prioridade média/alta para revisão de metadados e isolamento de permissões.** [ApiController::index_get L17–43](../../application/controllers/api/v1/ApiController.php#L17-L43) exige logged_user, mas inclui countOs/clientes/produtos/servicos/garantias/vendas antes de verificar capacidades. [Mapos_model::count L209–212](../../application/models/Mapos_model.php#L209-L212) usa count_all. [ApiPainelPermissoesTest L140–142](../../tests/Unit/ApiPainelPermissoesTest.php#L140-L142) cobre ausência de listas de OS e negação de calendário sem vOs, não ausência de contagens. Outro acoplamento: estoqueBaixo depende tanto de vOs quanto de vProduto; perfil exclusivo de estoque pode não receber lista.

Validar API habilitada em lab, token sintético válido e perfil sem módulos, perfil apenas vProduto, perfil vOs e perfil completo; comparar chaves e contagens após mudanças nas fixtures, verificar política de metadados agregados. Não afirmar que contagens sejam segredo por definição nem acesso a registros individuais. Se política é negar informação de módulos não autorizados, tornar contrato explícito e aplicar a cada métrica. Nenhuma chamada a produção.

## ACH-026 — Agenda e listagem de OS calculam totais legados por expressões diferentes

**Prioridade alta para coerência comercial; divergência aritmética dedutível da fonte, frequência real e comportamento histórico pendentes.** [Mapos_model::calendario L309–324](../../application/models/Mapos_model.php#L309-L324) usa preço×quantidade para produto/serviço, salvo desconto positivo de linha quando ambas as tabelas possuem coluna desconto. [Os_model::listar L114–146](../../application/models/Os_model.php#L114-L146) usa SUM(produtos_os.subTotal) para produto e COALESCE(NULLIF(servicos_os.preco,0),servicos.preco,0) × COALESCE(NULLIF(servicos_os.quantidade,0),1) para serviço sem desconto. [painelEventoDaOs L153–157](../../application/helpers/painel_helper.php#L153-L157) e listagem usam valor_desconto positivo ou soma.

Fixture histórica sintética: OS sem desconto global, serviço cadastrado R$100, linha servicos_os.preco=0, quantidade=1, desconto=0. Agenda deriva R$0, listagem R$100. Se preço/quantidade nulos, diferença possível pelo fallback. Produto com subtotal divergente de preço×quantidade também pode divergir; não presumir que inconsistência seja criada por escritor normal. Testar registros legados admitidos no schema, novos registros pelo fluxo normal, preço de catálogo alterado, desconto por item/global, controles sem fallback; comparar detalhe, agenda, listagem, relatório e API, sem modificar dados reais. Definir se zero significa gratuito ou ausente por época/origem; não corrigir com fallback que reprecifique orçamento aprovado. Para MapOS 7, snapshot de preço, quantidade e líquido com semântica explícita de NULL/zero e métrica única.

## ACH-027 — PIX de compra usa o total de uma OS com o ID da venda

**Prioridade alta — chamada ao domínio errado comprovada na fonte; payload real e incidência pendentes.** [ClientComprasController L55–81](../../application/controllers/api/v1/client/ClientComprasController.php#L55-L81) verifica posse da venda, mas chama os_model->getQrCode(vendaId, pixKey, emitente). [Os_model L560–601](../../application/models/Os_model.php#L560-L601) calcula valorTotalOS(id) e descreve OS; [Vendas_model L274–315](../../application/models/Vendas_model.php#L274-L315) tem o método específico de venda. IDs são de tabelas distintas. Em fixture sintética, compra R$140 e OS de ID coincidente R$350: caminho lido usa R$350 (ou desconto dessa OS), não R$140; se não houver OS/itens, pode retornar null. A posse verificada é da venda, não da OS consultada, logo valor de OS alheia pode também aparecer indiretamente no payload. Não afirmar transferência ocorrida nem exposição de registros completos.

Oráculo: gerar QR offline com chave/emitente fictícios, sem pagamento nem gateway; comparar valor e tipo do documento decodificados com venda própria, usar OS coincidente do mesmo cliente e de cliente distinto e caso sem OS; conferir total com desconto e zero. Controle: método de venda e endpoint OS próprio. Nenhuma chamada à produção. MapOS 7: identidade de documento tipada, autorização e cálculo vinculados ao mesmo recurso.

## ACH-028 — Atribuição automática de OS do cliente considera histórico, não elegibilidade atual

**Prioridade alta operacional — critério de seleção observado, política e execução pendentes.** [ClientOsController L152–180](../../application/controllers/api/v1/client/ClientOsController.php#L152-L180) seleciona usuarios_id com menor COUNT(*) de OS em todo o histórico, sem JOIN/WHERE de usuário ativo, expiração, grupo, capacidade técnica ou status das OS. Só no caso sem histórico consulta primeiro usuario situacao=1; não ordena desempate. Usuário ativo com zero OS não aparece no agrupamento quando há histórico. [Conecte_model L19–31](../../application/models/Conecte_model.php#L19-L31) insere o registro com responsável escolhido. Exemplo: técnico desativado com uma OS histórica, técnico ativo com três e outro ativo com zero; seleção pelo SQL é do desativado, se as relações persistirem. Não presumir que histórico de usuário desativado possa existir em toda instalação sem verificar o fluxo de desativação.

Teste: desativação legítima preservando OS histórica em lab, POST cliente autenticado com campos válidos; verificar atribuição, visibilidade na fila, ausência de elegíveis, desempate, técnico novo sem OS, usuário expirado e histórico encerrado. Se ninguém elegível, erro controlado sem nova OS ou auditoria falsa; definir se fila sem atribuição é admissível. Não inventar política de distribuição. MapOS 7: selecionar elegíveis antes de balancear carga atual, preservar histórico e registrar atribuição.

## ACH-029 — Edição de cliente por API não recalcula pessoa_fisica ao alterar documento

**Prioridade média/alta para consistência cadastral — omissão comprovada estaticamente.** [ClientesController API POST L92–114](../../application/controllers/api/v1/ClientesController.php#L92-L114) define pessoa_fisica conforme comprimento do documento normalizado; [PUT L140–168](../../application/controllers/api/v1/ClientesController.php#L140-L168) valida documento se informado, grava documento, mas não pessoa_fisica. [Clientes_model::edit L97–113](../../application/models/Clientes_model.php#L97-L113) grava array recebido; [helper web L26–49](../../application/helpers/clientes_helper.php#L26-L49) recalcula classificação em criação e edição. Em fixture que inicia CPF válido com pessoa_fisica=1 e muda por PUT para CNPJ válido, classificação permanece 1 se não houver outra regra no banco. Verificar triggers/migrations e efeitos consumidores antes de afirmar falha fiscal ou cobrança.

Teste: documento sintético válido, payload PUT completo e autorizado, controle CPF→CPF e CPF→CNPJ/CNPJ→CPF; conferir persistência e exibição, comparar edição web, rejeição de documento inválido com estado intacto. Não usar documento real. Definir regra de classificação, centralizar comando compartilhado.

## ACH-030 — Access token do operador não revalida expiração administrativa da conta

**Prioridade alta — diferença de guardas comprovada na fonte; comportamento HTTP e política de revogação pendentes.** [login L280–295](../../application/controllers/api/v1/UsuariosController.php#L280-L295) e [refresh L369–403](../../application/controllers/api/v1/UsuariosController.php#L369-L403) verificam dataExpiracao via chk_date. [REST_Controller::logged_user L2314–2335](../../application/libraries/REST_Controller.php#L2314-L2335) verifica existência, situacao, versão e família, mas não dataExpiracao. [Usuarios_model::getById L134–141](../../application/models/Usuarios_model.php#L134-L141) consulta por ID sem condição de expiração e seleciona dataExpiracao na constante de campos. [Mapos_model::estadoDaSessao L88–112](../../application/models/Mapos_model.php#L88-L112) calcula expiração para sessão web. Portanto exp JWT e expiração da conta são controles distintos. Um token ainda vigente pode continuar aceito quando a data administrativa passa, se versão/família/situação permanecerem válidas; refresh posterior recusa e revoga. Não confundir com possibilidade de forjar token.

Teste em lab: operador não administrador, grupo ativo e capacidade de leitura válida, token emitido legitimamente antes da expiração; controlar relógio/data da conta sem alterar versão/família, comparar web, endpoint API de leitura, login e refresh antes/depois; confirmar ausência de mutações pós-expiração; controle token vencido e conta desativada. Verificar edição administrativa legítima e expiração natural separadamente. Não testar credenciais reais. MapOS 7: contrato de validade do principal único, independente do canal; definir prazo e revogação explícitos.

## Critérios de encerramento

Cada achado recebe evidência de reprodução ou refutação, impacto real, decisão de produto e, quando autorizado, regressão focal. Não transformar achados em autorização de patch. Revisar outros pontos anotados nos contratos (chaves derivadas de devolução, regularização de orçamento, relações lógicas, consumidores de legado). Não repetir leitura ou testes sem objetivo. Nenhum agente Hermes foi acionado nesta etapa.
