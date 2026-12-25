<?php
$equipamentoDaOs = $pilotoEquipamento ?? null;
$idEquipamentoOs = (int) $os->idOs;
?>
<?php
$campos = $equipamentoDaOs !== null ? trifaseOsReferenciaCampos($this->db, $equipamentoDaOs) : null;
$podeNovaOs = $this->permission->checkPermission($this->session->userdata('permissao'), 'aOs');
?>

    <?php if ($pilotoIdentificacaoIndisponivel ?? false) { ?>
        <?= component('alert', ['variant' => 'warning', 'title' => 'Identificação indisponível', 'message' => 'O histórico de correção desta identificação não pôde ser lida. Os dados não são exibidos para não mostrar informação incorreta; o histórico e as correções continuam preservados.']) ?>
        <?php if (($pilotoCorrecoesEquipamento ?? []) !== []) { ?>
            <div class="os-ref-acoes"><button type="button" class="os-ref-botao" data-modal-abrir="os-dlg-identificacao"><?= icon('history', ['class' => 'size-4']) ?>Histórico das correções</button></div>
        <?php } ?>
    <?php } elseif ($equipamentoDaOs !== null) { ?>
        <dl class="os-ref-grade">
            <?php foreach ($campos['principais'] as [$rotuloCampo, $valorCampo]) { ?>
                <div><dt><?= e($rotuloCampo) ?></dt><dd class="whitespace-pre-wrap break-words"><?= e($valorCampo) ?></dd></div>
            <?php } ?>
            <?php // A descrição escrita na OS não se perde quando há unidade vinculada: só some se for o nome que a própria identificação já mostra.
            if (trim(strip_tags((string) $os->descricaoProduto)) !== '' && trim(strip_tags((string) $os->descricaoProduto)) !== trifaseEquipamentoNome((string) $equipamentoDaOs->marca, (string) $equipamentoDaOs->modelo)) { ?>
                <div class="col-span-full"><dt>Descrição registrada na OS</dt><dd><?= componenteConteudo(osTextoExibicao($os->descricaoProduto)) ?></dd></div>
            <?php } ?>
        </dl>
        <?php if ($campos['complementares'] !== []) { ?>
            <details class="os-ref-detalhes">
                <summary>Informações técnicas complementares</summary>
                <dl class="os-ref-grade">
                    <?php foreach ($campos['complementares'] as [$rotuloCampo, $valorCampo]) { ?>
                        <div><dt><?= e($rotuloCampo) ?></dt><dd class="whitespace-pre-wrap break-words"><?= e($valorCampo) ?></dd></div>
                    <?php } ?>
                </dl>
                <p class="os-ref-nota">Dados técnicos como estavam na entrada; mudanças posteriores no catálogo não alteram esta OS.</p>
            </details>
        <?php } ?>
        <?php $diferencaOs = $pilotoDiferencaReferencia ?? null; ?>
        <?php if ($diferencaOs !== null) { ?>
            <div class="os-ref-aviso" id="referencia-desatualizada">
                <h3>O cadastro técnico mudou depois da entrada desta OS</h3>
                <ul>
                    <?php foreach ($diferencaOs['linhas'] as $linhaDiferenca) { ?>
                        <li><?= e($linhaDiferenca['rotulo'] . ': ' . $linhaDiferenca['antes'] . ' → ' . $linhaDiferenca['depois']) ?></li>
                    <?php } ?>
                </ul>
                <?php if ($pilotoReferenciaAtualizavel ?? false) { ?>
                    <p class="os-ref-nota">Vale só para esta OS, que está em atendimento. As demais OS e o registro anterior são preservados no histórico.</p>
                    <form method="post" action="<?= e(site_url('trifase_equipamentos/atualizarReferencia/' . (int) $os->idOs)) ?>" data-os-acao="referenciaos" novalidate class="grid gap-3">
                        <input type="hidden" name="hash" value="<?= e($diferencaOs['hash']) ?>">
                        <input type="hidden" name="confirmar" value="1">
                        <div><?= component('button', ['label' => 'Atualizar identificação técnica desta OS', 'icon' => 'save', 'type' => 'submit', 'variant' => 'outline', 'attrs' => ['data-rotulo-carregando' => 'Atualizando…']]) ?></div>
                    </form>
                <?php } else { ?>
                    <p class="os-ref-nota">Esta OS não está mais em atendimento (finalizada, entregue, faturada ou cancelada) e mantém a identificação técnica da entrada.</p>
                <?php } ?>
            </div>
        <?php } ?>
        <div class="os-ref-acoes">
            <?php if (($pilotoModeloId ?? null) !== null) { ?>
                <a class="os-ref-botao" href="<?= e(site_url('trifase_cadastros/modelo/' . (int) $pilotoModeloId) . '?os=' . (int) $os->idOs) ?>" data-ref-retorno>Cadastro técnico do equipamento</a>
            <?php } ?>
            <?php if ($pilotoPodeCorrigirEquipamento ?? false) { ?>
                <button type="button" class="os-ref-botao" data-modal-abrir="os-dlg-identificacao"><?= icon('pencil', ['class' => 'size-4']) ?>Editar identificação</button>
            <?php } elseif (($pilotoCorrecoesEquipamento ?? []) !== []) { ?>
                <button type="button" class="os-ref-botao" data-modal-abrir="os-dlg-identificacao"><?= icon('history', ['class' => 'size-4']) ?>Histórico das correções</button>
            <?php } ?>
            <a class="os-ref-botao" href="<?= e(site_url('trifase_equipamentos/visualizar/' . (int) $equipamentoDaOs->equipamento_id)) ?>">Histórico do equipamento</a>
            <?php if ($podeNovaOs) { ?>
                <a class="os-ref-botao" href="<?= e(site_url('os/adicionar') . '?equipamento_id=' . (int) $equipamentoDaOs->equipamento_id) ?>"><?= icon('plus', ['class' => 'size-4']) ?>Nova OS deste equipamento</a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <p class="text-muted">Sem unidade identificada. A descrição original da OS continua preservada.</p>
        <?php if (trim(strip_tags((string) $os->descricaoProduto)) !== '') { ?><dl class="os-ref-grade"><div><dt>Descrição original da OS</dt><dd><?= componenteConteudo(osTextoExibicao($os->descricaoProduto)) ?></dd></div></dl><?php } ?>
        <?php if ($pilotoPodeIdentificar ?? false) { ?>
            <button type="button" class="os-ref-largo os-ref-botao" data-ref-abrir="identificar-equipamento" aria-expanded="false" aria-controls="identificar-equipamento"><?= icon('plus', ['class' => 'size-4']) ?>Identificar equipamento</button>
            <div id="identificar-equipamento" class="os-ref-local" hidden>
            <form method="post" action="<?= e(site_url('trifase_equipamentos/vincular/' . $idEquipamentoOs)) ?>" class="grid min-w-0 gap-4" data-os-acao="equipamento" novalidate>
                <input type="hidden" name="operacao" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <?php require_once APPPATH . 'helpers/trifase_cadastro_helper.php'; ?>
                <?php $catalogoNaOs = trifaseCatalogoTecnicoDisponivel($this->db); ?>
                <?php $this->load->view('trifase/identificacao-equipamento', [
                    'identPrefixo' => '', 'identId' => 'piloto-ident', 'identSimples' => ! $catalogoNaOs, 'identSimplesId' => 'piloto-equipamento',
                    'identEscolhas' => $catalogoNaOs ? ['cadastrado', 'novo', 'unidade'] : ['novo', 'unidade'], 'identEscolha' => $catalogoNaOs ? 'cadastrado' : 'novo', 'identValores' => [],
                    'identBloco' => null, 'identCliente' => (int) $os->clientes_id, 'identUnidade' => null,
                    'identPodeAdicionar' => $pilotoPodeConfigurarTipos ?? false, 'identPodeEditar' => $pilotoPodeEditarCadastro ?? false, 'identAbrirVariante' => false,
                ]); ?>
                <fieldset class="grid min-w-0 gap-3 border-0 p-0" data-ident-ativo="cadastrado novo">
                    <legend class="text-label-md text-text">Recepção do equipamento</legend>
                    <?= component('input', ['name' => 'selo', 'id' => 'piloto-equipamento-selo', 'label' => 'Número do selo de garantia', 'help' => 'Opcional na entrada. Informe depois, quando o selo for colocado; o prazo de garantia não muda.', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                    <?= component('input', ['name' => 'serie', 'id' => 'piloto-equipamento-serie', 'label' => 'Número de série', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                </fieldset>
                <fieldset class="min-w-0 border-0 p-0" data-ident-imei hidden disabled>
                    <?= component('input', ['name' => 'imei', 'id' => 'piloto-equipamento-imei', 'label' => 'IMEI', 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                </fieldset>
                <fieldset class="grid min-w-0 gap-3 border-0 p-0" data-ident-ativo="cadastrado novo unidade" data-ident-requer="unidade">
                    <?= component('textarea', ['name' => 'itens_recebidos', 'id' => 'piloto-equipamento-itens', 'label' => 'Itens recebidos', 'help' => 'Opcional. Ex.: placa e dissipador; ou somente o aparelho, sem acessórios.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
                    <?= component('textarea', ['name' => 'estado_entrada', 'id' => 'piloto-equipamento-estado', 'label' => 'Estado na entrada', 'help' => 'Opcional.', 'attrs' => ['maxlength' => 10000, 'rows' => 3]]) ?>
                </fieldset>
                <div class="os-ref-acoes"><button type="button" class="os-ref-botao" data-ref-cancelar="identificar-equipamento">Cancelar</button><?= component('button', ['label' => 'Salvar identificação', 'type' => 'submit']) ?></div>
            </form>
            </div>
            <?php if (trifaseCatalogoTecnicoDisponivel($this->db)) {
                $this->load->view('trifase/identificacao-modais', ['identPodeAdicionar' => $pilotoPodeConfigurarTipos ?? false, 'identPodeEditar' => $pilotoPodeEditarCadastro ?? false]);
            } ?>
        <?php } ?>
    <?php } ?>
    <?php require_once APPPATH . 'helpers/trifase_cadastro_helper.php'; ?>
    <?php if (trifaseCadastrosHabilitados()) { ?><p><?= component('link', ['label' => 'Consultar marcas e modelos', 'href' => site_url('trifase_cadastros/catalogo') . '?os=' . (int) $os->idOs, 'attrs' => ['data-ref-retorno' => true]]) ?></p><?php } ?>
