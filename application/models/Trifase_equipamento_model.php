<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'libraries/Trifase_os_lock.php';
require_once APPPATH . 'libraries/Trifase_identificacao.php';
require_once APPPATH . 'helpers/trifase_cadastro_helper.php';
require_once APPPATH . 'models/Trifase_catalogo_model.php';
require_once APPPATH . 'helpers/trifase_garantia_helper.php';

/** Modelo não é unidade: o retrato original é preservado e correções têm histórico próprio. */
class Trifase_equipamento_model extends CI_Model
{
    /** Dados técnicos opcionais da referência; todos podem faltar. Os atributos por tipo vêm em `atributos` (id => valor). */
    /**
     * Dados do cadastro geral aceitos junto com a identificação da unidade. `codigos_extra` é uma lista JSON de {tipo, valor} (texto, como os
     * demais campos); categoria_id só confere se o tipo escolhido pertence à categoria; `origem_cadastro` diz de onde veio o cadastro: "cadastrado"
     * (escolhido na lista), "novo" (digitado agora) ou "simples" (módulo de cadastros desligado).
     */
    public const CAMPOS_REFERENCIA = ['revisao', 'variante', 'linha', 'tipo_id', 'justificativa_variante', 'categoria_id', 'codigo_pn', 'codigo_pcb', 'codigo_modelo_placa', 'codigos_extra', 'observacoes_tecnicas', 'origem_cadastro'];

    /** Pesquisa o catálogo por marca, modelo, revisão e qualquer código (com ou sem hífen e espaços). */
    /** @param array{categoria?: string, tipo?: string, incluir_sem_tipo?: bool} $filtros categoria = chave; tipo = id do tipo de equipamento */
    public function modelos(string $termo, array $filtros = []): array
    {
        return $this->catalogo()->buscar($termo, $filtros, 25, 0)['linhas'];
    }

    public function catalogo(): Trifase_catalogo_model
    {
        $catalogo = new Trifase_catalogo_model();
        $catalogo->db = $this->db;

        return $catalogo;
    }

    public function unidades(int $clienteId, string $termo): array
    {
        $this->baseUnidade();
        if ($this->db->table_exists('trifase_garantia_trocas')) {
            $this->db->where('NOT EXISTS (SELECT 1 FROM trifase_garantia_trocas gt WHERE gt.antiga_id = u.id)', null, false);
        }
        return $this->db->where('u.cliente_id', $clienteId)
            ->group_start()->like('u.selo', mb_substr($termo, 0, 100))->or_like('u.serie', mb_substr($termo, 0, 100))
            ->or_like('u.imei', mb_substr($termo, 0, 100))->or_like('m.marca', mb_substr($termo, 0, 100))->or_like('m.modelo', mb_substr($termo, 0, 100))
            ->or_where(trifaseCatalogoBusca($termo) === '' ? '1 = 0' : 'EXISTS (SELECT 1 FROM trifase_catalogo_codigos c WHERE c.modelo_id = m.id AND c.busca LIKE ' . $this->db->escape('%' . trifaseCatalogoBusca($termo) . '%') . ')', null, false)->group_end()
            ->order_by('u.id', 'desc')->limit(25)->get()->result();
    }

    public function unidade(int $id): ?object
    {
        return $this->baseUnidade()->where('u.id', $id)->get()->row() ?: null;
    }

    private function baseUnidade(): object
    {
        return $this->db->select('u.*, m.tipo, m.marca, m.modelo')->from('trifase_equipamentos u')
            ->join('trifase_equipamento_modelos m', 'm.id = u.modelo_id');
    }

    public function porOs(int $id): ?object
    {
        if (! $this->db->table_exists('trifase_os_equipamentos')) {
            return null;
        }
        $retrato = $this->db->where('os_id', $id)->get('trifase_os_equipamentos', 1)->row() ?: null;
        if ($retrato !== null) {
            $retrato->correcao_versao = 0;
            $eventos = $this->correcoes($id);
            if ($eventos !== []) {
                foreach (Trifase_identificacao::aplicar((string) $eventos[0]->depois) as $campo => $valor) {
                    $retrato->$campo = $valor;
                }
                $retrato->correcao_versao = (int) $eventos[0]->id;
            }
        }
        return $retrato;
    }

