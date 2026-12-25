<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
require_once APPPATH . 'models/Trifase_catalogo_atributo_model.php';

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
    private ?Trifase_catalogo_atributo_model $atributoModel = null;

    /** Tipos, definições e valores de atributos técnicos (extensíveis sem alterar o código). */
    public function atributos(): Trifase_catalogo_atributo_model
    {
        if ($this->atributoModel === null) {
            $this->atributoModel = new Trifase_catalogo_atributo_model();
            $this->atributoModel->db = $this->db;
        }

        return $this->atributoModel;
    }

    /**
     * Cria a referência, ou devolve a existente quando a chave é idêntica (reaproveitamento já praticado nas OS).
     * Bloqueia equivalentes quando só diferem em espaços, hífens ou maiúsculas, salvo diferença explícita e justificada.
     * Só a marca é obrigatória aqui; o tipo de equipamento é exigido por quem pede (`exigir_tipo`). Sem nenhum código, o cadastro
     * recebe uma chave própria: dois cadastros sem código nunca são considerados duplicados.
     *
     * @param mixed $tipo   item normalmente recebido (legado: placa, celular, outro); nulo = derivar do tipo de equipamento escolhido
     * @param array $extra  revisao, variante, motivo, linha, observacoes, tipo_id, atributos, exigir_obrigatorios, exigir_tipo,
     *                      codigos (lista de ['tipo' => ..., 'valor' => ...]; o principal é o primeiro entre P/N, PCB e modelo da placa)
     *
     * @return array{id: int, novo: bool}
     */
    public function criar(mixed $tipo, mixed $marca, mixed $nome, int $usuario, array $extra = []): array
    {
        $marca = $this->texto($marca, 100, true);
        $nome = $this->texto($nome ?? '', 160);
        $revisao = $this->texto($extra['revisao'] ?? '', 40);
        $variante = $this->texto($extra['variante'] ?? '', 100);
        $motivo = $this->texto($extra['motivo'] ?? '', 2000);
        $observacoes = $this->opcional($extra['observacoes'] ?? null, 5000);
        $tipoId = $this->tipoDaEntrada($extra['tipo_id'] ?? '');
        if ($tipoId === null && ($extra['exigir_tipo'] ?? false) === true) {
            throw new DomainException('Escolha o tipo de equipamento.');
        }
        if ($tipo === null) {
            $tipo = $tipoId === null ? 'outro' : (string) ($this->atributos()->tipo($tipoId)->recebido ?? 'outro');
        }
        if (! in_array($tipo, ['placa', 'celular', 'outro'], true)) {
            throw new DomainException('Escolha o tipo de equipamento.');
        }
        $codigos = $this->codigosDaEntrada($extra['codigos'] ?? []);
        if ($nome === '' && $codigos !== []) {
            $nome = $this->principalDe($codigos);
        }
        if ($variante !== '' && $motivo === '') {
            throw new DomainException('Informe a justificativa da variante.');
        }
        $atributos = is_array($extra['atributos'] ?? null) ? $extra['atributos'] : [];
        if ($tipoId === null && $this->temValor($atributos)) {
            throw new DomainException('Escolha o tipo de equipamento antes de informar os atributos técnicos.');
        }
        // Validação antes de gravar; se a referência já existir, nada disto altera o cadastro universal.
        $plano = $tipoId === null ? [] : $this->atributos()->planejar($tipoId, $atributos, ($extra['exigir_obrigatorios'] ?? false) === true);
        $linha = $this->opcional($extra['linha'] ?? null, 100);
        $semCodigo = $nome === '';
        $chave = $semCodigo ? trifaseCatalogoChaveSemCodigo() : trifaseCatalogoChave($tipo, $marca, $nome, $revisao, $variante);
        $identidade = $semCodigo ? null : trifaseCatalogoIdentidade($tipo, $marca, $nome, $revisao, $variante);
        if (! $semCodigo) {
            $existente = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave = ? LIMIT 1', [$chave])->row();
            if ($existente && ($extra['reaproveitar'] ?? true) === false) {
                // Cadastro direto: o reaproveitamento tem de ser uma escolha explícita (abrir o existente) ou uma variante declarada.
                throw new Trifase_catalogo_duplicidade([$existente], 'Este equipamento ou placa já está cadastrado. Abra o cadastro existente; se for outro equipamento, descreva a diferença e a justificativa da variante.');
            }
            if ($existente) {
                return $this->reaproveitar($existente, $revisao, $variante);
            }
            $parecidos = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave_identidade = ?', [$identidade])->result();
            foreach ($parecidos as $parecido) {
                if ($parecido->chave === $chave) {
                    return $this->reaproveitar($parecido, $revisao, $variante);
                }
            }
            if ($parecidos !== []) {
                throw new Trifase_catalogo_duplicidade($parecidos, 'Já existe uma referência equivalente. Selecione-a na busca; se esta for outra variante, abra "É uma variante de um cadastro já existente?" em Informações técnicas complementares e informe a diferença e a justificativa.');
            }
        }
        [$id, $novo, $linhaGravada] = $this->gravarReferencia(['tipo' => $tipo, 'marca' => $marca, 'modelo' => $nome, 'chave' => $chave, 'chave_identidade' => $identidade,
            'revisao' => $revisao, 'variante' => $variante, 'linha' => $linha, 'observacoes' => $observacoes, 'tipo_id' => $tipoId, 'usuario_id' => $usuario, 'atualizado_em' => date('Y-m-d H:i:s')]);
        if (! $novo) {
            // Outro processo gravou a mesma referência entre a consulta e a gravação: reaproveita, sem tocar no cadastro universal.
            return $this->reaproveitar($linhaGravada, $revisao, $variante);
        }
        $this->atributos()->aplicar($id, $plano, $usuario);
        if (! $semCodigo) {
            $this->incluirCodigo($id, 'principal', $nome, null, null, $usuario);
        }
        foreach ($codigos as [$tipoCodigo, $valorCodigo]) {
            $this->incluirCodigo($id, $tipoCodigo, $valorCodigo, null, null, $usuario);  // o mesmo código repetido no mesmo tipo é ignorado
        }
        if ($motivo !== '' && $this->db->table_exists('trifase_cadastros_eventos')) {
            $depois = ['marca' => $marca, 'modelo' => $nome, 'revisao' => $revisao, 'variante' => $variante, 'atributos' => $this->atributos()->resumo($id)];
            $this->gravar('trifase_cadastros_eventos', ['tipo' => 'modelo', 'recurso_id' => $id, 'antes' => '[]', 'depois' => json_encode($depois, JSON_THROW_ON_ERROR),
                'motivo' => $motivo, 'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s'), 'operacao' => 'cria_' . bin2hex(random_bytes(16)), 'payload_hash' => hash('sha256', json_encode([$id, $depois, $motivo], JSON_THROW_ON_ERROR))]);
        }

        return ['id' => $id, 'novo' => true];
    }

    /**
     * Normaliza a lista de códigos informados: descarta vazios, valida tipo e tamanho e devolve [tipo, valor] na ordem recebida.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function codigosDaEntrada(mixed $entrada): array
    {
        $saida = [];
        foreach (is_array($entrada) ? $entrada : [] as $item) {
            $tipo = is_array($item) ? $this->texto($item['tipo'] ?? '', 16) : '';
            $valor = is_array($item) ? $this->texto($item['valor'] ?? '', 160) : '';
            if ($valor === '') {
                continue;
            }
            $tipo = $tipo === '' ? 'outro' : $tipo;
            if ($tipo === 'principal' || ! isset(trifaseCatalogoTiposCodigo()[$tipo]) || trifaseCatalogoBusca($valor) === '') {
                throw new DomainException('Confira o tipo e o texto do código informado.');
            }
            $saida[] = [$tipo, $valor];
        }

        return $saida;
    }

    /** Código principal: o primeiro entre P/N, PCB/Chassi e código do modelo da placa; na falta deles, o primeiro informado. */
    private function principalDe(array $codigos): string
    {
        foreach (trifaseCatalogoCodigosFixos() as $fixo) {
            foreach ($codigos as [$tipo, $valor]) {
                if ($tipo === $fixo) {
                    return $valor;
                }
            }
        }

        return $codigos[0][1];
    }

    private function temValor(array $atributos): bool
    {
        foreach ($atributos as $v) {
            if (is_array($v) ? array_filter($v, static fn ($x) => is_scalar($x) && trim((string) $x) !== '') !== [] : (is_string($v) && trim($v) !== '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Grava a referência sem provocar erro de chave duplicada: um erro marcaria como falha a transação do chamador
     * (a OS que está sendo identificada) mesmo depois de tratado. Colisão pela mesma chave devolve a linha existente;
     * colisão só pela identidade (equivalente por grafia, gravado ao mesmo tempo) vira aviso de duplicidade, nunca fusão.
     *
     * @return array{0: int, 1: bool, 2: object} id, se foi gravada agora, linha
     */
    private function gravarReferencia(array $linha): array
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $colunas = array_keys($linha);
            $mysql = $this->db->dbdriver === 'mysqli';
            $sql = ($mysql ? 'INSERT' : 'INSERT OR IGNORE') . ' INTO trifase_equipamento_modelos (' . implode(', ', $colunas) . ') VALUES (' . implode(', ', array_fill(0, count($colunas), '?')) . ')'
                . ($mysql ? ' ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)' : '');
            if (! $this->db->query($sql, array_values($linha))) {
                throw new RuntimeException('Não foi possível gravar a referência.');
            }
            $novo = $this->db->affected_rows() === 1;
            $id = $mysql ? (int) $this->db->insert_id() : ($novo ? (int) $this->db->insert_id() : 0);
            $leitura = $mysql ? ' FOR SHARE' : '';
            $gravada = $id > 0 ? $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id = ?' . $leitura, [$id])->row()
                : $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave = ?' . $leitura, [$linha['chave']])->row();
            if (! $gravada || $gravada->chave !== $linha['chave']) {
                $parecidos = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE chave_identidade = ?', [$linha['chave_identidade']])->result();
                // A linha travada é a que colidiu: sempre informa o conflito, mesmo que a leitura comum não a enxergue.
                throw new Trifase_catalogo_duplicidade($parecidos !== [] ? $parecidos : ($gravada ? [$gravada] : []), 'Já existe uma referência equivalente. Selecione-a na busca; se esta for outra variante, abra "É uma variante de um cadastro já existente?" em Informações técnicas complementares e informe a diferença e a justificativa.');
            }

            // A leitura travada enxerga a linha que o outro processo acabou de confirmar; as leituras comuns seguintes da transação
            // (REPEATABLE READ) só a enxergam se o instantâneo for posterior. Se não for, aborta já, antes de gravar mais nada:
            // o chamador desfaz tudo sem resíduo e o reenvio reaproveita a referência.
            if (! $novo && $mysql && ! $this->db->query('SELECT id FROM trifase_equipamento_modelos WHERE id = ?', [(int) $gravada->id])->row()) {
                throw new DomainException('Outra operação cadastrou esta mesma referência neste instante. Volte, confira os dados e envie novamente: ela será reaproveitada.');
            }

            return [(int) $gravada->id, $novo, $gravada];
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    /**
     * Reaproveita a referência de mesma chave. Se a revisão ou a variante gravadas não conferem com as pedidas,
     * a chave foi alterada por fora (ex.: código anterior editando a referência): não reatribui, pede conferência.
     *
     * @return array{id: int, novo: bool}
     */
    private function reaproveitar(object $existente, string $revisao, string $variante): array
    {
        $normalizar = static fn (string $v): string => mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($v)), 'UTF-8');
        if ($normalizar((string) $existente->revisao) !== $normalizar($revisao) || $normalizar((string) $existente->variante) !== $normalizar($variante)) {
            throw new DomainException('O cadastro #' . (int) $existente->id . ' tem a mesma chave, mas outra revisão ou variante. Isso indica alteração feita fora do fluxo atual (por exemplo, pelo código anterior). Confira o catálogo antes de continuar; nada foi alterado.');
        }

        return ['id' => (int) $existente->id, 'novo' => false];
    }

    /**
     * Auditoria somente leitura, com o normalizador real: confere cada referência com o que o código atual calcularia.
     * Serve depois de um período com o código anterior (que não mantém código principal, chaves nem revisão) e como rotina.
     *
     * @return array{referencias: int, sem_principal: list<int>, principal_multiplo: list<int>, principal_diferente: list<int>, chave_divergente: list<int>, identidade_ausente: list<int>, identidade_divergente: list<int>, equivalentes: list<list<int>>}
     */
    public function auditar(): array
    {
        $saida = ['referencias' => 0, 'sem_principal' => [], 'principal_multiplo' => [], 'principal_diferente' => [], 'chave_divergente' => [], 'identidade_ausente' => [], 'identidade_divergente' => [], 'equivalentes' => []];
        $principais = [];
        foreach ($this->db->where('tipo', 'principal')->get('trifase_catalogo_codigos')->result() as $codigo) {
            $principais[(int) $codigo->modelo_id][] = $codigo;
        }
        $grupos = [];
        foreach ($this->db->order_by('id')->get('trifase_equipamento_modelos')->result() as $m) {
            $id = (int) $m->id;
            ++$saida['referencias'];
            $identidade = trifaseCatalogoIdentidade($m->tipo, $m->marca, $m->modelo, (string) $m->revisao, (string) $m->variante);
            if (trim((string) $m->modelo) !== '') {
                $grupos[$identidade][] = $id;
            }
            // Exatamente um código principal por referência; mais de um é relatado (nada é removido: decisão manual).
            $semCodigo = trim((string) $m->modelo) === '';  // sem código: sem principal, chave própria e sem identidade, por regra
            if ($semCodigo) {
                if (isset($principais[$id])) {
                    $saida['principal_diferente'][] = $id;
                }
                if ($m->chave_identidade !== null) {
                    $saida['identidade_divergente'][] = $id;  // sem código não há identidade
                }

                continue;
            }
            if (! isset($principais[$id])) {
                $saida['sem_principal'][] = $id;
            } elseif (count($principais[$id]) > 1) {
                $saida['principal_multiplo'][] = $id;
            } elseif ($principais[$id][0]->valor !== $m->modelo || $principais[$id][0]->busca !== trifaseCatalogoBusca($m->modelo)) {
                $saida['principal_diferente'][] = $id;
            }
            if ($m->chave !== trifaseCatalogoChave($m->tipo, $m->marca, $m->modelo, (string) $m->revisao, (string) $m->variante)) {
                $saida['chave_divergente'][] = $id;
            }
            if ($m->chave_identidade === null) {
                $saida['identidade_ausente'][] = $id;
            } elseif ($m->chave_identidade !== $identidade) {
                $saida['identidade_divergente'][] = $id;
            }
        }
        $saida['equivalentes'] = array_values(array_filter($grupos, static fn ($ids) => count($ids) > 1));

        return $saida;
    }

    /** Tipo escolhido (id) ou null; só aceita tipo existente e ativo. */
    private function tipoDaEntrada(mixed $valor): ?int
    {
        if ($valor === null || $valor === '' || $valor === 0 || $valor === '0') {
            return null;
        }
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tipo = $id === false ? null : $this->atributos()->tipo($id);
        if (! $tipo || (int) $tipo->ativo !== 1) {
            throw new DomainException('Escolha um tipo de equipamento válido e ativo.');
        }

        return $id;
    }

    /**
     * Tipo e atributos técnicos da referência, com versão, motivo e histórico.
     * Trocar o tipo de uma referência que tem valores exige confirmação e NUNCA apaga: os valores do tipo anterior
     * ficam guardados (reaparecem se o tipo voltar) e não interferem nos filtros do tipo atual.
     *
     * @param array{tipo_id?: mixed, atributos?: mixed, confirmar_troca?: mixed, observacoes?: mixed} $dados  observacoes ausente = não altera
     */
    public function alterarTecnico(int $modeloId, array $dados, int $versao, string $motivo, int $usuario, string $operacao): int
    {
        if ($modeloId <= 0 || $usuario <= 0 || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao) || array_diff(array_keys($dados), ['tipo_id', 'atributos', 'confirmar_troca', 'observacoes']) !== []) {
            throw new DomainException('Operação inválida. Recarregue a página.');
        }
        $motivo = $this->texto($motivo, 2000, true);
        $atributos = is_array($dados['atributos'] ?? null) ? $dados['atributos'] : [];
        $observacoes = array_key_exists('observacoes', $dados) ? $this->opcional($dados['observacoes'], 5000) : false;
        $hash = hash('sha256', json_encode($observacoes === false ? [$modeloId, $dados['tipo_id'] ?? '', $atributos, $dados['confirmar_troca'] ?? '', $versao, $motivo, $usuario] : [$modeloId, $dados['tipo_id'] ?? '', $atributos, $dados['confirmar_troca'] ?? '', $versao, $motivo, $usuario, $observacoes], JSON_THROW_ON_ERROR));
        if (! $this->db->trans_begin()) {
            throw new RuntimeException('Catálogo indisponível.');
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
            $modelo = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id = ?' . $sufixo, [$modeloId])->row();
            if (! $modelo) {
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
            $atual = $modelo->tipo_id === null ? null : (int) $modelo->tipo_id;
            $novo = $this->tipoDaEntrada($dados['tipo_id'] ?? '');
            $valores = $this->atributos()->valoresDoModelo($modeloId);
            if ($novo !== $atual && $atual !== null) {
                $doTipoAtual = array_filter($valores, static fn ($v) => (int) $v->tipo_id === $atual);
                if ($doTipoAtual !== [] && ($dados['confirmar_troca'] ?? '') !== '1') {
                    throw new DomainException('Trocar o tipo mantém os valores do tipo atual guardados (' . implode(', ', array_map(static fn ($v) => $v->rotulo, $doTipoAtual)) . '), mas eles deixam de aparecer neste cadastro. Marque a confirmação para continuar.');
                }
            }
            if ($novo === null && $this->temValor($atributos)) {
                throw new DomainException('Escolha o tipo de equipamento antes de informar os atributos técnicos.');
            }
            $antes = ['tipo' => $atual === null ? '' : ($this->atributos()->tipo($atual)->rotulo ?? ''), 'atributos' => $this->atributos()->resumo($modeloId)] + ($observacoes === false ? [] : ['observacoes' => (string) $modelo->observacoes]);
            $this->atributos()->aplicar($modeloId, $novo === null ? [] : $this->atributos()->planejar($novo, $atributos, false, $valores), $usuario);
            $projecao = ['tipo_id' => $novo, 'atualizado_em' => date('Y-m-d H:i:s')] + ($observacoes === false ? [] : ['observacoes' => $observacoes]);
            if ($novo !== null && $novo !== $atual) {
                // O item recebido legado (placa, celular, outro) e as chaves de identidade acompanham o tipo escolhido: um cadastro novo
                // de mesma marca, código e tipo precisa ser reconhecido como o mesmo. Snapshots de OS não são tocados.
                $recebido = (string) ($this->atributos()->tipo($novo)->recebido ?? 'outro');
                if ($recebido !== (string) $modelo->tipo) {
                    $projecao['tipo'] = $recebido;
                    if (trim((string) $modelo->modelo) !== '') {
                        $projecao['chave'] = trifaseCatalogoChave($recebido, $modelo->marca, $modelo->modelo, (string) $modelo->revisao, (string) $modelo->variante);
                        $projecao['chave_identidade'] = trifaseCatalogoIdentidade($recebido, $modelo->marca, $modelo->modelo, (string) $modelo->revisao, (string) $modelo->variante);
                        $outros = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id <> ? AND (chave = ? OR chave_identidade = ?)', [$modeloId, $projecao['chave'], $projecao['chave_identidade']])->result();
                        if ($outros !== []) {
                            throw new Trifase_catalogo_duplicidade($outros, 'Este tipo de equipamento faria este cadastro equivalente a outro já existente. Abra o outro cadastro em vez de repetir; se forem equipamentos diferentes, registre a diferença na identificação, com o motivo.');
                        }
                    }
                }
            }
            if (! $this->db->where('id', $modeloId)->update('trifase_equipamento_modelos', $projecao)) {
                throw new RuntimeException('Não foi possível gravar o tipo.');
            }
            $depois = ['tipo' => $novo === null ? '' : ($this->atributos()->tipo($novo)->rotulo ?? ''), 'atributos' => $this->atributos()->resumo($modeloId)] + ($observacoes === false ? [] : ['observacoes' => (string) $observacoes]);
            if (! $this->db->insert('trifase_cadastros_eventos', ['tipo' => 'modelo', 'recurso_id' => $modeloId, 'antes' => json_encode($antes, JSON_THROW_ON_ERROR),
                'depois' => json_encode($depois, JSON_THROW_ON_ERROR), 'motivo' => $motivo, 'usuario_id' => $usuario,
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
                $valor = $this->texto($dados['valor'] ?? '', 160, true);
                $estado = $this->opcional($dados['estado'] ?? null, 24);
                $fonte = $this->opcional($dados['fonte'] ?? null, 255);
                if ($tipo === 'principal' || ! isset(trifaseCatalogoTiposCodigo()[$tipo]) || trifaseCatalogoBusca($valor) === ''
                    || ($estado !== null && ! isset(trifaseCatalogoEstados()[$estado]))) {
                    throw new DomainException('Confira o tipo, o código e o estado.');
                }
                if (! $this->incluirCodigo($modeloId, $tipo, $valor, $estado, $fonte, $usuario)) {
                    throw new DomainException('Este código já está cadastrado nesta referência.');
                }
                $this->definirPrincipalSeVazio($modeloId, $valor, $usuario);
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

    /**
     * Cadastro sem código que recebe o primeiro código: ele passa a ser o principal (campo legado e espelho), com as chaves de
     * identidade calculadas agora. Se já existir outro cadastro equivalente, recusa: nunca funde.
     */
    private function definirPrincipalSeVazio(int $modeloId, string $valor, int $usuario): void
    {
        $m = $this->db->where('id', $modeloId)->get('trifase_equipamento_modelos', 1)->row();
        if (! $m || trim((string) $m->modelo) !== '') {
            return;
        }
        $chave = trifaseCatalogoChave($m->tipo, $m->marca, $valor, (string) $m->revisao, (string) $m->variante);
        $identidade = trifaseCatalogoIdentidade($m->tipo, $m->marca, $valor, (string) $m->revisao, (string) $m->variante);
        $outros = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id <> ? AND (chave = ? OR chave_identidade = ?)', [$modeloId, $chave, $identidade])->result();
        if ($outros !== []) {
            throw new Trifase_catalogo_duplicidade($outros, 'Já existe um cadastro equivalente com este código. Abra-o em vez de repetir; se este for outra variante, registre a diferença na identificação, com o motivo.');
        }
        if (! $this->db->where('id', $modeloId)->update('trifase_equipamento_modelos', ['modelo' => $valor, 'chave' => $chave, 'chave_identidade' => $identidade])) {
            throw new RuntimeException('Não foi possível definir o código principal.');
        }
        $this->sincronizarPrincipal($modeloId, $valor, $usuario);
    }

    /** Mantém o campo legado e o código principal iguais; o texto anterior continua pesquisável. */
    public function sincronizarPrincipal(int $modeloId, string $novo, int $usuario): void
    {
        $principal = $this->db->where(['modelo_id' => $modeloId, 'tipo' => 'principal'])->get('trifase_catalogo_codigos', 1)->row();
        if (! $principal) {
            $this->incluirCodigo($modeloId, 'principal', $novo, null, null, $usuario);

            return;
        }
        // Regravar com o mesmo valor também repara a busca desatualizada (ex.: edição pelo código anterior ou normalizador antigo).
        if ($principal->valor === $novo && $principal->busca === trifaseCatalogoBusca($novo)) {
            return;
        }
        if (! $this->db->where('id', (int) $principal->id)->update('trifase_catalogo_codigos', ['valor' => $novo, 'busca' => trifaseCatalogoBusca($novo)])) {
            throw new RuntimeException('Não foi possível sincronizar o código principal.');
        }
        if ($principal->valor !== $novo && trifaseCatalogoBusca($principal->valor) !== '' && trifaseCatalogoBusca($principal->valor) !== trifaseCatalogoBusca($novo)) {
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
        $tipo = $m->tipo_id === null ? null : $this->atributos()->tipo((int) $m->tipo_id);
        $categoria = $tipo === null || $tipo->categoria_chave === null ? null : ['chave' => $tipo->categoria_chave, 'rotulo' => $this->atributos()->categorias(false)[$tipo->categoria_chave] ?? $tipo->categoria_chave];

        return ['modelo_id' => (int) $m->id, 'marca' => $m->marca, 'modelo' => $m->modelo, 'revisao' => $m->revisao, 'variante' => $m->variante, 'linha' => $m->linha,
            'categoria' => $categoria, 'tipo' => $tipo === null ? null : ['chave' => $tipo->chave, 'rotulo' => $tipo->rotulo],
            'atributos' => $this->atributos()->retrato($modeloId, $tipo === null ? null : (int) $tipo->id),
            'codigos' => array_map(static fn ($c) => ['tipo' => $c->tipo, 'valor' => $c->valor, 'estado' => $c->estado, 'fonte' => $c->fonte], $this->codigos($modeloId))];
    }

    /**
     * Pesquisa por marca, modelo, revisão, linha e qualquer código, com ou sem hífen, espaço ou caixa.
     * Cada palavra precisa aparecer; o texto inteiro também é tentado como um único código.
     *
     * @param array<string, mixed> $filtros marca, categoria, tipo (id) e, com o tipo escolhido, attr/min/max por atributo
     *
     * @return array{total: int, linhas: list<object>}
     */
    public function buscar(string $termo, array $filtros, int $limite, int $inicio): array
    {
        $onde = ['1 = 1'];
        $valores = [];
        if (isset($filtros['marca']) && is_string($filtros['marca']) && $filtros['marca'] !== '') {
            $onde[] = 'm.marca = ?';
            $valores[] = $filtros['marca'];
        }
        if (isset($filtros['categoria']) && is_string($filtros['categoria']) && $filtros['categoria'] !== '') {
            // incluir_sem_tipo: cadastros antigos ainda sem tipo continuam localizáveis nas buscas filtradas da OS.
            $onde[] = "(m.tipo_id IN (SELECT id FROM trifase_catalogo_vocabulario WHERE grupo = 'tipo_equipamento' AND categoria_chave = ?)" . (($filtros['incluir_sem_tipo'] ?? false) === true ? ' OR m.tipo_id IS NULL' : '') . ')';
            $valores[] = $filtros['categoria'];
        }
        $tipoFiltrado = filter_var($filtros['tipo'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($tipoFiltrado !== false) {
            $onde[] = (($filtros['incluir_sem_tipo'] ?? false) === true) ? '(m.tipo_id = ? OR m.tipo_id IS NULL)' : 'm.tipo_id = ?';
            $valores[] = $tipoFiltrado;
            [$porAtributo, $valoresAtributo] = $this->atributos()->condicoes($tipoFiltrado, $filtros);
            array_push($onde, ...$porAtributo);
            array_push($valores, ...$valoresAtributo);
        }
        $codigo = "EXISTS (SELECT 1 FROM trifase_catalogo_codigos c WHERE c.modelo_id = m.id AND c.busca LIKE ? ESCAPE '!')";
        $textoTecnico = "EXISTS (SELECT 1 FROM trifase_catalogo_valores tv JOIN trifase_catalogo_atributos ta ON ta.id = tv.atributo_id AND ta.tipo_id = m.tipo_id AND ta.tipo_dado = 'texto' AND ta.filtravel = 1 AND ta.ativo = 1 WHERE tv.modelo_id = m.id AND tv.valor_busca LIKE ? ESCAPE '!')";
        $palavras = array_slice(preg_split('/\s+/u', trim(mb_substr($termo, 0, 200)), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 6);
        if (preg_match('/^#\s*(\d{1,10})$/', trim($termo), $achado) === 1) {
            // "#123": número exato do cadastro (o que a ficha e a lista mostram), sem misturar com busca por código.
            $onde[] = 'm.id = ?';
            $valores[] = (int) $achado[1];
            $palavras = [];
        }
        if ($palavras !== []) {
            $porPalavra = [];
            $v = [];
            foreach ($palavras as $palavra) {
                $cru = '%' . trifaseCatalogoLike($palavra) . '%';
                $parte = "(m.marca LIKE ? ESCAPE '!' OR m.modelo LIKE ? ESCAPE '!' OR m.revisao LIKE ? ESCAPE '!' OR m.linha LIKE ? ESCAPE '!'";
                array_push($v, $cru, $cru, $cru, $cru);
                if (preg_match('/^\d{1,10}$/', $palavra) === 1) {
                    $parte .= ' OR m.id = ?';  // número puro também acha o cadastro de mesmo número, além dos códigos que o contenham
                    $v[] = (int) $palavra;
                }
                if (trifaseCatalogoBusca($palavra) !== '') {
                    $parte .= ' OR ' . $codigo . ' OR ' . $textoTecnico;
                    array_push($v, '%' . trifaseCatalogoBusca($palavra) . '%', '%' . trifaseCatalogoBusca($palavra) . '%');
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
        $sql = "SELECT m.*, (SELECT t.rotulo FROM trifase_catalogo_vocabulario t WHERE t.id = m.tipo_id) AS tipo_rotulo,
            (SELECT t.recebido FROM trifase_catalogo_vocabulario t WHERE t.id = m.tipo_id) AS tipo_recebido,
            (SELECT c.id FROM trifase_catalogo_vocabulario t JOIN trifase_catalogo_vocabulario c ON c.grupo = 'categoria' AND c.chave = t.categoria_chave WHERE t.id = m.tipo_id) AS categoria_id,
            (SELECT c.rotulo FROM trifase_catalogo_vocabulario t JOIN trifase_catalogo_vocabulario c ON c.grupo = 'categoria' AND c.chave = t.categoria_chave WHERE t.id = m.tipo_id) AS categoria_rotulo, (SELECT COUNT(*) FROM trifase_catalogo_codigos c WHERE c.modelo_id = m.id) AS qtd_codigos, (SELECT COUNT(*) FROM trifase_equipamentos u WHERE u.modelo_id = m.id) AS qtd_unidades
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

    private function confirmar(): void
    {
        if (! $this->db->trans_status() || ! $this->db->trans_commit()) {
            throw new RuntimeException('Não foi possível confirmar a alteração.');
        }
    }
}
