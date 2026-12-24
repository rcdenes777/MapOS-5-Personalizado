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
    $saida = [];
    foreach ($linhas as $linha) {
        if ((int) $linha->ativo === 1 || (int) $linha->id === $incluir) {
            $saida[(int) $linha->id] = ($linha->categoria !== null ? $linha->categoria . ' · ' : '') . $linha->rotulo . ((int) $linha->ativo === 1 ? '' : ' (desativado)');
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
