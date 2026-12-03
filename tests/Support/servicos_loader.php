<?php

/**
 * Prova de carga de dependências do ServicosController em processo isolado.
 *
 * Carrega só o arquivo do controller (sem pré-carregar o helper da API) e
 * executa `carregarDependenciasDaApi()` com um loader que de fato faz
 * `require_once` dos helpers pedidos. Imprime JSON com o que foi carregado e
 * quais funções do helper existem ao final.
 *
 * Uso: php servicos_loader.php <raiz-do-projeto>
 */

[, $raiz] = $argv;

require $raiz . '/tests/bootstrap.php';
require_once APPPATH . 'controllers/api/v1/ServicosController.php';

$antes = function_exists('precoMonetarioDaApi');

$controlador = new class() extends ServicosController {
    public $load;

    public function __destruct()
    {
        // O destrutor real do REST_Controller depende do framework.
    }

    public function __construct()
    {
        // Sem o construtor real: o CI_Controller do bootstrap não tem framework.
        $this->load = new class() {
            public array $carregados = [];

            public function helper($lista): void
            {
                foreach ((array) $lista as $pedido) {
                    // Mesma normalização do Loader do CI: acrescenta o sufixo
                    // _helper quando o nome ainda não o traz.
                    $arquivo = strtolower(preg_replace('#(_helper)?(\.php)?$#i', '', basename($pedido))) . '_helper';
                    require_once APPPATH . 'helpers/' . $arquivo . '.php';
                    $this->carregados[] = $arquivo;
                }
            }
        };
    }
};

$metodo = new ReflectionMethod(ServicosController::class, 'carregarDependenciasDaApi');
$metodo->invoke($controlador);

echo json_encode([
    'antes' => $antes,
    'carregados' => $controlador->load->carregados,
    'preco' => function_exists('precoMonetarioDaApi'),
    'estoque' => function_exists('estoqueInteiroDaApi'),
    'valida' => function_exists('verific_cpf_cnpj'),
], JSON_THROW_ON_ERROR), PHP_EOL;
