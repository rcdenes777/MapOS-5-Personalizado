<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Atributos do tipo escolhido, como campos opcionais.
 *
 * @var int|null            $tipoAtributos      tipo (id) ou null
 * @var array<int, mixed>   $valoresAtributos   atributo_id => valor digitado (lista: id da opção, ou lista de ids se admite vários; sim/não: 1 ou 0)
 * @var string              $prefixoAtributos   nome base do campo (attr ou equipamento_attr)
 * @var string              $idAtributos        prefixo dos ids no HTML
 * @var string|null         $grupoAtributos     'tecnica' | 'complementar' | null (todos)
 * @var bool                $leituraAtributos   mostrar sem permitir edição (referência existente escolhida na OS)
 * @var bool                $exigirAtributos    cadastro técnico completo: obrigatórios viram required
 * @var list<string>|null   $somenteChavesAtributos  só estas chaves de atributo (null = todas)
 * @var list<string>        $excetoChavesAtributos   chaves que não entram (ex.: as que a OS mostra em outro lugar)
 */
$tipoAtributos = isset($tipoAtributos) && $tipoAtributos ? (int) $tipoAtributos : null;
$grupoAtributos = isset($grupoAtributos) && in_array($grupoAtributos, ['tecnica', 'complementar'], true) ? $grupoAtributos : null;
$somenteChavesAtributos = $somenteChavesAtributos ?? null;
$excetoChavesAtributos = $excetoChavesAtributos ?? [];
$definicoesAtributos = $tipoAtributos === null ? [] : array_values(array_filter(
    trifaseCatalogoAtributos($this->db)->definicoes($tipoAtributos, true),
    static fn ($d) => ($grupoAtributos === null || $d->grupo === $grupoAtributos)
        && ($somenteChavesAtributos === null || in_array($d->chave, $somenteChavesAtributos, true))
        && ! in_array($d->chave, $excetoChavesAtributos, true)
));
$prefixoAtributos = $prefixoAtributos ?? 'attr';
$idAtributos = $idAtributos ?? 'attr';
$leituraAtributos = ! empty($leituraAtributos);
$exigirAtributos = ! empty($exigirAtributos);
$valoresAtributos = $valoresAtributos ?? [];
?>
<?php foreach ($definicoesAtributos as $definicaoAtributo) { ?>
    <?php
    $idDefinicao = (int) $definicaoAtributo->id;
    $valorBruto = $valoresAtributos[$idDefinicao] ?? '';
    $valorAtributo = is_scalar($valorBruto) ? (string) $valorBruto : '';
    $rotuloAtributo = $definicaoAtributo->rotulo . ($definicaoAtributo->unidade !== null && $definicaoAtributo->unidade !== '' ? ' (' . $definicaoAtributo->unidade . ')' : '');
    $baseAtributo = [
        'name' => $prefixoAtributos . '[' . $idDefinicao . ']', 'id' => $idAtributos . '-' . $idDefinicao, 'label' => $rotuloAtributo,
        'disabled' => $leituraAtributos, 'required' => $exigirAtributos && (int) $definicaoAtributo->obrigatorio === 1 && ! $leituraAtributos,
    ];
    ?>
    <?php if ($definicaoAtributo->tipo_dado === 'lista' && (int) $definicaoAtributo->multiplo === 1) { ?>
        <?php $marcadas = array_map('strval', is_array($valorBruto) ? $valorBruto : []); ?>
        <fieldset class="min-w-0 sm:col-span-2" aria-describedby="<?= e($idAtributos . '-' . $idDefinicao . '-ajuda') ?>">
            <legend class="text-label-md text-text"><?= e($rotuloAtributo) ?></legend>
            <?php if (! $leituraAtributos) { ?><input type="hidden" name="<?= e($prefixoAtributos . '[' . $idDefinicao . '][]') ?>" value=""><?php } ?>
            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-2">
                <?php foreach ($definicaoAtributo->opcoes as $opcaoAtributo) {
                    $marcada = in_array((string) $opcaoAtributo->id, $marcadas, true);
                    if ((int) $opcaoAtributo->ativo !== 1 && ! $marcada) {
                        continue;
                    } ?>
                    <?= component('checkbox', ['name' => $prefixoAtributos . '[' . $idDefinicao . '][]', 'id' => $idAtributos . '-' . $idDefinicao . '-' . (int) $opcaoAtributo->id, 'value' => (string) $opcaoAtributo->id,
                        'label' => $opcaoAtributo->rotulo . ((int) $opcaoAtributo->ativo === 1 ? '' : ' (desativada)'), 'checked' => $marcada, 'disabled' => $leituraAtributos]) ?>
                <?php } ?>
            </div>
            <p id="<?= e($idAtributos . '-' . $idDefinicao . '-ajuda') ?>" class="mt-1 text-caption text-muted">Marque todas as que se aplicam. Marcar várias não comprova compatibilidade entre equipamentos.</p>
        </fieldset>
    <?php } elseif ($definicaoAtributo->tipo_dado === 'lista') { ?>
        <?php
        $opcoesAtributo = ['' => 'Não informado'];
        foreach ($definicaoAtributo->opcoes as $opcaoAtributo) {
            if ((int) $opcaoAtributo->ativo === 1 || (string) $opcaoAtributo->id === $valorAtributo) {
                $opcoesAtributo[(string) $opcaoAtributo->id] = $opcaoAtributo->rotulo . ((int) $opcaoAtributo->ativo === 1 ? '' : ' (desativada)');
            }
        }
        ?>
        <?= component('select', $baseAtributo + ['selected' => $valorAtributo, 'options' => $opcoesAtributo]) ?>
    <?php } elseif ($definicaoAtributo->tipo_dado === 'booleano') { ?>
        <?= component('select', $baseAtributo + ['selected' => $valorAtributo, 'options' => ['' => 'Não informado', '1' => 'Sim', '0' => 'Não']]) ?>
    <?php } elseif ($definicaoAtributo->tipo_dado === 'numero') { ?>
        <?= component('input', $baseAtributo + ['value' => $valorAtributo, 'help' => 'Vírgula ou ponto decimal, sem separador de milhar (ex.: 12000).', 'attrs' => ['inputmode' => 'decimal', 'maxlength' => 22, 'autocomplete' => 'off']]) ?>
    <?php } else { ?>
        <?= component('input', $baseAtributo + ['value' => $valorAtributo, 'attrs' => ['maxlength' => 255, 'autocomplete' => 'off']]) ?>
    <?php } ?>
<?php } ?>
<?php if ($tipoAtributos !== null && $definicoesAtributos === [] && $grupoAtributos !== 'complementar' && $somenteChavesAtributos === null) { ?>
    <p class="text-caption text-muted sm:col-span-2">Este tipo ainda não tem atributos nesta seção.</p>
<?php } ?>