    /**
     * Estado explícito da identificação para a apresentação: nunca devolve o
     * retrato anterior quando a última correção é indeterminada.
     *
     * @return array{estado: 'ok'|'sem_vinculo'|'indisponivel', equipamento: ?object, motivo: ?string}
     */
    public function identificacaoDaOs(int $id): array
    {
        try {
            $equipamento = $this->porOs($id);
        } catch (Trifase_identificacao_indeterminada $e) {
            return ['estado' => 'indisponivel', 'equipamento' => null, 'motivo' => $e->motivo];
        }

        return $equipamento === null
            ? ['estado' => 'sem_vinculo', 'equipamento' => null, 'motivo' => null]
            : ['estado' => 'ok', 'equipamento' => $equipamento, 'motivo' => null];
    }

    public function correcoes(int $osId): array
    {
        return $this->db->table_exists('trifase_equipamento_correcoes')
            ? $this->db->where('os_id', $osId)->order_by('id', 'DESC')->get('trifase_equipamento_correcoes')->result()
            : [];
    }

    /** Apenas o retrato desta OS: cadastro, vínculo físico e comprovantes não mudam. */
    public function corrigir(int $osId, array $dados, int $versao, string $motivo, int $usuario, string $chave): int
    {
        if (! $this->db->table_exists('trifase_equipamento_correcoes') || $usuario <= 0 || $versao < 0
            || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $chave)) {
            throw new DomainException('Correção indisponível ou identificador inválido. Recarregue a OS.');
        }
        $campos = ['marca' => 100, 'modelo' => 160, 'selo' => 100, 'serie' => 100, 'imei' => 100, 'itens_recebidos' => 10000, 'estado_entrada' => 10000];
        if (array_diff(array_keys($dados), array_keys($campos)) !== []) {
            throw new DomainException('A correção não altera o vínculo nem outros campos da OS.');
        }
        $novo = [];
        foreach ($campos as $campo => $limite) {
            $novo[$campo] = $this->texto($dados[$campo] ?? '', $limite, $campo === 'marca');
        }
        $motivo = $this->texto($motivo, 2000, true);
        $hash = hash('sha256', json_encode([$osId, $novo, $versao, $motivo, $usuario], JSON_THROW_ON_ERROR));
        $lock = new Trifase_os_lock($this->db, $osId);
        try {
            $repetido = $this->db->where('operacao', $chave)->get('trifase_equipamento_correcoes', 1)->row();
            if ($repetido !== null) {
                if (! hash_equals($repetido->payload_hash, $hash)) {
                    throw new DomainException('Identificador já utilizado com outros dados.');
                }
                $lock->finalizar(true);
                return (int) $repetido->id;
            }
            try {
                $atual = $this->porOs($osId);
            } catch (Trifase_identificacao_indeterminada $e) {
                throw new DomainException('Esta identificação tem um histórico de correção que não pode ser lido. A operação foi bloqueada para não sobrescrever os dados registrados.');
            }
            if ($atual === null) {
                throw new DomainException('Identifique a unidade antes de corrigir seus dados.');
            }
            if ((int) $atual->correcao_versao !== $versao) {
                throw new DomainException('Outra correção foi registrada. Recarregue antes de salvar.');
            }
            $antes = array_intersect_key((array) $atual, $campos);
            if ($antes === $novo) {
                throw new DomainException('Altere pelo menos um campo antes de salvar.');
            }
            $this->inserir('trifase_equipamento_correcoes', ['os_id' => $osId, 'usuario_id' => $usuario,
                'antes' => json_encode($antes, JSON_THROW_ON_ERROR), 'depois' => json_encode($novo, JSON_THROW_ON_ERROR),
                'motivo' => $motivo, 'criado_em' => date('Y-m-d H:i:s'), 'operacao' => $chave, 'payload_hash' => $hash]);
            $id = (int) $this->db->insert_id();
            $lock->finalizar(true);
            return $id;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
    }

