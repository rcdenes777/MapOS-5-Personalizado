<?php
/**
 * Entrega e situação financeira na impressão A4.
 * Somente total, pago, saldo e situação — sem custos, margens ou notas internas.
 *
 * @var bool        $mostrarEntrega
 * @var object|null $entregaImpressao
 * @var array|null  $financeiroImpressao
 */
$mostrarEntrega = $mostrarEntrega ?? false;
$entregaImpressao = $entregaImpressao ?? null;
$financeiroImpressao = $financeiroImpressao ?? null;
?>
<?php if ($mostrarEntrega || $financeiroImpressao !== null) { ?>
    <?php if ($mostrarEntrega) { ?>
        <div class="doc-subtitulo">ENTREGA</div>
        <div class="doc-dados">
            <div>
                <span><b>Entregue em:</b> <?= e($entregaImpressao !== null ? date('d/m/Y', strtotime($entregaImpressao->entregue_em)) : 'Não registrada') ?></span>
            </div>
        </div>
    <?php } ?>
    <?php if ($financeiroImpressao !== null) {
        require_once APPPATH . 'helpers/trifase_financeiro_helper.php';
        $linhasFinanceiras = trifaseFinanceiroLinhasCliente($financeiroImpressao);
        ?>
        <div class="doc-subtitulo">SITUAÇÃO FINANCEIRA</div>
        <table class="doc-tabela">
            <thead>
                <tr>
                    <?php foreach (array_keys($linhasFinanceiras) as $rotulo) { ?>
                        <th class="text-center"><?= e(mb_strtoupper($rotulo, 'UTF-8')) ?></th>
                    <?php } ?>
                    <th class="text-center">SITUAÇÃO</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php foreach ($linhasFinanceiras as $centavos) { ?>
                        <td class="text-center"><?= e(dinheiro($centavos / 100)) ?></td>
                    <?php } ?>
                    <td class="text-center"><?= e($financeiroImpressao['situacao']) ?></td>
                </tr>
            </tbody>
        </table>
    <?php } ?>
<?php } ?>
