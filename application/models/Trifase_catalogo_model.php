<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

/** Possível duplicidade: a tela mostra as referências parecidas e pede a diferença explícita. */
final class Trifase_catalogo_duplicidade extends DomainException
{
    /** @param list<object> $parecidos */
    public function __construct(public readonly array $parecidos, string $message)
    {
        parent::__construct($message);
    }
}

/**
 * Referência técnica (tabela legada trifase_equipamento_modelos) com códigos tipados e listas editáveis.
 * Não decide equivalência entre placas e nunca une cadastros: só avisa e bloqueia o duplicado acidental.
 * Não abre transação: roda dentro da transação do chamador (OS, garantia, cadastros).
 */
class Trifase_catalogo_model extends CI_Model
{
    /** Grupos do vocabulário extensível; os valores vêm do banco, não do código. */
    public const GRUPOS = [
        'categoria' => 'Categoria do equipamento',
        'tipo_equipamento' => 'Tipo de equipamento',
        'tecnologia' => 'Tecnologia',
        'aplicacao' => 'Aplicação',
        'funcao_placa' => 'Função da placa',
    ];

    /** @return array<string, string> chave => rótulo */
    public function vocabulario(string $grupo, ?string $categoria = null, bool $apenasAtivos = true): array
    {
        $this->db->where('grupo', $grupo)->order_by('rotulo');
        if ($apenasAtivos) {
            $this->db->where('ativo', 1);
        }
        if ($categoria !== null && $grupo !== 'categoria') {
            $this->db->group_start()->where('categoria_chave IS NULL', null, false)->or_where('categoria_chave', $categoria)->group_end();
        }

        return array_column($this->db->get('trifase_catalogo_vocabulario')->result_array(), 'rotulo', 'chave');
    }

    /** @return list<object> */
    public function vocabularioCompleto(): array
    {
        return $this->db->order_by('grupo')->order_by('categoria_chave')->order_by('rotulo')->get('trifase_catalogo_vocabulario')->result();
    }

    public function rotulo(string $grupo, ?string $chave): string
    {
        if ($chave === null || $chave === '') {
            return '';
        }
        $linha = $this->db->where(['grupo' => $grupo, 'chave' => $chave])->get('trifase_catalogo_vocabulario', 1)->row();

        return $linha ? (string) $linha->rotulo : $chave;
    }

