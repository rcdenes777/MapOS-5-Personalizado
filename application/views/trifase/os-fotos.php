<?php
/**
 * Fotografias da recepção: as imagens anexadas à OS, em miniaturas. Trecho [data-os-parte="pilotofotos"], renderizado
 * de novo pelo servidor depois de enviar ou excluir arquivos. A gestão completa (vídeos, documentos, publicar, excluir)
 * fica na janela Anexos.
 *
 * @var list<object> $anexos
 */
require_once APPPATH . 'helpers/trifase_publico_helper.php';
$galeriaFotos = trifasePublicoHabilitado() && $this->permission->checkPermission($this->session->userdata('permissao'), 'eOs');
$fotos = [];
foreach ($anexos as $indiceAnexo => $anexoFoto) {
    $extensaoFoto = strtolower((string) pathinfo((string) $anexoFoto->anexo, PATHINFO_EXTENSION));
    if (! in_array($extensaoFoto, ['jpg', 'jpeg', 'png', 'gif'], true) || armazenamentoArquivoDoAnexo($anexoFoto) === null) {
        continue;
    }
    $fotos[] = ['anexo' => $anexoFoto, 'nome' => 'Anexo ' . ($indiceAnexo + 1) . ' (' . strtoupper($extensaoFoto) . ')'];
}
?>
<?php if ($fotos === []) { ?>
    <p class="text-muted">Nenhuma fotografia registrada.</p>
<?php } else { ?>
    <ul class="os-ref-fotos" aria-label="Fotografias da recepção">
        <?php foreach ($fotos as $foto) {
            $idFoto = (int) $foto['anexo']->idAnexos;
            $urlImagemFoto = site_url('os/anexo/' . $idFoto);
            $temMiniatura = ! empty($foto['anexo']->thumb) && armazenamentoArquivoDoAnexo($foto['anexo'], true) !== null;
            $urlMiniaturaFoto = $temMiniatura ? site_url('os/anexo/' . $idFoto . '/thumb') : $urlImagemFoto; ?>
            <li>
                <?php if ($galeriaFotos) {
                    $this->load->view('trifase/miniatura', ['nomeMiniatura' => $foto['nome'], 'urlMiniatura' => $urlMiniaturaFoto, 'urlImagem' => $urlImagemFoto, 'urlVideo' => null, 'urlDownload' => site_url('os/downloadanexo/' . $idFoto), 'extensaoMiniatura' => '']);
                } else { ?>
                    <a href="<?= e(componenteUrl($urlImagemFoto)) ?>" target="_blank" rel="noopener"><img src="<?= e(componenteUrl($urlMiniaturaFoto)) ?>" alt="<?= e($foto['nome']) ?>" loading="lazy"></a>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
<?php } ?>
