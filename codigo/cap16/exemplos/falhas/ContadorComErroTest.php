<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Texto\ContadorDePalavras;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Um teste que falha de propósito, para você ver como o PHPUnit avisa.
 * Esta pasta fica fora da suíte do phpunit.xml: rode com
 * vendor/bin/phpunit falhas/ContadorComErroTest.php
 */
final class ContadorComErroTest extends TestCase
{
    #[Test]
    public function esperaONumeroErradoDePalavras(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(6, $contador->contar('PHP é uma linguagem para a web'));
    }

    #[Test]
    public function comparaListasDiferentes(): void
    {
        $this->assertSame(
            ['php', 'testes', 'composer'],
            ['php', 'testes', 'docker'],
        );
    }
}
