<?php
$equipamentoDaOs = $pilotoEquipamento ?? null;
$idEquipamentoOs = (int) $os->idOs;
?>
<section class="trifase-os-painel" aria-labelledby="piloto-identificacao">
    <h2 id="piloto-identificacao">Identificação do equipamento</h2>
    <?php if ($pilotoIdentificacaoIndisponivel ?? false) { ?>
        <?= component('alert', ['variant' => 'warning', 'title' => 'Identificação indisponível', 'message' => 'O histórico de correção desta identificação não pôde ser lida. Os dados não são exibidos para não mostrar informação incorreta; o histórico e as correções continuam preservados.']) ?>
        <?php $this->load->view('trifase/equipamento-correcao', ['os' => $os, 'equipamentoDaOs' => null, 'pilotoPodeCorrigirEquipamento' => false, 'pilotoCorrecoesEquipamento' => $pilotoCorrecoesEquipamento ?? []]); ?>
    <?php } elseif ($equipamentoDaOs !== null) { ?>
        <dl class="trifase-os-dados">
            <?php foreach (['marca' => 'Marca', 'modelo' => 'Modelo', 'selo' => 'Número do selo de garantia', 'serie' => 'Número de série', 'imei' => 'IMEI', 'itens_recebidos' => 'Itens recebidos e acessórios', 'estado_entrada' => 'Estado na entrada'] as $campoEquipamento => $rotuloEquipamento) { ?>
                <div><dt><?= e($rotuloEquipamento) ?></dt><dd class="whitespace-pre-wrap break-words"><?= e($equipamentoDaOs->$campoEquipamento !== '' ? $equipamentoDaOs->$campoEquipamento : 'Não informado') ?></dd></div>
            <?php } ?>
        </dl>
        <div class="trifase-os-links-itens">
            <?= component('link', ['label' => 'Histórico deste equipamento', 'href' => site_url('trifase_equipamentos/visualizar/' . (int) $equipamentoDaOs->equipamento_id)]) ?>
            <?php if ($this->permission->checkPermission($this->session->userdata('permissao'), 'aOs')) { ?>
                <?= component('button', ['label' => 'Nova OS deste equipamento', 'icon' => 'plus', 'variant' => 'outline', 'href' => site_url('os/adicionar') . '?equipamento_id=' . (int) $equipamentoDaOs->equipamento_id]) ?>
            <?php } ?>
        </div>
        <?php $referenciaOs = is_string($equipamentoDaOs->referencia ?? null) ? json_decode($equipamentoDaOs->referencia, true) : null; ?>
        <?php if (is_array($referenciaOs)) { ?>
            <dl class="trifase-os-dados" aria-label="Referência técnica na entrada">
                <?php foreach (['revisao' => 'Revisão', 'variante' => 'Variante', 'linha' => 'Linha ou família'] as $campoReferencia => $rotuloReferencia) { ?>
                    <?php if (is_string($referenciaOs[$campoReferencia] ?? null) && $referenciaOs[$campoReferencia] !== '') { ?><div><dt><?= e($rotuloReferencia) ?></dt><dd><?= e($referenciaOs[$campoReferencia]) ?></dd></div><?php } ?>
                <?php } ?>
                <?php foreach (['categoria' => 'Categoria', 'tipo' => 'Tipo de equipamento'] as $campoReferencia => $rotuloReferencia) { ?>
                    <?php if (is_array($referenciaOs[$campoReferencia] ?? null) && is_string($referenciaOs[$campoReferencia]['rotulo'] ?? null)) { ?><div><dt><?= e($rotuloReferencia) ?></dt><dd><?= e($referenciaOs[$campoReferencia]['rotulo']) ?></dd></div><?php } ?>
                <?php } ?>
                <?php foreach (is_array($referenciaOs['atributos'] ?? null) ? $referenciaOs['atributos'] : [] as $atributoReferencia) { ?>
                    <?php if (is_array($atributoReferencia) && is_string($atributoReferencia['rotulo'] ?? null) && is_string($atributoReferencia['valor'] ?? null)) { ?><div><dt><?= e($atributoReferencia['rotulo']) ?></dt><dd><?= e($atributoReferencia['valor']) ?></dd></div><?php } ?>
                <?php } ?>
                <?php $codigosReferencia = array_filter(is_array($referenciaOs['codigos'] ?? null) ? $referenciaOs['codigos'] : [], static fn ($c) => is_array($c) && is_string($c['valor'] ?? null) && ($c['tipo'] ?? '') !== 'principal'); ?>
                <?php if ($codigosReferencia !== []) { ?><div><dt>Códigos da referência</dt><dd class="whitespace-pre-wrap break-words"><?= e(implode("\n", array_map(static fn ($c) => (trifaseCatalogoTiposCodigo()[$c['tipo'] ?? ''] ?? 'Outro') . ': ' . $c['valor'], $codigosReferencia))) ?></dd></div><?php } ?>
            </dl>
            <p class="trifase-os-ajuda">Dados técnicos como estavam na entrada; mudanças posteriores no catálogo não alteram esta OS.</p>
        <?php } ?>
        <p class="trifase-os-ajuda">Identificação registrada neste atendimento. Outra OS reutiliza a unidade e pede novos dados de entrada.</p>
        <?php $this->load->view('trifase/equipamento-correcao', ['os' => $os, 'equipamentoDaOs' => $equipamentoDaOs, 'pilotoPodeCorrigirEquipamento' => $pilotoPodeCorrigirEquipamento ?? false, 'pilotoCorrecoesEquipamento' => $pilotoCorrecoesEquipamento ?? []]); ?>
    <?php } else { ?>
        <p class="text-muted">Sem unidade identificada. A descrição original da OS continua preservada.</p>
        <?php if ($pilotoPodeIdentificar ?? false) { ?>
            <form method="post" action="<?= e(site_url('trifase_equipamentos/vincular/' . $idEquipamentoOs)) ?>" class="mt-4 grid min-w-0 gap-4" data-os-acao="equipamento" novalidate>
                <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <?php require_once APPPATH . 'helpers/trifase_cadastro_helper.php'; ?>
                <?php if (trifaseCatalogoTecnicoDisponivel($this->db)) { ?>
                    <?php $this->load->view('trifase/identificacao-equipamento', [
                        'identPrefixo' => '', 'identId' => 'piloto-ident', 'identEscolhas' => ['cadastrado', 'novo', 'unidade'], 'identEscolha' => 'cadastrado', 'identValores' => [],
                        'identBloco' => null, 'identCliente' => (int) $os->clientes_id, 'identUnidade' => null,
                        'identPodeAdicionar' => $pilotoPodeConfigurarTipos ?? false, 'identPodeEditar' => $pilotoPodeEditarCadastro ?? false, 'identAbrirVariante' => false,
                    ]); ?>
                <?php } else { ?>
                    <?php $this->load->view('trifase/identificacao-simples', ['simplesPrefixo' => '', 'simplesId' => 'piloto-equipamento', 'simplesValores' => []]); ?>
                <?php } ?>
                <fieldset class="grid min-w-0 gap-3 border-0 p-0" data-ident-ativo="cadastrado novo">
                    <legend class="text-label-md text-text">Recepção do equipamento</legend>
                    <?= component('input', ['name' => 'selo', 'id' => 'piloto-equipamento-selo', 'label' => 'Número do selo de garantia', 'help' => 'Opcional na entrada. Informe depois, quando o selo for colocado; o prazo de garantia não muda.', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                    <?= component('input', ['name' => 'serie', 'id' => 'piloto-equipamento-serie', 'label' => 'Número de série', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                </fieldset>
                <fieldset class="min-w-0 border-0 p-0" data-ident-imei <?= e(trifaseCatalogoTecnicoDisponivel($this->db) ? 'hidden disabled' : '') ?>>
                    <?= component('input', ['name' => 'imei', 'id' => 'piloto-equipamento-imei', 'label' => 'IMEI', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                </fieldset>
                <fieldset class="grid min-w-0 gap-3 border-0 p-0" data-ident-ativo="cadastrado novo unidade" data-ident-requer="unidade">
                    <?= component('textarea', ['name' => 'itens_recebidos', 'id' => 'piloto-equipamento-itens', 'label' => 'Itens recebidos', 'help' => 'Opcional. Ex.: placa e dissipador; ou somente o aparelho, sem acessórios.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
                    <?= component('textarea', ['name' => 'estado_entrada', 'id' => 'piloto-equipamento-estado', 'label' => 'Estado na entrada', 'help' => 'Opcional.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
                </fieldset>
                <div><?= component('button', ['label' => 'Salvar identificação', 'type' => 'submit']) ?></div>
            </form>
            <?php if (trifaseCatalogoTecnicoDisponivel($this->db)) {
                $this->load->view('trifase/identificacao-modais', ['identPodeAdicionar' => $pilotoPodeConfigurarTipos ?? false, 'identPodeEditar' => $pilotoPodeEditarCadastro ?? false]);
            } ?>
        <?php } ?>
    <?php } ?>
</section>

<?php require_once APPPATH . 'helpers/trifase_cadastro_helper.php'; ?>
<?php if (trifaseCadastrosHabilitados()) { ?><div class="mt-3"><?= component('link', ['label' => 'Consultar marcas e modelos', 'href' => site_url('trifase_cadastros/catalogo')]) ?></div><?php } ?>
