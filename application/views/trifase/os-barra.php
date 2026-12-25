<?php
/**
 * Barra de ações fixa na base da janela: exatamente seis ações, ícone com texto, sempre visível (computador e celular).
 * Não é rodapé: acompanha a janela, fica ao lado da barra lateral no computador e respeita a área segura do celular.
 * Como no protótipo, Anexos, Orçamento, Link público, Entrega e Histórico abrem um painel (janela) e Editar OS é a navegação de sempre. Quando a ação não está disponível (permissão ou módulo desligado), o botão continua na barra, desativado,
 * com o motivo no texto de apoio.
 *
 * @var string|null $editarUrl
 * @var bool        $verOrcamento
 * @var bool        $verEntrega
 * @var bool        $linkHabilitado
 */
$acoesBarra = [
    ['Editar OS', 'pencil', $editarUrl !== null ? ['href' => $editarUrl] : null, 'Sem permissão para editar esta OS'],
    ['Anexos', 'paperclip', ['dialog' => 'os-dlg-anexos'], null],
    ['Orçamento', 'file-text', ($verOrcamento ? ['dialog' => 'os-dlg-orcamento'] : null), 'Orçamento disponível para perfis com acesso ao financeiro'],
    ['Link público', 'link', ($linkHabilitado ? ['dialog' => 'os-dlg-link'] : null), 'Link público indisponível para este perfil ou módulo'],
    ['Entrega', 'package', ($verEntrega ? ['dialog' => 'os-dlg-entrega'] : null), 'Módulo de entrega desligado'],
    ['Histórico', 'history', ['dialog' => 'os-dlg-historico'], null],
];
?>
<nav class="os-ref-barra" aria-label="Ações da OS">
    <?php foreach ($acoesBarra as [$rotuloBarra, $iconeBarra, $destino, $motivoBarra]) { ?>
        <?php if ($destino === null) { ?>
            <button type="button" disabled aria-disabled="true" title="<?= e($motivoBarra) ?>"><?= icon($iconeBarra, ['class' => 'size-6']) ?><span><?= e($rotuloBarra) ?></span></button>
        <?php } elseif (isset($destino['href'])) { ?>
            <a href="<?= e($destino['href']) ?>"><?= icon($iconeBarra, ['class' => 'size-6']) ?><span><?= e($rotuloBarra) ?></span></a>
        <?php } else { ?>
            <button type="button" data-modal-abrir="<?= e($destino['dialog']) ?>"><?= icon($iconeBarra, ['class' => 'size-6']) ?><span><?= e($rotuloBarra) ?></span></button>
        <?php } ?>
    <?php } ?>
</nav>
