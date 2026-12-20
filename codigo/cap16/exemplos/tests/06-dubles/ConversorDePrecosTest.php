<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DomainException;
use Exemplos\Precos\ConversorDePrecos;
use Exemplos\Precos\CotacaoIndisponivel;
use Exemplos\Precos\Cotacoes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConversorDePrecos::class)]
final class ConversorDePrecosTest extends TestCase
{
    #[Test]
    public function converteUsandoACotacaoDoDia(): void
    {
        // Stub: um objeto de mentira que só devolve respostas prontas
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willReturn(5.0);

        $conversor = new ConversorDePrecos($cotacoes);

        $this->assertSame(1000, $conversor->converter(5000, 'USD')); // R$ 50,00 = US$ 10,00
    }

    #[Test]
    public function cadaMoedaTemSuaCotacao(): void
    {
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willReturnMap([
            ['USD', 5.0],
            ['EUR', 6.25],
        ]);

        $conversor = new ConversorDePrecos($cotacoes);

        $this->assertSame(1000, $conversor->converter(5000, 'USD'));
        $this->assertSame(800, $conversor->converter(5000, 'EUR'));
    }

    #[Test]
    public function devolveNuloQuandoACotacaoNaoEstaDisponivel(): void
    {
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willThrowException(new CotacaoIndisponivel('API fora do ar'));

        $this->assertNull(new ConversorDePrecos($cotacoes)->converter(5000, 'USD'));
    }

    #[Test]
    public function recusaCotacaoZerada(): void
    {
        $cotacoes = $this->createConfiguredStub(Cotacoes::class, ['emReais' => 0.0]);

        $this->expectException(DomainException::class);

        new ConversorDePrecos($cotacoes)->converter(5000, 'USD');
    }
}
