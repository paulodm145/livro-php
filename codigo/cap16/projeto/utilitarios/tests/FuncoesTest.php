<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios\Testes;

use DateTimeImmutable;
use LivroPhp\Utilitarios\Formatador;
use LivroPhp\Utilitarios\Texto;
use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function LivroPhp\Utilitarios\formatarData;
use function LivroPhp\Utilitarios\formatarMoeda;
use function LivroPhp\Utilitarios\gerarSlug;
use function LivroPhp\Utilitarios\resumirTexto;
use function LivroPhp\Utilitarios\tempoDeLeitura;

/**
 * As funções do Capítulo 6 só repassam para as classes: basta conferir que repassam.
 */
#[CoversFunction('LivroPhp\Utilitarios\gerarSlug')]
#[CoversFunction('LivroPhp\Utilitarios\resumirTexto')]
#[CoversFunction('LivroPhp\Utilitarios\tempoDeLeitura')]
#[CoversFunction('LivroPhp\Utilitarios\formatarData')]
#[CoversFunction('LivroPhp\Utilitarios\formatarMoeda')]
#[UsesClass(Texto::class)]
#[UsesClass(Formatador::class)]
final class FuncoesTest extends TestCase
{
    #[Test]
    public function asFuncoesDoCapitulo6ContinuamFuncionando(): void
    {
        $this->assertSame('excecoes-no-php', gerarSlug('Exceções no PHP'));
        $this->assertSame('O Composer...', resumirTexto('O Composer instala pacotes', 12));
        $this->assertSame(1, tempoDeLeitura('Poucas palavras'));
        $this->assertSame('5 de dezembro de 2026', formatarData(new DateTimeImmutable('2026-12-05')));
        $this->assertSame("R$\u{A0}10,00", formatarMoeda(10));
    }
}
