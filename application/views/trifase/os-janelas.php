<?php
/**
 * Janelas da tela da OS (sobre o <dialog> nativo, como o componente modal, mas com o conteúdo já existente das telas):
 *  - Anexos: fotografias, vídeos e documentos (galeria, publicar no link, excluir, enviar) e imagens da OS de origem;
 *  - Entrega: registrar, comprovante, corrigir e histórico de entregas;
 *  - Histórico: anotações internas e histórico de status;
 *  - Andamento: atualizar o andamento do serviço e registrar a conclusão real;
 *  - Identificação: corrigir os dados desta OS e ver as correções.
 * Cada conteúdo é o mesmo de antes (mesmos formulários e endpoints); só muda onde aparece. Ficam dentro de .trifase-os para
 * o módulo os/tela trocar os trechos [data-os-parte] também aqui dentro.
 *
 * @var object      $os
 * @var string|null $editarUrl
 * @var bool        $editarTecnico
 * @var bool        $verEntrega
 * @var bool        $verOrcamento
 * @var bool        $linkHabilitado
 */
$permiteJanela = fn (string $permissao): bool => $this->permission->checkPermission($this->session->userdata('permissao'), $permissao);
$janelas = [
    'os-dlg-anexos' => ['Anexos', 'anexos'],
    'os-dlg-historico' => ['Histórico', 'historico'],
];
if ($verOrcamento) {
    $janelas['os-dlg-orcamento'] = ['Orçamento', 'orcamento'];
}
if ($linkHabilitado) {
    $janelas['os-dlg-link'] = ['Link público', 'link'];
}
if ($verEntrega) {
    $janelas['os-dlg-entrega'] = ['Entrega', 'entrega'];
}
if ((trifaseAtendimentoHabilitado() && $permiteJanela('eOs')) || (trifaseFinanceiroHabilitado() && trifaseFinanceiroOsGerida($this->db, (int) $os->idOs) && $permiteJanela('eOs'))) {
    $janelas['os-dlg-andamento'] = ['Atualizar andamento', 'andamento'];
}
if (($pilotoPodeCorrigirEquipamento ?? false) || ($pilotoCorrecoesEquipamento ?? []) !== []) {
    $janelas['os-dlg-identificacao'] = ['Identificação do equipamento nesta OS', 'identificacao'];
}
?>
<?php foreach ($janelas as $idJanela => [$tituloJanela, $conteudoJanela]) { ?>
    <dialog id="<?= e($idJanela) ?>" data-module="componentes/modal" data-os-manter aria-labelledby="<?= e($idJanela . '-titulo') ?>" class="os-ref-janela m-auto w-[calc(100%-2rem)] max-w-3xl rounded-xl border border-border bg-surface p-0 text-text shadow-overlay backdrop:bg-backdrop backdrop:backdrop-blur-[1px]">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 rounded-t-xl border-b border-border bg-surface px-4 py-3 sm:px-6 sm:py-4">
            <h2 id="<?= e($idJanela . '-titulo') ?>" class="text-lg leading-snug font-semibold text-text"><?= e($tituloJanela) ?></h2>
            <button type="button" data-modal-fechar class="-m-1 inline-flex size-10 items-center justify-center rounded-md text-muted hover:bg-surface-subtle hover:text-text focus-visible:outline-3 focus-visible:outline-ring">
                <?= icon('x', ['class' => 'size-5']) ?>
                <span class="sr-only">Fechar</span>
            </button>
        </div>
        <div class="grid min-w-0 gap-4 px-4 py-4 text-body-md sm:px-6">
            <?php switch ($conteudoJanela) {
                case 'anexos':
                    $this->load->view('trifase/retorno-anexos-origem'); ?>
                    <div <?= js_module('trifase/anexos') ?>>
                        <?php if ($editarTecnico) { ?>
                            <details class="os-ref-detalhes" open>
                                <summary>Adicionar anexo</summary>
                                <?php $this->load->view('os/partes/formulario-anexo', ['prefixoAnexo' => 'piloto-anexo']); ?>
                            </details>
                        <?php } ?>
                        <div data-os-parte="pilotoanexos"><?php $this->load->view('os/partes/anexos', ['anexosSomenteConsulta' => ! $editarTecnico, 'publicacaoIntegrada' => true, 'anexosPublicosIds' => $pilotoPublicados ?? []]); ?></div>
                        <p class="trifase-os-ajuda">Novos anexos são privados. Marque Público para permitir sua visualização pelo link desta OS.</p>
                    </div>
                    <?php break;
                case 'historico':
                    $this->load->view('trifase/os-anotacoes-historico');
                    break;
                case 'entrega':
                    $this->load->view('trifase/entrega');
                    break;
                case 'orcamento':
                    if (($pilotoOrcamento ?? null) === null) { ?><p class="text-muted">A resposta do cliente é registrada sobre um orçamento publicado. Gere e publique o orçamento primeiro; depois o registro aparece aqui.</p><p><a class="os-ref-botao" href="<?= e(site_url('trifase_orcamentos/visualizar/' . (int) $os->idOs)) ?>">Gerar orçamento</a></p><?php }
                    if (($pilotoOrcamento ?? null) !== null && ! ($pilotoPodeRegistrarResposta ?? false)) { ?><p class="text-warning-ink">Seu perfil não tem permissão para registrar a resposta do cliente (é preciso poder editar OS, ver o financeiro e publicar orçamento). Peça a quem administra o sistema.</p><?php }
                    ?><div data-os-parte="pilotoorcamento"><?php $this->load->view('trifase/orcamento-resumo', ['respostaAberta' => true]); ?></div><?php
                    break;
                case 'link':
                    $this->load->view('trifase/os-link-painel');
                    break;
                case 'identificacao':
                    ?><div data-os-parte="pilotoidentificacaojanela"><?php $this->load->view('trifase/os-janela-identificacao'); ?></div><?php
                    break;
                default:
                    if (trifaseAtendimentoHabilitado() && $permiteJanela('eOs')) {
                        $this->load->view('trifase/andamento-tecnico', ['andamentoAberto' => true]);
                    } else { ?>
                        <form method="post" action="<?= e(site_url('trifase_financeiro/andamento/' . (int) $os->idOs)) ?>" class="grid gap-3" <?= js_module('formulario/padrao') ?>>
                            <input type="hidden" name="<?= e($this->security->get_csrf_token_name()) ?>" value="<?= e($this->security->get_csrf_hash()) ?>">
                            <?= component('select', ['name' => 'status', 'id' => 'piloto-andamento', 'label' => 'Andamento do serviço', 'selected' => $os->status, 'options' => ['Aberto' => 'Aberto', 'Em Andamento' => 'Em Andamento', 'Aguardando Peças' => 'Aguardando Peças', 'Finalizado' => 'Finalizado']]) ?>
                            <p class="text-caption text-muted">Finalizar registra a conclusão e a referência de garantia; os pagamentos são preservados.</p>
                            <?= component('button', ['label' => 'Salvar andamento', 'type' => 'submit']) ?>
                        </form>
                    <?php }
                    } ?>
        </div>
    </dialog>
<?php } ?>
