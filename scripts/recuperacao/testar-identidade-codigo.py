#!/usr/bin/env python3
"""Testes de conferir-identidade-codigo.py. Roda só em diretórios temporários; não toca produção."""
import hashlib
import importlib.util
import io
import os
import shutil
import subprocess
import sys
import tarfile
import tempfile
import unittest
from contextlib import redirect_stdout
from pathlib import Path

AQUI = Path(__file__).resolve().parent
spec = importlib.util.spec_from_file_location('ident', AQUI / 'conferir-identidade-codigo.py')
ident = importlib.util.module_from_spec(spec)
spec.loader.exec_module(ident)

SHA_A = 'a' * 40
SHA_B = 'b' * 40


def montar_app(raiz, versao='5.2.2', extra=None):
    app = Path(raiz) / 'app'
    (app / 'application/config').mkdir(parents=True)
    (app / 'application/database/migrations').mkdir(parents=True)
    (app / 'application/cache').mkdir(parents=True)
    (app / 'application/config/config.php').write_text(f"<?php\n$config['app_version'] = '{versao}';\n")
    (app / 'application/database/migrations/20261001000000_a.php').write_text('<?php // a')
    (app / 'application/database/migrations/20261225020000_b.php').write_text('<?php // b')
    (app / 'application/.env').write_text('SEGREDO=1')
    (app / 'application/cache/x.tmp').write_text('cache')
    for rel, conteudo in (extra or {}).items():
        p = app / rel
        p.parent.mkdir(parents=True, exist_ok=True)
        p.write_text(conteudo)
    return app


def montar_backup(raiz, app, release=SHA_A, versao_banco=20261225020000, com_manifesto=True, marcador=None, adulterar_tar=False):
    b = Path(raiz) / 'backup'
    (b / 'config').mkdir(parents=True)
    (b / 'banco.sql').write_text(f"-- dump\nINSERT INTO `migrations` VALUES ({versao_banco});\n")
    (b / 'arquivos.tar').write_bytes(b'anexos')
    (b / 'config/release-git.txt').write_text((marcador or release) + '\n')
    (Path(raiz) / 'rel.txt').write_text(release + '\n')
    with tarfile.open(b / 'app.tar', 'w') as tf:
        tf.add(app, arcname='app')
    if com_manifesto:
        rel_file = Path(raiz) / 'rel.txt'
        buf = io.StringIO()
        with redirect_stdout(buf):
            ident.cmd_gerar(str(app), str(rel_file), str(rel_file))
        (b / ident.NOME_MANIFESTO).write_text(buf.getvalue())
    if adulterar_tar:
        # troca o conteúdo de um arquivo dentro do app.tar depois do manifesto
        novo = Path(raiz) / 'adulterado'
        shutil.copytree(app, novo)
        (novo / 'application/config/config.php').write_text("<?php\n$config['app_version'] = '9.9.9';\n")
        with tarfile.open(b / 'app.tar', 'w') as tf:
            tf.add(novo, arcname='app')
    itens = ['banco.sql', 'app.tar', 'arquivos.tar', 'config/release-git.txt'] + ([ident.NOME_MANIFESTO] if com_manifesto else [])
    soma = ''.join(f"{hashlib.sha256((b / i).read_bytes()).hexdigest()}  {i}\n" for i in itens)
    (b / 'SHA256SUMS').write_text(soma)
    return b


def rodar(*argv):
    buf = io.StringIO()
    with redirect_stdout(buf):
        codigo = ident.main(['x', *argv])
    return codigo, buf.getvalue()


