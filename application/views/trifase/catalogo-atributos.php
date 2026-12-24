<?php
/**
 * Atributos técnicos do tipo escolhido, como campos opcionais.
 *
 * @var int|null            $tipoAtributos      tipo (id) ou null
 * @var array<int, string>  $valoresAtributos   atributo_id => valor digitado (lista: id da opção; sim/não: 1 ou 0)
 * @var string              $prefixoAtributos   nome base do campo (attr ou equipamento_attr)
 * @var string              $idAtributos        prefixo dos ids no HTML
 * @var bool                $leituraAtributos   mostrar sem permitir edição (referência existente escolhida na OS)
 * @var bool                $exigirAtributos    cadastro técnico completo: obrigatórios viram required
 */
$tipoAtributos = isset($tipoAtributos) && $tipoAtributos ? (int) $tipoAtributos : null;
$definicoesAtributos = $tipoAtributos === null ? [] : trifaseCatalogoAtributos($this->db)->definicoes($tipoAtributos, true);
$prefixoAtributos = $prefixoAtributos ?? 'attr';
$idAtributos = $idAtributos ?? 'attr';
$leituraAtributos = ! empty($leituraAtributos);
$exigirAtributos = ! empty($exigirAtributos);
$valoresAtributos = $valoresAtributos ?? [];
?>
<?php foreach ($definicoesAtributos as $definicaoAtributo) { ?>
    <?php
    $idDefinicao = (int) $definicaoAtributo->id;
    $valorAtributo = is_scalar($valoresAtributos[$idDefinicao] ?? null) ? (string) $valoresAtributos[$idDefinicao] : '';
    $baseAtributo = [
        'name' => $prefixoAtributos . '[' . $idDefinicao . ']', 'id' => $idAtributos . '-' . $idDefinicao,
        'label' => $definicaoAtributo->rotulo . ($definicaoAtributo->unidade !== null && $definicaoAtributo->unidade !== '' ? ' (' . $definicaoAtributo->unidade . ')' : ''),
        'disabled' => $leituraAtributos, 'required' => $exigirAtributos && (int) $definicaoAtributo->obrigatorio === 1 && ! $leituraAtributos,
    ];
    ?>
    <?php if ($definicaoAtributo->tipo_dado === 'lista') { ?>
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
<?php if ($tipoAtributos !== null && $definicoesAtributos === []) { ?>
    <p class="text-caption text-muted sm:col-span-2">Este tipo ainda não tem atributos configurados.</p>
<?php } ?>
