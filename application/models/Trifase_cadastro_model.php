<?php

defined('BASEPATH') or exit('No direct script access allowed');
require_once APPPATH . 'helpers/trifase_cadastro_helper.php';
require_once APPPATH . 'models/Trifase_catalogo_model.php';

/** Alterações explícitas, transacionais e versionadas; sem inferir categoria do cliente. */
class Trifase_cadastro_model extends CI_Model
{
    /** Identificação universal da referência; tipo de equipamento e atributos técnicos têm formulário e histórico próprios. */
    public const CAMPOS_MODELO = ['tipo', 'marca', 'modelo', 'revisao', 'variante', 'linha'];

    public function historico(string $tipo, int $id): array
    {
        return $this->db->where('tipo', $tipo)->where('recurso_id', $id)->order_by('id', 'desc')->get('trifase_cadastros_eventos')->result();
    }

    public function atual(string $tipo, int $id): array
    {
        $evento = $this->db->where('tipo', $tipo)->where('recurso_id', $id)->order_by('id', 'desc')->get('trifase_cadastros_eventos', 1)->row();
        return ['versao' => (int) ($evento->id ?? 0), 'dados' => $evento ? json_decode($evento->depois, true, 512, JSON_THROW_ON_ERROR) : []];
    }

    private function catalogo(): Trifase_catalogo_model
    {
        $catalogo = new Trifase_catalogo_model();
        $catalogo->db = $this->db;

        return $catalogo;
    }

