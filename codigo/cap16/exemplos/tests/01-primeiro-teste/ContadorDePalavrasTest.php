<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Texto\ContadorDePalavras;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContadorDePalavras::class)]
final class ContadorDePalavrasTest extends TestCase
{
    #[Test]
    public function contaAsPalavrasDeUmaFraseSimples(): void
    {
        // Preparar
        $contador = new ContadorDePalavras();

        // Agir
        $total = $contador->contar('PHP é uma linguagem para a web');

        // Conferir
        $this->assertSame(7, $total);
    }

    #[Test]
    public function ignoraEspacosRepetidosEQuebrasDeLinha(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(3, $contador->contar("  um   dois\n\ntrês  "));
    }

    #[Test]
    public function textoVazioTemZeroPalavras(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(0, $contador->contar(''));
        $this->assertSame(0, $contador->contar("   \n  "));
    }

    public function testNaoContaAsTagsHtml(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(2, $contador->contar('<p>Olá, <strong>mundo</strong></p>'));
    }
}
