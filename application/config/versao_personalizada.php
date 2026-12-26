<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
| Versão do MapOS 5 Personalizado (convenção própria; NÃO é SemVer estrito).
|
| Formato: <versão oficial de origem>.<N>, p. ex. 5.2.2.1. As três primeiras partes são a versão do
| Map-OS oficial em que esta distribuição se baseia (`app_version`, em config.php, que continua sendo a
| versão OFICIAL de origem). N conta os lançamentos do Personalizado em produção sobre aquela base.
|
| - N só sobe numa implantação autorizada em produção; commits, testes, documentação e limpeza de
|   branches não mudam este arquivo. Não existe numeração retroativa.
| - Este arquivo não existe no upstream: uma integração do upstream não o sobrescreve. Se a base oficial
|   mudar, VersaoPersonalizadaTest falha até que a versão seja refeita de propósito (N volta a 1).
| - Para alterar: php scripts/release/release.php preparar <N>  (nunca à mão).
*/
$config['app_versao_personalizada'] = '5.2.2.1';
