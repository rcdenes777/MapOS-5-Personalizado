<?php require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
?>
<?php require_once APPPATH . 'helpers/trifase_estoque_helper.php'; ?>
<?php
/**
 * Visualização da OS (tela piloto), na organização do protótipo aprovado (prototipo-os-trifase.html):
 * cabeçalho (número, cliente, entrada, situação) e sete blocos, nesta ordem: identificação, recepção, situação e prazos,
 * análise técnica, peças e serviços, orçamento e resposta do cliente, link público. Seis ações permanentes numa barra fixa
 * na base da janela (Editar OS, Anexos, Orçamento, Link público, Entrega, Histórico).
 *
 * Os formulários e as regras são os que já existiam: as ações que o protótipo abre "em painel" usam o <dialog> do projeto
 * (data-modal-abrir) com o mesmo conteúdo de antes; as cinco ações de adicionar abrem no próprio bloco.
 * Documentação: docs/trifase/os-visualizacao/.
 */
$idOs = (int) $os->idOs;
$permite = fn (string $permissao): bool => $this->permission->checkPermission($this->session->userdata('permissao'), $permissao);
$verFinanceiro = $permite('vLancamento');
$editarTecnico = $pode['editar_tecnico'] ?? false;
$editarUrl = $pode['editar'] ? site_url('os/editar/' . $idOs)
    : ($editarTecnico && trifaseFinanceiroHabilitado() ? site_url('trifase_financeiro/tecnico/' . $idOs) : null);
$linkHabilitado = trifasePublicoHabilitado() && $permite('eOs');
$verOrcamento = function_exists('trifaseOrcamentoHabilitado') && trifaseOrcamentoHabilitado() && $verFinanceiro;
$verEntrega = function_exists('trifaseEntregaHabilitada') && trifaseEntregaHabilitada();
// ?secao= dos links antigos (entrega, histórico, orçamento, link) abre a janela correspondente.
$secaoAntiga = (string) ($pilotoSecao ?? '');
$abrirAoCarregar = match ($secaoAntiga) {
    'entrega' => $verEntrega ? 'os-dlg-entrega' : '',
    'historico' => 'os-dlg-historico',
    'compartilhamento' => $verOrcamento ? 'os-dlg-orcamento' : ($linkHabilitado ? 'os-dlg-link' : ''),
    default => '',
};
$entregue = ($pilotoEntrega ?? null) !== null;
$cancelamentoSolicitado = ($pilotoCancelamento->tipo ?? '') === 'solicitar' && $os->status !== 'Cancelado';
$cliente = $pode['ver_cliente']
    ? component('link', ['label' => $os->nomeCliente, 'href' => site_url('clientes/visualizar/' . (int) $os->clientes_id)])
    : $os->nomeCliente;
