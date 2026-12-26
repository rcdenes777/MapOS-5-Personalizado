<?php

/**
 * Regressão ACH-021: nas planilhas financeiras XLSX (Relatorios::
 * financeiroRapid e ::financeiroCustom) o cabeçalho declara as colunas
 * "Tipo Desconto" (texto) e "Valor Com Desc." (preço), nessa ordem. O array de
 * cada linha entregava valor_desconto antes de tipo_desconto, então o tipo
 * ("real"/"porcento") caía na coluna de preço e o valor na coluna de texto.
 *
 * O teste exercita os ramos XLSX reais do controller com stubs sintéticos de
 * sessão/permissão/input/model: sem banco, sem HTTP. É autocontido e roda
 * sozinho: phpunit tests/Unit/RelatoriosFinanceiroXlsxTest.php
 */

use PHPUnit\Framework\Attributes\DataProvider;

require_once APPPATH . 'controllers/Relatorios.php';
require_once APPPATH . 'helpers/relatorios_helper.php';
require_once APPPATH . 'vendor/autoload.php';

final class Ach021StubLoader
{
    public function helper($name)
    {
        return true;
    }

    public function model($name)
    {
        return true;
    }

    public function view($view, $data = null, $return = false)
    {
        return '';
    }
}

final class Ach021StubSession
{
    public function userdata($key)
    {
        return 'admin';
    }

    public function set_flashdata($key, $value)
    {
    }
}

final class Ach021StubPermission
{
    public function checkPermission($user, $permission)
    {
        return true;
    }
}

final class Ach021StubInput
{
    public function get($key)
    {
        return $GLOBALS['ach021_get'][$key] ?? null;
    }
}

final class Ach021StubModel
{
    /** @var list<array<string, mixed>> */
    public static $rows = [];

    public function financeiroRapid($export = false)
    {
        return self::$rows;
    }

    public function financeiroCustom($dataInicial, $dataFinal, $tipo, $situacao, $forma, $export = false)
    {
        return self::$rows;
    }
}

/**
 * Declara as propriedades injetadas para não criar propriedades dinâmicas
 * (deprecadas no PHP 8.2+).
 */
final class Ach021RelatoriosSpy extends Relatorios
{
    public $load;
    public $session;
    public $permission;
    public $input;
    public $Relatorios_model;
    public object $financeiro_os;

    public function prepararFinanceiroOs(): void
    {
        $this->financeiro_os = new class() {
            public function descontosParaRelatorio(array $lancamentos): array
            {
                return [];
            }
        };
    }
    public $Mapos_model;
    public $layout;
}

