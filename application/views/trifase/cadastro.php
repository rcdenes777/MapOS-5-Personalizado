<?php
$rotulosCadastro = ['selo' => 'Número do selo de garantia', 'serie' => 'Número de série', 'imei' => 'IMEI', 'marca' => 'Marca', 'modelo' => 'Modelo'];
$voltarCadastro = match ($tipoCadastro) {
    'cliente' => 'clientes/visualizar/' . $idCadastro, 'modelo' => 'trifase_cadastros/catalogo', 'unidade' => 'trifase_equipamentos/visualizar/' . $idCadastro
};
?>
<div class="grid min-w-0 grid-cols-1 gap-5 py-4">
    <header><?php if ($cadastroIntegrado ?? false) { ?><h2 class="break-words text-heading-lg text-text"><?= e($tituloCadastro) ?></h2><?php } else { ?><h1 class="break-words text-heading-lg text-text"><?= e($tituloCadastro) ?></h1><?php } ?>
        <p class="mt-3 text-body-md text-muted"><?= e($tipoCadastro === 'cliente' ? 'Categoria e orientações são privadas. Não aparecem ao cliente, em impressões ou no link público; não alteram preços ou permissões.' : 'Correções valem para os próximos atendimentos. Identificações, datas e comprovantes anteriores permanecem preservados; não transfere o equipamento entre clientes.') ?></p>
    </header>
    <?php if (! ($cadastroIntegrado ?? false)) { ?><?= component('link', ['label' => 'Voltar', 'href' => site_url($voltarCadastro)]) ?><?php } ?>
    <?php if ($erroCadastro !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroCadastro]) ?><?php } ?>
    <?php if ($podeEditarCadastro) { ?>
        <form method="post" action="<?= e(site_url('trifase_cadastros/' . $tipoCadastro . '/' . $idCadastro)) ?>" class="grid min-w-0 gap-4 rounded-card border border-border bg-surface p-4 sm:p-6" <?= js_module('formulario/padrao') ?>>
            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
            <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>"><input type="hidden" name="versao" value="<?= e($versaoCadastro) ?>">
            <?php if ($tipoCadastro === 'cliente') { ?>
                <?= component('select', ['name' => 'categoria', 'label' => 'Categoria interna', 'selected' => $valoresCadastro['categoria'], 'options' => trifaseCategoriasClientes()]) ?>
                <?= component('textarea', ['name' => 'orientacoes', 'label' => 'Orientações de atendimento', 'value' => $valoresCadastro['orientacoes'], 'help' => 'Registre orientações objetivas, como preferência de contato ou confirmação por escrito.', 'attrs' => ['maxlength' => 4000, 'rows' => 4]]) ?>
            <?php } elseif ($tipoCadastro === 'modelo') { ?>
                <?= component('select', ['name' => 'tipo', 'label' => 'O que é', 'selected' => $valoresCadastro['tipo'], 'options' => ['placa' => 'Placa eletrônica', 'celular' => 'Celular', 'outro' => 'Outro equipamento']]) ?>
                <?= component('input', ['name' => 'marca', 'label' => 'Marca', 'value' => $valoresCadastro['marca'], 'required' => true, 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => 'modelo', 'label' => 'Código principal ou modelo', 'value' => $valoresCadastro['modelo'], 'required' => true, 'help' => 'Ao trocar o código principal, o anterior continua pesquisável como código "Outro".', 'attrs' => ['maxlength' => 160]]) ?>
                <?php $this->load->view('trifase/catalogo-campos', ['prefixoCampos' => '', 'idCampos' => 'ficha', 'valoresCampos' => $valoresCadastro, 'opcoesCampos' => $opcoesCatalogo, 'abertoCampos' => true]); ?>
            <?php } else { ?>
                <?php foreach ($valoresCadastro as $campoCadastro => $valorCadastro) {
                    if ($campoCadastro === 'tipo') {
                        continue;
                    } ?>
                    <?= component('input', ['name' => $campoCadastro, 'label' => $rotulosCadastro[$campoCadastro], 'value' => $valorCadastro, 'required' => in_array($campoCadastro, ['marca', 'modelo'], true), 'attrs' => ['maxlength' => $campoCadastro === 'modelo' ? 160 : 100]]) ?>
                <?php } ?>
            <?php } ?>
            <?= component('textarea', ['name' => 'motivo', 'label' => 'Motivo da alteração', 'required' => true, 'attrs' => ['maxlength' => 2000, 'rows' => 2]]) ?>
            <?= component('checkbox', ['name' => 'confirmar', 'value' => '1', 'label' => 'Conferi os dados e confirmo o registro com histórico.', 'required' => true]) ?>
            <?= component('button', ['label' => 'Salvar alteração', 'type' => 'submit']) ?>
        </form>
    <?php } elseif ($tipoCadastro === 'cliente') { ?>
        <p class="text-label-md text-text"><?= e(trifaseCategoriasClientes()[$valoresCadastro['categoria']]) ?></p>
        <p class="whitespace-pre-wrap break-words text-body-md text-text"><?= e($valoresCadastro['orientacoes'] ?: 'Nenhuma orientação registrada.') ?></p>
    <?php } ?>
    <?php if ($tipoCadastro === 'modelo') {
        $tiposCodigo = trifaseCatalogoTiposCodigo();
        $estadosCodigo = trifaseCatalogoEstados();
        $csrfNomeCodigo = $this->security->get_csrf_token_name();
        $csrfValorCodigo = $this->security->get_csrf_hash();
        ?>
        <section class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6" aria-labelledby="ficha-codigos">
            <h2 id="ficha-codigos" class="text-heading-sm text-text">Códigos desta referência</h2>
            <p class="mt-1 text-caption text-muted"><?= e($unidadesModelo . ($unidadesModelo === 1 ? ' unidade física usa' : ' unidades físicas usam') . ' esta referência.') ?> PCB, P/N, OEM, chassi ou modelo comercial: a pesquisa encontra qualquer um, com ou sem hífen. Compartilhar um código não prova que duas placas são equivalentes.</p>
            <ul class="mt-4 grid gap-3">
                <?php foreach ($codigosModelo as $codigoModelo) { ?>
                    <li class="min-w-0 border-b border-border pb-3">
                        <p class="break-words text-body-md text-text"><?= e(($tiposCodigo[$codigoModelo->tipo] ?? $codigoModelo->tipo) . ': ' . $codigoModelo->valor) ?></p>
                        <p class="text-caption text-muted"><?= e(implode(' · ', array_filter([$codigoModelo->estado !== null ? ($estadosCodigo[$codigoModelo->estado] ?? $codigoModelo->estado) : 'Estado não informado', $codigoModelo->fonte]))) ?></p>
                        <?php if ($podeEditarCadastro && $codigoModelo->tipo !== 'principal') { ?>
                            <details class="mt-2"><summary class="cursor-pointer text-label-md text-text">Remover código</summary>
                                <form method="post" action="<?= e(site_url('trifase_cadastros/codigo/' . $idCadastro)) ?>" class="mt-2 grid gap-3" <?= js_module('formulario/padrao') ?>>
                                    <input type="hidden" name="<?= e($csrfNomeCodigo) ?>" value="<?= e($csrfValorCodigo) ?>"><input type="hidden" name="acao" value="remover"><input type="hidden" name="codigo_id" value="<?= e((int) $codigoModelo->id) ?>">
                                    <input type="hidden" name="versao" value="<?= e($versaoCodigos) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                                    <?= component('input', ['name' => 'motivo', 'id' => 'remover-motivo-' . (int) $codigoModelo->id, 'label' => 'Motivo da remoção', 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                                    <?= component('checkbox', ['name' => 'confirmar', 'id' => 'remover-confirma-' . (int) $codigoModelo->id, 'value' => '1', 'label' => 'Confirmo a remoção; o histórico será preservado.', 'required' => true]) ?>
                                    <?= component('button', ['label' => 'Remover', 'variant' => 'outline', 'type' => 'submit']) ?>
                                </form>
                            </details>
                        <?php } ?>
                    </li>
                <?php } ?>
                <?php if ($codigosModelo === []) { ?><li class="text-muted">Nenhum código registrado.</li><?php } ?>
            </ul>
            <?php if ($podeEditarCadastro) { ?>
                <form method="post" action="<?= e(site_url('trifase_cadastros/codigo/' . $idCadastro)) ?>" class="mt-4 grid min-w-0 gap-3 sm:grid-cols-2" <?= js_module('formulario/padrao') ?>>
                    <input type="hidden" name="<?= e($csrfNomeCodigo) ?>" value="<?= e($csrfValorCodigo) ?>"><input type="hidden" name="acao" value="adicionar">
                    <input type="hidden" name="versao" value="<?= e($versaoCodigos) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <?= component('select', ['name' => 'tipo', 'id' => 'codigo-tipo', 'label' => 'Tipo do código', 'options' => array_diff_key($tiposCodigo, ['principal' => 1]), 'required' => true]) ?>
                    <?= component('input', ['name' => 'valor', 'id' => 'codigo-valor', 'label' => 'Código', 'required' => true, 'help' => 'Zeros à esquerda e sufixos são preservados.', 'attrs' => ['maxlength' => 100]]) ?>
                    <?= component('select', ['name' => 'estado', 'id' => 'codigo-estado', 'label' => 'Estado da informação', 'options' => ['' => 'Não informado'] + $estadosCodigo]) ?>
                    <?= component('input', ['name' => 'fonte', 'id' => 'codigo-fonte', 'label' => 'Fonte (opcional)', 'attrs' => ['maxlength' => 255]]) ?>
                    <?= component('input', ['name' => 'motivo', 'id' => 'codigo-motivo', 'label' => 'Motivo', 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                    <?= component('checkbox', ['name' => 'confirmar', 'id' => 'codigo-confirma', 'value' => '1', 'label' => 'Conferi o código e confirmo o registro com histórico.', 'required' => true]) ?>
                    <div class="sm:col-span-2"><?= component('button', ['label' => 'Adicionar código', 'type' => 'submit']) ?></div>
                </form>
            <?php } ?>
        </section>
    <?php } ?>
    <details class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6">
        <summary class="text-heading-sm text-text">Histórico das alterações</summary>
        <ol class="mt-4 grid min-w-0 gap-4">
            <?php foreach ($historicoCadastro as $eventoCadastro) { ?>
                <li class="min-w-0 border-b border-border pb-4">
                    <p class="text-caption text-muted"><?= e($eventoCadastro->criado_em . ' · Operador #' . (int) $eventoCadastro->usuario_id) ?></p>
                    <?php foreach (['antes' => 'Antes', 'depois' => 'Depois'] as $ladoCadastro => $nomeLadoCadastro) { ?>
                        <h3 class="mt-2 text-label-md text-text"><?= e($nomeLadoCadastro) ?></h3>
                        <?php foreach (json_decode($eventoCadastro->$ladoCadastro, true) as $campoCadastro => $valorCadastro) { ?>
                            <p class="whitespace-pre-wrap break-words text-body-md text-text"><?= e(($campoCadastro === 'categoria' ? 'Categoria: ' . (trifaseCategoriasClientes()[$valorCadastro] ?? $valorCadastro) : ucfirst($campoCadastro) . ': ' . $valorCadastro)) ?></p>
                        <?php } ?>
                    <?php } ?>
                    <p class="mt-2 whitespace-pre-wrap break-words text-body-md text-muted"><?= e('Motivo: ' . $eventoCadastro->motivo) ?></p>
                </li>
            <?php } ?>
            <?php if ($historicoCadastro === []) { ?><li class="text-muted">Nenhuma alteração registrada.</li><?php } ?>
        </ol>
    </details>
</div>
