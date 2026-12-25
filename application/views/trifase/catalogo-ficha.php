<?php
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
/**
 * Ficha de um equipamento ou placa do cadastro (referência técnica reutilizável).
 * Número de série, selo de garantia e cliente pertencem à unidade recebida e ao seu histórico, não a este cadastro.
 */
$tiposCodigo = trifaseCatalogoTiposCodigo();
$estadosCodigo = trifaseCatalogoEstados();
$csrfNome = $this->security->get_csrf_token_name();
$csrfValor = $this->security->get_csrf_hash();
$v = static fn (string $campo): string => is_scalar($valoresCadastro[$campo] ?? null) ? (string) $valoresCadastro[$campo] : '';
$semCodigo = trim((string) $fichaModelo->modelo) === '';
$mostrarVarianteFicha = ! empty($mostrarVarianteFicha) || $v('variante') !== '';
// O código principal é um espelho do campo "modelo": só aparece na lista quando nenhum código classificado tem o mesmo texto.
$classificados = array_map(static fn ($c) => $c->busca, array_filter($codigosModelo, static fn ($c) => $c->tipo !== 'principal'));
$codigosVisiveis = array_values(array_filter($codigosModelo, static fn ($c) => $c->tipo !== 'principal' || ! in_array($c->busca, $classificados, true)));
$tipoFicha = $tipoTecnico === '' || $tipoTecnico === null ? null : (int) $tipoTecnico;
?>
<div class="grid min-w-0 grid-cols-1 gap-5 py-4">
    <header>
        <h1 class="break-words text-heading-lg text-text"><?= e('Equipamento ou placa · ' . trifaseCatalogoRotulo($fichaModelo)) ?></h1>
        <p class="mt-3 text-body-md text-muted"><?= e('Cadastro nº ' . (int) $idCadastro . ' · ' . $unidadesModelo . ($unidadesModelo === 1 ? ' unidade física usa' : ' unidades físicas usam') . ' este cadastro. Correções valem para as próximas OS; os registros das OS anteriores permanecem como foram gravados.') ?></p>
    </header>
    <?php $osOrigem = $osOrigem ?? null; ?>
    <?php if ($osOrigem !== null) { ?>
        <div class="flex flex-wrap items-center gap-3 rounded-card border border-border bg-surface-subtle p-3" id="contexto-os">
            <p class="text-body-md text-text"><?= e('Você abriu este cadastro a partir da OS #' . str_pad((string) $osOrigem, 3, '0', STR_PAD_LEFT) . '.') ?></p>
            <?= component('button', ['label' => 'Voltar à OS de origem', 'icon' => 'chevron-left', 'variant' => 'outline', 'href' => site_url('os/visualizar/' . $osOrigem)]) ?>
        </div>
    <?php } ?>
    <?= component('link', ['label' => 'Voltar ao cadastro de equipamentos e placas', 'href' => site_url('trifase_cadastros/catalogo') . ($osOrigem !== null ? '?os=' . $osOrigem : '')]) ?>
    <?php if ($erroCadastro !== null) { ?><?= component('alert', ['variant' => 'danger', 'message' => $erroCadastro]) ?><?php } ?>
    <?php if (! empty($parecidosFicha)) { ?>
        <section class="rounded-card border border-border bg-surface p-4" aria-label="Cadastros equivalentes">
            <h2 class="text-heading-sm text-text">Cadastros equivalentes já existentes</h2>
            <ul class="mt-3 grid gap-2"><?php foreach ($parecidosFicha as $parecido) { ?><li><?= component('link', ['label' => trifaseCatalogoRotulo($parecido), 'href' => site_url('trifase_cadastros/modelo/' . (int) $parecido->id)]) ?></li><?php } ?></ul>
            <p class="mt-3 text-caption text-muted">Se este for realmente outro equipamento, descreva a diferença no campo que apareceu na identificação e salve de novo. O motivo informado serve de justificativa.</p>
        </section>
    <?php } ?>

    <section class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6" aria-labelledby="ficha-identificacao">
        <h2 id="ficha-identificacao" class="text-heading-sm text-text">Identificação</h2>
        <?php if ($podeEditarCadastro) { ?>
            <form method="post" action="<?= e(site_url('trifase_cadastros/modelo/' . $idCadastro)) ?>" class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2" novalidate <?= js_module('formulario/padrao') ?>>
                <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><?php if ($osOrigem !== null) { ?><input type="hidden" name="os" value="<?= e($osOrigem) ?>"><?php } ?>
                <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>"><input type="hidden" name="versao" value="<?= e($versaoCadastro) ?>">
                <?= component('input', ['name' => 'marca', 'id' => 'ficha-marca', 'label' => 'Marca', 'value' => $v('marca'), 'required' => true, 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => 'linha', 'id' => 'ficha-linha', 'label' => 'Linha / Família', 'value' => $v('linha'), 'attrs' => ['maxlength' => 100]]) ?>
                <?= component('input', ['name' => 'modelo', 'id' => 'ficha-modelo', 'label' => 'Código principal', 'value' => $v('modelo'), 'help' => $semCodigo ? 'Este cadastro ainda não tem código. Informe um código para torná-lo o principal ou use "Adicionar código" abaixo.' : 'Aparece no nome do cadastro. Ao trocá-lo, o anterior continua pesquisável como código "Não sei classificar".', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
                <?= component('input', ['name' => 'revisao', 'id' => 'ficha-revisao', 'label' => 'Revisão', 'value' => $v('revisao'), 'help' => 'Revisões diferentes são cadastros diferentes.', 'attrs' => ['maxlength' => 40]]) ?>
                <?php if ($mostrarVarianteFicha) { ?>
                    <div class="sm:col-span-2"><?= component('input', ['name' => 'variante', 'id' => 'ficha-variante', 'label' => 'Diferença desta variante', 'value' => $v('variante'), 'help' => 'Ex.: firmware, EEPROM, parâmetros ou aplicação diferentes. O motivo abaixo serve de justificativa.', 'attrs' => ['maxlength' => 100]]) ?></div>
                <?php } ?>
                <div class="sm:col-span-2"><?= component('textarea', ['name' => 'motivo', 'id' => 'ficha-motivo', 'label' => 'Motivo da alteração', 'required' => true, 'attrs' => ['maxlength' => 2000, 'rows' => 2]]) ?></div>
                <div class="sm:col-span-2"><?= component('checkbox', ['name' => 'confirmar', 'id' => 'ficha-confirmar', 'value' => '1', 'label' => 'Conferi os dados e confirmo o registro com histórico.', 'required' => true]) ?></div>
                <div class="sm:col-span-2"><?= component('button', ['label' => 'Salvar identificação', 'type' => 'submit']) ?><?php if ($osOrigem !== null) { ?><?= component('button', ['label' => 'Salvar e voltar à OS de origem', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['formaction' => site_url('trifase_cadastros/modelo/' . $idCadastro) . '?os=' . $osOrigem . '&voltar_os=1']]) ?><?php } ?></div>
            </form>
        <?php } else { ?>
            <dl class="mt-3 grid gap-2 text-body-md text-text">
                <div><dt class="text-caption text-muted">Marca</dt><dd><?= e($v('marca')) ?></dd></div>
                <?php foreach (['linha' => 'Linha / Família', 'modelo' => 'Código principal', 'revisao' => 'Revisão', 'variante' => 'Variante'] as $campoLeitura => $rotuloLeitura) { ?>
                    <?php if ($v($campoLeitura) !== '') { ?><div><dt class="text-caption text-muted"><?= e($rotuloLeitura) ?></dt><dd><?= e($v($campoLeitura)) ?></dd></div><?php } ?>
                <?php } ?>
            </dl>
        <?php } ?>
    </section>

    <section class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6" aria-labelledby="ficha-codigos">
        <h2 id="ficha-codigos" class="text-heading-sm text-text">Códigos de identificação</h2>
        <p class="mt-1 text-caption text-muted">Nenhum código é obrigatório e todos são pesquisáveis, com ou sem hífen, espaço e maiúsculas. Compartilhar um código não prova que dois equipamentos são equivalentes.</p>
        <ul class="mt-4 grid gap-3">
            <?php foreach ($codigosVisiveis as $codigoModelo) { ?>
                <li class="min-w-0 border-b border-border pb-3">
                    <p class="break-words text-body-md text-text"><?= e(($codigoModelo->tipo === 'principal' ? 'Código principal' : ($tiposCodigo[$codigoModelo->tipo] ?? $codigoModelo->tipo)) . ': ' . $codigoModelo->valor) ?></p>
                    <p class="text-caption text-muted"><?= e(implode(' · ', array_filter([$codigoModelo->estado !== null ? ($estadosCodigo[$codigoModelo->estado] ?? $codigoModelo->estado) : 'Estado não informado', $codigoModelo->fonte]))) ?></p>
                    <?php if ($podeEditarCadastro && $codigoModelo->tipo !== 'principal') { ?>
                        <details class="mt-2"><summary class="cursor-pointer text-label-md text-text">Remover código</summary>
                            <form method="post" action="<?= e(site_url('trifase_cadastros/codigo/' . $idCadastro)) ?>" class="mt-2 grid gap-3" <?= js_module('formulario/padrao') ?>>
                                <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><?php if ($osOrigem !== null) { ?><input type="hidden" name="os" value="<?= e($osOrigem) ?>"><?php } ?><input type="hidden" name="acao" value="remover"><input type="hidden" name="codigo_id" value="<?= e((int) $codigoModelo->id) ?>">
                                <input type="hidden" name="versao" value="<?= e($versaoCodigos) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                                <?= component('input', ['name' => 'motivo', 'id' => 'remover-motivo-' . (int) $codigoModelo->id, 'label' => 'Motivo da remoção', 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                                <?= component('checkbox', ['name' => 'confirmar', 'id' => 'remover-confirma-' . (int) $codigoModelo->id, 'value' => '1', 'label' => 'Confirmo a remoção; o histórico será preservado.', 'required' => true]) ?>
                                <?= component('button', ['label' => 'Remover', 'variant' => 'outline', 'type' => 'submit']) ?>
                            </form>
                        </details>
                    <?php } ?>
                </li>
            <?php } ?>
            <?php if ($codigosVisiveis === []) { ?><li class="text-muted">Nenhum código registrado. Este cadastro continua localizável pela marca, pela linha e pelo número do cadastro (pesquise #<?= e((int) $idCadastro) ?>); os códigos podem ser acrescentados depois.</li><?php } ?>
        </ul>
        <?php if ($podeEditarCadastro) { ?>
            <details class="mt-4" <?= e($codigosVisiveis === [] ? 'open' : '') ?>>
                <summary class="cursor-pointer text-label-md text-text">Adicionar código</summary>
                <form method="post" action="<?= e(site_url('trifase_cadastros/codigo/' . $idCadastro)) ?>" class="mt-3 grid min-w-0 gap-3 sm:grid-cols-2" <?= js_module('formulario/padrao') ?>>
                    <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><?php if ($osOrigem !== null) { ?><input type="hidden" name="os" value="<?= e($osOrigem) ?>"><?php } ?><input type="hidden" name="acao" value="adicionar">
                    <input type="hidden" name="versao" value="<?= e($versaoCodigos) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                    <?= component('select', ['name' => 'tipo', 'id' => 'codigo-tipo', 'label' => 'Classificação do código', 'selected' => 'pn', 'options' => array_diff_key($tiposCodigo, ['principal' => 1]), 'required' => true]) ?>
                    <?= component('input', ['name' => 'valor', 'id' => 'codigo-valor', 'label' => 'Código', 'required' => true, 'help' => 'Zeros à esquerda e sufixos são preservados.', 'attrs' => ['maxlength' => 160, 'autocomplete' => 'off']]) ?>
                    <?= component('select', ['name' => 'estado', 'id' => 'codigo-estado', 'label' => 'Estado da informação', 'options' => ['' => 'Não informado'] + $estadosCodigo]) ?>
                    <?= component('input', ['name' => 'fonte', 'id' => 'codigo-fonte', 'label' => 'Fonte (opcional)', 'attrs' => ['maxlength' => 255]]) ?>
                    <?= component('input', ['name' => 'motivo', 'id' => 'codigo-motivo', 'label' => 'Motivo', 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                    <?= component('checkbox', ['name' => 'confirmar', 'id' => 'codigo-confirma', 'value' => '1', 'label' => 'Conferi o código e confirmo o registro com histórico.', 'required' => true]) ?>
                    <div class="sm:col-span-2"><?= component('button', ['label' => 'Adicionar código', 'type' => 'submit']) ?></div>
                </form>
            </details>
        <?php } ?>
    </section>

    <section class="min-w-0 rounded-card border border-border bg-surface p-4 sm:p-6" aria-labelledby="ficha-tecnico" data-catalogo-tecnico data-url="<?= e(site_url('trifase_cadastros/campos')) ?>"
             data-modelo-id="<?= e((int) $idCadastro) ?>" data-prefixo="attr" data-id-base="ficha-attr" data-exigir="0" <?= js_module('trifase/catalogo-tecnico') ?>>
        <h2 id="ficha-tecnico" class="text-heading-sm text-text">Características técnicas e informações complementares</h2>
        <p class="mt-1 text-caption text-muted">Tipo de equipamento e os atributos do tipo. Alterar aqui muda o cadastro para as próximas OS; as OS anteriores guardam os dados da época.</p>
        <form method="post" action="<?= e(site_url('trifase_cadastros/tecnico/' . $idCadastro)) ?>" class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2" novalidate <?= js_module('formulario/padrao') ?>>
            <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>"><?php if ($osOrigem !== null) { ?><input type="hidden" name="os" value="<?= e($osOrigem) ?>"><?php } ?>
            <input type="hidden" name="versao" value="<?= e($versaoCodigos) ?>"><input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
            <div class="sm:col-span-2"><?= component('select', ['name' => 'tipo_id', 'id' => 'ficha-tipo-equipamento', 'label' => 'Tipo de equipamento', 'selected' => $tipoFicha === null ? '' : (string) $tipoFicha,
                'options' => ['' => 'Não informado'] + trifaseCatalogoTipos($this->db, $tipoFicha), 'disabled' => ! $podeEditarCadastro, 'attrs' => ['data-catalogo-tipo' => true]]) ?></div>
            <div class="contents" data-catalogo-atributos data-grupo="tecnica" aria-live="polite">
                <?php $this->load->view('trifase/catalogo-atributos', ['tipoAtributos' => $tipoFicha, 'valoresAtributos' => $valoresTecnico, 'prefixoAtributos' => 'attr', 'idAtributos' => 'ficha-attr', 'grupoAtributos' => 'tecnica', 'leituraAtributos' => ! $podeEditarCadastro]); ?>
            </div>
            <div class="contents" data-catalogo-atributos data-grupo="complementar" aria-live="polite">
                <?php $this->load->view('trifase/catalogo-atributos', ['tipoAtributos' => $tipoFicha, 'valoresAtributos' => $valoresTecnico, 'prefixoAtributos' => 'attr', 'idAtributos' => 'ficha-attr', 'grupoAtributos' => 'complementar', 'leituraAtributos' => ! $podeEditarCadastro]); ?>
            </div>
            <div class="sm:col-span-2"><?= component('textarea', ['name' => 'observacoes', 'id' => 'ficha-observacoes', 'label' => 'Observações', 'value' => $observacoesFicha, 'disabled' => ! $podeEditarCadastro, 'attrs' => ['maxlength' => 5000, 'rows' => 3]]) ?></div>
            <?php if ($podeEditarCadastro) { ?>
                <div class="grid min-w-0 gap-3 sm:col-span-2">
                    <?= component('input', ['name' => 'motivo', 'id' => 'tecnico-motivo', 'label' => 'Motivo da alteração', 'value' => $motivoTecnico, 'required' => true, 'attrs' => ['maxlength' => 2000]]) ?>
                    <?= component('checkbox', ['name' => 'confirmar_troca', 'id' => 'tecnico-troca', 'value' => '1', 'label' => 'Estou trocando o tipo: os valores do tipo atual ficam guardados, sem apagar, e deixam de aparecer aqui.', 'help' => 'Marque somente se trocar o tipo de equipamento.']) ?>
                    <?= component('checkbox', ['name' => 'confirmar', 'id' => 'tecnico-confirma', 'value' => '1', 'label' => 'Conferi os dados e confirmo o registro com histórico.', 'required' => true]) ?>
                    <div><?= component('button', ['label' => 'Salvar características', 'type' => 'submit']) ?><?php if ($osOrigem !== null) { ?><?= component('button', ['label' => 'Salvar e voltar à OS de origem', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['formaction' => site_url('trifase_cadastros/tecnico/' . $idCadastro) . '?os=' . $osOrigem . '&voltar_os=1']]) ?><?php } ?></div>
                </div>
            <?php } ?>
        </form>
        <?php if ($preservadosModelo !== []) { ?>
            <div class="mt-4">
                <h3 class="text-label-md text-text">Valores guardados que não aparecem no formulário</h3>
                <ul class="mt-2 grid gap-1">
                    <?php foreach ($preservadosModelo as $preservado) { ?>
                        <li class="break-words text-caption text-muted"><?= e($preservado->tipo_rotulo . ' / ' . $preservado->rotulo . ': ' . $atributosModelo->formatar($preservado) . ((int) $preservado->ativo_atributo !== 1 ? ' · atributo desativado' : ' · de outro tipo')) ?></li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>
    </section>
    <?php $this->load->view('trifase/cadastro-historico'); ?>
</div>
