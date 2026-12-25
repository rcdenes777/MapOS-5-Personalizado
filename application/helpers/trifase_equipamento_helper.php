<?php

function trifaseEquipamentosHabilitados(): bool
{
    return filter_var($_ENV['TRIFASE_EQUIPAMENTOS_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN);
}

/** Identificações históricas continuam protegidas quando a extensão está desligada. */
function trifaseEquipamentoDaOs(object $db, int $id): ?object
{
    return $db->table_exists('trifase_os_equipamentos')
        ? ($db->where('os_id', $id)->get('trifase_os_equipamentos', 1)->row() ?: null) : null;
}

/** Alteração de cliente não transfere silenciosamente a unidade física. */
function trifaseEquipamentoClienteValido(object $db, int $osId, int $clienteId): bool
{
    $vinculo = trifaseEquipamentoDaOs($db, $osId);
    if ($vinculo === null) {
        return true;
    }
    $unidade = $db->where('id', (int) $vinculo->equipamento_id)->get('trifase_equipamentos', 1)->row();
    return $unidade !== null && (int) $unidade->cliente_id === $clienteId;
}

/** Usado só em documentos privados; não amplia a projeção do link público. */
function trifaseEquipamentoTextoDaOs(object $db, int $osId, string $descricao): string
{
    $vinculo = trifaseEquipamentoDaOs($db, $osId);
    if ($vinculo === null) {
        return $descricao;
    }
    $linhas = [$descricao, 'Marca: ' . $vinculo->marca, 'Modelo: ' . $vinculo->modelo];
    foreach (['selo' => 'Selo', 'serie' => 'Série', 'imei' => 'IMEI'] as $campo => $rotulo) {
        if ($vinculo->$campo !== '') {
            $linhas[] = $rotulo . ': ' . $vinculo->$campo;
        }
    }
    return implode("\n", $linhas);
}

/**
 * Texto de pesquisa: maiúsculas, só letras e números. Não corta depois de maiúsculas (ß vira SS e pode alongar): a identidade e a
 * pesquisa não perdem sufixo. O limite de 1000 caracteres de entrada só protege contra abuso; os campos têm 160. Nunca define sozinho a identidade.
 */
function trifaseCatalogoBusca(mixed $texto): string
{
    return is_string($texto) ? (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtoupper(mb_substr($texto, 0, 1000), 'UTF-8')) : '';
}

/** Escapa só os metacaracteres do LIKE (com ESCAPE '!'); o apóstrofo e demais caracteres ficam por conta do bind. */
function trifaseCatalogoLike(string $texto): string
{
    return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto);
}

/**
 * Tipos de código. Os três primeiros (além do principal, que é interno) são os campos fixos do cadastro e, nessa ordem, definem o
 * código principal (o usado no nome e no campo legado). "Não sei classificar" guarda um código cuja natureza é desconhecida.
 */
function trifaseCatalogoTiposCodigo(): array
{
    return ['principal' => 'Principal', 'pn' => 'Part Number (P/N)', 'pcb' => 'Código PCB / Chassi', 'modelo_placa' => 'Código do modelo da placa', 'oem' => 'OEM',
        'comercial' => 'Modelo comercial do aparelho', 'outro' => 'Não sei classificar'];
}

/** Os três campos fixos do cadastro, na ordem de prioridade do código principal. */
function trifaseCatalogoCodigosFixos(): array
{
    return ['pn', 'pcb', 'modelo_placa'];
}

/** Nome curto da identificação ("Marca · código"); sem código, só a marca. Único ponto de montagem: as comparações com a descrição da OS usam este. */
function trifaseEquipamentoNome(string $marca, string $modelo = ''): string
{
    $marca = trim($marca);
    $modelo = trim($modelo);

    return $modelo === '' ? $marca : $marca . ' · ' . $modelo;
}

/** Rótulo de uma referência do catálogo: com código, "Marca · código · revisão"; sem código, "Marca · linha · sem código · #id". */
function trifaseCatalogoRotulo(object $m): string
{
    $revisao = trim((string) ($m->revisao ?? ''));
    if (trim((string) $m->modelo) !== '') {
        return trifaseEquipamentoNome((string) $m->marca, (string) $m->modelo) . ($revisao !== '' ? ' · ' . $revisao : '');
    }

    return implode(' · ', array_filter([trim((string) $m->marca), trim((string) ($m->linha ?? '')), $revisao, 'sem código · #' . (int) $m->id], static fn ($x) => $x !== ''));
}

function trifaseCatalogoEstados(): array
{
    return ['nao_verificado' => 'Não verificado', 'comercial' => 'Comercial', 'documentado' => 'Documentado', 'validado_bancada' => 'Validado em bancada'];
}

/** Compatível com a chave histórica: sem revisão nem variante, o resultado é o mesmo de antes. */
function trifaseCatalogoChave(string $tipo, string $marca, string $nome, string $revisao = '', string $variante = ''): string
{
    $normalizar = static fn (string $s): string => mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($s)), 'UTF-8');
    $partes = [$tipo, $normalizar($marca), $normalizar($nome)];
    if ($revisao !== '' || $variante !== '') {
        $partes[] = $normalizar($revisao);
        $partes[] = $normalizar($variante);
    }

    return hash('sha256', json_encode($partes, JSON_THROW_ON_ERROR));
}