    /**
     * Uma OS "em atendimento" ainda pode receber a identificação técnica mais nova do cadastro: não finalizada, não faturada, não
     * cancelada e sem entrega registrada. As demais continuam exatamente como foram registradas.
     */
    public function referenciaAtualizavel(object $os): bool
    {
        require_once APPPATH . 'helpers/trifase_entrega_helper.php';

        return ! in_array((string) $os->status, ['Finalizado', 'Faturado', 'Cancelado'], true)
            && (int) ($os->faturado ?? 0) === 0
            && ! trifaseEntregaTemHistorico($this->db, (int) $os->idOs);
    }

    /**
     * Diferenças entre o retrato técnico gravado nesta OS e o cadastro atual da referência (somente leitura). Marca e modelo do retrato
     * não entram: são a identidade da entrada (e suas correções), não dados técnicos do cadastro.
     *
     * @return array{linhas: list<array{rotulo: string, antes: string, depois: string}>, novo: array<string, mixed>, hash: string}|null
     */
    public function diferencaDaReferencia(int $osId): ?array
    {
        $vinculo = $this->db->where('os_id', $osId)->get('trifase_os_equipamentos', 1)->row();
        $guardado = is_object($vinculo) && is_string($vinculo->referencia ?? null) ? json_decode($vinculo->referencia, true) : null;
        $unidade = is_object($vinculo) ? $this->unidade((int) $vinculo->equipamento_id) : null;
        $atual = $unidade === null ? null : $this->catalogo()->retrato((int) $unidade->modelo_id);
        if (! is_array($guardado) || $atual === null) {
            return null;
        }
        $novo = $atual;
        $novo['marca'] = $guardado['marca'] ?? $atual['marca'];
        $novo['modelo'] = $guardado['modelo'] ?? $atual['modelo'];
        $linhas = $this->compararReferencias($guardado, $novo);

        return $linhas === [] ? null : ['linhas' => $linhas, 'novo' => $novo, 'hash' => hash('sha256', json_encode($novo, JSON_THROW_ON_ERROR))];
    }

    /** @return list<array{rotulo: string, antes: string, depois: string}> */
    private function compararReferencias(array $antes, array $depois): array
    {
        $texto = static fn (mixed $v): string => is_string($v) && trim($v) !== '' ? trim($v) : '—';
        $linhas = [];
        $comparar = static function (string $rotulo, string $a, string $b) use (&$linhas): void {
            if ($a !== $b) {
                $linhas[] = ['rotulo' => $rotulo, 'antes' => $a, 'depois' => $b];
            }
        };
        foreach (['categoria' => 'Categoria', 'tipo' => 'Tipo'] as $campo => $rotulo) {
            $comparar($rotulo, $texto($antes[$campo]['rotulo'] ?? null), $texto($depois[$campo]['rotulo'] ?? null));
        }
        foreach (['linha' => 'Linha / Família', 'revisao' => 'Revisão', 'variante' => 'Variante'] as $campo => $rotulo) {
            $comparar($rotulo, $texto($antes[$campo] ?? null), $texto($depois[$campo] ?? null));
        }
        $mapa = static function (array $r): array {
            $m = [];
            foreach (is_array($r['atributos'] ?? null) ? $r['atributos'] : [] as $a) {
                if (is_array($a) && is_string($a['chave'] ?? null)) {
                    $m[$a['chave']] = ['rotulo' => (string) ($a['rotulo'] ?? $a['chave']), 'valor' => is_string($a['valor'] ?? null) ? trim($a['valor']) : ''];
                }
            }

            return $m;
        };
        $ma = $mapa($antes);
        $mb = $mapa($depois);
        foreach (array_unique([...array_keys($ma), ...array_keys($mb)]) as $chave) {
            $comparar($mb[$chave]['rotulo'] ?? $ma[$chave]['rotulo'], $texto($ma[$chave]['valor'] ?? null), $texto($mb[$chave]['valor'] ?? null));
        }
        $codigos = static function (array $r): array {
            $c = [];
            foreach (is_array($r['codigos'] ?? null) ? $r['codigos'] : [] as $x) {
                if (is_array($x) && is_string($x['valor'] ?? null) && trim($x['valor']) !== '') {
                    $c[(string) ($x['tipo'] ?? '') . '|' . trim($x['valor'])] = trim($x['valor']);
                }
            }

            return $c;
        };
        $ca = $codigos($antes);
        $cb = $codigos($depois);
        $rotulos = trifaseCatalogoTiposCodigo();
        foreach (array_diff_key($cb, $ca) as $chave => $valor) {
            $comparar('Código ' . mb_strtolower($rotulos[explode('|', $chave)[0]] ?? 'do cadastro') . ' (novo)', '—', $valor);
        }
        foreach (array_diff_key($ca, $cb) as $chave => $valor) {
            $comparar('Código ' . mb_strtolower($rotulos[explode('|', $chave)[0]] ?? 'do cadastro') . ' (removido)', $valor, '—');
        }

        return $linhas;
    }

