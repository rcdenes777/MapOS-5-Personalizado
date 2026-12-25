<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';

/**
 * Categorias, tipos de equipamento e atributos técnicos por tipo (definição, opções e valores).
 *
 * Definições nunca são apagadas, só desativadas: os valores já gravados continuam válidos e visíveis.
 * Não abre transação: roda dentro da transação do chamador (referência, ficha, OS).
 */
class Trifase_catalogo_atributo_model extends CI_Model
{
    public const TIPOS_DADO = ['texto' => 'Texto', 'numero' => 'Número', 'lista' => 'Lista de opções', 'booleano' => 'Sim ou não'];

    // ---- categorias e tipos -------------------------------------------------------------------------------

    /** @return array<string, string> chave => rótulo */
    public function categorias(bool $apenasAtivas = true): array
    {
        $this->db->where('grupo', 'categoria')->order_by('rotulo');
        if ($apenasAtivas) {
            $this->db->where('ativo', 1);
        }

        return array_column($this->db->get('trifase_catalogo_vocabulario')->result_array(), 'rotulo', 'chave');
    }

    /** @return list<object> id, chave, rotulo, categoria_chave, categoria_rotulo, ativo */
    public function tipos(bool $apenasAtivos = true): array
    {
        $this->db->select('t.id, t.chave, t.rotulo, t.categoria_chave, t.ativo, c.rotulo AS categoria_rotulo')
            ->from('trifase_catalogo_vocabulario t')
            ->join('trifase_catalogo_vocabulario c', "c.grupo = 'categoria' AND c.chave = t.categoria_chave", 'left')
            ->where('t.grupo', 'tipo_equipamento')->order_by('c.rotulo')->order_by('t.rotulo');
        if ($apenasAtivos) {
            $this->db->where('t.ativo', 1);
        }

        return $this->db->get()->result();
    }

    /**
     * Categorias para o campo pesquisável da OS: id, chave, rotulo. A busca ignora acento, caixa, hífen e espaço.
     *
     * @return list<object>
     */
    public function categoriasParaBusca(string $termo, int $limite = 25): array
    {
        $this->db->where(['grupo' => 'categoria', 'ativo' => 1])->order_by('rotulo');
        $linhas = $this->db->select('id, chave, rotulo')->get('trifase_catalogo_vocabulario')->result();

        return $this->filtrarPorTermo($linhas, $termo, $limite);
    }

    /**
     * Tipos ativos de uma categoria (id da categoria), para o campo pesquisável da OS. recebido: item legado (placa, celular, outro).
     *
     * @return list<object>
     */
    public function tiposParaBusca(int $categoriaId, string $termo, int $limite = 25): array
    {
        $categoria = $this->db->where(['id' => $categoriaId, 'grupo' => 'categoria'])->get('trifase_catalogo_vocabulario', 1)->row();
        if (! $categoria) {
            return [];
        }
        $linhas = $this->db->select('id, chave, rotulo, recebido')->where(['grupo' => 'tipo_equipamento', 'ativo' => 1, 'categoria_chave' => $categoria->chave])
            ->order_by('rotulo')->get('trifase_catalogo_vocabulario')->result();

        return $this->filtrarPorTermo($linhas, $termo, $limite);
    }