#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class RelatoriosFinanceiroXlsxTest extends MaposTestCase
{
    private const METHODS = ['financeiroRapid', 'financeiroCustom'];

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string, 3: float}>
     */
    public static function casos(): array
    {
        $base = [
            'idLancamentos' => 999,
            'descricao' => 'Fixture ACH-021',
            'valor' => '100.00',
            'desconto' => '20.00',
            'valor_desconto' => '80.00',
            'tipo_desconto' => 'real',
            'data_vencimento' => '2026-12-01',
            'data_pagamento' => null,
            'baixado' => 0,
            'cliente_fornecedor' => 'Cliente Sintetico',
            'forma_pgto' => 'Boleto',
            'tipo' => 'receita',
        ];

        $casos = [
            'real' => [$base, 'real', 80.0],
            'percentual' => [array_merge($base, ['tipo_desconto' => 'porcento']), 'porcento', 80.0],
            'sem_desconto' => [
                array_merge($base, ['desconto' => '0.00', 'valor_desconto' => '100.00', 'tipo_desconto' => null]),
                '',
                100.0,
            ],
        ];

        $fornecer = [];
        foreach (self::METHODS as $method) {
            foreach ($casos as $nome => [$row, $tipo, $valor]) {
                $fornecer["{$nome}/{$method}"] = [$method, $row, $tipo, $valor];
            }
        }

        return $fornecer;
    }

    #[DataProvider('casos')]
    public function testTipoDescontoEValorComDescOcupamAsColunasDoCabecalho(string $method, array $row, string $tipoEsperado, float $valorEsperado): void
    {
        if (function_exists('force_download')) {
            self::fail('force_download preexistente no processo isolado');
        }
        function force_download($name, $data = null)
        {
            $GLOBALS['ach021_download'] = ['name' => $name, 'data' => $data];
        }

        [$e1, $f1, $e2, $f2] = $this->gerarPlanilha($method, $row);

        $this->assertSame('Tipo Desconto', $e1['valor'], "{$method}: E1 é o cabeçalho de texto");
        $this->assertSame('Valor Com Desc.', $f1['valor'], "{$method}: F1 é o cabeçalho de preço");

        $this->assertSame(
            $tipoEsperado,
            $e2['valor'] ?? '',
            "{$method}: E2 (Tipo Desconto) deve conter o tipo como texto"
        );
        $this->assertSame(
            $tipoEsperado === '' ? '' : 'inlineStr',
            (string) $e2['tipo'],
            "{$method}: E2 deve ser célula de texto"
        );

        $this->assertSame('n', $f2['tipo'], "{$method}: F2 (Valor Com Desc.) deve ser numérica");
        $this->assertIsNumeric($f2['valor'], "{$method}: F2 não pode ser texto convertido silenciosamente");
        $this->assertEqualsWithDelta($valorEsperado, (float) $f2['valor'], 0.001, "{$method}: F2 leva o valor com desconto");
    }

    /**
     * Executa o caminho XLSX real do controller e devolve as células E1/F1/E2/F2
     * com valor e tipo XLSX ("inlineStr", "n" ou "" para vazia).
     *
     * @return array{0: array{valor: ?string, tipo: string}, 1: array{valor: ?string, tipo: string}, 2: array{valor: ?string, tipo: string}, 3: array{valor: ?string, tipo: string}}
     */
    private function gerarPlanilha(string $method, array $row): array
    {
        $GLOBALS['ach021_get'] = [
            'format' => 'xls',
            'dataInicial' => '2026-01-01',
            'dataFinal' => '2026-12-31',
        ];
        $GLOBALS['ach021_download'] = null;
        Ach021StubModel::$rows = [$row];

        $controller = (new ReflectionClass(Ach021RelatoriosSpy::class))->newInstanceWithoutConstructor();
        $controller->load = new Ach021StubLoader();
        $controller->session = new Ach021StubSession();
        $controller->permission = new Ach021StubPermission();
        $controller->input = new Ach021StubInput();
        $controller->Relatorios_model = new Ach021StubModel();
        $controller->prepararFinanceiroOs();
        $controller->Mapos_model = new Ach021StubModel();

        $controller->{$method}();

        $download = $GLOBALS['ach021_download'];
        $this->assertIsArray($download, "{$method}: force_download foi chamado");
        $this->assertNotEmpty($download['data'], "{$method}: a planilha tem conteúdo");

        $tmp = tempnam(sys_get_temp_dir(), 'ach021');
        file_put_contents($tmp, $download['data']);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true, "{$method}: XLSX é um zip válido");
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertIsString($xml, "{$method}: a planilha tem sheet1.xml");

        return [
            $this->celula($xml, 'E1'),
            $this->celula($xml, 'F1'),
            $this->celula($xml, 'E2'),
            $this->celula($xml, 'F2'),
        ];
    }

    /**
     * @return array{valor: ?string, tipo: string}
     */
    private function celula(string $xml, string $ref): array
    {
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $xpath = new DOMXPath($dom);
        $node = $xpath->query('//*[local-name()="c" and @r="' . $ref . '"]')->item(0);

        if (! $node instanceof DOMElement) {
            return ['valor' => null, 'tipo' => ''];
        }

        $tipo = $node->getAttribute('t');
        $v = $xpath->query('.//*[local-name()="v"]', $node)->item(0);
        $texto = $xpath->query('.//*[local-name()="is"]//*[local-name()="t"]', $node)->item(0);

        return [
            'valor' => $v !== null ? $v->textContent : ($texto !== null ? $texto->textContent : null),
            'tipo' => $tipo,
        ];
    }
}
