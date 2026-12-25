<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Bloco 3 da abertura da OS: Recepção do equipamento (dados da unidade física e da entrada). Número de série e selo pertencem à unidade
 * recebida, não ao cadastro geral. Ordem: selo, série, (IMEI só onde existe), itens recebidos, estado na entrada, defeito relatado.
 * Com a identificação do equipamento desligada, só o defeito relatado aparece.
 *
 * @var bool $comIdentificacaoNovaOs
 */
$entradaRecepcao = $entradaEquipamentoNovaOs ?? [];
$valorRecepcao = static fn (string $campo): string => is_string($entradaRecepcao[$campo] ?? null) ? $entradaRecepcao[$campo] : '';
$comIdent = ! empty($comIdentificacaoNovaOs);
$escolhaRecepcao = ($modoEquipamentoNovaOs ?? 'novo') === 'existente' ? 'unidade' : (($modoEquipamentoNovaOs ?? 'novo') === '' ? 'depois' : ((string) ($entradaRecepcao['origem_cadastro'] ?? '') === 'novo' ? 'novo' : 'cadastrado'));
?>
<section class="<?= e($caixa) ?>" aria-labelledby="secao-recepcao">
    <h2 id="secao-recepcao" class="text-heading-sm text-text">Recepção do equipamento</h2>
    <?php if ($comIdent) { ?>
        <p class="mt-2 text-caption text-muted">Dados desta entrega: ficam na unidade física recebida e no histórico do atendimento, e não no cadastro geral do equipamento.</p>
        <input type="hidden" name="equipamento_operacao" value="<?= e($valorRecepcao('operacao') !== '' ? $valorRecepcao('operacao') : bin2hex(random_bytes(16))) ?>">
        <div class="<?= e($grade) ?>">
            <fieldset class="contents" data-ident-ativo="cadastrado novo" <?= e(in_array($escolhaRecepcao, ['cadastrado', 'novo'], true) ? '' : 'hidden') ?>>
                <?= component('input', ['name' => 'equipamento_selo', 'id' => 'recepcao-selo', 'label' => 'Número do selo de garantia', 'value' => $valorRecepcao('selo'), 'help' => 'Opcional na entrada. Preencha depois, quando o selo for colocado; isso não altera o prazo da garantia.', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                <?= component('input', ['name' => 'equipamento_serie', 'id' => 'recepcao-serie', 'label' => 'Número de série', 'value' => $valorRecepcao('serie'), 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            </fieldset>
            <fieldset class="min-w-0 border-0 p-0 sm:col-span-2" data-ident-imei hidden disabled>
                <?= component('input', ['name' => 'equipamento_imei', 'id' => 'recepcao-imei', 'label' => 'IMEI', 'value' => $valorRecepcao('imei'), 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            </fieldset>
            <fieldset class="contents" data-ident-ativo="cadastrado novo unidade" data-ident-requer="unidade" <?= e($escolhaRecepcao === 'depois' ? 'hidden disabled' : '') ?>>
                <legend class="sr-only">Dados desta entrada</legend>
                <?= component('textarea', ['name' => 'equipamento_itens', 'id' => 'recepcao-itens', 'label' => 'Itens recebidos', 'value' => $valorRecepcao('itens_recebidos'), 'help' => 'Opcional. Acessórios entregues junto com o equipamento neste atendimento.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
                <?= component('textarea', ['name' => 'equipamento_estado', 'id' => 'recepcao-estado', 'label' => 'Estado na entrada', 'value' => $valorRecepcao('estado_entrada'), 'help' => 'Opcional. Condição em que o equipamento chegou.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
            </fieldset>
            <div class="sm:col-span-2"><?= component('textarea', $texto('defeito', 'Defeito relatado pelo cliente', 'Somente o problema informado pelo cliente na entrega. Diagnóstico e anotações técnicas ficam em Análise técnica.')) ?></div>
        </div>
    <?php } else { ?>
        <div class="<?= e($grade) ?>">
            <div class="sm:col-span-2"><?= component('textarea', $texto('defeito', 'Defeito relatado pelo cliente', 'Somente o problema informado pelo cliente na entrega.')) ?></div>
        </div>
    <?php } ?>
</section>
