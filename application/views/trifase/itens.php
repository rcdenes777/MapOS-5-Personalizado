<?php
/** Lista e totais recalculados pelo servidor após operações nativas. */
$verFinanceiro = $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento');
$pecasLista = $tipoLista === 'produto';
$itensDaLista = $pecasLista ? $produtos : $servicos;
$tipo = $pecasLista ? 'Peça' : 'Serviço';
?>
                <?php if ($itensDaLista === []) { ?>
                    <?= component('empty-state', ['title' => $pecasLista ? 'Nenhuma peça nesta OS' : 'Nenhum serviço nesta OS', 'message' => $pecasLista ? 'As peças adicionadas aparecerão aqui.' : 'Os serviços adicionados aparecerão aqui.', 'icon' => 'package', 'class' => 'border-0']) ?>
                <?php } else { ?>
                    <ul class="trifase-os-itens" aria-label="<?= e($pecasLista ? 'Peças da OS' : 'Serviços da OS') ?>">
                        <?php foreach ($itensDaLista as $item) { ?>
                                <li>
                                    <span class="trifase-os-item-nome"><?= e($tipo === 'Peça' ? $item->descricao : $item->nome) ?></span>
                                    <span class="trifase-os-item-valores"><?= e('Qtd. ' . str_replace('.', ',', (string) (0 + $item->quantidade))) ?></span>
                                    <?php if ($pode['editar']) {
                                        $idLinha = (int) ($pecasLista ? $item->idProdutos_os : $item->idServicos_os);
                                        $nomeLinha = $pecasLista ? $item->descricao : $item->nome;
                                        $idForm = 'alterar-' . ($pecasLista ? 'produto' : 'servico') . '-' . $idLinha;
                                        $verValoresItem = $pode['ver_financeiro'] ?? $verFinanceiro; ?>
                                        <?= component('button', ['label' => 'Alterar ' . $nomeLinha, 'icon' => 'pencil', 'icon_only' => true, 'variant' => 'ghost', 'attrs' => ['data-ref-abrir' => $idForm, 'aria-expanded' => 'false', 'aria-controls' => $idForm]]) ?>
                                        <?= component('button', ['label' => 'Remover ' . ($tipo === 'Peça' ? $item->descricao : $item->nome), 'icon' => 'trash-2', 'icon_only' => true, 'variant' => 'ghost', 'attrs' => ['data-modal-abrir' => $tipo === 'Peça' ? 'excluir-produto' : 'excluir-servico', 'data-valor-id' => (string) ($tipo === 'Peça' ? $item->idProdutos_os : $item->idServicos_os), 'data-valor-nome' => $tipo === 'Peça' ? $item->descricao : $item->nome]]) ?>
                                                                            <form id="<?= e($idForm) ?>" class="os-ref-local" method="post" action="<?= e(site_url($pecasLista ? 'os/alterarProduto' : 'os/alterarServico')) ?>" novalidate hidden data-os-acao="alteraritem">
                                            <input type="hidden" name="idOs" value="<?= e((int) $os->idOs) ?>">
                                            <input type="hidden" name="idItem" value="<?= e($idLinha) ?>">
                                            <input type="hidden" name="base_item" value="<?= e(osBaseDoItem($item)) ?>">
                                            <?= component('input', ['name' => 'quantidade', 'id' => $idForm . '-quantidade', 'label' => 'Quantidade', 'type' => 'number', 'value' => (string) (0 + $item->quantidade), 'required' => true, 'attrs' => [
                                                'min' => $pecasLista ? '1' : '0', 'step' => $pecasLista ? '1' : 'any', 'inputmode' => $pecasLista ? 'numeric' : 'decimal',
                                                'data-msg-vazio' => 'Informe a quantidade.', 'data-msg-invalido' => $pecasLista ? 'Informe um número inteiro maior que zero.' : 'Informe uma quantidade maior que zero.',
                                            ]]) ?>
                                            <?php if ($verValoresItem) { ?>
                                                <?= component('input', ['name' => 'preco', 'id' => $idForm . '-preco', 'label' => 'Valor unitário (R$)', 'required' => true, 'value' => number_format((float) $item->preco, 2, ',', '.'), 'attrs' => ['inputmode' => 'numeric', 'data-mascara' => 'dinheiro', 'data-msg-vazio' => 'Informe o valor.']]) ?>
                                            <?php } ?>
                                            <div class="os-ref-acoes">
                                                <button type="button" class="os-ref-botao" data-ref-cancelar="<?= e($idForm) ?>">Cancelar</button>
                                                <?= component('button', ['label' => 'Salvar', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
                                            </div>
                                        </form>
                                    <?php } ?>
                                </li>
                        <?php } ?>
                    </ul>
                    <?php if ($verFinanceiro) { ?>
                        <dl class="trifase-os-totais">
                            <div><dt><?= e($pecasLista ? 'Subtotal das peças' : 'Subtotal dos serviços') ?></dt><dd><?= e(dinheiro($totais[$pecasLista ? 'produtos' : 'servicos'])) ?></dd></div>
                        </dl>
                    <?php } ?>
                <?php } ?>
