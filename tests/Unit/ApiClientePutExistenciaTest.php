<?php

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class ApiClientePutExistenciaTest extends MaposTestCase
{
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPutPreservaEstadoEPrecedencia(): void
    {
        require_once APPPATH . 'models/Clientes_model.php';
        require_once APPPATH . 'helpers/api_helper.php';
        require_once APPPATH . 'helpers/validation_helper.php';
        require_once APPPATH . 'controllers/api/v1/ClientesController.php';

        $this->db->query('CREATE TABLE clientes (idClientes INTEGER PRIMARY KEY, nomeCliente TEXT, contato TEXT, documento TEXT, telefone TEXT, celular TEXT, email TEXT, rua TEXT, numero TEXT, complemento TEXT, bairro TEXT, cidade TEXT, estado TEXT, cep TEXT, fornecedor INTEGER, senha TEXT)');
        $entrada = ['nomeCliente' => 'Cliente sintetico', 'contato' => 'Contato', 'documento' => '12345678909', 'telefone' => '111', 'celular' => '222', 'email' => 'teste@example.invalid', 'rua' => 'Rua A', 'numero' => '1', 'complemento' => '', 'bairro' => 'Bairro', 'cidade' => 'Cidade', 'estado' => 'SP', 'cep' => '00000000', 'fornecedor' => 0];
        $original = ['idClientes' => 1] + $entrada + ['senha' => 'hash-ficticio'];
        $outro = ['idClientes' => 2] + array_replace($entrada, ['nomeCliente' => 'Outro sintetico']) + ['senha' => 'outro-hash'];
        $this->db->insert('clientes', $original);
        $this->db->insert('clientes', $outro);
        $model = $this->makeInstance(Clientes_model::class);
        $this->setPrivateProperty($model, 'db', $this->db);
        $controller = new class($model) extends ClientesController {
            public $clientes_model;
            public $permission;
            public array $entrada = [];
            public function __construct($model)
            {
                $this->clientes_model = $model;
                $this->permission = new class() {
                    public bool $permitido = true;
                    public function checkPermission($level, $acao) { return $this->permitido; }
                };
            }
            public function __destruct() {}
            public function logged_user($reGenToken = false) { return (object) ['level' => 1]; }
            public function put($key = null, $xss_clean = null) { return $this->entrada[$key] ?? null; }
            public function response($data = null, $http_code = null, $continue = false) { throw new ApiClientePutResposta($http_code, $data); }
        };
        $chamar = static function ($id, $dados) use ($controller): array {
            $controller->entrada = $dados;
            try { $controller->index_put($id); } catch (ApiClientePutResposta $e) { return [$e->codigo, json_decode(json_encode($e->dados), true)]; }
            throw new LogicException('Sem resposta');
        };
        $estado = fn () => $this->db->order_by('idClientes')->get('clientes')->result_array();
        $normalizar = static fn ($x) => json_decode(json_encode($x), true);
        $antes = $estado();

        $this->assertSame([404, ['status' => false, 'message' => 'Cliente não encontrado.']], $chamar(999, $entrada));
        $this->assertSame($antes, $estado());
        $invalido = array_replace($entrada, ['documento' => '123']);
        $this->assertSame([400, ['status' => false, 'message' => 'CPF/CNPJ inválido. Verifique o número do documento e tente novamente.']], $chamar(999, $invalido));
        $controller->permission->permitido = false;
        $this->assertSame([401, ['status' => false, 'message' => 'Você não está autorizado a Editar Clientes!']], $chamar(999, $invalido));
        $controller->permission->permitido = true;
        $this->assertSame($antes, $estado());

        $alterado = array_replace($entrada, ['nomeCliente' => 'Cliente alterado']);
        $esperado = $antes;
        $esperado[0]['nomeCliente'] = 'Cliente alterado';
        $result = $esperado[0];
        unset($result['senha']);
        $envelope = [200, ['status' => true, 'message' => 'Cliente editado com sucesso!', 'result' => $result]];
        $this->assertSame($normalizar($envelope), $chamar(1, $alterado));
        $this->assertSame($esperado, $estado());
        $this->assertSame($normalizar($envelope), $chamar(1, $alterado));
        $this->assertSame($esperado, $estado());
    }
}

final class ApiClientePutResposta extends RuntimeException
{
    public function __construct(public int $codigo, public array $dados) { parent::__construct(); }
}