/**
 * Atributos que a OS não repete como campo próprio porque o tipo já diz a mesma coisa: em placa Condensadora ou Evaporadora a "Função da
 * placa" não acrescenta nada. O atributo continua no cadastro geral e em qualquer dado já gravado; só deixa de ser pedido na tela da OS.
 *
 * @return list<string>
 */
function trifaseCatalogoChavesRedundantesNaOs(?string $tipoChave): array
{
    return in_array($tipoChave, ['placa_condensadora', 'placa_evaporadora'], true) ? ['funcao_placa'] : [];
}

/**
 * Campos da identificação do equipamento para a visualização da OS, na ordem do protótipo aprovado:
 * "principais" (categoria, tipo, marca, linha, aplicação e cada código da placa, um por linha) e "complementares"
 * (demais atributos do tipo, revisão, variante), estes recolhidos por padrão. Só entra o que é aplicável ao tipo:
 * atributos de outros tipos nunca aparecem e um atributo do tipo sem valor é mostrado como "Não informado".
 * Sem retrato técnico (OS anterior ao catálogo), só marca e código/modelo, sem inventar tipo nem atributos.
 *
 * @return array{principais: list<array{0: string, 1: string}>, complementares: list<array{0: string, 1: string}>, retrato: bool, imei: bool}
 */