class TesteIdentidade(unittest.TestCase):
    def setUp(self):
        self.t = tempfile.mkdtemp()
        self.app = montar_app(self.t)
        (Path(self.t) / 'cod_uso.txt').write_text(SHA_A + '\n')

    def tearDown(self):
        shutil.rmtree(self.t, ignore_errors=True)

    def test_pacote_novo_coerente_e_codigo_igual(self):
        b = montar_backup(self.t, self.app)
        c, s = rodar('verificar', str(b), '--app', str(self.app))
        self.assertEqual(c, 0, s)
        self.assertIn('IDENTIDADE=verificada', s)
        self.assertIn('CODIGO_EM_USO=igual', s)

    def test_env_cache_e_logs_nao_entram_na_impressao(self):
        b = montar_backup(self.t, self.app)
        (self.app / 'application/.env').write_text('SEGREDO=OUTRO')
        (self.app / 'application/cache/y.tmp').write_text('novo')
        c, s = rodar('verificar', str(b), '--app', str(self.app))
        self.assertEqual(c, 0, s)

    def test_arquivo_de_codigo_alterado_no_pacote_e_detectado(self):
        b = montar_backup(self.t, self.app, adulterar_tar=True)
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('árvore de app.tar não corresponde', s)

    def test_marcador_interno_diferente_do_manifesto(self):
        b = montar_backup(self.t, self.app, marcador=SHA_B)
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('difere de config/release-git.txt', s)

    def test_codigo_em_uso_diferente_bloqueia_ate_ser_aceito(self):
        b = montar_backup(self.t, self.app)
        uso = montar_app(Path(self.t) / 'uso', versao='5.2.3')
        c, s = rodar('verificar', str(b), '--app', str(uso))
        self.assertEqual(c, 3, s)
        self.assertIn('CODIGO_EM_USO=diferente', s)
        c, s = rodar('verificar', str(b), '--app', str(uso), '--aceitar-codigo-diferente')
        self.assertEqual(c, 0, s)
        self.assertIn('aceito explicitamente', s)

    def test_banco_mais_novo_que_o_codigo_em_uso_bloqueia(self):
        b = montar_backup(self.t, self.app)
        velho = montar_app(Path(self.t) / 'velho', versao='5.2.2')
        (velho / 'application/database/migrations/20261225020000_b.php').unlink()
        c, s = rodar('verificar', str(b), '--app', str(velho), '--aceitar-codigo-diferente')
        self.assertEqual(c, 1, s)
        self.assertIn('mais nova que o código em uso', s)

    def test_banco_mais_novo_que_o_proprio_pacote(self):
        b = montar_backup(self.t, self.app, versao_banco=20270101000000)
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('mais nova que o código do próprio pacote', s)

    def test_marcadores_do_codigo_em_uso_precisam_concordar(self):
        b = montar_backup(self.t, self.app)
        Path(self.t, 'c.txt').write_text(SHA_A + '\n')
        Path(self.t, 'r.txt').write_text(SHA_B + '\n')
        c, s = rodar('verificar', str(b), '--codigo', str(Path(self.t, 'c.txt')), '--release', str(Path(self.t, 'r.txt')))
        self.assertEqual(c, 1)
        self.assertIn('codigo.txt', s)

    def test_pacote_historico_e_aceito_com_aviso_explicito(self):
        b = montar_backup(self.t, self.app, com_manifesto=False, marcador='bc1f3d339c32ece3ccc0cf9fc36bad7d77db38bd')
        c, s = rodar('verificar', str(b), '--app', str(self.app))
        self.assertEqual(c, 0, s)
        self.assertIn('IDENTIDADE=historico-nao-verificavel', s)
        self.assertIn('pacote histórico', s)
        self.assertIn('não pode ser comparado', s)

    def test_pacote_historico_com_banco_mais_novo_que_o_codigo_ainda_bloqueia(self):
        b = montar_backup(self.t, self.app, com_manifesto=False, versao_banco=20270101000000)
        c, s = rodar('verificar', str(b), '--app', str(self.app))
        self.assertEqual(c, 1)

    def test_pacote_sem_marcador_interno_falha(self):
        b = montar_backup(self.t, self.app, com_manifesto=False)
        (b / 'config/release-git.txt').unlink()
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)

    def test_manifesto_fora_do_sha256sums_falha(self):
        b = montar_backup(self.t, self.app)
        soma = (b / 'SHA256SUMS').read_text().splitlines()
        (b / 'SHA256SUMS').write_text('\n'.join(l for l in soma if ident.NOME_MANIFESTO not in l) + '\n')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('não está coberto pelo SHA256SUMS', s)

    def test_marcador_do_codigo_em_uso_precisa_ser_sha_completo(self):
        b = montar_backup(self.t, self.app)
        Path(self.t, 'c.txt').write_text('abc123\n')
        Path(self.t, 'r.txt').write_text('abc123\n')
        c, s = rodar('verificar', str(b), '--codigo', str(Path(self.t, 'c.txt')), '--release', str(Path(self.t, 'r.txt')))
        self.assertEqual(c, 1)
        self.assertIn('SHA completo', s)

    def test_marcadores_vivos_iguais_entre_si_mas_desatualizados_em_relacao_ao_manifesto(self):
        # Os dois marcadores do código em uso concordam entre si (SHA B), mas o manifesto diz SHA A e a árvore é igual.
        b = montar_backup(self.t, self.app)
        Path(self.t, 'c.txt').write_text(SHA_B + '\n')
        Path(self.t, 'r.txt').write_text(SHA_B + '\n')
        c, s = rodar('verificar', str(b), '--app', str(self.app), '--codigo', str(Path(self.t, 'c.txt')), '--release', str(Path(self.t, 'r.txt')))
        self.assertEqual(c, 1, s)
        self.assertIn('marcador desatualizado', s)

    def test_marcadores_vivos_diferentes_com_codigo_diferente_so_avisam(self):
        b = montar_backup(self.t, self.app)
        uso = montar_app(Path(self.t) / 'uso', versao='5.2.3')
        Path(self.t, 'c.txt').write_text(SHA_B + '\n')
        Path(self.t, 'r.txt').write_text(SHA_B + '\n')
        c, s = rodar('verificar', str(b), '--app', str(uso), '--codigo', str(Path(self.t, 'c.txt')), '--release', str(Path(self.t, 'r.txt')), '--aceitar-codigo-diferente')
        self.assertEqual(c, 0, s)
        self.assertIn('difere do SHA do backup', s)

    def test_pacote_com_manifesto_sem_sha256sums_falha(self):
        b = montar_backup(self.t, self.app)
        (b / 'SHA256SUMS').unlink()
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('SHA256SUMS ausente', s)

    def test_cobertura_exige_os_arquivos_essenciais_no_sha256sums(self):
        b = montar_backup(self.t, self.app)
        soma = (b / 'SHA256SUMS').read_text().splitlines()
        (b / 'SHA256SUMS').write_text('\n'.join(l for l in soma if 'app.tar' not in l) + '\n')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('app.tar não está coberto', s)

    def test_dump_sem_versao_reconhecivel_em_pacote_novo_falha(self):
        b = montar_backup(self.t, self.app)
        (b / 'banco.sql').write_text('-- dump sem a tabela de migrations\n')
        soma = ''.join(f"{hashlib.sha256((b / i).read_bytes()).hexdigest()}  {i}\n" for i in ('banco.sql', 'app.tar', 'arquivos.tar', 'config/release-git.txt', ident.NOME_MANIFESTO))
        (b / 'SHA256SUMS').write_text(soma)
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('não foi possível reconhecer a versão de migrations', s)

    def test_subcomando_versao_banco(self):
        b = montar_backup(self.t, self.app, versao_banco=20261225020000)
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual((c, s.strip()), (0, '20261225020000'))
        (b / 'banco.sql').write_text('nada')
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual(c, 1)

    def test_checksum_recalculado_detecta_arquivo_alterado_depois_do_sha256sums(self):
        b = montar_backup(self.t, self.app)
        (b / 'arquivos.tar').write_bytes(b'anexos ADULTERADOS')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1, s)
        self.assertIn('SHA-256 de arquivos.tar não confere', s)

    def test_checksum_de_pacote_historico_tambem_e_recalculado(self):
        b = montar_backup(self.t, self.app, com_manifesto=False)
        (b / 'banco.sql').write_text('-- alterado\nINSERT INTO `migrations` VALUES (20261225020000);\n')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1, s)
        self.assertIn('banco.sql não confere', s)

    def test_arquivos_tar_precisa_estar_coberto(self):
        b = montar_backup(self.t, self.app)
        soma = (b / 'SHA256SUMS').read_text().splitlines()
        (b / 'SHA256SUMS').write_text('\n'.join(l for l in soma if 'arquivos.tar' not in l) + '\n')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('arquivos.tar não está coberto', s)

    def test_arquivo_listado_e_ausente_falha(self):
        b = montar_backup(self.t, self.app)
        (b / 'arquivos.tar').unlink()
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 1)
        self.assertIn('arquivos.tar listado no SHA256SUMS não existe', s)

    def test_duas_tuplas_no_mesmo_insert_nao_sao_reconhecidas(self):
        b = montar_backup(self.t, self.app)
        (b / 'banco.sql').write_text('INSERT INTO `migrations` VALUES (20261018130000),(20261225020000);\n')
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual(c, 1, s)

    def test_uma_tupla_com_valor_nao_inteiro_nao_e_reconhecida(self):
        b = montar_backup(self.t, self.app)
        (b / 'banco.sql').write_text("INSERT INTO `migrations` VALUES ('abc');\n")
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual(c, 1, s)

    def test_aspas_nao_pareadas_ou_texto_sobrando_nao_sao_reconhecidos(self):
        b = montar_backup(self.t, self.app)
        for valor in ("('20261018130000)", "(20261018130000')", "(\"20261018130000')", "(20261018130000) /*x*/", "(20261018130000, 1)", "(20261018130000)(1)", "()", "('')"):
            (b / 'banco.sql').write_text(f"INSERT INTO `migrations` VALUES {valor};\n")
            c, s = rodar('versao-banco', str(b / 'banco.sql'))
            self.assertEqual(c, 1, f'deveria recusar {valor!r}: {s}')

    def test_aspas_pareadas_simples_ou_duplas_sao_reconhecidas(self):
        b = montar_backup(self.t, self.app)
        for valor in ("(20261018130000)", "('20261018130000')", "(\"20261018130000\")", "( 20261018130000 )"):
            (b / 'banco.sql').write_text(f"INSERT INTO `migrations` VALUES {valor};\n")
            c, s = rodar('versao-banco', str(b / 'banco.sql'))
            self.assertEqual((c, s.strip()), (0, '20261018130000'), valor)

    def test_uma_tupla_unica_inclusive_multilinha_e_reconhecida(self):
        b = montar_backup(self.t, self.app)
        (b / 'banco.sql').write_text('INSERT INTO `migrations` VALUES\n(20261018130000);\n')
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual((c, s.strip()), (0, '20261018130000'))

    def test_historico_exigido_para_restauro_precisa_cobrir_banco_e_arquivos(self):
        b = montar_backup(self.t, self.app, com_manifesto=False)
        soma = (b / 'SHA256SUMS').read_text().splitlines()
        (b / 'SHA256SUMS').write_text('\n'.join(l for l in soma if 'arquivos.tar' not in l) + '\n')
        c, s = rodar('verificar', str(b))
        self.assertEqual(c, 0, 'só verificar não exige')
        c, s = rodar('verificar', str(b), '--exigir-itens-restauro')
        self.assertEqual(c, 1, s)
        self.assertIn('arquivos.tar é consumido pela restauração', s)

    def test_historico_sem_sha256sums_nao_pode_ser_restaurado(self):
        b = montar_backup(self.t, self.app, com_manifesto=False)
        (b / 'SHA256SUMS').unlink()
        c, s = rodar('verificar', str(b), '--exigir-itens-restauro')
        self.assertEqual(c, 1, s)

    def test_dump_com_duas_versoes_de_migrations_nao_e_reconhecido(self):
        b = montar_backup(self.t, self.app)
        (b / 'banco.sql').write_text('INSERT INTO `migrations` VALUES (1);\nINSERT INTO `migrations` VALUES (20261225020000);\n')
        c, s = rodar('versao-banco', str(b / 'banco.sql'))
        self.assertEqual(c, 1)

    def test_normalizacao_aceita_a_reescrita_de_ddl_do_mysql_84(self):
        a = ["CREATE TABLE `t` (", "  `c` varchar(8) COLLATE utf8mb4_general_ci DEFAULT NULL,", ") ENGINE=InnoDB;"]
        b = ["CREATE TABLE `t` (", "  `c` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,", ") ENGINE=InnoDB;"]
        self.assertEqual(ident.normalizar_dump('\n'.join(a)), ident.normalizar_dump('\n'.join(b)))

    def test_normalizacao_so_vale_em_coluna_de_create_table(self):
        # Fora de um CREATE TABLE, ou fora de linha de coluna, a reescrita NÃO é aceita.
        a = ["COMMENT ' CHARACTER SET utf8mb4 COLLATE x'", "SET x = ' CHARACTER SET utf8mb4 COLLATE y';"]
        b = ["COMMENT ' COLLATE x'", "SET x = ' COLLATE y';"]
        self.assertNotEqual(ident.normalizar_dump('\n'.join(a)), ident.normalizar_dump('\n'.join(b)))
        c1 = ["CREATE TABLE `t` (", "  `c` varchar(8) COLLATE utf8mb4_general_ci,", "  KEY `k` (`c`)", ") ENGINE=InnoDB;", "LOCK TABLES `t` ' CHARACTER SET utf8mb4 COLLATE z';"]
        c2 = ["CREATE TABLE `t` (", "  `c` varchar(8) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,", "  KEY `k` (`c`)", ") ENGINE=InnoDB;", "LOCK TABLES `t` ' COLLATE z';"]
        self.assertNotEqual(ident.normalizar_dump('\n'.join(c1)), ident.normalizar_dump('\n'.join(c2)), 'a linha fora do CREATE TABLE continua diferente')

    def test_normalizacao_nao_mascara_diferenca_em_dados_insert(self):
        # Falso negativo apontado na revisão: o replace global igualava dois INSERT semanticamente diferentes.
        a = "INSERT INTO `logs` VALUES (1,'x CHARACTER SET utf8mb4 COLLATE y');"
        b = "INSERT INTO `logs` VALUES (1,'x COLLATE y');"
        self.assertNotEqual(ident.normalizar_dump(a), ident.normalizar_dump(b))
        self.assertEqual(ident.normalizar_dump(a), ident.normalizar_dump(a))

    def test_normalizacao_ignora_sessoes_e_comentarios_mas_nao_outros_inserts(self):
        t = "-- c\n\nINSERT INTO `ci_sessions` VALUES (1);\nINSERT INTO `os` VALUES (1);"
        self.assertEqual(ident.normalizar_dump(t), ["INSERT INTO `os` VALUES (1);"])

    def test_ferramenta_nao_escreve_em_nenhum_argumento(self):
        b = montar_backup(self.t, self.app)

        def foto(p):
            return {str(x.relative_to(p)): (x.stat().st_mtime_ns, x.stat().st_size) for x in Path(p).rglob('*') if x.is_file()}
        antes = (foto(b), foto(self.app))
        rodar('verificar', str(b), '--app', str(self.app))
        self.assertEqual(antes, (foto(b), foto(self.app)))


if __name__ == '__main__':
    unittest.main(verbosity=2)
