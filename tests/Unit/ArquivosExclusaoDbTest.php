<?php

require_once APPPATH . 'controllers/Arquivos.php';
require_once APPPATH . 'models/Arquivos_model.php';

final class ArquivosExclusaoDbTest extends MaposTestCase
{
    private function banco(): object
    {
        $db = maposTestDatabase();
        $db->query('DROP TABLE IF EXISTS documentos');
        $db->query('CREATE TABLE documentos (idDocumentos INTEGER PRIMARY KEY, path TEXT, file TEXT)');

        return $db;
    }

    private function controlador(object $db): object
    {
        $model = new Arquivos_model();
        $model->db = $db;
        $c = new class() extends Arquivos {
            public $db;
            public $arquivos_model;
            public function __construct()
            {
            }
        };
        $c->db = $db;
        $c->arquivos_model = $model;

        return $c;
    }

    private function remover(object $c, int $id, ?string $path = 'arquivos/x/novo.txt'): string
    {
        $metodo = new ReflectionMethod(Arquivos::class, 'removerRegistro');

        return $metodo->invoke($c, $id, $path);
    }

    public function testDeleteComLinhaAfetadaConfirma(): void
    {
        $db = $this->banco();
        $db->insert('documentos', ['idDocumentos' => 7, 'path' => 'arquivos/x/novo.txt', 'file' => 'novo.txt']);
        $this->assertSame('confirmado', $this->remover($this->controlador($db), 7));
        $this->assertSame(0, (int) $db->count_all_results('documentos'));
    }

    public function testCaminhoAlteradoPreservaRegistro(): void
    {
        $db = $this->banco();
        $db->insert('documentos', ['idDocumentos' => 7, 'path' => 'arquivos/outro.txt', 'file' => 'outro.txt']);
        $this->assertSame('incerto', $this->remover($this->controlador($db), 7));
        $this->assertSame('arquivos/outro.txt', $db->where('idDocumentos', 7)->get('documentos')->row()->path);
    }

    public function testDeleteComPathNuloConfirma(): void
    {
        $db = $this->banco();
        $db->insert('documentos', ['idDocumentos' => 7, 'path' => null, 'file' => null]);
        $this->assertSame('confirmado', $this->remover($this->controlador($db), 7, null));
        $this->assertSame(0, (int) $db->count_all_results('documentos'));
    }

    public function testDeleteSemLinhaConfirmaPorLeitura(): void
    {
        $db = $this->banco();
        $this->assertSame('confirmado', $this->remover($this->controlador($db), 7));
    }

}