    /**
     * Corrige ou complementa o cadastro geral de uma referência a partir da OS, numa só transação, reaproveitando as operações e validações
     * do cadastro geral (identificação, códigos, atributos, histórico, guarda de duplicidade). Qualquer recusa desfaz tudo.
     *
     * Regras dos códigos: campo vazio não remove nada (remover continua na ficha do cadastro); campo diferente do código atual do mesmo tipo o
     * substitui; sem código, o primeiro adicionado vira o principal; trocar um código que era o principal troca o principal junto.
     * As OS anteriores não mudam: guardam o retrato da época.
     *
     * @param array{marca?: mixed, linha?: mixed, revisao?: mixed, principal?: mixed, codigo_pn?: mixed, codigo_pcb?: mixed, codigo_modelo_placa?: mixed, atributos?: mixed, observacoes?: mixed} $d
     *
     * @return array{versao: int, alterado: bool}
     */
    public function editarReferenciaPelaOs(int $id, array $d, int $versao, string $motivo, int $usuario, string $operacao): array
    {
        if ($id <= 0 || $usuario <= 0 || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao)) {
            throw new DomainException('Operação inválida. Recarregue a página.');
        }
        $motivo = $this->texto($motivo, 2000, true);
        $catalogo = $this->catalogo();
        // Recibo raiz: um registro único por identificador de operação (fora do histórico do cadastro), com a impressão de cadastro, autor, versão,
        // motivo e todo o conteúdo enviado. O mesmo identificador só pode ser reenviado idêntico; qualquer divergência é recusada ANTES da
        // validação de versão, com ou sem a versão atual, como nas demais mutações do cadastro.
        $impressao = hash('sha256', json_encode(['editarReferenciaPelaOs', $id, $usuario, $versao, $motivo, $d], JSON_THROW_ON_ERROR));
        $chaveRaiz = substr(hash('sha256', $operacao . '|raiz'), 0, 32);
        $passo = 0;
        $op = static function () use (&$passo, $operacao): string {
            ++$passo;

            return substr(hash('sha256', $operacao . '|' . $passo), 0, 32);
        };
        if (! $this->db->trans_begin()) {
            throw new RuntimeException('Cadastro indisponível.');
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
            $m = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id = ?' . $sufixo, [$id])->row();
            if (! $m) {
                throw new DomainException('Cadastro não encontrado.');
            }
            $recibo = $this->db->where('operacao', $chaveRaiz)->get('trifase_cadastros_eventos', 1)->row();
            if ($recibo) {
                if (! hash_equals((string) $recibo->payload_hash, $impressao)) {
                    throw new DomainException('Identificador já utilizado com outros dados. Feche e reabra a edição.');
                }
                // Reenvio idêntico: já aplicado, não repete nada.
                $this->confirmar();

                return ['versao' => $catalogo->versao($id), 'alterado' => false];
            }
            if ($catalogo->versao($id) !== $versao) {
                throw new DomainException('Outra alteração foi registrada neste cadastro. Feche, reabra e confira antes de salvar.');
            }
            $texto = fn (mixed $v, int $max): string => $this->texto(is_scalar($v) ? (string) $v : '', $max);
            $marca = $texto($d['marca'] ?? $m->marca, 100);
            $linha = $texto($d['linha'] ?? (string) $m->linha, 100);
            $revisao = $texto($d['revisao'] ?? (string) $m->revisao, 40);
            $principal = trim((string) $m->modelo);
            $porTipo = [];
            foreach ($catalogo->codigos($id) as $codigo) {
                $porTipo[$codigo->tipo][] = $codigo;
            }
            $alterou = false;
            $corrigidos = [];  // buscas dos códigos que foram corrigidos (o texto errado não deve continuar pesquisável)
            foreach (trifaseCatalogoCodigosFixos() as $tipoCodigo) {
                $novo = $texto($d['codigo_' . $tipoCodigo] ?? '', 160);
                $atual = $porTipo[$tipoCodigo][0] ?? null;
                if ($novo === '' || ($atual !== null && $atual->valor === $novo)) {
                    continue;
                }
                if ($atual !== null) {
                    $catalogo->alterarCodigo($id, 'remover', ['codigo_id' => (int) $atual->id], $catalogo->versao($id), $motivo, $usuario, $op());
                    $corrigidos[] = $atual->busca;
                    if ($principal !== '' && trifaseCatalogoBusca($principal) === trifaseCatalogoBusca($atual->valor)) {
                        $principal = $novo;  // corrigiu o código que era o principal: o principal acompanha
                    }
                }
                $catalogo->alterarCodigo($id, 'adicionar', ['tipo' => $tipoCodigo, 'valor' => $novo, 'estado' => '', 'fonte' => ''], $catalogo->versao($id), $motivo, $usuario, $op());
                $alterou = true;
            }
            if (array_key_exists('principal', $d)) {
                $novoPrincipal = $texto($d['principal'], 160);
                if ($novoPrincipal !== '' && $principal !== '' && $novoPrincipal !== $principal) {
                    $principal = $novoPrincipal;  // cadastro anterior, sem código classificado: corrige o código principal
                }
            }
            $atual = $this->db->where('id', $id)->get('trifase_equipamento_modelos', 1)->row();  // o primeiro código adicionado pode ter virado o principal
            $principalAtual = trim((string) $atual->modelo);
            if ($principalAtual !== '' && $principal !== '' && $principalAtual !== $principal) {
                $principalAtual = $principal;
            }
            if ($marca !== (string) $atual->marca || $linha !== (string) $atual->linha || $revisao !== (string) $atual->revisao || $principalAtual !== trim((string) $atual->modelo)) {
                $this->alterar(
                    'modelo',
                    $id,
                    ['tipo' => '', 'marca' => $marca, 'modelo' => $principalAtual, 'revisao' => $revisao, 'variante' => (string) $atual->variante, 'linha' => $linha],
                    $catalogo->versao($id),
                    $motivo,
                    $usuario,
                    $op()
                );
                $alterou = true;
            }
            // Correção de um código errado: o antigo principal, guardado automaticamente como "anterior", sai da pesquisa (continua no histórico).
            foreach ($corrigidos as $busca) {
                $this->db->where(['modelo_id' => $id, 'tipo' => 'outro', 'fonte' => 'Código principal anterior', 'busca' => $busca])->delete('trifase_catalogo_codigos');
            }
            $tipoId = $atual->tipo_id === null ? null : (int) $atual->tipo_id;
            $atributos = is_array($d['atributos'] ?? null) ? $d['atributos'] : [];
            $observacoes = array_key_exists('observacoes', $d) ? $texto($d['observacoes'], 5000) : null;
            $mudaObservacoes = $observacoes !== null && $observacoes !== trim((string) $atual->observacoes);
            $plano = $tipoId === null || $atributos === [] ? [] : $catalogo->atributos()->planejar($tipoId, $atributos, false, $catalogo->atributos()->valoresDoModelo($id));
            if ($plano !== [] || $mudaObservacoes) {
                $catalogo->alterarTecnico(
                    $id,
                    ['tipo_id' => $tipoId === null ? '' : (string) $tipoId, 'atributos' => $atributos] + ($mudaObservacoes ? ['observacoes' => $observacoes] : []),
                    $catalogo->versao($id),
                    $motivo,
                    $usuario,
                    $op()
                );
                $alterou = true;
            }
            if (! $this->db->insert('trifase_cadastros_eventos', ['tipo' => 'operacao_os', 'recurso_id' => $id, 'antes' => '[]', 'depois' => '[]', 'motivo' => $motivo, 'usuario_id' => $usuario,
                'criado_em' => date('Y-m-d H:i:s'), 'operacao' => $chaveRaiz, 'payload_hash' => $impressao])) {
                throw new RuntimeException('Não foi possível preservar o recibo da operação.');
            }
            $this->confirmar();

            return ['versao' => $catalogo->versao($id), 'alterado' => $alterou];
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        } finally {
            $this->db->db_debug = $debug;
        }
    }

    public function alterar(string $tipo, int $id, array $dados, int $versao, string $motivo, int $usuario, string $operacao): int
    {
        if (! in_array($tipo, ['cliente', 'modelo', 'unidade'], true) || $id <= 0 || $usuario <= 0
            || ! preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/', $operacao)) {
            throw new DomainException('Cadastro ou identificador inválido. Recarregue a página.');
        }
        $motivo = $this->texto($motivo, 2000, true);
        $campos = match ($tipo) {
            'cliente' => ['categoria', 'orientacoes'], 'modelo' => self::CAMPOS_MODELO, 'unidade' => ['selo', 'serie', 'imei']
        };
        if (array_diff(array_keys($dados), $campos) !== []) {
            throw new DomainException('Use somente os campos deste cadastro. Cliente e histórico de OS não são substituídos.');
        }
        $novo = [];
        foreach ($campos as $campo) {
            $novo[$campo] = $this->texto($dados[$campo] ?? '', $campo === 'orientacoes' ? 4000 : ($campo === 'modelo' ? 160 : ($campo === 'revisao' ? 40 : 100)), $campo === 'marca');
        }
        if ($tipo === 'cliente' && ! isset(trifaseCategoriasClientes()[$novo['categoria']])) {
            throw new DomainException('Escolha uma categoria interna válida.');
        }
        if ($tipo === 'modelo' && ($novo['marca'] === '' || ($novo['tipo'] !== '' && ! in_array($novo['tipo'], ['placa', 'celular', 'outro'], true)))) {
            throw new DomainException('Informe a marca.');
        }
        if ($tipo === 'unidade' && implode('', $novo) === '') {
            throw new DomainException('Informe pelo menos selo, série ou IMEI.');
        }
        $hash = hash('sha256', json_encode([$tipo, $id, $novo, $versao, $motivo, $usuario], JSON_THROW_ON_ERROR));
        if (! $this->db->trans_begin()) {
            throw new RuntimeException('Cadastro indisponível.');
        }
        $debug = $this->db->db_debug;
        $this->db->db_debug = false;
        try {
            [$tabela, $pk] = match ($tipo) {
                'cliente' => ['clientes', 'idClientes'], 'modelo' => ['trifase_equipamento_modelos', 'id'], 'unidade' => ['trifase_equipamentos', 'id']
            };
            $sufixo = $this->db->dbdriver === 'mysqli' ? ' FOR UPDATE' : '';
            $registro = $this->db->query("SELECT * FROM {$tabela} WHERE {$pk} = ?" . $sufixo, [$id])->row();
            if (! $registro) {
                throw new DomainException('Cadastro não encontrado.');
            }
            $repetido = $this->db->where('operacao', $operacao)->get('trifase_cadastros_eventos', 1)->row();
            if ($repetido) {
                if (! hash_equals($repetido->payload_hash, $hash)) {
                    throw new DomainException('Identificador já utilizado com outros dados.');
                }
                $this->confirmar();
                return (int) $repetido->id;
            }
            $atual = $this->atual($tipo, $id);
            if ($atual['versao'] !== $versao) {
                throw new DomainException('Outra alteração foi registrada. Recarregue e confira antes de salvar.');
            }
            if ($tipo === 'modelo') {
                // O item recebido (legado) não é editado aqui: o que não vier no formulário permanece como está.
                $novo['tipo'] = $novo['tipo'] === '' ? (string) $registro->tipo : $novo['tipo'];
                if ($novo['modelo'] === '' && trim((string) $registro->modelo) !== '') {
                    throw new DomainException('O código principal não pode ficar vazio depois de existir. Troque-o por outro.');
                }
            }
            $antes = $tipo === 'cliente' ? $atual['dados'] : array_intersect_key((array) $registro, $novo);
            if ($tipo !== 'cliente') {
                $update = $novo;
                if ($tipo === 'modelo') {
                    $update = array_intersect_key($novo, array_flip(['tipo', 'marca', 'modelo', 'revisao', 'variante'])) + ['linha' => $novo['linha'] === '' ? null : $novo['linha']];
                    if ($novo['modelo'] !== '') {  // sem código a chave é própria do registro e não se recalcula
                        $update['chave'] = trifaseCatalogoChave($novo['tipo'], $novo['marca'], $novo['modelo'], $novo['revisao'], $novo['variante']);
                        $update['chave_identidade'] = trifaseCatalogoIdentidade($novo['tipo'], $novo['marca'], $novo['modelo'], $novo['revisao'], $novo['variante']);
                        $outros = $this->db->query('SELECT * FROM trifase_equipamento_modelos WHERE id <> ? AND (chave = ? OR chave_identidade = ?)', [$id, $update['chave'], $update['chave_identidade']])->result();
                        if ($outros !== []) {
                            throw new Trifase_catalogo_duplicidade($outros, 'Já existe uma referência equivalente. Se esta for outra variante, informe a diferença no campo variante. Não unimos cadastros automaticamente.');
                        }
                    }
                    $update['atualizado_em'] = date('Y-m-d H:i:s');
                } else {
                    $update['selo_chave'] = $novo['selo'] === '' ? null : hash('sha256', mb_strtoupper(preg_replace('/\s+/u', '', $novo['selo']), 'UTF-8'));
                    if ($update['selo_chave'] !== null && $this->db->where('selo_chave', $update['selo_chave'])->where('id !=', $id)->count_all_results($tabela)) {
                        throw new DomainException('Este selo já pertence a outra unidade.');
                    }
                }
                if (! $this->db->where($pk, $id)->update($tabela, $update)) {
                    throw new RuntimeException('Não foi possível alterar o cadastro.');
                }
                if ($tipo === 'modelo' && $novo['modelo'] !== '') {
                    $catalogo = new Trifase_catalogo_model();
                    $catalogo->db = $this->db;
                    $catalogo->sincronizarPrincipal($id, $novo['modelo'], $usuario);
                }
            }
            if (! $this->db->insert('trifase_cadastros_eventos', ['tipo' => $tipo, 'recurso_id' => $id, 'antes' => json_encode($antes, JSON_THROW_ON_ERROR),
                'depois' => json_encode($novo, JSON_THROW_ON_ERROR), 'motivo' => $motivo, 'usuario_id' => $usuario,
                'criado_em' => date('Y-m-d H:i:s'), 'operacao' => $operacao, 'payload_hash' => $hash])) {
                throw new RuntimeException('Não foi possível preservar o histórico.');
            }
            $eventoId = (int) $this->db->insert_id();
            $this->confirmar();
            return $eventoId;
        } catch (Throwable $e) {
            $this->db->trans_rollback();
            throw $e;
        } finally {
            $this->db->db_debug = $debug;
        }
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
