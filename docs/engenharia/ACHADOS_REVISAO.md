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

## Critérios de encerramento

Cada achado recebe evidência de reprodução ou refutação, impacto real, decisão de produto e, quando autorizado, regressão focal. Não transformar achados em autorização de patch. Revisar outros pontos anotados nos contratos (chaves derivadas de devolução, regularização de orçamento, relações lógicas, consumidores de legado). Não repetir leitura ou testes sem objetivo. Nenhum agente Hermes foi acionado nesta etapa.
