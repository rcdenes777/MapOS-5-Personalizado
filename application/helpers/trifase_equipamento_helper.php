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
    return ['principal' => 'Principal', 'pn' => 'Part Number (P/N)', 'pcb' => 'PCB / Chassi', 'modelo_placa' => 'Código do modelo da placa', 'oem' => 'OEM',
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
function trifaseCatalogoAtributos(object $db): Trifase_catalogo_atributo_model
{
    require_once APPPATH . 'models/Trifase_catalogo_atributo_model.php';
    $modelo = new Trifase_catalogo_atributo_model();
    $modelo->db = $db;

    return $modelo;
}
