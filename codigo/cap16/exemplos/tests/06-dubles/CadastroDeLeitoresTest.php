<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Leitores\CadastroDeLeitores;
use Exemplos\Leitores\Notificador;
use Exemplos\Testes\Dubles\NotificadorEmMemoria;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CadastroDeLeitores::class)]
#[UsesClass(Leitor::class)]
final class CadastroDeLeitoresTest extends TestCase
{
    #[Test]
    public function enviaBoasVindasAoNovoLeitor(): void
    {
        // Mock: além de responder, ele confere COMO foi chamado
        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->once())
            ->method('enviar')
            ->with(
                'ana@exemplo.com',
                $this->stringContains('Boas-vindas'),
                $this->stringContains('até 3 livros'),
            );

        $leitor = new CadastroDeLeitores($notificador)->cadastrar('Ana', 'ana@exemplo.com');

        $this->assertSame('Ana', $leitor->nome);
    }

    #[Test]
    public function naoEnviaNadaQuandoOEmailEInvalido(): void
    {
        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->never())->method('enviar');

        $this->expectException(InvalidArgumentException::class);

        new CadastroDeLeitores($notificador)->cadastrar('Ana', 'ana-sem-arroba');
    }

    #[Test]
    public function oMesmoTesteComUmDubleEscritoAMao(): void
    {
        $notificador = new NotificadorEmMemoria();

        new CadastroDeLeitores($notificador)->cadastrar('Bruno', 'bruno@exemplo.com');

        $this->assertCount(1, $notificador->enviadas);
        $this->assertSame('bruno@exemplo.com', $notificador->enviadas[0]['para']);
        $this->assertSame('Boas-vindas à biblioteca, Bruno!', $notificador->enviadas[0]['assunto']);
    }
}
