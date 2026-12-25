<?php
/**
 * Bloco 6: orçamento e resposta do cliente, em resumo (como no protótipo): situação do orçamento, resposta do cliente e dois
 * botões largos. As regras e os formulários (registrar a aprovação ou a recusa informada por WhatsApp, telefone ou
 * presencialmente, regularização tardia, consulta às versões) são os de sempre e ficam no painel Orçamento (os-janelas.php).
 * Quem não vê valores recebe só a resposta do cliente, sem nome, itens ou valores. Trecho [data-os-parte="pilotoorcamentobloco"].
 *
 * @var object $os
 */
$verOrcamentoBloco = function_exists('trifaseOrcamentoHabilitado') && trifaseOrcamentoHabilitado() && $this->permission->checkPermission($this->session->userdata('permissao'), 'vLancamento');
$orcamentoAtual = $pilotoOrcamento ?? null;
$resposta = $pilotoRespostaCliente ?? null;
?>
<?php if ($verOrcamentoBloco) { ?>
    <?php if ($orcamentoAtual === null) { ?>
        <p>Nenhum orçamento publicado.</p>
        <a class="os-ref-largo os-ref-botao" href="<?= e(site_url('trifase_orcamentos/visualizar/' . (int) $os->idOs)) ?>"><?= icon('plus', ['class' => 'size-4']) ?>Gerar orçamento</a>
    <?php } else { ?>
        <p class="text-label-md"><?= e('Versão ' . (int) $orcamentoAtual->numero . ' · ' . trifaseOrcamentoSituacao($pilotoOrcamentoDecisao ?? null)) ?></p>
        <?php if (! ($pilotoOrcamentoValido ?? false)) { ?><p class="text-warning-ink">Versão indisponível no link: confira o orçamento antes de executar.</p><?php } ?>
        <a class="os-ref-largo os-ref-botao" href="<?= e(site_url('trifase_orcamentos/visualizar/' . (int) $os->idOs)) ?>">Consultar orçamento e versões</a>
    <?php } ?>
<?php } else { ?>
    <p class="text-muted">Valores e orçamento aparecem para perfis com acesso ao financeiro.</p>
<?php } ?>
<hr class="os-ref-linha">
<small>Resposta do cliente</small>
<?php if ($resposta !== null) { ?>
    <p class="os-ref-resposta">
        <?= e($resposta['tipo'] === 'aprovar' ? 'Aprovado pelo cliente em ' : 'Recusado pelo cliente em ') ?><time datetime="<?= e(date('c', strtotime($resposta['criado_em']))) ?>"><?= e(date('d/m/Y', strtotime($resposta['criado_em'])) . ' às ' . date('H:i', strtotime($resposta['criado_em']))) ?></time>
    </p>
    <?php if (! $resposta['atual']) { ?><p class="text-caption text-warning-ink">Resposta de uma versão indisponível ou alterada. Confira o orçamento antes de executar.</p><?php } ?>
<?php } else { ?>
    <p>Nenhuma resposta registrada.</p>
<?php } ?>
<?php if ($verOrcamentoBloco && $orcamentoAtual !== null) { ?>
    <button type="button" class="os-ref-largo os-ref-botao" data-modal-abrir="os-dlg-orcamento">Registrar aprovação ou recusa</button>
<?php } ?>