?>
<div class="trifase-os os-ref" <?= js_module('os/tela') ?> data-os-aba="resumo">
    <div <?= js_module('trifase/os-referencia') ?> data-os="<?= e($idOs) ?>" data-abrir="<?= e($abrirAoCarregar) ?>" hidden></div>

    <header class="os-ref-topo">
        <div class="min-w-0">
            <a class="trifase-os-voltar" href="<?= e(site_url('os')) ?>"><?= icon('chevron-left', ['class' => 'size-4']) ?>Ordens de serviço</a>
            <h1><?= e('Ordem de serviço #' . str_pad((string) $idOs, 3, '0', STR_PAD_LEFT)) ?></h1>
            <p class="os-ref-cliente"><strong>Cliente:</strong> <?= componenteConteudo($cliente) ?></p>
            <p class="os-ref-entrada">Entrada: <?= e(dataBr($os->dataInicial)) ?></p>
        </div>
        <div class="os-ref-situacao">
            <?= component('pill-status', osStatusPill($os->status)) ?>
            <?php if ($entregue) { ?>
                <?= component('pill-status', ['label' => 'Entregue', 'variant' => 'info', 'attrs' => ['title' => 'Retirada registrada em ' . date('d/m/Y', strtotime($pilotoEntrega->entregue_em))]]) ?>
            <?php } ?>
            <?php if ($cancelamentoSolicitado) { ?>
                <?= component('pill-status', ['label' => 'Cancelamento solicitado — conferir etapas', 'variant' => 'warning', 'class' => 'max-w-full whitespace-normal']) ?>
            <?php } ?>
            <?= component('button', ['label' => 'Imprimir OS', 'icon' => 'printer', 'variant' => 'ghost', 'size' => 'sm', 'href' => site_url('os/imprimir/' . $idOs), 'attrs' => ['target' => '_blank', 'rel' => 'noopener']]) ?>
        </div>
    </header>

    <?php if (function_exists('trifaseEquipamentosHabilitados') && trifaseEquipamentosHabilitados()) {
        $this->load->view('trifase/equipamento');
    } else { ?>
        <section class="os-ref-bloco" id="os-identificacao" aria-labelledby="os-ref-identificacao">
            <h2 id="os-ref-identificacao">1. Identificação do equipamento</h2>
            <dl class="os-ref-grade"><div><dt>Equipamento</dt><dd><?= componenteConteudo(trim(strip_tags((string) $os->descricaoProduto)) !== '' ? osTextoExibicao($os->descricaoProduto) : 'Não informado') ?></dd></div></dl>
        </section>
    <?php } ?>

    <?php $this->load->view('trifase/os-recepcao'); ?>

    <?php $this->load->view('trifase/os-situacao', ['editarUrl' => $editarUrl]); ?>

    <section class="os-ref-bloco" id="os-analise" aria-labelledby="os-ref-analise">
        <h2 id="os-ref-analise">4. Análise técnica</h2>
        <?php $this->load->view('trifase/analise'); ?>
    </section>

    <section class="os-ref-bloco" id="os-pecas-servicos" aria-labelledby="os-ref-pecas">
        <h2 id="os-ref-pecas">5. Peças e serviços</h2>
        <?php foreach (['produto' => ['Peças da OS', 'peça', 'pilotopecas'], 'servico' => ['Serviços da OS', 'serviço', 'pilotoservicos']] as $tipoItem => [$tituloItem, $nomeItem, $parteItem]) { ?>
            <?php if ($tipoItem === 'servico') { ?><hr class="os-ref-linha"><?php } ?>
            <div class="os-ref-simples" id="<?= e('os-' . $tipoItem) ?>">
                <h3><?= e($tituloItem) ?></h3>
                <div data-os-parte="<?= e($parteItem) ?>"><?php $this->load->view('trifase/itens', ['tipoLista' => $tipoItem]); ?></div>
                <?php if ($pode['editar']) { ?>
                    <button type="button" class="os-ref-largo os-ref-botao" data-ref-abrir="<?= e('adicionar-' . $tipoItem) ?>" aria-expanded="false" aria-controls="<?= e('adicionar-' . $tipoItem) ?>"><?= icon('plus', ['class' => 'size-4']) ?><?= e('Adicionar ' . $nomeItem) ?></button>
                    <div id="<?= e('adicionar-' . $tipoItem) ?>" class="os-ref-local" hidden>
                        <?php $this->load->view('os/partes/formulario-item', ['tipoItem' => $tipoItem, 'prefixoItem' => 'piloto-' . $tipoItem]); ?>
                        <div class="os-ref-acoes"><button type="button" class="os-ref-botao" data-ref-cancelar="<?= e('adicionar-' . $tipoItem) ?>">Cancelar</button></div>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>
        <?php if (trifaseEstoqueHabilitado() && $permite('vCustoInterno')) { ?>
            <p><?= component('link', ['label' => 'Consultar custos internos do reparo', 'href' => site_url('trifase_estoque/os/' . $idOs)]) ?></p>
        <?php } ?>
        <?php if (trifaseFinanceiroHabilitado() && $verFinanceiro) { ?>
            <p><?= component('link', ['label' => 'Financeiro da OS: pagamentos, valores e saldo', 'href' => site_url('trifase_financeiro/visualizar/' . $idOs)]) ?></p>
        <?php } ?>
    </section>

    <section class="os-ref-bloco" id="os-orcamento" aria-labelledby="os-ref-orcamento">
        <h2 id="os-ref-orcamento">6. Orçamento e resposta do cliente</h2>
        <div data-os-parte="pilotoorcamentobloco"><?php $this->load->view('trifase/os-orcamento-bloco'); ?></div>
    </section>

    <?php if ($linkHabilitado) { ?>
        <section class="os-ref-bloco" id="os-link" aria-labelledby="os-ref-link">
            <h2 id="os-ref-link">7. Link público</h2>
            <?php $this->load->view('trifase/os-link-bloco'); ?>
        </section>
    <?php } ?>

    <?php $this->load->view('trifase/os-barra', ['editarUrl' => $editarUrl, 'verOrcamento' => $verOrcamento, 'verEntrega' => $verEntrega, 'linkHabilitado' => $linkHabilitado]); ?>
    <?php $this->load->view('trifase/os-janelas', ['editarUrl' => $editarUrl, 'editarTecnico' => $editarTecnico, 'verEntrega' => $verEntrega, 'verOrcamento' => $verOrcamento, 'linkHabilitado' => $linkHabilitado]); ?>
</div>

<?php if ($linkHabilitado) {
    $this->load->view('trifase/video');
    $this->load->view('trifase/galeria');
} ?>

<?php if ($pode['editar']) { ?>
    <?php foreach (['produto' => 'peça', 'servico' => 'serviço'] as $tipo => $rotulo) { ?>
        <form id="<?= e('form-excluir-' . $tipo) ?>" method="post" action="<?= e(site_url($tipo === 'produto' ? 'os/excluirProduto' : 'os/excluirServico')) ?>" hidden data-os-acao="<?= e($tipo) ?>">
            <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
            <input type="hidden" name="idItem" value="" data-modal-de="<?= e('excluir-' . $tipo) ?>" data-modal-valor="id">
        </form>
        <?= component('modal-confirm', ['id' => 'excluir-' . $tipo, 'title' => 'Remover ' . $rotulo . ' da OS?', 'message' => [new HtmlSeguro('<strong data-modal-valor="nome"></strong>'), ' sairá desta OS.' . ($tipo === 'produto' && $controle_estoque ? ' A quantidade voltará ao estoque.' : '') . ' O desconto geral, se houver, será removido porque o total muda.'], 'confirm_label' => 'Remover', 'confirm_attrs' => ['form' => 'form-excluir-' . $tipo]]) ?>
    <?php } ?>
<?php } ?>

<?php if ($editarTecnico) { ?>
    <form id="form-excluir-anotacao" method="post" action="<?= e(site_url('os/excluirAnotacao')) ?>" hidden data-os-acao="anotacao">
        <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
        <input type="hidden" name="idItem" value="" data-modal-de="excluir-anotacao" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', ['id' => 'excluir-anotacao', 'title' => 'Excluir anotação?', 'message' => [new HtmlSeguro('<strong data-modal-valor="nome"></strong>'), ' será removida da OS. Essa ação não pode ser desfeita.'], 'confirm_label' => 'Excluir', 'confirm_attrs' => ['form' => 'form-excluir-anotacao']]) ?>
    <form id="form-excluir-anexo" method="post" action="<?= e(site_url('os/excluirAnexo')) ?>" hidden data-os-acao="anexo">
        <input type="hidden" name="idOs" value="<?= e($idOs) ?>">
        <input type="hidden" name="idItem" value="" data-modal-de="excluir-anexo" data-modal-valor="id">
    </form>
    <?= component('modal-confirm', ['id' => 'excluir-anexo', 'title' => 'Excluir anexo?', 'message' => [new HtmlSeguro('<strong data-modal-valor="nome"></strong>'), ' será apagado do servidor. Essa ação não pode ser desfeita.'], 'confirm_label' => 'Excluir', 'confirm_attrs' => ['form' => 'form-excluir-anexo']]) ?>
<?php } ?>