    /**
     * Aplica, SÓ a esta OS e por ação explícita, o retrato técnico atual do cadastro. O retrato anterior fica guardado no histórico
     * (trifase_cadastros_eventos, tipo ref_os) e o resumo vai para o histórico da OS. O hash confere se a pessoa viu as mesmas diferenças.
     *
     * @return list<array{rotulo: string, antes: string, depois: string}> o que mudou
     */
    public function atualizarReferencia(int $osId, int $usuario, string $hashEsperado): array
    {
        if ($usuario <= 0 || ! preg_match('/\A[a-f0-9]{64}\z/', $hashEsperado)) {
            throw new DomainException('Operador ou conferência inválidos. Recarregue a OS.');
        }
        $lock = new Trifase_os_lock($this->db, $osId);
        try {
            if (! $this->referenciaAtualizavel($lock->os)) {
                throw new DomainException('Esta OS não está mais em atendimento (finalizada, entregue, faturada ou cancelada): a identificação técnica da entrada é preservada.');
            }
            $diferenca = $this->diferencaDaReferencia($osId);
            if ($diferenca === null) {
                throw new DomainException('A identificação técnica desta OS já está igual ao cadastro.');
            }
            if (! hash_equals($diferenca['hash'], $hashEsperado)) {
                throw new DomainException('O cadastro mudou depois que você abriu esta tela. Recarregue a OS e confira as diferenças.');
            }
            $vinculo = $this->db->where('os_id', $osId)->get('trifase_os_equipamentos', 1)->row();
            $this->db->where('os_id', $osId)->update('trifase_os_equipamentos', ['referencia' => json_encode($diferenca['novo'], JSON_THROW_ON_ERROR)]);
            if ($this->db->affected_rows() < 1) {
                throw new RuntimeException('Não foi possível atualizar a identificação técnica desta OS.');
            }
            $this->inserir('trifase_cadastros_eventos', ['tipo' => 'ref_os', 'recurso_id' => $osId, 'antes' => (string) $vinculo->referencia,
                'depois' => json_encode($diferenca['novo'], JSON_THROW_ON_ERROR), 'motivo' => 'Atualização explícita da identificação técnica desta OS a partir do cadastro',
                'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s'), 'operacao' => bin2hex(random_bytes(16)), 'payload_hash' => hash('sha256', $hashEsperado . '|' . $usuario)]);
            $resumo = implode('; ', array_map(static fn (array $l): string => $l['rotulo'] . ': ' . $l['antes'] . ' → ' . $l['depois'], $diferenca['linhas']));
            $nota = '[Operador #' . $usuario . '] Identificação técnica atualizada pelo cadastro. ' . $resumo;
            $this->inserir('anotacoes_os', ['os_id' => $osId, 'anotacao' => mb_strlen($nota) > 250 ? mb_substr($nota, 0, 247) . '…' : $nota, 'data_hora' => date('Y-m-d H:i:s')]);
            $lock->finalizar(true);

            return $diferenca['linhas'];
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
    }

    public function historico(int $unidade): array
    {
        return $this->db->select('os.idOs, os.dataInicial, os.status, vinculo.marca, vinculo.modelo, vinculo.selo, vinculo.serie, vinculo.imei, vinculo.estado_entrada, vinculo.itens_recebidos')
            ->from('trifase_os_equipamentos vinculo')->join('os', 'os.idOs = vinculo.os_id')->where('vinculo.equipamento_id', $unidade)
            ->order_by('os.idOs', 'desc')->get()->result();
    }

