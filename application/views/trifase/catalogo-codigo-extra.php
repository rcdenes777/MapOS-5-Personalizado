<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Uma linha de "outro código": classificação (opcional) e o código. Serve ao que o servidor devolve após um erro e ao <template> do botão
 * "+ Adicionar outro código" (com o marcador __i__, trocado por um número único).
 *
 * @var string $indiceExtra  número da linha ou __i__
 * @var string $tipoExtra
 * @var string $valorExtra
 */
$indiceExtra = $indiceExtra ?? '__i__';
$prefixoExtra = $prefixoExtra ?? '';  // '' no cadastro geral; equipamento_ na OS
$opcoesExtra = array_diff_key(trifaseCatalogoTiposCodigo(), ['principal' => 1]);
?>
<div class="grid min-w-0 items-end gap-3 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_auto]" data-codigo-extra>
    <?= component('select', ['name' => $prefixoExtra . 'codigo_extra_tipo[]', 'id' => ($idExtra ?? 'novo') . '-extra-tipo-' . $indiceExtra, 'label' => 'Classificação do código', 'selected' => ($tipoExtra ?? '') !== '' ? $tipoExtra : 'outro', 'options' => $opcoesExtra]) ?>
    <?= component('input', ['name' => $prefixoExtra . 'codigo_extra_valor[]', 'id' => ($idExtra ?? 'novo') . '-extra-valor-' . $indiceExtra, 'label' => 'Código', 'value' => $valorExtra ?? '', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
    <?= component('button', ['label' => 'Remover', 'variant' => 'ghost', 'attrs' => ['data-remover-codigo' => true]]) ?>
</div>
