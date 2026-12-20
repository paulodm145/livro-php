<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Texto\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderClosure;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Slug::class)]
final class SlugTest extends TestCase
{
    /**
     * Cada item é um caso de teste: a chave é o nome que aparece no relatório.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function titulos(): iterable
    {
        yield 'texto simples' => ['PHP Moderno', 'php-moderno'];
        yield 'acentos e cedilha' => ['Ação e Função', 'acao-e-funcao'];
        yield 'pontuação' => ['Olá, Mundo do PHP!', 'ola-mundo-do-php'];
        yield 'espaços nas pontas' => ['  Docker  ', 'docker'];
        yield 'números' => ['PHP 8.6 chegou', 'php-8-6-chegou'];
    }

    #[Test]
    #[DataProvider('titulos')]
    #[TestDox('O título "$titulo" vira "$esperado"')]
    public function geraSlugsAPartirDeTitulos(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo));
    }

    #[Test]
    #[TestWith(['', ''])]
    #[TestWith(['!!!', ''])]
    #[TestWith(['---', ''], 'só separadores')]
    public function textosSemLetrasViramSlugVazio(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo));
    }

    #[Test]
    #[DataProviderClosure(static function (): iterable {
        yield 'corta no limite' => ['um titulo bem comprido', 9, 'um-titulo'];
        yield 'não termina com hífen' => ['um titulo bem comprido', 10, 'um-titulo'];
    })]
    public function respeitaOLimiteDeTamanho(string $titulo, int $limite, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo, $limite));
    }
}