    public function adicionarVocabulo(string $grupo, string $rotulo, ?string $categoria, int $usuario): void
    {
        $rotulo = $this->texto($rotulo, 80, true);
        $categoria = $categoria === '' ? null : $categoria;
        if (! isset(self::GRUPOS[$grupo]) || $usuario <= 0 || ($categoria !== null && ($grupo === 'categoria'
                || $this->db->where(['grupo' => 'categoria', 'chave' => $categoria])->count_all_results('trifase_catalogo_vocabulario') === 0))) {
            throw new DomainException('Grupo ou categoria inválidos.');
        }
        $chave = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($this->semAcento($rotulo))), '_');
        if ($chave === '' || strlen($chave) > 40) {
            throw new DomainException('Use um nome com letras ou números e até 40 caracteres.');
        }
        if ($this->db->where(['grupo' => $grupo, 'chave' => $chave])->count_all_results('trifase_catalogo_vocabulario') > 0
            || ! $this->gravar('trifase_catalogo_vocabulario', ['grupo' => $grupo, 'chave' => $chave, 'rotulo' => $rotulo, 'categoria_chave' => $categoria, 'ativo' => 1, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')])) {
            throw new DomainException('Este item já existe na lista.');
        }
    }

    /** Desativar só retira a opção das novas escolhas; referências e OS que a usam continuam válidas. */
    public function alternarVocabulo(int $id, bool $ativo): void
    {
        if (! $this->db->where('id', $id)->update('trifase_catalogo_vocabulario', ['ativo' => $ativo ? 1 : 0]) || $this->db->affected_rows() < 0) {
            throw new RuntimeException('Não foi possível alterar a lista.');
        }
    }

    /**
     * Classificação opcional e independente: categoria, tipo, tecnologia, aplicação e função da placa.
     * Nada é obrigatório nem específico de climatização; um item inativo só é aceito se já era o valor atual.
     *
     * @return array<string, ?string>
     */
    public function classificar(array $dados, ?object $atual = null): array
    {
        $saida = [];
        $categoria = $this->opcional($dados['categoria'] ?? null, 40);
        foreach (array_keys(self::GRUPOS) as $campo) {
            $valor = $campo === 'categoria' ? $categoria : $this->opcional($dados[$campo] ?? null, 40);
            if ($valor !== null) {
                $linha = $this->db->where(['grupo' => $campo, 'chave' => $valor])->get('trifase_catalogo_vocabulario', 1)->row();
                $mantido = $atual !== null && ($atual->$campo ?? null) === $valor;
                $escopo = $linha->categoria_chave ?? null;
                if (! $linha || (! (int) $linha->ativo && ! $mantido) || ($campo !== 'categoria' && $escopo !== null && $escopo !== $categoria)) {
                    throw new DomainException('Escolha uma opção válida e compatível com a categoria em "' . self::GRUPOS[$campo] . '".');
                }
            }
            $saida[$campo] = $valor;
        }
        $saida['linha'] = $this->opcional($dados['linha'] ?? null, 100);

        return $saida;
    }

    /**
     * Cria a referência, ou devolve a existente quando a chave é idêntica (reaproveitamento já praticado nas OS).
     * Bloqueia equivalentes quando só diferem em espaços, hífens ou maiúsculas, salvo diferença explícita e justificada.
     *
     * @return array{id: int, novo: bool}
     */
    public function criar(mixed $tipo, mixed $marca, mixed $nome, int $usuario, array $extra = []): array
    {
        if (! in_array($tipo, ['placa', 'celular', 'outro'], true)) {
            throw new DomainException('Escolha o tipo de equipamento.');
        }
        $marca = $this->texto($marca, 100, true);
        $nome = $this->texto($nome, 160, true);
        $revisao = $this->texto($extra['revisao'] ?? '', 40);
        $variante = $this->texto($extra['variante'] ?? '', 100);
        $motivo = $this->texto($extra['motivo'] ?? '', 2000);
        if ($variante !== '' && $motivo === '') {
            throw new DomainException('Informe a justificativa da variante.');
        }
        $tipoCodigo = $this->texto($extra['codigo_tipo'] ?? '', 16);
        if ($tipoCodigo !== '' && ($tipoCodigo === 'principal' || ! isset(trifaseCatalogoTiposCodigo()[$tipoCodigo]))) {
            throw new DomainException('Tipo de código inválido.');
        }
        $classe = $this->classificar($extra);
        $chave = trifaseCatalogoChave($tipo, $marca, $nome, $revisao, $variante);
        $identidade = trifaseCatalogoIdentidade($tipo, $marca, $nome, $revisao, $variante);
        $tentativa = 0;
        while (true) {
            // Após uma colisão, a releitura precisa ver o que o outro processo acabou de confirmar: a leitura simples
            // de uma transação em REPEATABLE READ não enxerga. Só então a leitura trava (a linha existe, sem trava de intervalo).
            $sufixo = $tentativa > 0 && $this->db->dbdriver === 'mysqli' ? ' FOR SHARE' : '';
            $existente = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave = ? LIMIT 1' . $sufixo, [$chave])->row();
            if ($existente) {
                return ['id' => (int) $existente->id, 'novo' => false];
            }
            $parecidos = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave_identidade = ?' . $sufixo, [$identidade])->result();
            // Outro processo gravou esta mesma referência entre as duas consultas: é reaproveitamento, não equivalência.
            foreach ($parecidos as $parecido) {
                if ($parecido->chave === $chave) {
                    return ['id' => (int) $parecido->id, 'novo' => false];
                }
            }
            if ($parecidos !== []) {
                throw new Trifase_catalogo_duplicidade($parecidos, 'Já existe uma referência equivalente. Selecione-a na busca; se esta for outra variante, informe a diferença e a justificativa.');
            }
            $gravou = $this->gravar('trifase_equipamento_modelos', ['tipo' => $tipo, 'marca' => $marca, 'modelo' => $nome, 'chave' => $chave, 'chave_identidade' => $identidade,
                'revisao' => $revisao, 'variante' => $variante, 'usuario_id' => $usuario, 'atualizado_em' => date('Y-m-d H:i:s')] + $classe);
            if ($gravou) {
                break;
            }
            if (++$tentativa >= 2) {
                throw new DomainException('Outra operação cadastrou esta referência ao mesmo tempo. Busque novamente.');
            }
        }
        $id = (int) $this->db->insert_id();
        $this->incluirCodigo($id, 'principal', $nome, null, null, $usuario);
        if ($tipoCodigo !== '') {
            $this->incluirCodigo($id, $tipoCodigo, $nome, null, null, $usuario);
        }
        if ($motivo !== '' && $this->db->table_exists('trifase_cadastros_eventos')) {
            $depois = ['marca' => $marca, 'modelo' => $nome, 'revisao' => $revisao, 'variante' => $variante];
            $this->gravar('trifase_cadastros_eventos', ['tipo' => 'modelo', 'recurso_id' => $id, 'antes' => '[]', 'depois' => json_encode($depois, JSON_THROW_ON_ERROR),
                'motivo' => $motivo, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s'), 'operacao' => 'cria_' . bin2hex(random_bytes(16)), 'payload_hash' => hash('sha256', json_encode([$id, $depois, $motivo], JSON_THROW_ON_ERROR))]);
        }

        return ['id' => $id, 'novo' => true];
    }

    /** @return list<object> */
    public function codigos(int $modeloId): array
    {
        return $this->db->where('modelo_id', $modeloId)->order_by("CASE WHEN tipo = 'principal' THEN 0 ELSE 1 END", '', false)->order_by('tipo')->order_by('id')->get('trifase_catalogo_codigos')->result();
    }

    private function incluirCodigo(int $modeloId, string $tipo, string $valor, ?string $estado, ?string $fonte, int $usuario): bool
    {
        // A conferência prévia evita o erro de banco no caso comum; o índice único cobre a disputa simultânea.
        if ($this->db->where(['modelo_id' => $modeloId, 'tipo' => $tipo, 'busca' => trifaseCatalogoBusca($valor)])->count_all_results('trifase_catalogo_codigos') > 0) {
            return false;
        }

        return $this->gravar('trifase_catalogo_codigos', ['modelo_id' => $modeloId, 'tipo' => $tipo, 'valor' => $valor, 'busca' => trifaseCatalogoBusca($valor),
            'estado' => $estado, 'fonte' => $fonte, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')]);
    }

    /**
     * Inclui ou remove um código com versão, motivo e histórico. O código principal é protegido:
     * só é substituído pela edição do modelo, que mantém o campo legado sincronizado.
     */
    public function alterarCodigo(int $modeloId, string $acao, array $dados, int $versao, string $motivo, int $usuario, string $operacao): int
    {
        if ($modeloId <= 0 || $usuario <= 0 || ! in_array($acao, ['adicionar', 'remover'], true) || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao)) {
            throw new DomainException('Operação inválida. Recarregue a página.');
        }
        $motivo = $this->texto($motivo, 2000, true);
        $campos = $acao === 'adicionar' ? ['tipo', 'valor', 'estado', 'fonte'] : ['codigo_id'];
        if (array_diff(array_keys($dados), $campos) !== []) {
            throw new DomainException('Use somente os campos do código.');
        }
        $hash = hash('sha256', json_encode([$modeloId, $acao, $dados, $versao, $motivo, $usuario], JSON_THROW_ON_ERROR));
        if (! $this->db->trans_begin()) {
            throw new RuntimeException('Catálogo indisponível.');
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
            if (! $this->db->query('SELECT id FROM trifase_equipamento_modelos WHERE id = ?' . $sufixo, [$modeloId])->row()) {
                throw new DomainException('Referência não encontrada.');
            }
            $repetido = $this->db->where('operacao', $operacao)->get('trifase_cadastros_eventos', 1)->row();
            if ($repetido) {
                if (! hash_equals($repetido->payload_hash, $hash)) {
                    throw new DomainException('Identificador já utilizado com outros dados.');
                }
                $this->confirmar();

                return (int) $repetido->id;
            }
            if ($this->versao($modeloId) !== $versao) {
                throw new DomainException('Outra alteração foi registrada. Recarregue e confira antes de salvar.');
            }
            $antes = $this->resumoCodigos($modeloId);
            if ($acao === 'adicionar') {
                $tipo = $this->texto($dados['tipo'] ?? '', 16, true);
                $valor = $this->texto($dados['valor'] ?? '', 100, true);
                $estado = $this->opcional($dados['estado'] ?? null, 24);
                $fonte = $this->opcional($dados['fonte'] ?? null, 255);
                if ($tipo === 'principal' || ! isset(trifaseCatalogoTiposCodigo()[$tipo]) || trifaseCatalogoBusca($valor) === ''
                    || ($estado !== null && ! isset(trifaseCatalogoEstados()[$estado]))) {
                    throw new DomainException('Confira o tipo, o código e o estado.');
                }
                if (! $this->incluirCodigo($modeloId, $tipo, $valor, $estado, $fonte, $usuario)) {
                    throw new DomainException('Este código já está cadastrado nesta referência.');
                }
            } else {
                $codigo = $this->db->where(['id' => (int) ($dados['codigo_id'] ?? 0), 'modelo_id' => $modeloId])->get('trifase_catalogo_codigos', 1)->row();
                if (! $codigo) {
                    throw new DomainException('Código não encontrado nesta referência.');
                }
                if ($codigo->tipo === 'principal') {
                    throw new DomainException('O código principal não pode ser removido. Para trocá-lo, edite o modelo.');
                }
                $this->db->where('id', (int) $codigo->id)->delete('trifase_catalogo_codigos');
            }
            $this->db->where('id', $modeloId)->update('trifase_equipamento_modelos', ['atualizado_em' => date('Y-m-d H:i:s')]);
            $depois = $this->resumoCodigos($modeloId);
            if (! $this->db->insert('trifase_cadastros_eventos', ['tipo' => 'modelo', 'recurso_id' => $modeloId, 'antes' => json_encode(['codigos' => $antes], JSON_THROW_ON_ERROR),
                'depois' => json_encode(['codigos' => $depois], JSON_THROW_ON_ERROR), 'motivo' => $motivo, 'usuario_id' => $usuario,
                'criado_em' => date('Y-m-d H:i:s'), 'operacao' => $operacao, 'payload_hash' => $hash])) {
                throw new RuntimeException('Não foi possível preservar o histórico.');
            }
            $id = (int) $this->db->insert_id();
            $this->confirmar();

            return $id;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function versao(int $modeloId): int
    {
        $evento = $this->db->select('id')->where(['tipo' => 'modelo', 'recurso_id' => $modeloId])->order_by('id', 'desc')->get('trifase_cadastros_eventos', 1)->row();

        return (int) ($evento->id ?? 0);
    }

    private function resumoCodigos(int $modeloId): string
    {
        return implode(' | ', array_map(static fn ($c) => $c->tipo . ': ' . $c->valor, $this->codigos($modeloId))) ?: '(nenhum)';
    }

    /** Mantém o campo legado e o código principal iguais; o texto anterior continua pesquisável. */
    public function sincronizarPrincipal(int $modeloId, string $novo, int $usuario): void
    {
        $principal = $this->db->where(['modelo_id' => $modeloId, 'tipo' => 'principal'])->get('trifase_catalogo_codigos', 1)->row();
        if (! $principal) {
            $this->incluirCodigo($modeloId, 'principal', $novo, null, null, $usuario);

            return;
        }
        if ($principal->valor === $novo) {
            return;
        }
        if (! $this->db->where('id', (int) $principal->id)->update('trifase_catalogo_codigos', ['valor' => $novo, 'busca' => trifaseCatalogoBusca($novo)])) {
            throw new RuntimeException('Não foi possível sincronizar o código principal.');
        }
        if (trifaseCatalogoBusca($principal->valor) !== '' && trifaseCatalogoBusca($principal->valor) !== trifaseCatalogoBusca($novo)) {
            $this->incluirCodigo($modeloId, 'outro', $principal->valor, null, 'Código principal anterior', $usuario);
        }
    }

    /** Retrato da referência no momento da entrada; alterações posteriores do catálogo não o modificam. */
    public function retrato(int $modeloId): ?array
    {
        $m = $this->db->where('id', $modeloId)->get('trifase_equipamento_modelos', 1)->row();
        if (! $m) {
            return null;
        }
        $classe = [];
        foreach (array_keys(self::GRUPOS) as $campo) {
            $classe[$campo] = $m->$campo === null ? null : ['chave' => $m->$campo, 'rotulo' => $this->rotulo($campo, $m->$campo)];
        }

        return ['modelo_id' => (int) $m->id, 'marca' => $m->marca, 'modelo' => $m->modelo, 'revisao' => $m->revisao, 'variante' => $m->variante, 'linha' => $m->linha]
            + $classe + ['codigos' => array_map(static fn ($c) => ['tipo' => $c->tipo, 'valor' => $c->valor, 'estado' => $c->estado, 'fonte' => $c->fonte], $this->codigos($modeloId))];
    }

    /**
     * Pesquisa por marca, modelo, revisão, linha e qualquer código, com ou sem hífen, espaço ou caixa.
     * Cada palavra precisa aparecer; o texto inteiro também é tentado como um único código.
     *
     * @param array<string, string> $filtros marca e classificações exatas
     *
     * @return array{total: int, linhas: list<object>}
     */
    public function buscar(string $termo, array $filtros, int $limite, int $inicio): array
    {
        $onde = ['1 = 1'];
        $valores = [];
        foreach (array_merge(['marca'], array_keys(self::GRUPOS)) as $campo) {
            if (isset($filtros[$campo]) && $filtros[$campo] !== '') {
                $onde[] = "m.{$campo} = ?";
                $valores[] = $filtros[$campo];
            }
        }
        $codigo = "EXISTS (SELECT 1 FROM trifase_catalogo_codigos c WHERE c.modelo_id = m.id AND c.busca LIKE ? ESCAPE '!')";
        $palavras = array_slice(preg_split('/\s+/u', trim(mb_substr($termo, 0, 200)), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6);
        if ($palavras !== []) {
            $porPalavra = [];
            $v = [];
            foreach ($palavras as $palavra) {
                $cru = '%' . $this->db->escape_like_str($palavra) . '%';
                $parte = "(m.marca LIKE ? ESCAPE '!' OR m.modelo LIKE ? ESCAPE '!' OR m.revisao LIKE ? ESCAPE '!' OR m.linha LIKE ? ESCAPE '!'";
                array_push($v, $cru, $cru, $cru, $cru);
                if (trifaseCatalogoBusca($palavra) !== '') {
                    $parte .= ' OR ' . $codigo;
                    $v[] = '%' . trifaseCatalogoBusca($palavra) . '%';
                }
                $porPalavra[] = $parte . ')';
            }
            $condicao = '(' . implode(' AND ', $porPalavra) . ')';
            $inteiro = trifaseCatalogoBusca($termo);
            if (count($palavras) > 1 && $inteiro !== '') {
                $condicao = '(' . $condicao . ' OR ' . $codigo . ')';
                $v[] = '%' . $inteiro . '%';
            }
            $onde[] = $condicao;
            array_push($valores, ...$v);
        }
        $filtro = implode(' AND ', $onde);
        $total = (int) $this->db->query("SELECT COUNT(*) AS n FROM trifase_equipamento_modelos m WHERE {$filtro}", $valores)->row()->n;
        $sql = "SELECT m.*, (SELECT COUNT(*) FROM trifase_catalogo_codigos c WHERE c.modelo_id = m.id) AS qtd_codigos, (SELECT COUNT(*) FROM trifase_equipamentos u WHERE u.modelo_id = m.id) AS qtd_unidades
            FROM trifase_equipamento_modelos m WHERE {$filtro} ORDER BY m.marca, m.modelo, m.revisao, m.id LIMIT " . max(1, min(100, $limite)) . ' OFFSET ' . max(0, $inicio);

        return ['total' => $total, 'linhas' => $this->db->query($sql, $valores)->result()];
    }

    /** @return list<string> marcas já cadastradas, para o filtro */
    public function marcas(): array
    {
        return array_column($this->db->select('marca')->distinct()->order_by('marca')->get('trifase_equipamento_modelos')->result_array(), 'marca');
    }

    /** Insere tolerando a violação de unicidade: devolve false quando a linha já existe. */
    private function gravar(string $tabela, array $dados): bool
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            if ($this->db->insert($tabela, $dados)) {
                return true;
            }
            $erro = $this->db->error();
            if (in_array((int) $erro['code'], [19, 1062], true)) {
                return false;
            }
            throw new RuntimeException('Não foi possível gravar o catálogo.');
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    private function opcional(mixed $valor, int $maximo): ?string
    {
        $texto = $this->texto($valor ?? '', $maximo);

        return $texto === '' ? null : $texto;
    }

    private function texto(mixed $valor, int $maximo, bool $obrigatorio = false): string
    {
        if (! is_string($valor) || ! mb_check_encoding($valor, 'UTF-8') || str_contains($valor, "\0") || mb_strlen(trim($valor)) > $maximo || ($obrigatorio && trim($valor) === '')) {
            throw new DomainException('Confira os campos obrigatórios e os limites dos textos.');
        }

        return trim($valor);
    }

    private function semAcento(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ú' => 'U', 'Ç' => 'C']);
    }

    private function confirmar(): void
    {
        if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
            throw new RuntimeException('Não foi possível confirmar a alteração.');
        }
    }
}
