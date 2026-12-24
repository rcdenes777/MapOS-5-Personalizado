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

/** Texto de pesquisa: maiúsculas, só letras e números. Nunca define sozinho a identidade. */
function trifaseCatalogoBusca(mixed $texto): string
{
    return is_string($texto) ? mb_substr((string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtoupper($texto, 'UTF-8')), 0, 120) : '';
}

/** Tipos de código são estruturais (a pesquisa e a Tarefa 003 dependem deles); as classificações ficam no vocabulário. */
function trifaseCatalogoTiposCodigo(): array
{
    return ['principal' => 'Principal', 'pcb' => 'PCB', 'pn' => 'P/N', 'oem' => 'OEM', 'chassi' => 'Chassi', 'comercial' => 'Modelo comercial', 'outro' => 'Outro'];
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

/** Guarda contra duplicidade acidental: variantes legítimas se distinguem pela diferença explícita. */
function trifaseCatalogoIdentidade(string $tipo, string $marca, string $nome, string $revisao = '', string $variante = ''): string
{
    return hash('sha256', json_encode([$tipo, trifaseCatalogoBusca($marca), trifaseCatalogoBusca($nome), trifaseCatalogoBusca($revisao), trifaseCatalogoBusca($variante)], JSON_THROW_ON_ERROR));
}

/**
 * Listas editáveis do catálogo (categoria, tipo, tecnologia, aplicação, função da placa) para os formulários.
 *
 * @return array<string, array<string, string>> grupo => [chave => rótulo, com a categoria quando restrita]
 */
function trifaseCatalogoOpcoes(?object $db, bool $todas = false): array
{
    $saida = array_fill_keys(['categoria', 'tipo_equipamento', 'tecnologia', 'aplicacao', 'funcao_placa'], []);
    if ($db === null || ! $db->table_exists('trifase_catalogo_vocabulario')) {
        return $saida;
    }
    $categorias = [];
    foreach ($db->order_by('rotulo')->get('trifase_catalogo_vocabulario')->result() as $linha) {
        if ($linha->grupo === 'categoria') {
            $categorias[$linha->chave] = $linha->rotulo;
        }
        if (! $todas && ! (int) $linha->ativo) {
            continue;
        }
        $saida[$linha->grupo][$linha->chave] = $linha->rotulo . ($linha->categoria_chave !== null ? ' · ' . ($categorias[$linha->categoria_chave] ?? $linha->categoria_chave) : '');
    }

    return $saida;
}