function trifaseOsReferenciaCampos(object $db, object $equipamento): array
{
    $retrato = is_string($equipamento->referencia ?? null) ? json_decode($equipamento->referencia, true) : null;
    $retrato = is_array($retrato) ? $retrato : null;
    $tipoChave = is_array($retrato['tipo'] ?? null) && is_string($retrato['tipo']['chave'] ?? null) ? $retrato['tipo']['chave'] : null;
    $limpo = static fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;
    $principais = [];
    // IMEI só existe em aparelho recebido como celular (o tipo do cadastro ou o tipo legado) ou quando já foi informado.
    $tipoLegado = (string) ($equipamento->tipo ?? '');
    $registro = $tipoChave === null ? null : $db->select('id, recebido')->where(['grupo' => 'tipo_equipamento', 'chave' => $tipoChave])->get('trifase_catalogo_vocabulario', 1)->row();
    $imei = $limpo($equipamento->imei ?? null) !== null || ($registro->recebido ?? $tipoLegado) === 'celular';
    if ($retrato === null) {
        $principais[] = ['Marca', $limpo($equipamento->marca ?? null) ?? 'Não informada'];
        $principais[] = ['Modelo ou código', $limpo($equipamento->modelo ?? null) ?? 'Não informado'];

        return ['principais' => $principais, 'complementares' => [], 'retrato' => false, 'imei' => $imei];
    }
    foreach (['categoria' => 'Categoria', 'tipo' => 'Tipo'] as $campo => $rotulo) {
        if (is_array($retrato[$campo] ?? null) && $limpo($retrato[$campo]['rotulo'] ?? null) !== null) {
            $principais[] = [$rotulo, $limpo($retrato[$campo]['rotulo'])];
        }
    }
    // Identificação EFETIVA (a da OS, com as correções já aplicadas); o retrato da entrada continua guardado e só é
    // mostrado como "na entrada" quando a correção mudou o que ele diz.
    // Sensível à caixa: corrigir só a grafia (VELHO-1 -> velho-1) também é uma correção a mostrar; a busca continua normalizada.
    $igual = static fn (mixed $a, mixed $b): bool => trim((string) $a) === trim((string) $b);
    $marcaCorrigida = ! $igual($equipamento->marca ?? '', $retrato['marca'] ?? '');
    $modeloCorrigido = ! $igual($equipamento->modelo ?? '', $retrato['modelo'] ?? '');
    $principais[] = ['Marca', $limpo($equipamento->marca ?? null) ?? $limpo($retrato['marca'] ?? null) ?? 'Não informada'];
    if ($limpo($retrato['linha'] ?? null) !== null) {
        $principais[] = ['Linha / Família', $limpo($retrato['linha'])];
    }
    $valores = [];
    foreach (is_array($retrato['atributos'] ?? null) ? $retrato['atributos'] : [] as $atributo) {
        if (is_array($atributo) && is_string($atributo['chave'] ?? null) && $limpo($atributo['valor'] ?? null) !== null) {
            $valores[$atributo['chave']] = ['rotulo' => (string) ($atributo['rotulo'] ?? $atributo['chave']), 'valor' => $limpo($atributo['valor']), 'unidade' => $limpo($atributo['unidade'] ?? null)];
        }
    }
    if (isset($valores['aplicacao'])) {
        $principais[] = [$valores['aplicacao']['rotulo'], $valores['aplicacao']['valor']];
        unset($valores['aplicacao']);
    }
    // Cada código da placa em sua própria linha, com o nome do código. O principal só aparece se nenhum outro o repete.
    $codigos = array_values(array_filter(is_array($retrato['codigos'] ?? null) ? $retrato['codigos'] : [], static fn ($c) => is_array($c) && is_string($c['valor'] ?? null) && trim($c['valor']) !== ''));
    $rotulos = trifaseCatalogoTiposCodigo();
    $ordem = ['modelo_placa' => 0, 'pn' => 1, 'pcb' => 2];
    usort($codigos, static fn ($a, $b) => ($ordem[$a['tipo'] ?? ''] ?? 9) <=> ($ordem[$b['tipo'] ?? ''] ?? 9));
    if ($modeloCorrigido) {
        $principais[] = ['Código principal ou modelo (corrigido nesta OS)', $limpo($equipamento->modelo ?? null) ?? 'Não informado'];
    }
    $buscas = array_map(static fn ($c) => trifaseCatalogoBusca((string) $c['valor']), array_filter($codigos, static fn ($c) => ($c['tipo'] ?? '') !== 'principal'));
    foreach ($codigos as $codigo) {
        if (($codigo['tipo'] ?? '') === 'principal' && in_array(trifaseCatalogoBusca((string) $codigo['valor']), $buscas, true)) {
            continue;
        }
        // Rótulos do protótipo aprovado da OS: "PCB / Chassi" (o cadastro geral continua "Código PCB / Chassi").
        $rotuloCodigo = ($codigo['tipo'] ?? '') === 'pcb' ? 'PCB / Chassi' : ($rotulos[$codigo['tipo'] ?? ''] ?? 'Código');
        $principais[] = [$rotuloCodigo . ($modeloCorrigido ? ' (na entrada)' : ''), trim((string) $codigo['valor'])];
    }
    // Atributos do tipo: os definidos (ativos) com "Não informado" quando faltam, mais os gravados que depois foram desativados.
    $definicoes = $registro === null ? [] : trifaseCatalogoAtributos($db)->definicoes((int) $registro->id, true);
    $tecnicas = [];
    $extras = [];
    foreach ($definicoes as $definicao) {
        if ($definicao->chave === 'aplicacao') {
            continue;
        }
        $texto = isset($valores[$definicao->chave]) ? $valores[$definicao->chave]['valor'] . (($valores[$definicao->chave]['unidade'] ?? null) !== null && ! str_contains($valores[$definicao->chave]['valor'], (string) $valores[$definicao->chave]['unidade']) ? ' ' . $valores[$definicao->chave]['unidade'] : '') : 'Não informado';
        unset($valores[$definicao->chave]);
        if ($definicao->grupo === 'complementar') {
            $extras[] = [$definicao->rotulo, $texto];
        } else {
            $tecnicas[] = [$definicao->rotulo, $texto];
        }
    }
    $complementares = $tecnicas;
    $complementares[] = ['Revisão', $limpo($retrato['revisao'] ?? null) ?? 'Não informada'];
    if ($limpo($retrato['variante'] ?? null) !== null) {
        $complementares[] = ['Variante', $limpo($retrato['variante'])];
    }
    if ($marcaCorrigida && $limpo($retrato['marca'] ?? null) !== null) {
        $complementares[] = ['Marca na entrada', $limpo($retrato['marca'])];
    }
    foreach ($valores as $restante) {
        $complementares[] = [$restante['rotulo'], $restante['valor']];
    }
    foreach ($extras as $extra) {
        $complementares[] = $extra;
    }

    return ['principais' => $principais, 'complementares' => $complementares, 'retrato' => true, 'imei' => $imei];
}

