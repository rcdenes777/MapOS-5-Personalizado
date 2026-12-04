<?php

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/** Interrompe a execução no lugar do exit de REST_Controller::response(). */
final class RespostaUsuariosApiTeste extends RuntimeException
{
}

/**
 * Contrato HTTP da exclusão de usuário na API (ACH-038).
 *
 * O handler só pode responder sucesso quando Usuarios_model::delete() confirma a
 * remoção; false sem exceção é falha, não sucesso silencioso.
 *
 * Isolado por processo: UsuariosController.php faz `require` simples de
 * REST_Controller.php, que por sua vez faz `require` simples de Format.php e
 * redeclara a classe quando outro teste já carregou o framework (dívida de infra
 * pré-existente, registrada em FIX-003). Processo novo evita a segunda carga sem
 * alterar arquivo de produção.
 */
#[RunTestsInSeparateProcesses]
final class UsuariosExclusaoApiTest extends MaposTestCase
{
    /** Carregado em tempo de execução: outro teste já inclui o REST_Controller. */
    private function carregarControlador(): void
    {
        // O bootstrap não carrega o helper da API e o controller testado conta com ele.
        require_once APPPATH . 'helpers/api_helper.php';
        require_once APPPATH . 'controllers/api/v1/UsuariosController.php';
    }

    /**
     * @param  object  $modelo  Falso Usuarios_model.
     * @param  object|null  $alvo  Retorno de getById (null = inexistente).
     */
    private function controlador(object $modelo, ?object $alvo, int $idLogado = 1): object
    {
        $this->carregarControlador();
        $c = new class() extends UsuariosController {
            public $db;
            public $usuarios_model;
            public $permissoes_model;
            public $permission;
            public $config;
            public array $resposta = [];
            public array $auditoria = [];
            public int $idLogado = 1;

            public function __construct()
            {
            }

            public function logged_user()
            {
                return (object) [
                    'level' => 1,
                    'usuario' => (object) ['idUsuarios' => $this->idLogado, 'nome' => 'Operador Teste'],
                ];
            }

            public function log_app($tarefa, $nome_usuario = '')
            {
                $this->auditoria[] = $tarefa;
            }

            public function response($data = null, $http_code = null, $continue = false)
            {
                $this->resposta = ['corpo' => $data, 'status' => $http_code];
                throw new RespostaUsuariosApiTeste();
            }
        };
        $c->db = $this->db;
        $c->usuarios_model = $modelo;
        $c->permissoes_model = new class() {
            public function getById($id)
            {
                return (object) ['idPermissao' => (int) $id, 'situacao' => 1, 'permissoes' => null];
            }
        };
        $c->permission = new class() {
            public function checkPermission($perfil, $nome)
            {
                return true;
            }
        };
        // Sem construtor não há CI_Instance: evita o __destruct tentar ler config.
        $c->config = new class() {
            public function item($chave)
            {
                return false;
            }
        };
        $c->idLogado = $idLogado;
        $modelo->alvo = $alvo;

        return $c;
    }

    private function modelo(bool $excluiu, ?object $alvo, int $referencias = 0): object
    {
        return new class($excluiu, $referencias) {
            public ?object $alvo;
            public array $deleteChamado = [];

            public function __construct(private bool $excluiu, private int $referencias)
            {
            }

            public function getById($id)
            {
                return $this->alvo;
            }

            public function referencias(int $id): int
            {
                return $this->referencias;
            }

            public function delete($table, $fieldID, $id)
            {
                $this->deleteChamado[] = [$table, $fieldID, $id];

                return $this->excluiu;
            }
        };
    }

    private function alvo(int $permissoesId = 2): object
    {
        return (object) ['idUsuarios' => 7, 'permissoes_id' => $permissoesId];
    }

    private function chamar(object $controlador, $id): array
    {
        try {
            $controlador->index_delete($id);
            $this->fail('A rota de exclusão respondeu sem corpo.');
        } catch (RespostaUsuariosApiTeste $resposta) {
            return $controlador->resposta;
        }
    }

    /** (a) delete()=false sem exceção: falha do handler, nunca 200 com auditoria de sucesso. */
    public function testDeleteFalsoRespondeErroInternoSemAuditoriaDeSucesso(): void
    {
        $modelo = $this->modelo(false, $this->alvo());
        $c = $this->controlador($modelo, $this->alvo());
        $resposta = $this->chamar($c, 7);

        $this->assertSame(500, $resposta['status'], 'delete()=false precisa virar erro interno');
        $this->assertFalse($resposta['corpo']['status']);
        $this->assertArrayHasKey('message', $resposta['corpo']);
        $this->assertIsString($resposta['corpo']['message']);
        $this->assertNotSame('', trim($resposta['corpo']['message']));
        $this->assertStringNotContainsStringIgnoringCase('sql', $resposta['corpo']['message']);
        $this->assertSame([], $c->auditoria, 'Falha não pode registrar auditoria de sucesso');
        $this->assertCount(1, $modelo->deleteChamado, 'delete() continua sendo chamado uma vez');
        $this->assertSame(['usuarios', 'idUsuarios', 7], $modelo->deleteChamado[0]);
    }

    /** (b) Caminho true preservado: 200, status true e exatamente uma auditoria. */
    public function testDeleteVerdadeiroRespondeOkComUmaAuditoria(): void
    {
        $modelo = $this->modelo(true, $this->alvo());
        $c = $this->controlador($modelo, $this->alvo());
        $resposta = $this->chamar($c, 7);

        $this->assertSame(200, $resposta['status']);
        $this->assertTrue($resposta['corpo']['status']);
        $this->assertCount(1, $c->auditoria, 'Sucesso registra exatamente uma auditoria');
        $this->assertStringContainsString('Removeu um usuário', $c->auditoria[0]);
    }

    /** (c) Alvo com referências: guard 400 antes do model, sem auditoria e sem delete. */
    public function testAlvoComReferenciasRespondeErroAntesDoModel(): void
    {
        $modelo = $this->modelo(true, $this->alvo(), 1);
        $c = $this->controlador($modelo, $this->alvo());
        $resposta = $this->chamar($c, 7);

        $this->assertSame(400, $resposta['status']);
        $this->assertFalse($resposta['corpo']['status']);
        $this->assertSame([], $c->auditoria);
        $this->assertSame([], $modelo->deleteChamado, 'Guard precisa barrar antes do model');
    }

    /** (d) Auto-exclusão: 401 antes do model, sem auditoria e sem delete. */
    public function testAutoExclusaoRespondeNaoAutorizadoSemChamarDelete(): void
    {
        $modelo = $this->modelo(true, $this->alvo());
        $c = $this->controlador($modelo, $this->alvo(), 7);
        $resposta = $this->chamar($c, 7);

        $this->assertSame(401, $resposta['status']);
        $this->assertFalse($resposta['corpo']['status']);
        $this->assertSame([], $c->auditoria);
        $this->assertSame([], $modelo->deleteChamado);
    }

    /** Alvo inexistente continua 404 antes de qualquer exclusão. */
    public function testAlvoInexistenteRespondeNaoEncontrado(): void
    {
        $modelo = $this->modelo(true, null);
        $c = $this->controlador($modelo, null);
        $resposta = $this->chamar($c, 99);

        $this->assertSame(404, $resposta['status']);
        $this->assertSame([], $modelo->deleteChamado);
    }
}
