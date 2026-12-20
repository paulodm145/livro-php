<?php

declare(strict_types=1);

namespace Blog\Testes\Integracao;

use Blog\Dominio\PostStatus;
use Blog\Infra\Conexao;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Confere se o banco do Capítulo 9 e o código PHP concordam entre si.
 * Precisa do PostgreSQL do docker compose: composer test:integracao
 */
#[CoversClass(Conexao::class)]
final class EsquemaDoBlogTest extends TestCase
{
    private ?PDO $pdo = null;
    private int $autorId;

    protected function setUp(): void
    {
        try {
            $this->pdo = Conexao::abrir();
        } catch (RuntimeException $erro) { // PDOException também é uma RuntimeException
            $this->markTestSkipped('PostgreSQL indisponível: ' . $erro->getMessage());
        }

        $this->pdo->beginTransaction();

        $this->autorId = (int) $this->pdo->query(
            "INSERT INTO usuarios (nome, email, senha_hash) VALUES ('Teste', 'teste@exemplo.com', 'x') RETURNING id",
        )->fetchColumn();
    }

    protected function tearDown(): void
    {
        $this->pdo?->rollBack(); // nada do que o teste gravou fica no banco
    }

    private function inserirPost(string $slug, string $status = 'rascunho', ?string $publicadoEm = null): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO posts (autor_id, titulo, slug, conteudo, status, publicado_em) VALUES (?, ?, ?, ?, ?, ?)',
        );
        $consulta->execute([$this->autorId, 'Título', $slug, 'Conteúdo', $status, $publicadoEm]);
    }

    /**
     * @return iterable<string, array{PostStatus}>
     */
    public static function statusDoEnum(): iterable
    {
        foreach (PostStatus::cases() as $status) {
            yield $status->name => [$status];
        }
    }

    #[Test]
    #[DataProvider('statusDoEnum')]
    #[TestDox('O banco aceita o status $status do enum PostStatus')]
    public function oBancoAceitaCadaStatusDoEnum(PostStatus $status): void
    {
        $this->inserirPost('post-' . $status->value, $status->value, '2026-12-20 09:00:00-03');

        $gravado = $this->pdo->query("SELECT status FROM posts WHERE slug = 'post-{$status->value}'")->fetchColumn();

        $this->assertSame($status, PostStatus::from($gravado));
    }

    #[Test]
    #[TestDox('O banco recusa dois posts com o mesmo slug')]
    public function slugUnico(): void
    {
        $this->inserirPost('mesmo-slug');

        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23505'); // unique_violation

        $this->inserirPost('mesmo-slug');
    }

    #[Test]
    #[TestDox('O banco recusa post publicado sem data de publicação')]
    public function publicadoPrecisaDeData(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23514'); // check_violation

        $this->inserirPost('sem-data', 'publicado', null);
    }
}
