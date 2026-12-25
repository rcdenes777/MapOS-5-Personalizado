<?php
/**
 * Sem a identificação do equipamento (módulo desligado, sem permissão) ou ao editar uma OS: a descrição do produto continua sendo o texto livre da OS.
 * Ao editar uma OS já identificada, mostra a identificação gravada (somente leitura) e o caminho para corrigi-la na tela da OS.
 */
$identificacaoFormulario = $equipamentoDoFormulario ?? null;
$descricaoAnterior = $editando && $identificacaoFormulario !== null && $valores['descricaoProduto'] !== ''
    && trim($valores['descricaoProduto']) !== trifaseEquipamentoNome((string) $identificacaoFormulario->marca, (string) $identificacaoFormulario->modelo);
$esconderDescricao = $editando && $identificacaoFormulario !== null && ! $descricaoAnterior;
?>
<section class="<?= e($caixa) ?>" aria-labelledby="secao-identificacao">
    <h2 id="secao-identificacao" class="text-heading-sm text-text">Identificação do equipamento</h2>
    <?php if ($identificacaoIndisponivel ?? false) { ?>
        <?= component('alert', ['variant' => 'warning', 'title' => 'Identificação indisponível', 'message' => 'O histórico de correção desta identificação não pôde ser lida. A descrição e os demais campos continuam editáveis; a identificação não é exibida para não mostrar informação incorreta.']) ?>
    <?php } elseif ($editando && $identificacaoFormulario !== null) { ?>
        <p class="mt-2 text-body-md text-text"><?= e('Equipamento identificado: ' . trifaseEquipamentoNome((string) $identificacaoFormulario->marca, (string) $identificacaoFormulario->modelo)) ?></p>
        <p class="mt-1 text-caption text-muted">A identificação e o cadastro técnico são vistos e corrigidos na tela da OS ("Ver OS, itens e faturamento").</p>
    <?php } elseif ($editando && ($pode['identificar_equipamento'] ?? false)) { ?>
        <p class="mt-2 text-caption text-muted">Esta OS ainda não tem equipamento identificado. Identifique-o na tela da OS ("Ver OS, itens e faturamento").</p>
    <?php } ?>
    <div class="mt-4 grid gap-4" data-equipamento-descricao <?= e($esconderDescricao ? 'hidden' : '') ?>>
        <?php if ($descricaoAnterior) { ?><details><summary class="text-label-md text-text">Descrição anterior da OS</summary><?php } ?>
        <?= component('textarea', $texto('descricaoProduto', 'Descrição do produto ou serviço', $descricaoAnterior ? 'Texto já registrado nesta OS, preservado para consulta e edição.' : 'Descreva o equipamento recebido.')) ?>
        <?php if ($descricaoAnterior) { ?></details><?php } ?>
    </div>
</section>
