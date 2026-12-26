<?php
if (! ($administracaoFinanceira ?? false)) {
    return;
}
$opcoesForma = $opcoesCorrecaoForma ?? [];
$formas = ['Pix', 'Dinheiro', 'Cartão de Crédito', 'Cartão de Débito', 'Transferência'];
$formasFinanceiras = array_combine($formas, $formas);
$saldo = (int) $financeiroResumo['saldo_c'];
foreach (['conceder_desconto' => ['concederDesconto', 'Conceder desconto'], 'corrigir_forma' => ['corrigirFormaPagamento', 'Corrigir forma de pagamento']] as $rota => [$permissao, $titulo]) {
    if (! $permite($permissao)) {
        continue;
    }
    $desconto = $rota === 'conceder_desconto';
    $form = 'trifase-' . $rota;
    $modal = 'confirmar-' . $form;
    $bloqueio = $cancelada ? 'A OS está cancelada.' : (! $cobrancaOperacoes ? 'Operação indisponível.' : ($cancelado > 0 ? 'A cobrança está cancelada.' : ($desconto ? ($saldo <= 0 ? 'Não há saldo a receber.' : '') : ($opcoesForma === [] ? 'Não há recebimento elegível para correção.' : ''))));
    $efeito = $desconto ? 'Reduz o valor devido e o saldo. Não altera o orçamento aprovado nem movimenta dinheiro.' : 'Muda somente a forma do recebimento. O valor, a data e o saldo não mudam.';
    ?>
    <section class="rounded-card border border-border bg-surface p-4">
        <h2 class="mb-3 text-heading-sm text-text"><?= e($titulo) ?></h2>
        <p class="mb-3 text-caption text-muted"><?= e($efeito) ?></p>
        <?php if ($bloqueio !== '') { ?>
            <p class="mb-3 text-caption text-muted"><?= e($bloqueio) ?></p>
            <?= component('button', ['label' => $titulo, 'variant' => 'outline', 'disabled' => true]) ?>
        <?php } else { ?>
            <form id="<?= e($form) ?>" method="post" action="<?= e(site_url('trifase_financeiro/' . $rota . '/' . $id)) ?>" class="grid gap-3 sm:grid-cols-2">
                <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>">
                <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <input type="hidden" name="historico_conferido" value="<?= e($historicoRevisao ?? 0) ?>">
                <?php if ($desconto) { ?>
                    <input type="hidden" name="saldo_conferido" value="<?= e(number_format($saldo / 100, 2, '.', '')) ?>">
                    <?= component('input', ['name' => 'valor', 'id' => 'trifase-desconto-valor', 'label' => 'Valor do desconto', 'help' => 'Até o saldo a receber: ' . dinheiro($saldo / 100), 'required' => true, 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 12]]) ?>
                <?php } else { ?>
                    <?= component('select', ['name' => 'recebimento', 'id' => 'trifase-forma-recebimento', 'label' => 'Recebimento', 'options' => $opcoesForma, 'required' => true]) ?>
                    <?= component('select', ['name' => 'forma', 'id' => 'trifase-forma-nova', 'label' => 'Forma correta', 'options' => $formasFinanceiras, 'placeholder' => 'Escolha uma opção', 'required' => true]) ?>
                <?php } ?>
                <div class="sm:col-span-2"><?= component('button', ['label' => $titulo, 'variant' => 'outline', 'type' => 'submit', 'disabled' => true, 'attrs' => ['data-modal-abrir' => $modal, 'data-modal-validar-formulario' => $form]]) ?></div>
            </form>
            <?= component('modal-confirm', ['id' => $modal, 'title' => $titulo . '?', 'message' => $efeito, 'confirm_label' => $desconto ? 'Confirmar desconto' : 'Confirmar correção', 'digitar' => ['formulario' => $form, 'os' => $id, 'operacao' => $titulo]]) ?>
        <?php } ?>
    </section>
<?php } ?>
