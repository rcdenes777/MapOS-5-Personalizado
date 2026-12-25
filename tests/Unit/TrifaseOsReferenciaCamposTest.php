<?php

require_once APPPATH . 'helpers/trifase_equipamento_helper.php';
require_once APPPATH . 'helpers/trifase_cadastro_helper.php';

/** Identificação efetiva da visualização da OS: correções da OS vencem o retrato da entrada, que continua distinguível. */
final class TrifaseOsReferenciaCamposTest extends \PHPUnit\Framework\TestCase
{
    private function bd(): object
    {
        return new class() {
            public function select(): self
            {
                return $this;
            }
            public function where(): self
            {
                return $this;
            }
            public function get(): self
            {
                return $this;
            }
            public function row(): ?object
            {
                return null;
            }
            public function table_exists(): bool
            {
                return false;
            }
        };
    }

    private function equipamento(string $marca, string $modelo, array $retrato): object
    {
        return (object) ['marca' => $marca, 'modelo' => $modelo, 'imei' => '', 'tipo' => '', 'referencia' => json_encode($retrato)];
    }

    private function retrato(): array
    {
        return ['marca' => 'Original', 'modelo' => 'VELHO-1', 'revisao' => '', 'variante' => '', 'linha' => '', 'categoria' => ['chave' => 'clima', 'rotulo' => 'Climatização'], 'tipo' => ['chave' => 'placa', 'rotulo' => 'Placa'], 'atributos' => [],
            'codigos' => [['tipo' => 'modelo_placa', 'valor' => 'VELHO-1', 'estado' => 'ok', 'fonte' => 'x'], ['tipo' => 'pcb', 'valor' => 'PCB-9', 'estado' => 'ok', 'fonte' => 'x']]];
    }

    private function rotulos(array $linhas): array
    {
        return array_combine(array_column($linhas, 0), array_column($linhas, 1));
    }

    public function testSemCorrecaoMostraORetratoDaEntradaComCodigosIndividuais(): void
    {
        $r = trifaseOsReferenciaCampos($this->bd(), $this->equipamento('Original', 'VELHO-1', $this->retrato()));
        $p = $this->rotulos($r['principais']);
        $this->assertSame('Original', $p['Marca']);
        $this->assertSame('VELHO-1', $p['Código do modelo da placa']);
        $this->assertSame('PCB-9', $p['PCB / Chassi']);
        $this->assertArrayNotHasKey('Código principal ou modelo (corrigido nesta OS)', $p);
        $this->assertFalse($r['imei']);
    }

    public function testCorrecaoDaOsPrevaleceEOsCodigosAntigosFicamIdentificadosComoDaEntrada(): void
    {
        $r = trifaseOsReferenciaCampos($this->bd(), $this->equipamento('Corrigida', 'NOVO-2', $this->retrato()));
        $p = $this->rotulos($r['principais']);
        $this->assertSame('Corrigida', $p['Marca'], 'A marca efetiva é a corrigida.');
        $this->assertSame('NOVO-2', $p['Código principal ou modelo (corrigido nesta OS)']);
        $this->assertSame('VELHO-1', $p['Código do modelo da placa (na entrada)'], 'O código do retrato continua visível, mas como histórico.');
        $this->assertSame('PCB-9', $p['PCB / Chassi (na entrada)']);
        $this->assertSame('Original', $this->rotulos($r['complementares'])['Marca na entrada']);
    }

    public function testCorrecaoSoDeCaixaTambemEMostradaComoCorrecao(): void
    {
        $r = trifaseOsReferenciaCampos($this->bd(), $this->equipamento('Original', 'velho-1', $this->retrato()));
        $p = $this->rotulos($r['principais']);
        $this->assertSame('velho-1', $p['Código principal ou modelo (corrigido nesta OS)']);
        $this->assertSame('VELHO-1', $p['Código do modelo da placa (na entrada)']);
    }

    public function testImeiSoApareceQuandoJaInformado(): void
    {
        $e = $this->equipamento('Original', 'VELHO-1', $this->retrato());
        $e->imei = '356938035643809';
        $this->assertTrue(trifaseOsReferenciaCampos($this->bd(), $e)['imei']);
    }

    public function testOsAnteriorAoCatalogoNaoInventaTipoNemAtributos(): void
    {
        $r = trifaseOsReferenciaCampos($this->bd(), (object) ['marca' => 'Samsung', 'modelo' => 'A515', 'imei' => '', 'tipo' => '', 'referencia' => null]);
        $this->assertSame([['Marca', 'Samsung'], ['Modelo ou código', 'A515']], $r['principais']);
        $this->assertSame([], $r['complementares']);
        $this->assertFalse($r['retrato']);
    }
}
