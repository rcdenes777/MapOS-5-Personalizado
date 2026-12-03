<?php

/**
 * Envelope de resposta da API para testes: em vez de capturar qualquer
 * `RuntimeException` (o que confundiria erro inesperado do handler com resposta
 * legítima), o harness do controller lança esta exceção tipada e o teste só
 * captura ela.
 *
 * Composição mínima, sem framework: uma exceção, um capturador e um guarda de
 * variáveis globais. Nada aqui fecha locks, transações ou decide política —
 * esses passos continuam explícitos em cada harness.
 */
final class ApiEnvelope extends RuntimeException
{
    /** @var array<string, mixed> Dados como chegariam ao cliente, via JSON. */
    public readonly array $dados;

    /**
     * Normaliza pelo mesmo caminho que a resposta HTTP percorre (JSON), para os
     * testes enxergarem arrays como o cliente, sem depender de objetos internos.
     */
    public function __construct(public readonly int $codigoHttp, array $dados)
    {
        $this->dados = json_decode(json_encode($dados, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        parent::__construct('Resposta HTTP ' . $codigoHttp);
    }

    /**
     * Executa a chamada e devolve o envelope. Exceção de outro tipo não é
     * capturada: ela sobe e derruba o teste, como deve.
     *
     * @return array{code: int, data: array}
     */
    public static function capturar(callable $chamada): array
    {
        try {
            $chamada();
        } catch (ApiEnvelope $resposta) {
            return ['code' => $resposta->codigoHttp, 'data' => $resposta->dados];
        }

        throw new LogicException('O endpoint deveria responder com envelope explícito.');
    }
}

if (! class_exists('GlobaisSinteticas', false)) {
    /**
     * Guarda e restaura variáveis globais usadas pelos testes (env, $_POST,
     * $_FILES). Restaura só o que foi guardado, sem apagar o que já existia.
     */
    final class GlobaisSinteticas
    {
        /** @var array<string, mixed> */
        private array $env;

        /** @var array<string, mixed> */
        private array $post;

        /** @var array<string, mixed> */
        private array $files;

        public function __construct()
        {
            $this->env = $_ENV;
            $this->post = $_POST;
            $this->files = $_FILES;
        }

        public function restaurar(): void
        {
            $_ENV = $this->env;
            $_POST = $this->post;
            $_FILES = $this->files;
        }
    }
}
