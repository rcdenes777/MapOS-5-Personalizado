<?php
/**
 * Bloco 3: situação e prazos. Andamento, previsão de entrega e técnico responsável (protótipo), mais os dados que já
 * existiam na tela: contato do cliente, garantia concedida (ou prazo da OS de origem), conclusão técnica, cancelamento e
 * retorno em garantia. "Atualizar andamento" abre a janela com os formulários de sempre.
 *
 * @var object $os
 */
$permiteSituacao = fn (string $permissao): bool => $this->permission->checkPermission($this->session->userdata('permissao'), $permissao);
$contato = trim(implode(' · ', array_filter([$os->celular_cliente, $os->telefone_cliente])));
$podeAtualizar = (trifaseAtendimentoHabilitado() && $permiteSituacao('eOs'))
    || (trifaseFinanceiroHabilitado() && trifaseFinanceiroOsGerida($this->db, (int) $os->idOs) && $permiteSituacao('eOs'));
?>
<section class="os-ref-bloco" id="os-situacao" aria-labelledby="os-ref-situacao">
    <h2 id="os-ref-situacao">3. Situação e prazos</h2>
    <dl class="os-ref-grade">
        <div><dt>Andamento</dt><dd><strong><?= e($os->status) ?></strong></dd></div>
        <div><dt>Previsão de entrega</dt><dd><?= e(dataBr($os->dataFinal) ?: 'Não informada') ?></dd></div>
        <div><dt>Técnico responsável</dt><dd><?= e($os->nome) ?></dd></div>
        <div><dt>Contato do cliente</dt><dd><?= e($contato !== '' ? $contato : 'Não informado') ?></dd></div>
        <?php if (($pilotoRetorno ?? null) !== null) { ?>
            <div><dt>Prazo da OS de origem</dt><dd><?= e($pilotoRetorno->vencimento_origem ? 'Até ' . dataBr($pilotoRetorno->vencimento_origem) : 'Sem prazo informado') ?></dd></div>
        <?php } else { ?>
            <div><dt>Garantia concedida</dt><dd><?= e((int) $os->garantia > 0 ? (int) $os->garantia . ' dias' . ($garantia_ate ? ' · até ' . dataBr($garantia_ate) : '') : 'Não informada') ?></dd></div>
        <?php } ?>
    </dl>
    <?php if (! empty($os->trifase_garantia_inicio)) { ?>
        <p class="os-ref-nota"><?= e('Conclusão técnica registrada em ' . dataBr($os->trifase_garantia_inicio)) ?></p>
    <?php } ?>
    <?php if ($podeAtualizar) { ?>
        <button type="button" class="os-ref-largo os-ref-botao" data-modal-abrir="os-dlg-andamento">Atualizar andamento</button>
    <?php } ?>

    <?php if (($pilotoRetorno ?? null) !== null) { ?>
        <div class="os-ref-sub">
            <h3>Retorno em garantia</h3>
            <p class="text-label-md"><?= e(trifaseRetornoCobertura($pilotoRetornoAvaliacao)) ?></p>
            <p class="text-muted"><?= e('OS de origem #' . (int) $pilotoRetorno->origem_id . ($pilotoRetorno->vencimento_origem ? ' · prazo original até ' . dataBr($pilotoRetorno->vencimento_origem) : ' · sem prazo informado')) ?></p>
            <a class="os-ref-botao" href="<?= e(site_url('trifase_retornos/visualizar/' . (int) $os->idOs)) ?>">Avaliação e histórico do retorno</a>
        </div>
    <?php } elseif (function_exists('trifaseRetornoHabilitado') && trifaseRetornoHabilitado() && ($pilotoEquipamento ?? null) !== null && $os->status === 'Finalizado' && ! empty($os->trifase_garantia_inicio) && $permiteSituacao('aOs') && $permiteSituacao('eOs')) { ?>
        <div class="os-ref-sub">
            <h3>Equipamento voltou?</h3>
            <p class="text-muted">Registre outro atendimento e preserve esta OS e seu prazo de garantia.</p>
            <a class="os-ref-botao" href="<?= e(site_url('trifase_retornos/novo/' . (int) $os->idOs)) ?>">Registrar retorno em garantia</a>
        </div>
    <?php } ?>
    <?php if ($pilotoCancelamentoDisponivel ?? false) { ?>
        <div class="os-ref-sub">
            <h3>Cancelamento da OS</h3>
            <p><?= e(match ($pilotoCancelamento->tipo ?? '') {
                'solicitar' => 'Cancelamento solicitado — conferir etapas', 'confirmar' => 'Cancelamento confirmado', 'retirar' => 'Pedido retirado; atendimento preservado', default => 'Nenhum pedido registrado'
            }) ?></p>
            <a class="os-ref-botao" href="<?= e(site_url('trifase_cancelamentos/visualizar/' . (int) $os->idOs)) ?>"><?= e(($pilotoCancelamento->tipo ?? '') === 'solicitar' ? 'Continuar cancelamento' : 'Pedido e histórico de cancelamento') ?></a>
        </div>
    <?php } ?>
</section>
