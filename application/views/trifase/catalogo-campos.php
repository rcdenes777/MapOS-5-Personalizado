<?php
/**
 * "Informações técnicas complementares": opcionais, expansíveis, nunca exigidas no cadastro rápido da OS.
 * Usado na Nova OS, na identificação da OS, na troca em garantia e no cadastro individual de referência.
 *
 * @var string  $prefixoCampos      '' ou equipamento_
 * @var string  $idCampos
 * @var array   $valoresCampos      revisao, variante, linha, tipo_id, codigo_tipo, justificativa_variante, atributos (id => valor)
 * @var bool    $abertoCampos
 * @var bool    $mostrarTipoCodigo  pergunta o que é o código digitado
 * @var bool    $exigirCampos       cadastro técnico completo (obrigatórios configurados passam a valer)
 */
$p = $prefixoCampos ?? '';
$i = $idCampos ?? 'cat';
$valoresCampos = $valoresCampos ?? [];
$v = static fn (string $campo): string => is_scalar($valoresCampos[$campo] ?? null) ? (string) $valoresCampos[$campo] : '';
?>
<details class="min-w-0 rounded-card border border-border p-3" data-catalogo-campos <?= e(($abertoCampos ?? false) ? 'open' : '') ?>>
    <summary class="cursor-pointer text-label-md text-text">Informações técnicas complementares</summary>
    <div class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2">
        <?php if ($mostrarTipoCodigo ?? false) { ?>
            <?= component('select', ['name' => $p . 'codigo_tipo', 'id' => $i . '-codigo-tipo', 'label' => 'O código acima é', 'selected' => $v('codigo_tipo'), 'options' => ['' => 'Não informado'] + array_diff_key(trifaseCatalogoTiposCodigo(), ['principal' => 1])]) ?>
        <?php } ?>
        <?= component('input', ['name' => $p . 'revisao', 'id' => $i . '-revisao', 'label' => 'Revisão', 'value' => $v('revisao'), 'help' => 'Ex.: V1.5. Revisões diferentes são referências diferentes.', 'attrs' => ['maxlength' => 40]]) ?>
        <?= component('input', ['name' => $p . 'linha', 'id' => $i . '-linha', 'label' => 'Linha ou família', 'value' => $v('linha'), 'attrs' => ['maxlength' => 100]]) ?>
        <?php if (trifaseCatalogoTecnicoDisponivel($this->db ?? null)) { ?>
            <?php $this->load->view('trifase/catalogo-tecnico', ['prefixoTecnico' => $p, 'idTecnico' => $i, 'tipoTecnico' => $v('tipo_id'),
                'valoresTecnico' => is_array($valoresCampos['atributos'] ?? null) ? $valoresCampos['atributos'] : [], 'exigirTecnico' => ! empty($exigirCampos)]); ?>
        <?php } ?>
        <div class="grid min-w-0 gap-3 sm:col-span-2">
            <?= component('input', ['name' => $p . 'variante', 'id' => $i . '-variante', 'label' => 'Diferença desta variante', 'value' => $v('variante'), 'help' => 'Somente quando já existe uma placa com o mesmo código e revisão, mas com firmware, EEPROM, parâmetros ou aplicação diferentes.', 'attrs' => ['maxlength' => 100]]) ?>
            <?= component('input', ['name' => $p . 'justificativa_variante', 'id' => $i . '-justificativa', 'label' => 'Justificativa da variante', 'value' => $v('justificativa_variante'), 'attrs' => ['maxlength' => 2000]]) ?>
        </div>
    </div>
</details>
