<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Biblioteca\Livro;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Leitor::class)]
#[CoversClass(Livro::class)]
final class AssercoesTest extends TestCase
{
    #[Test]
    public function igualdadeEstritaComAssertSame(): void
    {
        $leitor = new Leitor('Ana');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));

        $this->assertSame(1, $leitor->totalDeLivros);   // valor E tipo: int 1
        $this->assertEquals('1', $leitor->totalDeLivros); // só o valor: passa, mas esconde o tipo errado
        $this->assertNotSame('1', $leitor->totalDeLivros);
    }

    #[Test]
    public function verdadeiroFalsoENulo(): void
    {
        $livro = new Livro('L2', 'O Cortiço', 'Aluísio Azevedo');

        $this->assertTrue($livro->disponivel);
        $livro->marcarComoEmprestado();
        $this->assertFalse($livro->disponivel);
        $this->assertNull(array_first([]));
    }

    #[Test]
    public function listasEArrays(): void
    {
        $leitor = new Leitor('Bruno');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));
        $leitor->pegarEmprestado(new Livro('L2', 'O Cortiço', 'Aluísio Azevedo'));

        $this->assertCount(2, $leitor->titulos());
        $this->assertContains('O Cortiço', $leitor->titulos());
        $this->assertNotContains('Iracema', $leitor->titulos());
        $this->assertSame(['Dom Casmurro', 'O Cortiço'], $leitor->titulos());
        $this->assertEqualsCanonicalizing(['O Cortiço', 'Dom Casmurro'], $leitor->titulos()); // ignora a ordem

        $registro = ['titulo' => 'Iracema', 'ano' => 1865];
        $this->assertArrayHasKey('ano', $registro);
        $this->assertIsList($leitor->titulos());
    }

    #[Test]
    public function textos(): void
    {
        $mensagem = 'Cada leitor pode ficar com no máximo 3 livros.';

        $this->assertStringStartsWith('Cada leitor', $mensagem);
        $this->assertStringContainsString('no máximo 3', $mensagem);
        $this->assertMatchesRegularExpression('/máximo \d+ livros/u', $mensagem);
        $this->assertJsonStringEqualsJsonString('{"a": 1, "b": 2}', '{"b":2,"a":1}');
    }

    #[Test]
    public function objetosETipos(): void
    {
        $um = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        $outro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');

        $this->assertInstanceOf(Livro::class, $um);
        $this->assertEquals($um, $outro); // mesmas propriedades com os mesmos valores
        $this->assertNotSame($um, $outro); // mas não são o mesmo objeto
        $this->assertIsString($um->titulo);
    }

    #[Test]
    public function numerosComCasasDecimais(): void
    {
        $this->assertNotSame(0.3, 0.1 + 0.2); // 0.30000000000000004
        $this->assertEqualsWithDelta(0.3, 0.1 + 0.2, 0.0001);
        $this->assertGreaterThan(2, 3);
        $this->assertLessThanOrEqual(3, Leitor::LIMITE);
    }
}
