<?php

declare(strict_types=1);

// Exercício 5: copie para projeto/blog/tests/Integracao/ e rode composer test:integracao.

namespace Blog\Testes\Integracao;

use Blog\Infra\Conexao;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Confere as regras de chave estrangeira do Capítulo 9.
 * #[CoversNothing]: o teste exercita o banco, não uma classe do blog.
 */
#[CoversNothing]
final class IntegridadeDoBancoTest extends TestCase
{
    private ?PDO $pdo = null;
    private int $autorId;
    private int $postId;

    protected function setUp(): void
    {
        try {
            $this->pdo = Conexao::abrir();
        } catch (RuntimeException $erro) {
            $this->markTestSkipped('PostgreSQL indisponível: ' . $erro->getMessage());
        }

        $this->pdo->beginTransaction();

        $this->autorId = (int) $this->pdo->query(
            "INSERT INTO usuarios (nome, email, senha_hash) VALUES ('Teste', 'teste-fk@exemplo.com', 'x') RETURNING id",
        )->fetchColumn();

        $consulta = $this->pdo->prepare(
            "INSERT INTO posts (autor_id, titulo, slug, conteudo) VALUES (?, 'Post de teste', 'post-de-teste-fk', 'Texto') RETURNING id",
        );
        $consulta->execute([$this->autorId]);
        $this->postId = (int) $consulta->fetchColumn();

        $comentario = $this->pdo->prepare(
            "INSERT INTO comentarios (post_id, nome, email, conteudo) VALUES (?, 'Ana', 'ana@exemplo.com', ?)",
        );
        $comentario->execute([$this->postId, 'Primeiro!']);
        $comentario->execute([$this->postId, 'Segundo!']);
    }

    protected function tearDown(): void
    {
        $this->pdo?->rollBack();
    }

    private function contarComentarios(): int
    {
        $consulta = $this->pdo->prepare('SELECT count(*) FROM comentarios WHERE post_id = ?');
        $consulta->execute([$this->postId]);

        return (int) $consulta->fetchColumn();
    }

    #[Test]
    #[TestDox('Apagar um post apaga os comentários dele (ON DELETE CASCADE)')]
    public function cascata(): void
    {
        $this->assertSame(2, $this->contarComentarios());

        $this->pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$this->postId]);

        $this->assertSame(0, $this->contarComentarios());
    }

    #[Test]
    #[TestDox('Não dá para apagar um usuário que tem posts (ON DELETE RESTRICT)')]
    public function restricao(): void
    {
        $this->expectException(PDOException::class);
        // RESTRICT gera restrict_violation (23001); sem RESTRICT (NO ACTION), seria foreign_key_violation (23503)
        $this->expectExceptionCode('23001');

        $this->pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$this->autorId]);
    }

    #[Test]
    #[TestDox('Comentário novo chega como não aprovado')]
    public function comentarioNaoAprovado(): void
    {
        $consulta = $this->pdo->prepare('SELECT bool_or(aprovado) FROM comentarios WHERE post_id = ?');
        $consulta->execute([$this->postId]);

        $this->assertFalse($consulta->fetchColumn());
    }
}
