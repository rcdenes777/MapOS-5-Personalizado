<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Abrindo acompanhamento</title>
    <link rel="stylesheet" href="<?= e($basePublica . 'assets/dist/app.css') ?>">
    <script defer src="<?= e($urlScript) ?>"></script>
</head>
<body class="bg-bg text-text">
<main class="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-4 p-6">
    <h1 class="font-display text-heading-lg">Acompanhamento de ordens de serviço</h1>
    <p data-portal-estado class="text-muted">Verificando o link…</p>
    <noscript>
        <p class="text-muted">Ative o JavaScript para abrir este link ou solicite o link individual da ordem de serviço.</p>
    </noscript>
    <form id="portal-sessao" method="post" action="<?= e($urlSessao) ?>" data-painel="<?= e($urlPainel) ?>" hidden>
        <input type="hidden" name="<?= e($csrfNome) ?>" value="<?= e($csrfValor) ?>">
        <input type="hidden" name="token" value="">
        <button type="submit">Continuar</button>
    </form>
</main>
</body>
</html>
