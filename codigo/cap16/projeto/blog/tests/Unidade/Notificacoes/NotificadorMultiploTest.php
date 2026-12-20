<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Notificacoes;

use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use Blog\Notificacoes\NotificadorComLog;
use Blog\Notificacoes\NotificadorMultiplo;
use Blog\Testes\Dubles\LoggerEmMemoria;
use Blog\Testes\Dubles\NotificadorQueFalha;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NotificadorMultiplo::class)]
#[CoversClass(NotificadorComLog::class)]
#[UsesClass(Notificacao::class)]
final class NotificadorMultiploTest extends TestCase
{
    private function notificacao(): Notificacao
    {
        return new Notificacao(
            destinatario: 'paulo@exemplo.com',
            assunto: 'Novo comentário',
            mensagem: 'Ana escreveu: Oi',
            link: 'https://blog.exemplo/post#comentarios',
            criadaEm: new DateTimeImmutable('2026-12-20 14:32'),
        );
    }

    #[Test]
    #[TestDox('Entrega para todos os canais, mesmo quando um deles falha')]
    public function umCanalQueFalhaNaoAtrapalhaOsOutros(): void
    {
        $notificacao = $this->notificacao();

        $depoisDaFalha = $this->createMock(Notificador::class);
        $depoisDaFalha->expects($this->once())->method('enviar')->with($notificacao);

        $multiplo = new NotificadorMultiplo(new NotificadorQueFalha(), $depoisDaFalha);
        $multiplo->enviar($notificacao);

        $this->assertSame([NotificadorQueFalha::class . ': servidor fora do ar'], $multiplo->falhas);
    }

    #[Test]
    #[TestDox('O decorador com log registra cada envio e repassa a notificação')]
    public function decoradorComLog(): void
    {
        $notificacao = $this->notificacao();
        $log = new LoggerEmMemoria();

        $canal = $this->createMock(Notificador::class);
        $canal->expects($this->once())->method('enviar')->with($notificacao);

        new NotificadorComLog($canal, $log)->enviar($notificacao);

        $this->assertSame(['info: Notificação enviada para paulo@exemplo.com: Novo comentário'], $log->mensagens());
    }
}