/**
 * Linha-resumo da referência para o bloco recolhido da OS: categoria · tipo · marca · linha · códigos de identificação.
 *
 * @param list<object> $codigos
 */
function trifaseCatalogoResumo(object $ref, ?object $tipo, ?object $categoria, array $codigos): string
{
    $partes = [$categoria->rotulo ?? null, $tipo->rotulo ?? 'Sem classificação', trim((string) $ref->marca), trim((string) ($ref->linha ?? ''))];
    $classes = ['pn' => 'P/N', 'pcb' => 'PCB/Chassi', 'modelo_placa' => 'Modelo da placa'];
    $achou = false;
    foreach ($classes as $tipoCodigo => $rotulo) {
        foreach ($codigos as $codigo) {
            if ($codigo->tipo === $tipoCodigo) {
                $partes[] = $rotulo . ' ' . $codigo->valor;
                $achou = true;
                break;
            }
        }
    }
    if (! $achou && trim((string) $ref->modelo) !== '') {
        $partes[] = 'Código ' . trim((string) $ref->modelo);
    }
    if (trim((string) ($ref->revisao ?? '')) !== '') {
        $partes[] = 'Rev. ' . trim((string) $ref->revisao);
    }

    return implode(' · ', array_filter($partes, static fn ($p) => $p !== null && $p !== ''));
}

/** Cadastro sem nenhum código: a chave é própria de cada registro, então dois cadastros sem código nunca são tratados como duplicados. */
function trifaseCatalogoChaveSemCodigo(): string
{
    return hash('sha256', 'sem-codigo|' . bin2hex(random_bytes(16)));
}

/** Guarda contra duplicidade acidental: variantes legítimas se distinguem pela diferença explícita. */
function trifaseCatalogoIdentidade(string $tipo, string $marca, string $nome, string $revisao = '', string $variante = ''): string
{
    return hash('sha256', json_encode([$tipo, trifaseCatalogoBusca($marca), trifaseCatalogoBusca($nome), trifaseCatalogoBusca($revisao), trifaseCatalogoBusca($variante)], JSON_THROW_ON_ERROR));
}

/**
 * Tipos de equipamento ativos para o seletor, agrupados pela categoria no rótulo. Um tipo inativo só aparece se já for o escolhido.
 *
 * @return array<int, string> id => "Categoria · Tipo"
 */
