<?php
/**
 * Situação financeira da OS na área do cliente.
 * Somente total cobrado, pago, saldo e situação — sem custos ou margens.
 *
 * @var array{total_c:int,pago_c:int,saldo_c:int,situacao:string,situacao_variant:string}|null $financeiro
 */
if (($financeiro ?? null) === null) {
    return;
}
require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
?>
<section class="rounded-card border border-border bg-surface p-4" aria-labelledby="secao-pagamento">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="secao-pagamento" class="text-heading-sm text-text">Pagamento</h2>
        <?= component('pill-status', ['label' => $financeiro['situacao'], 'variant' => $financeiro['situacao_variant']]) ?>
    </div>
    <dl class="mt-3 grid gap-3 sm:grid-cols-3">
        <?php foreach (trifaseFinanceiroLinhasCliente($financeiro) as $rotulo => $centavos) { ?>
            <div>
                <dt class="text-caption text-muted"><?= e($rotulo) ?></dt>
                <dd class="text-heading-sm text-text"><?= e(dinheiro($centavos / 100)) ?></dd>
            </div>
        <?php } ?>
    </dl>
</section>
