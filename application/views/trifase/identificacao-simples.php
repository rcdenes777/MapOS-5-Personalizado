<?php
/**
 * Identificação do equipamento com o módulo de cadastros técnicos desligado: sem categoria, tipo configurável nem informações técnicas.
 * Mantém só os campos universais da referência (marca, código opcional, linha, revisão e variante em caso de conflito).
 * Uma só implementação para a Nova OS, a identificação de uma OS existente e a troca em garantia.
 *
 * @var string               $simplesPrefixo prefixo dos nomes ('' ou equipamento_)
 * @var string               $simplesId      base dos ids
 * @var array<string, mixed> $simplesValores o que foi digitado antes (nova tentativa após erro)
 * @var bool                 $simplesAbrirVariante
 * @var bool                 $simplesEmbutido quando a escolha de como identificar já traz modo e origem (identificacao-equipamento.php)
 */
$p = $simplesPrefixo ?? '';
$i = $simplesId ?? 'simples';
$v = is_array($simplesValores ?? null) ? $simplesValores : [];
$t = static fn (string $campo): string => is_scalar($v[$campo] ?? null) ? (string) $v[$campo] : '';
?>
<div class="grid min-w-0 gap-4 sm:grid-cols-2" data-identificacao-simples>
    <?php if (empty($simplesEmbutido)) { ?>
        <input type="hidden" name="<?= e($p . 'origem_cadastro') ?>" value="simples"><input type="hidden" name="<?= e($p . 'modo') ?>" value="novo">
    <?php } ?>
    <?= component('input', ['name' => $p . 'marca', 'id' => $i . '-marca', 'label' => 'Marca', 'value' => $t('marca'), 'required' => true, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
    <?= component('input', ['name' => $p . 'modelo', 'id' => $i . '-modelo', 'label' => 'Código ou modelo', 'value' => $t('modelo'), 'help' => 'Opcional. Sem código, o equipamento continua localizável e pode ser completado depois.', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
    <?= component('select', ['name' => $p . 'tipo', 'id' => $i . '-tipo', 'label' => 'Tipo de item', 'selected' => $t('tipo') ?: 'placa', 'options' => ['placa' => 'Placa eletrônica', 'celular' => 'Celular', 'outro' => 'Outro equipamento']]) ?>
    <?= component('input', ['name' => $p . 'linha', 'id' => $i . '-linha', 'label' => 'Linha / Família', 'value' => $t('linha'), 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
    <?= component('input', ['name' => $p . 'revisao', 'id' => $i . '-revisao', 'label' => 'Revisão', 'value' => $t('revisao'), 'help' => 'Revisões diferentes são cadastros diferentes.', 'attrs' => ['maxlength' => 40, 'autocomplete' => 'off']]) ?>
    <details class="min-w-0 rounded-card border border-border p-3 sm:col-span-2" <?= e(! empty($simplesAbrirVariante) ? 'open' : '') ?>>
        <summary class="cursor-pointer text-label-md text-text">É uma variante de um cadastro já existente?</summary>
        <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
            <?= component('input', ['name' => $p . 'variante', 'id' => $i . '-variante', 'label' => 'Diferença desta variante', 'value' => $t('variante'), 'attrs' => ['maxlength' => 100]]) ?>
            <?= component('input', ['name' => $p . 'justificativa_variante', 'id' => $i . '-justificativa', 'label' => 'Justificativa da variante', 'value' => $t('justificativa_variante'), 'attrs' => ['maxlength' => 2000]]) ?>
        </div>
    </details>
</div>
