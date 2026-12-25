<?php
/**
 * Dados da recepção do equipamento (selo, série, IMEI quando aplicável, acessórios, estado na entrada) e defeito relatado, com o
 * controle "Editar recepção" e o formulário local (os-ref-local), no mesmo padrão da análise técnica. Trecho
 * [data-os-parte="pilotorecepcao"], renderizado de novo depois de salvar (Os::salvarRecepcao).
 *
 * @var object      $os
 * @var object|null $pilotoEquipamento
 * @var array       $pode
 */
$equipamentoRecepcao = $pilotoEquipamento ?? null;
$camposRecepcao = $equipamentoRecepcao !== null ? trifaseOsReferenciaCampos($this->db, $equipamentoRecepcao) : null;
$informado = static fn (mixed $valor): string => is_string($valor) && trim($valor) !== '' ? trim($valor) : 'Não informado';
$podeEditarRecepcao = (bool) ($pode['editar_tecnico'] ?? false);
$defeitoRecepcao = trim(strip_tags((string) $os->defeito)) !== '' ? osTextoExibicao($os->defeito) : null;
?>
<?php if ($equipamentoRecepcao !== null) { ?>
    <dl class="os-ref-grade">
        <div><dt>Selo de garantia</dt><dd><?= e($informado($equipamentoRecepcao->selo)) ?></dd></div>
        <div><dt>Número de série</dt><dd><?= e($informado($equipamentoRecepcao->serie)) ?></dd></div>
        <?php if ($camposRecepcao['imei']) { ?>
            <div><dt>IMEI</dt><dd><?= e($informado($equipamentoRecepcao->imei)) ?></dd></div>
        <?php } ?>
        <div><dt>Acessórios recebidos</dt><dd class="whitespace-pre-wrap break-words"><?= e($informado($equipamentoRecepcao->itens_recebidos)) ?></dd></div>
        <div><dt>Estado na entrada</dt><dd class="whitespace-pre-wrap break-words"><?= e($informado($equipamentoRecepcao->estado_entrada)) ?></dd></div>
    </dl>
<?php } ?>
<div class="os-ref-destaque">
    <small>Defeito relatado pelo cliente</small>
    <strong class="<?= $defeitoRecepcao === null ? 'text-muted' : '' ?>"><?= componenteConteudo($defeitoRecepcao ?? 'Não informado') ?></strong>
</div>
<?php if ($podeEditarRecepcao) { ?>
    <button type="button" class="os-ref-largo os-ref-botao" data-ref-abrir="editar-recepcao" aria-expanded="false" aria-controls="editar-recepcao"><?= icon('pencil', ['class' => 'size-4']) ?>Editar recepção</button>
    <form id="editar-recepcao" class="os-ref-local" method="post" action="<?= e(site_url('os/salvarRecepcao')) ?>" novalidate hidden data-os-acao="recepcao">
        <input type="hidden" name="idOs" value="<?= e((int) $os->idOs) ?>">
        <input type="hidden" name="base_defeito" value="<?= e(osBaseDoTexto(osTextoParaEdicao((string) $os->defeito))) ?>">
        <?php if ($equipamentoRecepcao !== null) { ?>
            <input type="hidden" name="base_ident" value="<?= e(osBaseDaIdentificacao($equipamentoRecepcao)) ?>">
            <input type="hidden" name="versao" value="<?= e((string) ($equipamentoRecepcao->correcao_versao ?? 0)) ?>">
            <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
            <?= component('input', ['name' => 'selo', 'id' => 'recepcao-selo', 'label' => 'Selo de garantia', 'value' => (string) $equipamentoRecepcao->selo, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            <?= component('input', ['name' => 'serie', 'id' => 'recepcao-serie', 'label' => 'Número de série', 'value' => (string) $equipamentoRecepcao->serie, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            <?php if ($camposRecepcao['imei']) { ?>
                <?= component('input', ['name' => 'imei', 'id' => 'recepcao-imei', 'label' => 'IMEI', 'value' => (string) $equipamentoRecepcao->imei, 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
            <?php } ?>
            <?= component('textarea', ['name' => 'itens_recebidos', 'id' => 'recepcao-itens', 'label' => 'Acessórios recebidos', 'value' => (string) $equipamentoRecepcao->itens_recebidos, 'rows' => 3, 'attrs' => ['maxlength' => 10000]]) ?>
            <?= component('textarea', ['name' => 'estado_entrada', 'id' => 'recepcao-estado', 'label' => 'Estado na entrada', 'value' => (string) $equipamentoRecepcao->estado_entrada, 'rows' => 3, 'attrs' => ['maxlength' => 10000]]) ?>
        <?php } ?>
        <?= component('textarea', ['name' => 'defeito', 'id' => 'recepcao-defeito', 'label' => 'Defeito relatado pelo cliente', 'value' => osTextoParaEdicao((string) $os->defeito), 'rows' => 3, 'attrs' => ['maxlength' => 20000]]) ?>
        <?php if ($equipamentoRecepcao !== null) { ?>
            <?= component('input', ['name' => 'motivo', 'id' => 'recepcao-motivo', 'label' => 'Motivo da alteração (opcional)', 'help' => 'Fica no histórico das correções da identificação. Sem motivo, registra "Edição da recepção pela OS".', 'attrs' => ['maxlength' => 2000]]) ?>
        <?php } ?>
        <div class="os-ref-acoes">
            <button type="button" class="os-ref-botao" data-ref-cancelar="editar-recepcao">Cancelar</button>
            <?= component('button', ['label' => 'Salvar', 'type' => 'submit', 'attrs' => ['data-rotulo-carregando' => 'Salvando…']]) ?>
        </div>
    </form>
<?php } ?>
