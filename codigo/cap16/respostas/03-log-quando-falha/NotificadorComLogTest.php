<?php

declare(strict_types=1);

// Exercício 3: copie para projeto/blog/tests/Unidade/Notificacoes/ e rode composer test.

namespace Blog\Testes\Unidade\Notificacoes;

use Blog\Notificacoes\FalhaAoNotificar;
use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use Blog\Notificacoes\NotificadorComLog;
use Blog\Testes\Dubles\LoggerEmMemoria;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NotificadorComLog::class)]
#[UsesClass(Notificacao::class)]
final class NotificadorComLogTest extends TestCase
{
    #[Test]
    #[TestDox('Quando o canal falha, a exceção continua subindo e nada é registrado como enviado')]
    public function falhaNaoViraSucessoNoLog(): void
    {
        $canal = $this->createStub(Notificador::class);
        $canal->method('enviar')->willThrowException(new FalhaAoNotificar('caixa cheia'));
        $log = new LoggerEmMemoria();

        try {
            new NotificadorComLog($canal, $log)->enviar(new Notificacao(
                destinatario: 'paulo@exemplo.com',
                assunto: 'Novo comentário',
                mensagem: 'Ana escreveu: Oi',
                link: 'https://blog.exemplo/post#comentarios',
                criadaEm: new DateTimeImmutable('2026-12-20 14:32'),
            ));
            $this->fail('A falha do canal deveria chegar a quem chamou.');
        } catch (FalhaAoNotificar $erro) {
            $this->assertSame('caixa cheia', $erro->getMessage());
            $this->assertSame([], $log->registros);
        }
    }
}