    public function vincular(int $osId, array $dados, int $usuario, string $chave): int
    {
        if ($usuario <= 0 || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $chave)) {
            throw new DomainException('Operador ou identificador da operação inválido. Recarregue a OS.');
        }
        $campos = ['modo', 'itens_recebidos', 'estado_entrada', 'equipamento_id', 'modelo_id', 'tipo', 'marca', 'modelo', 'selo', 'serie', 'imei', ...self::CAMPOS_REFERENCIA];
        if (array_diff(array_keys($dados), [...$campos, 'atributos']) !== []) {
            throw new DomainException('O formulário de identificação não altera outros dados da OS.');
        }
        $atributos = is_array($dados['atributos'] ?? null) ? $dados['atributos'] : [];
        $informouReferencia = array_key_exists('revisao', $dados);
        $normalizados = [];
        foreach ($campos as $campo) {
            $valor = $dados[$campo] ?? '';
            if (! is_string($valor) && ! is_int($valor)) {
                throw new DomainException('Campo de identificação inválido.');
            }
            $normalizados[$campo] = $this->texto((string) $valor, 10000);
            if (in_array($campo, ['codigo_pn', 'codigo_pcb', 'codigo_modelo_placa'], true) && mb_strlen($normalizados[$campo]) > 160) {
                throw new DomainException('Os códigos aceitam até 160 caracteres.');
            }
        }
        $dados = $normalizados;
        $modo = $dados['modo'];
        if (! in_array($modo, ['novo', 'existente'], true)) {
            throw new DomainException('Escolha cadastrar ou reutilizar uma unidade.');
        }
        $itens = $this->texto($dados['itens_recebidos'], 10000);
        $estado = $this->texto($dados['estado_entrada'], 10000);
        if ($modo === 'novo' && $dados['origem_cadastro'] === 'cadastrado' && $dados['modelo_id'] === '') {
            throw new DomainException('Escolha, na lista, o equipamento ou placa já cadastrado, ou use "Novo equipamento ou placa".');
        }
        if ($modo === 'novo' && $dados['origem_cadastro'] === 'novo') {
            $dados['modelo_id'] = '';  // equipamento novo: nunca reaproveita uma escolha anterior da lista
            if ($dados['tipo_id'] === '' && trifaseCatalogoTecnicoDisponivel($this->db)) {
                throw new DomainException('Escolha o tipo de equipamento do novo equipamento ou placa.');
            }
        }
        $hash = $this->hashIdentificacao($osId, $dados, $atributos, $usuario);
        $lock = new Trifase_os_lock($this->db, $osId);
        try {
            $os = $lock->os;
            // O retrato já basta para o vínculo: não depende da última correção,
            // então o reenvio idempotente de uma vinculação legítima sobrevive a
            // um histórico de correção ilegível.
            $vinculo = $this->db->table_exists('trifase_os_equipamentos')
                ? $this->db->where('os_id', $osId)->get('trifase_os_equipamentos', 1)->row()
                : null;
            if ($vinculo !== null) {
                if ($vinculo->operacao === $chave && hash_equals((string) $vinculo->payload_hash, $hash)) {
                    $lock->finalizar(true);
                    return (int) $vinculo->equipamento_id;
                }
                throw new DomainException('Esta OS já tem identificação vinculada. O retrato histórico não é substituído.');
            }
            if ($this->db->table_exists('trifase_entregas_eventos') && $this->db->where('os_id', $osId)->count_all_results('trifase_entregas_eventos') > 0) {
                throw new DomainException('Identifique o equipamento antes de registrar sua entrega. Esta OS já tem histórico de retirada.');
            }
            if ($modo === 'existente') {
                $id = filter_var($dados['equipamento_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
                    $this->db->query('SELECT id FROM trifase_equipamentos WHERE id = ?' . $sufixo, [$id]);
                    if (trifaseGarantiaUnidadeSubstituida($this->db, $id)) {
                        throw new DomainException('Unidade substituída em garantia. Consulte o histórico e selecione a substituta.');
                    }
                }
                $unidade = $id !== false ? $this->unidade($id) : null;
                if ($unidade === null || (int) $unidade->cliente_id !== (int) $os->clientes_id) {
                    throw new DomainException('Escolha um equipamento deste cliente.');
                }
            } else {
                $selo = $this->texto($dados['selo'], 100);
                $serie = $this->texto($dados['serie'], 100);
                $imei = $this->texto($dados['imei'], 100);
                $seloChave = $selo === '' ? null : hash('sha256', mb_strtoupper(preg_replace('/\s+/u', '', $selo), 'UTF-8'));
                if ($seloChave !== null && $this->db->where('selo_chave', $seloChave)->count_all_results('trifase_equipamentos') > 0) {
                    throw new DomainException('Este selo já foi cadastrado. Procure a unidade existente antes de continuar.');
                }
                $modeloId = filter_var($dados['modelo_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($dados['modelo_id'] !== '' && $modeloId === false) {
                    throw new DomainException('Modelo inválido. Escolha novamente ou preencha um cadastro novo.');
                }
                if ($modeloId !== false) {
                    $modelo = $this->db->where('id', $modeloId)->get('trifase_equipamento_modelos', 1)->row();
                    if ($modelo === null) {
                        throw new DomainException('Modelo não encontrado. Escolha novamente.');
                    }
                    // Edição manual depois de escolher o cadastro: não reescreve o cadastro original. Um campo vazio no envio
                    // (ex.: cadastro sem código) não conta como edição de código, mas marca e revisão diferentes contam sempre.
                    $editou = trim($dados['marca']) !== '' && trim($dados['marca']) !== (string) $modelo->marca;
                    $editou = $editou || (trim($dados['modelo']) !== '' && trim($dados['modelo']) !== (string) $modelo->modelo);
                    $editou = $editou || ($dados['tipo'] !== '' && $dados['tipo'] !== (string) $modelo->tipo);
                    if ($informouReferencia) {
                        // Em branco = não informado (o bloco de consulta não reenvia): só revisão/variante diferentes e preenchidas contam como edição.
                        $editou = $editou || (trim($dados['revisao']) !== '' && trim($dados['revisao']) !== (string) $modelo->revisao)
                            || (trim($dados['variante']) !== '' && trim($dados['variante']) !== (string) $modelo->variante);
                    }
                    if ($editou) {
                        $modeloId = false;
                    }
                }
                if ($modeloId === false) {
                    $this->conferirCategoriaDoTipo($dados['categoria_id'], $dados['tipo_id']);
                    $modeloId = $this->obterModelo($dados['tipo'] === '' ? null : $dados['tipo'], $dados['marca'], $dados['modelo'], $usuario, $this->extrasReferencia($dados + ['atributos' => $atributos]));
                }
                $this->inserir('trifase_equipamentos', ['modelo_id' => $modeloId, 'cliente_id' => (int) $os->clientes_id,
                    'selo' => $selo, 'selo_chave' => $seloChave, 'serie' => $serie, 'imei' => $imei,
                    'usuario_id' => $usuario, 'criado_em' => date('Y-m-d H:i:s')]);
                $unidade = $this->unidade((int) $this->db->insert_id());
            }
            if ($unidade === null) {
                throw new RuntimeException('Não foi possível conferir o equipamento criado.');
            }
            $this->inserir('trifase_os_equipamentos', ['os_id' => $osId, 'equipamento_id' => (int) $unidade->id,
                'tipo' => $unidade->tipo, 'marca' => $unidade->marca, 'modelo' => $unidade->modelo,
                'selo' => $unidade->selo, 'serie' => $unidade->serie, 'imei' => $unidade->imei,
                'itens_recebidos' => $itens, 'estado_entrada' => $estado, 'usuario_id' => $usuario,
                'referencia' => json_encode($this->catalogo()->retrato((int) $unidade->modelo_id), JSON_THROW_ON_ERROR),
                'vinculado_em' => date('Y-m-d H:i:s'), 'operacao' => $chave, 'payload_hash' => $hash]);
            $lock->finalizar(true);
            return (int) $unidade->id;
        } catch (Throwable $e) {
            $lock->finalizar(false);
            throw $e;
        }
    }

    /** Reaproveita a referência de mesma chave; equivalentes só diferentes na grafia exigem diferença explícita. */
    public function obterModelo(mixed $tipo, mixed $marca, mixed $nome, int $usuario, array $extra = []): int
    {
        return $this->catalogo()->criar($tipo, $marca, $nome, $usuario, $extra)['id'];
    }

    /**
     * Impressão digital da identificação para o reenvio idempotente. Sem nenhum dado técnico novo, devolve exatamente os
     * bytes que o código anterior gravava: um reenvio de OS gravada antes da Tarefa 002 continua reconhecido.
     */
    public function hashIdentificacao(int $osId, array $dados, array $atributos, int $usuario): string
    {
        if ($atributos === [] && array_filter(array_intersect_key($dados, array_flip(self::CAMPOS_REFERENCIA)), static fn ($v) => $v !== '') === []) {
            return hash('sha256', json_encode([$osId, array_diff_key($dados, array_flip(self::CAMPOS_REFERENCIA)), $usuario], JSON_THROW_ON_ERROR));
        }

        return hash('sha256', json_encode($atributos === [] ? [$osId, $dados, $usuario] : [$osId, $dados, $usuario, $atributos], JSON_THROW_ON_ERROR));
    }

    /** @return array<string, mixed> */
    public function extrasReferencia(array $dados): array
    {
        $extra = array_intersect_key($dados, array_flip(self::CAMPOS_REFERENCIA)) + ['atributos' => is_array($dados['atributos'] ?? null) ? $dados['atributos'] : []];
        $extra['motivo'] = $extra['justificativa_variante'] ?? '';
        $codigos = [];
        foreach (['pn', 'pcb', 'modelo_placa'] as $tipoCodigo) {
            $codigos[] = ['tipo' => $tipoCodigo, 'valor' => (string) ($extra['codigo_' . $tipoCodigo] ?? '')];
        }
        $adicionais = is_string($extra['codigos_extra'] ?? null) && $extra['codigos_extra'] !== '' ? json_decode($extra['codigos_extra'], true) : [];
        foreach (is_array($adicionais) ? $adicionais : [] as $item) {
            if (is_array($item)) {
                $codigos[] = ['tipo' => (string) ($item['tipo'] ?? ''), 'valor' => (string) ($item['valor'] ?? '')];
            }
        }
        $extra['codigos'] = $codigos;
        $extra['observacoes'] = $extra['observacoes_tecnicas'] ?? null;
        unset($extra['justificativa_variante'], $extra['codigo_pn'], $extra['codigo_pcb'], $extra['codigo_modelo_placa'], $extra['codigos_extra'], $extra['observacoes_tecnicas'], $extra['categoria_id'], $extra['origem_cadastro']);

        return $extra;
    }

    /** Tipo e categoria escolhidos na OS precisam ser coerentes: o tipo é sempre de uma categoria só. */
    public function conferirCategoriaDoTipo(mixed $categoriaId, mixed $tipoId): void
    {
        $categoria = filter_var($categoriaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $tipo = filter_var($tipoId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($categoria === false || $tipo === false) {
            return;
        }
        $achado = $this->db->query("SELECT t.id FROM trifase_catalogo_vocabulario t JOIN trifase_catalogo_vocabulario c ON c.grupo = 'categoria' AND c.chave = t.categoria_chave
            WHERE t.id = ? AND t.grupo = 'tipo_equipamento' AND c.id = ?", [$tipo, $categoria])->row();
        if (! $achado) {
            throw new DomainException('O tipo de equipamento escolhido não pertence à categoria escolhida. Confira os dois campos.');
        }
    }

    private function texto(mixed $valor, int $maximo, bool $obrigatorio = false): string
    {
        if (! is_string($valor) || ! mb_check_encoding($valor, 'UTF-8') || str_contains($valor, "\0")
            || mb_strlen(trim($valor)) > $maximo || ($obrigatorio && trim($valor) === '')) {
            throw new DomainException('Confira os textos obrigatórios e seus limites.');
        }
        return trim($valor);
    }

    private function inserir(string $tabela, array $dados): void
    {
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            if (! $this->db->insert($tabela, $dados)) {
                $erro = $this->db->error();
                if (in_array((int) $erro['code'], [19, 1062], true)) {
                    throw new DomainException('Identificação já utilizada. Recarregue e confira os cadastros existentes.');
                }
                throw new RuntimeException('Não foi possível gravar a identificação.');
            }
        } finally {
            $this->db->db_debug = $debug;
        }
    }
}