function trifaseCatalogoTipos(?object $db, ?int $incluir = null): array
{
    if ($db === null || ! $db->table_exists('trifase_catalogo_vocabulario')) {
        return [];
    }
    $linhas = $db->select('t.id, t.rotulo, t.ativo, c.rotulo AS categoria')->from('trifase_catalogo_vocabulario t')
        ->join('trifase_catalogo_vocabulario c', "c.grupo = 'categoria' AND c.chave = t.categoria_chave", 'left')
        ->where('t.grupo', 'tipo_equipamento')->order_by('c.rotulo')->order_by('t.rotulo')->get()->result();
    // O nome do tipo basta (cabe em tela estreita); a categoria só aparece quando dois tipos têm o mesmo nome.
    $repetidos = array_filter(array_count_values(array_map(static fn ($l) => $l->rotulo, $linhas)), static fn ($n) => $n > 1);
    $saida = [];
    foreach ($linhas as $linha) {
        if ((int) $linha->ativo === 1 || (int) $linha->id === $incluir) {
            $nome = $linha->rotulo . (isset($repetidos[$linha->rotulo]) && $linha->categoria !== null ? ' (' . $linha->categoria . ')' : '');
            $saida[(int) $linha->id] = $nome . ((int) $linha->ativo === 1 ? '' : ' (desativado)');
        }
    }

    return $saida;
}

/** Modelo de atributos criado sob demanda: helpers são incluídos antes de CI_Model existir, então o require fica aqui dentro. */
/**
 * Linhas "+ Adicionar outro código" enviadas pelo formulário (listas de classificação e de código) como JSON de {tipo, valor}, sem as vazias.
 * Devolve '' quando não houve nenhuma. A validação dos tipos e do tamanho é feita pelo catálogo ao criar a referência.
 */
function trifaseCatalogoExtrasDoPost(mixed $tipos, mixed $valores): string
{
    $saida = [];
    foreach (is_array($valores) ? array_values($valores) : [] as $n => $valor) {
        $tipo = is_array($tipos) ? (array_values($tipos)[$n] ?? '') : '';
        if (is_string($valor) && is_string($tipo) && trim($valor) !== '') {
            $saida[] = ['tipo' => $tipo === '' ? 'outro' : $tipo, 'valor' => $valor];
        }
    }

    return $saida === [] ? '' : json_encode($saida, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

/**
 * Tudo o que o bloco "Informações técnicas do equipamento" precisa de uma referência cadastrada.
 *
 * @return array{ref: object, codigos: list<object>, tipo: ?object, categoria: ?object, resumo: string, versao: int}|null
 */
function trifaseCatalogoBlocoDaReferencia(object $db, int $id): ?array
{
    require_once APPPATH . 'models/Trifase_catalogo_model.php';
    $ref = $id > 0 ? $db->where('id', $id)->get('trifase_equipamento_modelos', 1)->row() : null;
    if (! $ref) {
        return null;
    }
    $catalogo = new Trifase_catalogo_model();
    $catalogo->db = $db;
    $codigos = $catalogo->codigos($id);
    $tipo = $ref->tipo_id === null ? null : $catalogo->atributos()->tipo((int) $ref->tipo_id);
    $categoria = $tipo === null ? null : ($db->where(['grupo' => 'categoria', 'chave' => $tipo->categoria_chave])->get('trifase_catalogo_vocabulario', 1)->row() ?: null);

    return ['ref' => $ref, 'codigos' => $codigos, 'tipo' => $tipo, 'categoria' => $categoria, 'resumo' => trifaseCatalogoResumo($ref, $tipo, $categoria, $codigos), 'versao' => $catalogo->versao($id)];
}

function trifaseCatalogoAtributos(object $db): Trifase_catalogo_atributo_model
{
    require_once APPPATH . 'models/Trifase_catalogo_atributo_model.php';
    $modelo = new Trifase_catalogo_atributo_model();
    $modelo->db = $db;

    return $modelo;
}
