<?php

/** Edição simultânea do formulário geral da OS: impressões dos campos e valor atual no formato do formulário. */
final class OsEdicaoSimultaneaTest extends \PHPUnit\Framework\TestCase
{
    private function os(array $extras = []): object
    {
        return (object) ($extras + ['idOs' => 7, 'nomeCliente' => 'Cliente', 'clientes_id' => '3', 'nome' => 'Técnico', 'usuarios_id' => '1', 'status' => 'Aberto',
            'dataInicial' => '2026-12-20', 'dataFinal' => '2026-12-30', 'garantia' => '90', 'garantias_id' => null, 'refGarantia' => '', 'descricaoProduto' => 'Placa', 'defeito' => 'Não liga',
            'laudoTecnico' => '', 'observacoes' => '']);
    }

    public function testBasesCobremTodosOsCamposDoFormularioGeral(): void
    {
        $bases = osBasesDoRegistro($this->os());
        $this->assertSame(OS_CAMPOS_PROTEGIDOS, array_keys($bases));
        $this->assertSame(osBaseDoTexto('Aberto'), $bases['status']);
        $this->assertSame(osBaseDoTexto('2026-12-30'), $bases['dataFinal']);
    }

    public function testBaseMudaQuandoOutraPessoaAlteraOCampo(): void
    {
        $antes = osBasesDoRegistro($this->os());
        $depois = osBasesDoRegistro($this->os(['status' => 'Em Andamento', 'usuarios_id' => '2', 'dataFinal' => '2027-01-05']));
        foreach (['status', 'usuarios_id', 'dataFinal'] as $campo) {
            $this->assertNotSame($antes[$campo], $depois[$campo], $campo);
        }
        foreach (['dataInicial', 'garantia', 'clientes_id', 'defeito'] as $campo) {
            $this->assertSame($antes[$campo], $depois[$campo], $campo);
        }
    }

    public function testBaseIgnoraQuebraDeLinhaDoNavegadorEEspacosNasPontas(): void
    {
        $this->assertSame(osBaseDoTexto("linha 1\nlinha 2"), osBaseDoTexto("  linha 1\r\nlinha 2 \r\n"));
    }

    public function testValorAtualTemOFormatoQueOFormularioEntrega(): void
    {
        $os = $this->os(['garantias_id' => '4']);
        $this->assertSame('Aberto', osValorAtualDoCampo($os, 'status'));
        $this->assertSame('2026-12-30', osValorAtualDoCampo($os, 'dataFinal'));
        $this->assertSame('90', osValorAtualDoCampo($os, 'garantia'));
        $this->assertSame(1, osValorAtualDoCampo($os, 'usuarios_id'));
        $this->assertSame(3, osValorAtualDoCampo($os, 'clientes_id'));
        $this->assertSame(4, osValorAtualDoCampo($os, 'garantias_id'));
        $this->assertNull(osValorAtualDoCampo($this->os(), 'garantias_id'));
        $this->assertSame('Não liga', osValorAtualDoCampo($os, 'defeito'));
    }

    public function testCamposVisiveisDosIdsOcultos(): void
    {
        $this->assertSame(['usuarios_id' => 'tecnico', 'clientes_id' => 'cliente', 'garantias_id' => 'termoGarantia'], OS_CAMPO_VISIVEL);
    }

    public function testBaseDoItemMudaComQuantidadeOuValorEIgnoraFormatacao(): void
    {
        $a = (object) ['quantidade' => '2', 'preco' => '3.5'];
        $this->assertSame(osBaseDoItem($a), osBaseDoItem((object) ['quantidade' => 2.000, 'preco' => '3.50']));
        $this->assertNotSame(osBaseDoItem($a), osBaseDoItem((object) ['quantidade' => '3', 'preco' => '3.5']));
        $this->assertNotSame(osBaseDoItem($a), osBaseDoItem((object) ['quantidade' => '2', 'preco' => '3.51']));
    }
}
