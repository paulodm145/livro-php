<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios\Testes;

use LivroPhp\Utilitarios\Texto;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Texto::class)]
final class TextoTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slugs(): iterable
    {
        yield 'minúsculas e hífens' => ['PHP Moderno do Zero', 'php-moderno-do-zero'];
        yield 'acentos e cedilha' => ['Exceções no PHP', 'excecoes-no-php'];
        yield 'pontuação some' => ['Olá, Mundo do PHP!', 'ola-mundo-do-php'];
        yield 'símbolos viram um hífen só' => ['Docker & Composer: guia', 'docker-composer-guia'];
        yield 'nada nas pontas' => ['  ...PHP 8.6...  ', 'php-8-6'];
        yield 'letras de outros alfabetos' => ['Straße für Ελλάδα', 'strasse-fur-ellada'];
        yield 'vazio continua vazio' => ['', ''];
    }

    #[Test]
    #[DataProvider('slugs')]
    public function geraSlugs(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Texto::slug($titulo));
    }

    #[Test]
    public function aceitaOutroSeparador(): void
    {
        $this->assertSame('php_moderno', Texto::slug('PHP Moderno', '_'));
    }

    #[Test]
    public function textoCurtoNaoEResumido(): void
    {
        $this->assertSame('Um texto curto.', Texto::resumir('Um texto curto.', 50));
    }

    #[Test]
    public function resumoNaoCortaPalavrasNoMeio(): void
    {
        $texto = 'O Composer instala pacotes e gera o autoload do projeto.';

        $this->assertSame('O Composer instala...', Texto::resumir($texto, 20));
    }

    #[Test]
    #[TestWith(['Testes, testes e mais testes', 'Testes...'], 'vírgula no corte')]
    #[TestWith(['Testes! Muitos testes', 'Testes...'], 'exclamação no corte')]
    public function resumoTiraAPontuacaoAntesDasReticencias(string $texto, string $esperado): void
    {
        $this->assertSame($esperado, Texto::resumir($texto, 10));
    }

    #[Test]
    public function resumoIgnoraTagsEEspacosRepetidos(): void
    {
        $this->assertSame('Olá mundo', Texto::resumir("<p>Olá   <b>mundo</b></p>\n", 50));
    }

    #[Test]
    public function resumoNaoGrudaParagrafos(): void
    {
        $this->assertSame('Primeiro. Segundo.', Texto::resumir('<p>Primeiro.</p><p>Segundo.</p>', 50));
    }

    #[Test]
    public function resumoNaoSeparaTagsDeTrecho(): void
    {
        $this->assertSame('Olá, mundo!', Texto::resumir('Olá, <strong>mundo</strong>!', 50));
    }

    #[Test]
    public function resumoAceitaOutroSufixo(): void
    {
        $this->assertSame('O Composer…', Texto::resumir('O Composer instala pacotes', 12, '…'));
    }

    #[Test]
    #[TestWith([0, 1], 'texto vazio conta como 1 minuto')]
    #[TestWith([200, 1])]
    #[TestWith([201, 2])]
    #[TestWith([1000, 5])]
    public function tempoDeLeituraArredondaParaCima(int $palavras, int $minutos): void
    {
        $texto = trim(str_repeat('palavra ', $palavras));

        $this->assertSame($minutos, Texto::tempoDeLeitura($texto));
    }

    #[Test]
    public function tempoDeLeituraContaPalavrasSeparadasSoPorTags(): void
    {
        $texto = str_repeat('<p>palavra</p>', 300); // 300 palavras, sem espaços entre os parágrafos

        $this->assertSame(2, Texto::tempoDeLeitura($texto));
    }
}
