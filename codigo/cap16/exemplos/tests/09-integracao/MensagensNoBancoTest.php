<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Mensagens\MensagensNoBanco;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Teste de integração: conversa com um PostgreSQL de verdade.
 * Não roda por padrão (veja o phpunit.xml); use: vendor/bin/phpunit --group integracao
 */
#[CoversClass(MensagensNoBanco::class)]
#[Group('integracao')]
final class MensagensNoBancoTest extends TestCase
{
    private ?PDO $pdo = null;
    private MensagensNoBanco $mensagens;

    protected function setUp(): void
    {
        if (getenv('DB_HOST') === false) {
            $this->markTestSkipped('Sem banco configurado: defina DB_HOST e as variáveis POSTGRES_*.');
        }

        $this->pdo = new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT') ?: '5432', getenv('POSTGRES_DB')),
            getenv('POSTGRES_USER'),
            getenv('POSTGRES_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );

        // Tudo o que o teste fizer acontece dentro desta transação...
        $this->pdo->beginTransaction();

        // ...inclusive criar uma tabela temporária que esconde a tabela real com o mesmo nome
        $this->pdo->exec(<<<'SQL'
            CREATE TEMPORARY TABLE mensagens (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nome        varchar(100) NOT NULL,
                email       varchar(150) NOT NULL,
                assunto     varchar(20)  NOT NULL,
                mensagem    text         NOT NULL,
                anexo       varchar(255),
                recebida_em timestamptz  NOT NULL DEFAULT now()
            )
            SQL);

        $this->mensagens = new MensagensNoBanco($this->pdo);
    }

    protected function tearDown(): void
    {
        // ...e é desfeito aqui: o banco volta a ser exatamente o que era.
        // O ?-> evita erro quando o teste foi pulado e não há conexão.
        $this->pdo?->rollBack();
    }

    #[Test]
    public function guardaEDevolveOIdGerado(): void
    {
        $primeiro = $this->mensagens->guardar('Ana', 'ana@exemplo.com', 'duvida', 'Como instalo o PHP 8.6?');
        $segundo = $this->mensagens->guardar('Bruno', 'bruno@exemplo.com', 'elogio', 'Ótimo capítulo!');

        $this->assertSame(1, $primeiro);
        $this->assertSame(2, $segundo);
    }

    #[Test]
    public function contaAsMensagensPorAssunto(): void
    {
        $this->mensagens->guardar('Ana', 'ana@exemplo.com', 'duvida', 'Pergunta 1');
        $this->mensagens->guardar('Bruno', 'bruno@exemplo.com', 'elogio', 'Parabéns');
        $this->mensagens->guardar('Carla', 'carla@exemplo.com', 'duvida', 'Pergunta 2');

        $this->assertSame(['duvida' => 2, 'elogio' => 1], $this->mensagens->contarPorAssunto());
    }

    #[Test]
    public function oBancoRecusaCamposObrigatoriosVazios(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23502'); // not_null_violation

        $this->pdo->exec("INSERT INTO mensagens (nome, email, assunto) VALUES ('Ana', 'ana@exemplo.com', 'duvida')");
    }
}
