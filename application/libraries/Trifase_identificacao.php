<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * A correção mais recente existe, mas não é um documento canônico legível.
 * Estende JsonException para manter o contrato estrito de porOs().
 */
final class Trifase_identificacao_indeterminada extends JsonException
{
    public function __construct(public readonly string $motivo, string $message, ?Throwable $anterior = null)
    {
        parent::__construct($message, 0, $anterior);
    }
}

/**
 * Única regra de leitura do JSON de correção da identificação.
 *
 * Aplica somente os campos do retrato, ignora chaves desconhecidas (o formato
 * pode ganhar extensões no futuro) e exige objeto com valores texto ou null.
 * Documento não objeto e valor não textual são indeterminados, nunca
 * recuperados do retrato anterior. O histórico usa ler() para não duplicar o
 * parser na view e não exibir dado bruto.
 */
final class Trifase_identificacao
{
    public const CAMPOS = ['marca', 'modelo', 'selo', 'serie', 'imei', 'itens_recebidos', 'estado_entrada'];

    /** @return array<string, string|null> */
    public static function aplicar(string $json): array
    {
        try {
            $documento = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new Trifase_identificacao_indeterminada('json_invalido', 'A última correção da identificação não pôde ser lida.', $e);
        }
        if (! is_object($documento)) {
            throw new Trifase_identificacao_indeterminada('documento_invalido', 'A última correção da identificação não é um objeto.');
        }
        $retrato = [];
        foreach (get_object_vars($documento) as $campo => $valor) {
            if (! in_array($campo, self::CAMPOS, true)) {
                continue;
            }
            if ($valor !== null && ! is_string($valor)) {
                throw new Trifase_identificacao_indeterminada('campo_invalido', 'A última correção tem um valor que não é texto.');
            }
            $retrato[$campo] = $valor;
        }

        return $retrato;
    }

    /** @return array<string, string|null>|null Null quando a linha não é canônica. */
    public static function ler(string $json): ?array
    {
        try {
            return self::aplicar($json);
        } catch (Trifase_identificacao_indeterminada $e) {
            return null;
        }
    }
}
