<?php
/**
 * Dados técnicos opcionais da referência. Usado na ficha, no cadastro e nos formulários de OS.
 * Variáveis: $prefixoCampos (nome do campo), $idCampos, $valoresCampos, $opcoesCampos, $abertoCampos,
 *            $mostrarTipoCodigo (pergunta o que é o código digitado), $mostrarVariante.
 */
$p = $prefixoCampos ?? '';
$i = $idCampos ?? 'cat';
$v = static fn (string $campo): string => is_string($valoresCampos[$campo] ?? null) ? $valoresCampos[$campo] : '';
$opcoes = $opcoesCampos ?? trifaseCatalogoOpcoes($this->db ?? null);
$vazio = ['' => 'Não informado'];
?>
<details class="min-w-0 rounded-card border border-border p-3" data-catalogo-campos <?= e(($abertoCampos ?? false) ? 'open' : '') ?>>
    <summary class="cursor-pointer text-label-md text-text">Dados técnicos opcionais</summary>
    <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
        <?php if ($mostrarTipoCodigo ?? false) { ?>
            <?= component('select', ['name' => $p . 'codigo_tipo', 'id' => $i . '-codigo-tipo', 'label' => 'O código acima é', 'selected' => $v('codigo_tipo'), 'options' => $vazio + array_diff_key(trifaseCatalogoTiposCodigo(), ['principal' => 1])]) ?>
        <?php } ?>
        <?= component('input', ['name' => $p . 'revisao', 'id' => $i . '-revisao', 'label' => 'Revisão', 'value' => $v('revisao'), 'help' => 'Ex.: V1.5. Revisões diferentes são referências diferentes.', 'attrs' => ['maxlength' => 40]]) ?>
        <?= component('input', ['name' => $p . 'linha', 'id' => $i . '-linha', 'label' => 'Linha ou família', 'value' => $v('linha'), 'attrs' => ['maxlength' => 100]]) ?>
        <?= component('select', ['name' => $p . 'categoria', 'id' => $i . '-categoria', 'label' => 'Categoria do equipamento', 'selected' => $v('categoria'), 'options' => $vazio + $opcoes['categoria']]) ?>
        <?= component('select', ['name' => $p . 'tipo_equipamento', 'id' => $i . '-tipo-equipamento', 'label' => 'Tipo de equipamento', 'selected' => $v('tipo_equipamento'), 'options' => $vazio + $opcoes['tipo_equipamento']]) ?>
        <?= component('select', ['name' => $p . 'tecnologia', 'id' => $i . '-tecnologia', 'label' => 'Tecnologia', 'selected' => $v('tecnologia'), 'options' => $vazio + $opcoes['tecnologia']]) ?>
        <?= component('select', ['name' => $p . 'aplicacao', 'id' => $i . '-aplicacao', 'label' => 'Aplicação', 'selected' => $v('aplicacao'), 'options' => $vazio + $opcoes['aplicacao']]) ?>
        <?= component('select', ['name' => $p . 'funcao_placa', 'id' => $i . '-funcao-placa', 'label' => 'Função da placa', 'selected' => $v('funcao_placa'), 'options' => $vazio + $opcoes['funcao_placa']]) ?>
        <?php if ($mostrarVariante ?? true) { ?>
            <div class="grid min-w-0 gap-3 sm:col-span-2">
                <?= component('input', ['name' => $p . 'variante', 'id' => $i . '-variante', 'label' => 'Diferença desta variante', 'value' => $v('variante'), 'help' => 'Somente quando já existe uma placa com o mesmo código e revisão, mas com firmware, EEPROM, parâmetros ou aplicação diferentes.', 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => $p . 'justificativa_variante', 'id' => $i . '-justificativa', 'label' => 'Justificativa da variante', 'value' => $v('justificativa_variante'), 'attrs' => ['maxlength' => 2000]]) ?>
            </div>
        <?php } ?>
    </div>
</details>
