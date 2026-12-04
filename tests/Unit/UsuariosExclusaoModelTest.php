<?php

require_once APPPATH . 'models/Usuarios_model.php';

/** Testes rápidos do contrato do model; atomicidade real é ensaiada em MySQL. */
final class UsuariosExclusaoModelTest extends MaposTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->db->query('CREATE TABLE usuarios (idUsuarios INTEGER PRIMARY KEY)');
        $this->db->query('INSERT INTO usuarios (idUsuarios) VALUES (7), (8)');
    }

    private function modelo(): Usuarios_model
    {
        $modelo = $this->makeInstance(Usuarios_model::class);
        $modelo->db = $this->db;

        return $modelo;
    }

    private function criarCodigos(): void
    {
        $this->db->query('CREATE TABLE usuarios_codigos_recuperacao (id INTEGER PRIMARY KEY, usuario_id INTEGER NOT NULL)');
        $this->db->query('INSERT INTO usuarios_codigos_recuperacao (id, usuario_id) VALUES (1, 7), (2, 7), (3, 8), (4, 99)');
    }

    public function testExclusaoRemoveCodigosDoAlvoEPreservaVizinho(): void
    {
        $this->criarCodigos();
        $this->assertTrue($this->modelo()->delete('usuarios', 'idUsuarios', 7));
        $this->assertSame(0, $this->db->where('idUsuarios', 7)->count_all_results('usuarios'));
        $this->assertSame(0, $this->db->where('usuario_id', 7)->count_all_results('usuarios_codigos_recuperacao'));
        $this->assertSame(1, $this->db->where('usuario_id', 8)->count_all_results('usuarios_codigos_recuperacao'));
        $this->assertTrue($this->db->db_debug);
    }

    public function testSemTabelaOpcionalAindaExcluiConta(): void
    {
        $this->assertTrue($this->modelo()->delete('usuarios', 'idUsuarios', 7));
        $this->assertSame(1, $this->db->count_all('usuarios'));
    }

    public function testAlvoAusenteReverteExclusaoDeCodigosOrfaos(): void
    {
        $this->criarCodigos();
        $this->assertFalse($this->modelo()->delete('usuarios', 'idUsuarios', 99));
        $this->assertSame(1, $this->db->where('usuario_id', 99)->count_all_results('usuarios_codigos_recuperacao'));
        $this->assertTrue($this->db->db_debug);
    }

    public function testTransacaoExternaNaoRecebeEscrita(): void
    {
        $this->criarCodigos();
        $this->assertTrue($this->db->trans_begin());
        $this->assertFalse($this->modelo()->delete('usuarios', 'idUsuarios', 7));
        $this->assertTrue($this->db->trans_active());
        $this->assertSame(2, $this->db->where('usuario_id', 7)->count_all_results('usuarios_codigos_recuperacao'));
        $this->assertSame(1, $this->db->where('idUsuarios', 7)->count_all_results('usuarios'));
        $this->assertTrue($this->db->trans_rollback());
    }

    public function testOutroDominioMantemComportamentoAnterior(): void
    {
        $this->db->query('CREATE TABLE outro_dominio (id INTEGER PRIMARY KEY)');
        $this->db->query('INSERT INTO outro_dominio (id) VALUES (1)');
        $this->assertTrue($this->modelo()->delete('outro_dominio', 'id', 1));
        $this->assertFalse($this->modelo()->delete('outro_dominio', 'id', 1));
    }
}