    /** @param list<object> $linhas */
    private function filtrarPorTermo(array $linhas, string $termo, int $limite): array
    {
        // Para escolher uma categoria ou tipo na OS, "climatizacao" tem de achar "Climatização".
        $semAcento = static fn (string $t): string => trifaseCatalogoBusca(strtr($t, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ç' => 'C']));
        $busca = $semAcento(mb_substr($termo, 0, 100));
        if ($busca !== '') {
            $linhas = array_values(array_filter($linhas, static fn ($l) => str_contains($semAcento($l->rotulo), $busca)));
        }

        return array_slice($linhas, 0, max(1, $limite));
    }

    public function tipo(int $id): ?object
    {
        return $this->db->where(['id' => $id, 'grupo' => 'tipo_equipamento'])->get('trifase_catalogo_vocabulario', 1)->row() ?: null;
    }

    public function adicionarCategoria(string $rotulo, int $usuario): int
    {
        return $this->novoVocabulo('categoria', $rotulo, null, $usuario);
    }

    public function adicionarTipo(string $rotulo, string $categoria, int $usuario, string $recebido = 'outro'): int
    {
        if (! in_array($recebido, ['placa', 'celular', 'outro'], true)) {
            throw new DomainException('Escolha como este tipo costuma ser recebido: placa, celular ou outro.');
        }
        $existe = $this->db->where(['grupo' => 'categoria', 'chave' => $categoria, 'ativo' => 1])->count_all_results('trifase_catalogo_vocabulario') > 0;
        if (! $existe) {
            throw new DomainException('Escolha uma categoria ativa.');
        }

        return $this->novoVocabulo('tipo_equipamento', $rotulo, $categoria, $usuario, $recebido);
    }

    public function renomearVocabulo(int $id, string $rotulo, int $usuario): void
    {
        $rotulo = $this->texto($rotulo, 80, true);
        $antes = $this->db->where('id', $id)->get('trifase_catalogo_vocabulario', 1)->row();
        if (! $antes) {
            throw new DomainException('Item não encontrado.');
        }
        $this->atualizar('trifase_catalogo_vocabulario', $id, ['rotulo' => $rotulo]);
        $this->registrar($antes->grupo, $id, ['rotulo' => $antes->rotulo], ['rotulo' => $rotulo], $usuario);
    }

    /** Desativar só retira a opção das novas escolhas; referências e OS que a usam continuam válidas. */
    public function alternarVocabulo(int $id, bool $ativo, int $usuario): void
    {
        $antes = $this->db->where('id', $id)->get('trifase_catalogo_vocabulario', 1)->row();
        if (! $antes) {
            throw new DomainException('Item não encontrado.');
        }
        $this->atualizar('trifase_catalogo_vocabulario', $id, ['ativo' => $ativo ? 1 : 0]);
        $this->registrar($antes->grupo, $id, ['ativo' => (int) $antes->ativo], ['ativo' => $ativo ? 1 : 0], $usuario);
    }

    private function novoVocabulo(string $grupo, string $rotulo, ?string $categoria, int $usuario, string $recebido = 'outro'): int
    {
        $rotulo = $this->texto($rotulo, 80, true);
        $chave = $this->chaveDe($rotulo);
        if ($usuario <= 0 || $this->db->where(['grupo' => $grupo, 'chave' => $chave])->count_all_results('trifase_catalogo_vocabulario') > 0) {
            throw new DomainException('Este item já existe na lista.');
        }
        $id = $this->inserir('trifase_catalogo_vocabulario', ['grupo' => $grupo, 'chave' => $chave, 'rotulo' => $rotulo, 'categoria_chave' => $categoria, 'recebido' => $recebido,
            'ativo' => 1, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')], 'Este item já existe na lista.');
        $this->registrar($grupo, $id, [], ['rotulo' => $rotulo, 'categoria' => $categoria], $usuario);

        return $id;
    }

    // ---- definições de atributos --------------------------------------------------------------------------

    /**
     * Atributos do tipo, em ordem, cada um com suas opções (a lista traz também as desativadas, com ->ativo).
     *
     * @return list<object>
     */
    public function definicoes(int $tipoId, bool $apenasAtivos = true): array
    {
        $this->db->where('tipo_id', $tipoId)->order_by('ordem')->order_by('id');
        if ($apenasAtivos) {
            $this->db->where('ativo', 1);
        }
        $atributos = $this->db->get('trifase_catalogo_atributos')->result();
        if ($atributos === []) {
            return [];
        }
        $porAtributo = [];
        foreach ($this->db->where_in('atributo_id', array_map(static fn ($a) => (int) $a->id, $atributos))->order_by('ordem')->order_by('id')->get('trifase_catalogo_opcoes')->result() as $opcao) {
            $porAtributo[(int) $opcao->atributo_id][] = $opcao;
        }
        foreach ($atributos as $atributo) {
            $atributo->opcoes = $porAtributo[(int) $atributo->id] ?? [];
        }

        return $atributos;
    }

    public function criarAtributo(int $tipoId, array $dados, int $usuario): int
    {
        if ($usuario <= 0 || ! $this->tipo($tipoId)) {
            throw new DomainException('Tipo de equipamento não encontrado.');
        }
        $rotulo = $this->texto($dados['rotulo'] ?? '', 80, true);
        $tipoDado = $this->tipoDado($dados['tipo_dado'] ?? '');
        $unidade = $this->unidade($tipoDado, $dados['unidade'] ?? '');
        $grupo = $this->grupo($dados['grupo'] ?? 'tecnica');
        $multiplo = $this->multiplo($tipoDado, $dados['multiplo'] ?? null);
        $chave = $this->chaveDe($rotulo);
        if ($this->db->where(['tipo_id' => $tipoId, 'chave' => $chave])->count_all_results('trifase_catalogo_atributos') > 0) {
            throw new DomainException('Já existe um atributo com este nome neste tipo.');
        }
        $ordem = $this->inteiro($dados['ordem'] ?? '') ?? ((int) ($this->db->select_max('ordem')->where('tipo_id', $tipoId)->get('trifase_catalogo_atributos')->row()->ordem ?? 0)) + 10;
        $linha = ['tipo_id' => $tipoId, 'chave' => $chave, 'rotulo' => $rotulo, 'tipo_dado' => $tipoDado, 'unidade' => $unidade,
            'obrigatorio' => $this->marca($dados['obrigatorio'] ?? null), 'filtravel' => $this->marca($dados['filtravel'] ?? null), 'ordem' => $ordem,
            'grupo' => $grupo, 'multiplo' => $multiplo, 'ativo' => 1, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')];
        $id = $this->inserir('trifase_catalogo_atributos', $linha, 'Já existe um atributo com este nome neste tipo.');
        $this->registrar('atributo', $id, [], array_diff_key($linha, ['usuario_id' => 1, 'criado_em' => 1]), $usuario);

        return $id;
    }

    /**
     * Rótulo, ordem, obrigatoriedade e filtro mudam sempre (o histórico das OS guarda o rótulo da época).
     * Tipo de dado e unidade só mudam enquanto nenhuma referência tem valor: depois disso o significado dos dados ficaria alterado em silêncio.
     */
    public function editarAtributo(int $id, array $dados, int $usuario): void
    {
        $antes = $this->atributo($id, true);
        // Leitura travante: enxerga os valores já confirmados por outras transações, não o retrato antigo da transação.
        $sufixoUso = $this->db->dbdriver === 'mysqli' ? ' FOR SHARE' : '';
        $emUso = (int) $this->db->query('SELECT COUNT(*) AS n FROM trifase_catalogo_valores WHERE atributo_id = ?' . $sufixoUso, [$id])->row()->n > 0;
        $tipoDado = $antes->tipo_dado;
        $unidade = $antes->unidade;
        if (array_key_exists('tipo_dado', $dados) || array_key_exists('unidade', $dados)) {
            $novoTipo = array_key_exists('tipo_dado', $dados) ? $this->tipoDado($dados['tipo_dado']) : $tipoDado;
            $novaUnidade = $this->unidade($novoTipo, array_key_exists('unidade', $dados) ? $dados['unidade'] : (string) ($antes->unidade ?? ''));
            if (($novoTipo !== $tipoDado || $novaUnidade !== $unidade) && $emUso) {
                throw new DomainException('Há valores gravados neste atributo: o tipo de dado e a unidade não podem mudar. Crie outro atributo e desative este.');
            }
            [$tipoDado, $unidade] = [$novoTipo, $novaUnidade];
        }
        $multiplo = array_key_exists('multiplo', $dados) ? $this->multiplo($tipoDado, $dados['multiplo']) : ($tipoDado === 'lista' ? (int) $antes->multiplo : 0);
        if ($multiplo !== (int) $antes->multiplo && $emUso) {
            throw new DomainException('Há valores gravados neste atributo: não é possível alternar entre valor único e valores múltiplos. Crie outro atributo e desative este.');
        }
        $depois = ['rotulo' => $this->texto($dados['rotulo'] ?? $antes->rotulo, 80, true), 'tipo_dado' => $tipoDado, 'unidade' => $unidade, 'multiplo' => $multiplo,
            'grupo' => array_key_exists('grupo', $dados) ? $this->grupo($dados['grupo']) : (string) $antes->grupo,
            'obrigatorio' => array_key_exists('obrigatorio', $dados) ? $this->marca($dados['obrigatorio']) : (int) $antes->obrigatorio,
            'filtravel' => array_key_exists('filtravel', $dados) ? $this->marca($dados['filtravel']) : (int) $antes->filtravel,
            'ordem' => array_key_exists('ordem', $dados) ? ($this->inteiro($dados['ordem']) ?? (int) $antes->ordem) : (int) $antes->ordem];
        $anterior = array_intersect_key((array) $antes, $depois);
        if ($anterior == $depois) {
            return;
        }
        $this->atualizar('trifase_catalogo_atributos', $id, $depois);
        $this->registrar('atributo', $id, $anterior, $depois, $usuario);
    }

    public function alternarAtributo(int $id, bool $ativo, int $usuario): void
    {
        $antes = $this->atributo($id);
        $this->atualizar('trifase_catalogo_atributos', $id, ['ativo' => $ativo ? 1 : 0]);
        $this->registrar('atributo', $id, ['ativo' => (int) $antes->ativo], ['ativo' => $ativo ? 1 : 0], $usuario);
    }

    public function criarOpcao(int $atributoId, string $rotulo, int $usuario): int
    {
        $atributo = $this->atributo($atributoId);
        if ($atributo->tipo_dado !== 'lista' || $usuario <= 0) {
            throw new DomainException('Só atributos do tipo lista têm opções.');
        }
        $rotulo = $this->texto($rotulo, 80, true);
        $chave = $this->chaveDe($rotulo);
        if ($this->db->where(['atributo_id' => $atributoId, 'chave' => $chave])->count_all_results('trifase_catalogo_opcoes') > 0) {
            throw new DomainException('Esta opção já existe.');
        }
        $ordem = ((int) ($this->db->select_max('ordem')->where('atributo_id', $atributoId)->get('trifase_catalogo_opcoes')->row()->ordem ?? 0)) + 10;
        $id = $this->inserir('trifase_catalogo_opcoes', ['atributo_id' => $atributoId, 'chave' => $chave, 'rotulo' => $rotulo, 'ordem' => $ordem, 'ativo' => 1,
            'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')], 'Esta opção já existe.');
        $this->registrar('opcao', $id, [], ['atributo_id' => $atributoId, 'rotulo' => $rotulo], $usuario);

        return $id;
    }

    public function editarOpcao(int $id, array $dados, int $usuario): void
    {
        $antes = $this->db->where('id', $id)->get('trifase_catalogo_opcoes', 1)->row();
        if (! $antes) {
            throw new DomainException('Opção não encontrada.');
        }
        $depois = ['rotulo' => $this->texto($dados['rotulo'] ?? $antes->rotulo, 80, true), 'ordem' => $this->inteiro($dados['ordem'] ?? '') ?? (int) $antes->ordem,
            'ativo' => array_key_exists('ativo', $dados) ? $this->marca($dados['ativo']) : (int) $antes->ativo];
        $anterior = array_intersect_key((array) $antes, $depois);
        if ($anterior == $depois) {
            return;
        }
        $this->atualizar('trifase_catalogo_opcoes', $id, $depois);
        $this->registrar('opcao', $id, $anterior, $depois, $usuario);
    }

    /**
     * Lê e TRAVA (MySQL) as linhas dos atributos. A administração do atributo (alternar valor único/múltiplo, mudar o tipo de dado) e a
     * gravação de valores se serializam aqui: quem chega depois vê o que o outro confirmou, nunca um estado intermediário.
     * Ordem fixa por id, sem espera circular. Sem transação aberta a trava termina na própria consulta (todos os caminhos de produção usam transação).
     *
     * @param list<int> $ids
     *
     * @return array<int, object>
     */
    private function travar(array $ids, bool $exclusivo): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);
        if ($ids === []) {
            return [];
        }
        $sufixo = $this->db->dbdriver === 'mysqli' ? ($exclusivo ? ' FOR UPDATE' : ' FOR SHARE') : '';
        $linhas = [];
        foreach ($this->db->query('SELECT * FROM trifase_catalogo_atributos WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id' . $sufixo, $ids)->result() as $linha) {
            $linhas[(int) $linha->id] = $linha;
        }

        return $linhas;
    }

    private function atributo(int $id, bool $travar = false): object
    {
        $atributo = $travar ? ($this->travar([$id], true)[$id] ?? null) : $this->db->where('id', $id)->get('trifase_catalogo_atributos', 1)->row();
        if (! $atributo) {
            throw new DomainException('Atributo não encontrado.');
        }

        return $atributo;
    }

    // ---- valores ------------------------------------------------------------------------------------------

    /**
     * Todos os valores da referência, inclusive de atributos desativados e de outros tipos (preservados).
     *
     * @return array<int, object> atributo_id => valor, com chave/rotulo/tipo_dado/unidade/tipo_id/ativo_atributo/tipo_rotulo/opcao_rotulo
     */
    public function valoresDoModelo(int $modeloId): array
    {
        $linhas = $this->db->select('v.*, a.chave, a.rotulo, a.tipo_dado, a.unidade, a.multiplo, a.grupo, a.tipo_id, a.ativo AS ativo_atributo, a.ordem, t.rotulo AS tipo_rotulo, o.rotulo AS opcao_rotulo, o.chave AS opcao_chave, o.ordem AS opcao_ordem')
            ->from('trifase_catalogo_valores v')->join('trifase_catalogo_atributos a', 'a.id = v.atributo_id')
            ->join('trifase_catalogo_vocabulario t', 't.id = a.tipo_id')->join('trifase_catalogo_opcoes o', 'o.id = v.opcao_id', 'left')
            ->where('v.modelo_id', $modeloId)->order_by('a.tipo_id')->order_by('a.ordem')->order_by('a.id')->order_by('o.ordem')->order_by('v.id')->get()->result();
        // Um objeto por atributo; em atributo de valores múltiplos, `itens` traz todas as linhas (nos demais, só a própria).
        $saida = [];
        foreach ($linhas as $linha) {
            $id = (int) $linha->atributo_id;
            if (! isset($saida[$id])) {
                $saida[$id] = clone $linha;
                $saida[$id]->itens = [];
            }
            $saida[$id]->itens[] = clone $linha;
        }

        return $saida;
    }

    /** Texto para exibição, já com a unidade. */
    public function formatar(object $valor): string
    {
        $texto = match ($valor->tipo_dado) {
            'texto' => (string) $valor->valor_texto,
            'numero' => str_replace('.', ',', $this->decimal((string) $valor->valor_numero)),
            'lista' => (int) ($valor->multiplo ?? 0) === 1 ? implode(', ', array_map(static fn ($i) => (string) $i->opcao_rotulo, $valor->itens ?? [$valor])) : (string) ($valor->opcao_rotulo ?? ''),
            'booleano' => (int) $valor->valor_booleano === 1 ? 'Sim' : 'Não',
            default => '',
        };

        return $valor->tipo_dado === 'numero' && ($valor->unidade ?? '') !== '' ? $texto . ' ' . $valor->unidade : $texto;
    }

    /**
     * Valida a entrada no servidor e devolve só o que muda. Nada é gravado aqui.
     *
     * @param array<int|string, mixed> $entrada atributo_id => texto digitado ("" apaga o valor)
     * @param bool                     $exigir  cadastro técnico completo: atributos obrigatórios ativos precisam de valor.
     *                                          Fora dele, a obrigatoriedade só impede esvaziar um valor já preenchido, nunca invalida registros antigos.
     * @param array<int, object>       $atuais  valoresDoModelo() da referência (vazio ao criar)
     *
     * @return list<array{atributo_id: int, acao: string, campos: array<string, mixed>, tipo_dado: string, multiplo: int, unidade: string}>
     */
    public function planejar(int $tipoId, array $entrada, bool $exigir, array $atuais = []): array
    {
        $definicoes = [];
        foreach ($this->definicoes($tipoId, false) as $definicao) {
            $definicoes[(int) $definicao->id] = $definicao;
        }
        $plano = [];
        $preenchidos = [];
        foreach ($entrada as $chave => $bruto) {
            $id = filter_var($chave, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false || ! isset($definicoes[$id])) {
                throw new DomainException('Há atributos que não pertencem a este tipo de equipamento.');
            }
            $definicao = $definicoes[$id];
            $atual = $atuais[$id] ?? null;
            if ((int) $definicao->multiplo === 1) {
                $passo = $this->planejarMultiplo($definicao, $bruto, $atual);
                if ($passo['preenchido']) {
                    $preenchidos[$id] = true;
                }
                if ($passo['passo'] !== null) {
                    $plano[] = $passo['passo'];
                }

                continue;
            }
            if ($bruto !== null && ! is_string($bruto)) {
                throw new DomainException('Valor inválido em "' . $definicao->rotulo . '".');
            }
            $texto = trim((string) $bruto);
            if ($texto === '') {
                if ($atual !== null) {
                    if ((int) $definicao->obrigatorio === 1 && (int) $definicao->ativo === 1) {
                        throw new DomainException('"' . $definicao->rotulo . '" é obrigatório e não pode ser esvaziado.');
                    }
                    if ((int) $definicao->ativo === 1) {
                        $plano[] = ['atributo_id' => $id, 'acao' => 'apagar', 'campos' => [], 'tipo_dado' => $definicao->tipo_dado, 'multiplo' => (int) $definicao->multiplo, 'unidade' => (string) ($definicao->unidade ?? '')];
                    }
                }

                continue;
            }
            $campos = $this->converter($definicao, $texto, $atual);
            $preenchidos[$id] = true;
            if ((int) $definicao->ativo !== 1) {
                if ($atual === null || ! $this->igual($definicao, $campos, $atual)) {
                    throw new DomainException('O atributo "' . $definicao->rotulo . '" está desativado e não recebe novos valores.');
                }

                continue;
            }
            if ($atual === null || ! $this->igual($definicao, $campos, $atual)) {
                $plano[] = ['atributo_id' => $id, 'acao' => 'gravar', 'campos' => $campos, 'tipo_dado' => $definicao->tipo_dado, 'multiplo' => (int) $definicao->multiplo, 'unidade' => (string) ($definicao->unidade ?? '')];
            }
        }
        if ($exigir) {
            foreach ($definicoes as $id => $definicao) {
                if ((int) $definicao->ativo === 1 && (int) $definicao->obrigatorio === 1 && ! isset($preenchidos[$id]) && ! isset($atuais[$id])) {
                    throw new DomainException('Preencha "' . $definicao->rotulo . '", obrigatório para este tipo.');
                }
            }
        }

        return $plano;
    }

    /**
     * Atributo de valores múltiplos (lista): o conjunto de opções escolhidas substitui o anterior.
     * Entrada: lista de ids de opção (a marca vazia, enviada sempre, só garante que o campo "nenhuma" chegue ao servidor).
     *
     * @return array{preenchido: bool, passo: ?array<string, mixed>}
     */
    private function planejarMultiplo(object $definicao, mixed $bruto, ?object $atual): array
    {
        $rotulo = '"' . $definicao->rotulo . '"';
        $lista = is_array($bruto) ? $bruto : ($bruto === null ? [] : [$bruto]);
        $escolhidas = [];
        foreach ($lista as $item) {
            if (! is_string($item) && ! is_int($item)) {
                throw new DomainException("Valor inválido em {$rotulo}.");
            }
            if (trim((string) $item) === '') {
                continue;
            }
            $id = filter_var(trim((string) $item), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new DomainException("Escolha opções válidas de {$rotulo}.");
            }
            $escolhidas[$id] = true;
        }
        $escolhidas = array_keys($escolhidas);
        sort($escolhidas);
        $atuais = $atual === null ? [] : array_map(static fn ($i) => (int) $i->opcao_id, $atual->itens ?? [$atual]);
        sort($atuais);
        $opcoes = [];
        foreach ($definicao->opcoes as $opcao) {
            $opcoes[(int) $opcao->id] = $opcao;
        }
        foreach ($escolhidas as $id) {
            if (! isset($opcoes[$id])) {
                throw new DomainException("Escolha opções válidas de {$rotulo}.");
            }
            if ((int) $opcoes[$id]->ativo !== 1 && ! in_array($id, $atuais, true)) {
                throw new DomainException("Uma das opções escolhidas em {$rotulo} está desativada.");
            }
        }
        if ($escolhidas === $atuais) {
            return ['preenchido' => $escolhidas !== [], 'passo' => null];
        }
        if ((int) $definicao->ativo !== 1) {
            throw new DomainException('O atributo ' . $rotulo . ' está desativado e não recebe novos valores.');
        }
        if ($escolhidas === [] && (int) $definicao->obrigatorio === 1) {
            throw new DomainException($rotulo . ' é obrigatório e não pode ser esvaziado.');
        }

        return ['preenchido' => $escolhidas !== [], 'passo' => ['atributo_id' => (int) $definicao->id, 'acao' => $escolhidas === [] ? 'apagar' : 'conjunto', 'campos' => ['opcoes' => $escolhidas], 'tipo_dado' => $definicao->tipo_dado, 'multiplo' => (int) $definicao->multiplo, 'unidade' => (string) ($definicao->unidade ?? '')]];
    }

    /**
     * Opções que o plano INCLUI agora (as que o cadastro ainda não tinha) precisam continuar ativas e do atributo, sob trava compartilhada
     * que concorre com a edição de opções. Opção desativada que o cadastro já usa é mantida sem problema.
     *
     * @param array{atributo_id: int, acao: string, campos: array<string, mixed>, tipo_dado: string, multiplo: int, unidade: string} $passo
     */
    private function revalidarOpcoes(int $modeloId, array $passo): void
    {
        $querem = $passo['acao'] === 'conjunto' ? array_map('intval', $passo['campos']['opcoes']) : (isset($passo['campos']['opcao_id']) ? [(int) $passo['campos']['opcao_id']] : []);
        if ($querem === []) {
            return;
        }
        $tem = array_map(static fn ($l) => (int) $l->opcao_id, $this->db->where(['modelo_id' => $modeloId, 'atributo_id' => $passo['atributo_id']])->get('trifase_catalogo_valores')->result());
        $novas = array_values(array_diff($querem, $tem));
        if ($novas === []) {
            return;
        }
        sort($novas);
        $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR SHARE' : '';
        $achadas = [];
        foreach ($this->db->query('SELECT id, atributo_id, ativo FROM trifase_catalogo_opcoes WHERE id IN (' . implode(',', array_fill(0, count($novas), '?')) . ') ORDER BY id' . $sufixo, $novas)->result() as $o) {
            $achadas[(int) $o->id] = $o;
        }
        foreach ($novas as $id) {
            if (! isset($achadas[$id]) || (int) $achadas[$id]->atributo_id !== (int) $passo['atributo_id'] || (int) $achadas[$id]->ativo !== 1) {
                throw new DomainException('Uma das opções escolhidas foi desativada enquanto você preenchia. Recarregue a página e confira antes de salvar.');
            }
        }
    }

    /** @param list<array{atributo_id: int, acao: string, campos: array<string, mixed>, tipo_dado: string, multiplo: int, unidade: string}> $plano */
    public function aplicar(int $modeloId, array $plano, int $usuario): void
    {
        // Revalida sob trava compartilhada: o plano foi montado antes, e a definição pode ter mudado nesse intervalo.
        $travados = $this->travar(array_map(static fn ($p) => (int) $p['atributo_id'], $plano), false);
        foreach ($plano as $passo) {
            $definicao = $travados[(int) $passo['atributo_id']] ?? null;
            if ($definicao === null) {
                throw new DomainException('Um atributo deste tipo deixou de existir. Recarregue a página e confira antes de salvar.');
            }
            $mudou = new DomainException('A configuração do atributo "' . $definicao->rotulo . '" mudou enquanto você preenchia. Recarregue a página e confira antes de salvar.');
            if ($passo['acao'] === 'apagar') {
                // Esvaziar um atributo que passou a ser obrigatório, ou que foi desativado, não é permitido: o valor gravado fica como está.
                if ((int) $definicao->obrigatorio === 1 || (int) $definicao->ativo !== 1) {
                    throw $mudou;
                }

                continue;
            }
            if ((int) $definicao->ativo !== 1 || (int) $definicao->multiplo !== $passo['multiplo'] || $definicao->tipo_dado !== $passo['tipo_dado'] || (string) ($definicao->unidade ?? '') !== $passo['unidade']) {
                throw $mudou;
            }
            $this->revalidarOpcoes($modeloId, $passo);
        }
        foreach ($plano as $passo) {
            $onde = ['modelo_id' => $modeloId, 'atributo_id' => $passo['atributo_id']];
            if ($passo['acao'] === 'apagar') {
                $this->db->where($onde)->delete('trifase_catalogo_valores');

                continue;
            }
            if ($passo['acao'] === 'conjunto') {
                $quer = array_map('intval', $passo['campos']['opcoes']);
                foreach ($this->db->where($onde)->get('trifase_catalogo_valores')->result() as $linha) {
                    if (! in_array((int) $linha->opcao_id, $quer, true)) {
                        $this->db->where('id', (int) $linha->id)->delete('trifase_catalogo_valores');
                    }
                }
                $tem = array_map(static fn ($l) => (int) $l->opcao_id, $this->db->where($onde)->get('trifase_catalogo_valores')->result());
                foreach (array_diff($quer, $tem) as $opcao) {
                    $this->inserir('trifase_catalogo_valores', $onde + ['opcao_id' => $opcao, 'chave_valor' => (string) $opcao, 'usuario_id' => $usuario, 'atualizado_em' => date('Y-m-d H:i:s')], 'Esta opção já está marcada.');
                }

                continue;
            }
            $campos = $passo['campos'] + ['usuario_id' => $usuario, 'atualizado_em' => date('Y-m-d H:i:s')];
            if ($this->db->where($onde)->count_all_results('trifase_catalogo_valores') > 0) {
                $this->atualizar('trifase_catalogo_valores', null, $campos, $onde);
            } else {
                $this->inserir('trifase_catalogo_valores', $onde + $campos, 'Este atributo já tem valor nesta referência.');
            }
        }
    }

    /**
     * Valores do tipo informado, no formato dos campos do formulário (lista: id da opção; sim/não: 1 ou 0; número: canônico).
     *
     * @return array<int, string|list<string>> atributo de valores múltiplos devolve a lista de ids de opção
     */
    public function valoresParaFormulario(int $modeloId, int $tipoId): array
    {
        $saida = [];
        foreach ($this->valoresDoModelo($modeloId) as $id => $valor) {
            if ((int) $valor->tipo_id === $tipoId) {
                $saida[$id] = match ($valor->tipo_dado) {
                    'numero' => str_replace('.', ',', $this->decimal((string) $valor->valor_numero)),
                    'lista' => (int) $valor->multiplo === 1 ? array_map(static fn ($i) => (string) $i->opcao_id, $valor->itens) : (string) $valor->opcao_id,
                    'booleano' => (string) (int) $valor->valor_booleano,
                    default => (string) $valor->valor_texto,
                };
            }
        }

        return $saida;
    }

    /** "Tipo / Atributo: valor" de todos os valores, para o histórico antes/depois. */
    public function resumo(int $modeloId): array
    {
        $saida = [];
        foreach ($this->valoresDoModelo($modeloId) as $valor) {
            $saida[$valor->tipo_rotulo . ' / ' . $valor->rotulo] = $this->formatar($valor);
        }

        return $saida;
    }

    /** Valores do tipo atual da referência (o que entra no retrato da OS), com rótulo e unidade da época. */
    public function retrato(int $modeloId, ?int $tipoId): array
    {
        $saida = [];
        foreach ($this->valoresDoModelo($modeloId) as $valor) {
            if ($tipoId !== null && (int) $valor->tipo_id === $tipoId) {
                $saida[] = ['chave' => $valor->chave, 'rotulo' => $valor->rotulo, 'tipo_dado' => $valor->tipo_dado, 'unidade' => $valor->unidade, 'valor' => $this->formatar($valor)];
            }
        }

        return $saida;
    }

    /**
     * Condições SQL (alias m da referência) para os filtros de atributo do tipo escolhido.
     * Só atributos ativos e filtráveis do próprio tipo contam; valores de outros tipos nunca interferem.
     *
     * @param array{attr?: mixed, min?: mixed, max?: mixed} $filtros
     *
     * @return array{0: list<string>, 1: list<mixed>}
     */
    public function condicoes(int $tipoId, array $filtros): array
    {
        $onde = [];
        $valores = [];
        $tipoDeFiltro = fn (string $chave, int $id): string => is_array($filtros[$chave] ?? null) && is_string($filtros[$chave][$id] ?? null) ? trim($filtros[$chave][$id]) : '';
        $base = 'EXISTS (SELECT 1 FROM trifase_catalogo_valores v WHERE v.modelo_id = m.id AND v.atributo_id = ?';
        foreach ($this->definicoes($tipoId, true) as $definicao) {
            if ((int) $definicao->filtravel !== 1) {
                continue;
            }
            $id = (int) $definicao->id;
            switch ($definicao->tipo_dado) {
                case 'lista':
                    $escolha = filter_var($tipoDeFiltro('attr', $id), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($escolha !== false) {
                        $onde[] = $base . ' AND v.opcao_id = ?)';
                        array_push($valores, $id, $escolha);
                    }
                    break;
                case 'booleano':
                    if (in_array($tipoDeFiltro('attr', $id), ['0', '1'], true)) {
                        $onde[] = $base . ' AND v.valor_booleano = ?)';
                        array_push($valores, $id, (int) $tipoDeFiltro('attr', $id));
                    }
                    break;
                case 'numero':
                    foreach (['min' => '>=', 'max' => '<='] as $limite => $operador) {
                        $numero = $this->numero($tipoDeFiltro($limite, $id));
                        if ($numero !== null) {
                            $onde[] = $base . " AND v.valor_numero {$operador} ?)";
                            array_push($valores, $id, $numero);
                        }
                    }
                    break;
                default:
                    $busca = trifaseCatalogoBusca($tipoDeFiltro('attr', $id));
                    if ($busca !== '') {
                        $onde[] = $base . " AND v.valor_busca LIKE ? ESCAPE '!')";
                        array_push($valores, $id, '%' . trifaseCatalogoLike($busca) . '%');
                    }
            }
        }

        return [$onde, $valores];
    }

    // ---- conversão e validação de valores -----------------------------------------------------------------

    /** @return array<string, mixed> colunas de trifase_catalogo_valores */
    private function converter(object $definicao, string $texto, ?object $atual): array
    {
        $vazio = ['valor_texto' => null, 'valor_busca' => null, 'valor_numero' => null, 'valor_booleano' => null, 'opcao_id' => null];
        $rotulo = '"' . $definicao->rotulo . '"';
        switch ($definicao->tipo_dado) {
            case 'texto':
                if (! mb_check_encoding($texto, 'UTF-8') || str_contains($texto, "\0") || mb_strlen($texto) > 255) {
                    throw new DomainException("Confira {$rotulo}: até 255 caracteres.");
                }

                return ['valor_texto' => $texto, 'valor_busca' => mb_substr(trifaseCatalogoBusca($texto), 0, 255)] + $vazio;
            case 'numero':
                $numero = $this->numero($texto);
                if ($numero === null) {
                    throw new DomainException("Confira {$rotulo}: informe um número" . (($definicao->unidade ?? '') !== '' ? ' em ' . $definicao->unidade : '') . ', com vírgula ou ponto decimal e sem separador de milhar (ex.: 12000).');
                }

                return ['valor_numero' => $numero] + $vazio;
            case 'booleano':
                if (! in_array($texto, ['0', '1'], true)) {
                    throw new DomainException("Confira {$rotulo}: escolha sim ou não.");
                }

                return ['valor_booleano' => (int) $texto] + $vazio;
            case 'lista':
                $id = filter_var($texto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                foreach ($definicao->opcoes as $opcao) {
                    if ($id !== false && (int) $opcao->id === $id) {
                        if ((int) $opcao->ativo !== 1 && (int) ($atual->opcao_id ?? 0) !== $id) {
                            throw new DomainException("A opção escolhida em {$rotulo} está desativada.");
                        }

                        return ['opcao_id' => $id] + $vazio;
                    }
                }
                throw new DomainException("Escolha uma opção válida de {$rotulo}.");
        }
        throw new DomainException("Tipo de dado inválido em {$rotulo}.");
    }

    private function igual(object $definicao, array $campos, object $atual): bool
    {
        return match ($definicao->tipo_dado) {
            'texto' => $campos['valor_texto'] === $atual->valor_texto,
            'numero' => $atual->valor_numero !== null && $this->decimal((string) $campos['valor_numero']) === $this->decimal((string) $atual->valor_numero),
            'booleano' => $atual->valor_booleano !== null && (int) $campos['valor_booleano'] === (int) $atual->valor_booleano,
            'lista' => (int) $campos['opcao_id'] === (int) $atual->opcao_id,
            default => false,
        };
    }

    /** Número decimal com até 14 inteiros e 6 casas, aceitando vírgula. Devolve texto canônico ou null. */
    private function numero(string $texto): ?string
    {
        $texto = str_replace([' ', "\u{a0}"], '', trim($texto));
        // "12.000" ou "1.234,5" é separador de milhar à brasileira: ler como 12 seria um erro silencioso, então recusa.
        // "0.125" não é milhar (não começa por 1-9), e o formulário devolve decimais com vírgula ("0,125").
        if (preg_match('/\A-?[1-9]\d{0,2}(\.\d{3})+(,\d+)?\z/', $texto)) {
            return null;
        }
        $texto = str_replace(',', '.', $texto);
        if (! preg_match('/\A-?\d{1,14}(\.\d{1,6})?\z/', $texto)) {
            return null;
        }

        return $this->decimal($texto);
    }

    /** Forma canônica: sem zeros à direita e sem "-0". */
    private function decimal(string $texto): string
    {
        if ($texto === '' || ! is_numeric($texto)) {
            return $texto;
        }
        $texto = str_contains($texto, 'E') || str_contains($texto, 'e') ? number_format((float) $texto, 6, '.', '') : $texto;
        if (str_contains($texto, '.')) {
            $texto = rtrim(rtrim($texto, '0'), '.');
        }

        return $texto === '-0' || $texto === '' ? '0' : $texto;
    }

    private function grupo(mixed $valor): string
    {
        if (! in_array($valor, ['tecnica', 'complementar'], true)) {
            throw new DomainException('Escolha a seção do atributo: características técnicas ou informações complementares.');
        }

        return $valor;
    }

    /** Valores múltiplos só existem em listas: a opção é a unidade que a pesquisa, o filtro e a unicidade usam. */
    private function multiplo(string $tipoDado, mixed $valor): int
    {
        $ligado = $this->marca($valor);
        if ($ligado === 1 && $tipoDado !== 'lista') {
            throw new DomainException('Valores múltiplos só se aplicam a atributos do tipo lista.');
        }

        return $ligado;
    }

    private function tipoDado(mixed $valor): string
    {
        if (! is_string($valor) || ! isset(self::TIPOS_DADO[$valor])) {
            throw new DomainException('Escolha o tipo de dado: texto, número, lista ou sim/não.');
        }

        return $valor;
    }

    private function unidade(string $tipoDado, mixed $unidade): ?string
    {
        $unidade = $this->texto($unidade ?? '', 20);
        if ($unidade !== '' && $tipoDado !== 'numero') {
            throw new DomainException('Unidade de medida só se aplica a atributos numéricos.');
        }

        return $unidade === '' ? null : $unidade;
    }

    private function marca(mixed $valor): int
    {
        return in_array($valor, [1, '1', true, 'on'], true) ? 1 : 0;
    }

    private function inteiro(mixed $valor): ?int
    {
        $valor = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => -100000, 'max_range' => 100000]]);

        return $valor === false ? null : $valor;
    }

    // ---- infraestrutura -----------------------------------------------------------------------------------

    private function chaveDe(string $rotulo): string
    {
        $sem = strtr($rotulo, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'ê' => 'e', 'è' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c',
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ú' => 'U', 'Ç' => 'C']);
        $chave = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($sem)), '_');
        if ($chave === '' || strlen($chave) > 40) {
            throw new DomainException('Use um nome com letras ou números e até 40 caracteres.');
        }

        return $chave;
    }

    private function texto(mixed $valor, int $maximo, bool $obrigatorio = false): string
    {
        if (! is_string($valor) || ! mb_check_encoding($valor, 'UTF-8') || str_contains($valor, "\0") || mb_strlen(trim($valor)) > $maximo || ($obrigatorio && trim($valor) === '')) {
            throw new DomainException('Confira os campos obrigatórios e os limites dos textos.');
        }

        return trim($valor);
    }

    /** Insere devolvendo o id; violação de unicidade vira DomainException com a mensagem dada. */
    private function inserir(string $tabela, array $dados, string $duplicada): int
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            if ($this->db->insert($tabela, $dados)) {
                return (int) $this->db->insert_id();
            }
            if (in_array((int) $this->db->error()['code'], [19, 1062], true)) {
                throw new DomainException($duplicada);
            }
            throw new RuntimeException('Não foi possível gravar o catálogo.');
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    private function atualizar(string $tabela, ?int $id, array $dados, ?array $onde = null): void
    {
        if (! $this->db->where($onde ?? ['id' => $id])->update($tabela, $dados)) {
            throw new RuntimeException('Não foi possível gravar o catálogo.');
        }
    }

    /** Histórico das definições (quem, quando, antes e depois), na mesma tabela de eventos dos cadastros. */
    private function registrar(string $recurso, int $id, array $antes, array $depois, int $usuario): void
    {
        if (! $this->db->table_exists('trifase_cadastros_eventos')) {
            return;
        }
        $depois = ['recurso' => $recurso] + $depois;
        $this->inserir('trifase_cadastros_eventos', ['tipo' => 'catalogo_definicao', 'recurso_id' => $id, 'antes' => json_encode($antes, JSON_THROW_ON_ERROR),
            'depois' => json_encode($depois, JSON_THROW_ON_ERROR), 'motivo' => 'Configuração do catálogo', 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s'),
            'operacao' => 'def_' . bin2hex(random_bytes(14)), 'payload_hash' => hash('sha256', json_encode([$recurso, $id, $antes, $depois], JSON_THROW_ON_ERROR))], 'Operação repetida.');
    }
}
