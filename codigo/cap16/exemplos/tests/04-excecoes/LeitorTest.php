<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Biblioteca\LimiteDeEmprestimos;
use Exemplos\Biblioteca\Livro;
use Exemplos\Biblioteca\LivroIndisponivel;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Leitor::class)]
#[CoversClass(Livro::class)]
#[CoversClass(LimiteDeEmprestimos::class)]
#[CoversClass(LivroIndisponivel::class)]
final class LeitorTest extends TestCase
{
    #[Test]
    public function naoAceitaLeitorSemNome(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Leitor('   ');
    }

    #[Test]
    public function naoPassaDoLimiteDeLivros(): void
    {
        $leitor = new Leitor('Ana');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));
        $leitor->pegarEmprestado(new Livro('L2', 'O Cortiço', 'Aluísio Azevedo'));
        $leitor->pegarEmprestado(new Livro('L3', 'Iracema', 'José de Alencar'));

        // As expectativas vêm ANTES da linha que deve lançar a exceção
        $this->expectException(LimiteDeEmprestimos::class);
        $this->expectExceptionMessageIsOrContains('no máximo 3 livros');
        $this->expectExceptionCode(409);

        $leitor->pegarEmprestado(new Livro('L4', 'Senhora', 'José de Alencar'));
    }

    #[Test]
    public function naoEmprestaLivroQueEstaComOutraPessoa(): void
    {
        $livro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        new Leitor('Ana')->pegarEmprestado($livro);
        $bruno = new Leitor('Bruno');

        try {
            $bruno->pegarEmprestado($livro);
            $this->fail('Deveria ter lançado LivroIndisponivel.');
        } catch (LivroIndisponivel $erro) {
            // Com try/catch dá para conferir a exceção E o estado depois dela
            $this->assertSame($livro, $erro->livro);
            $this->assertSame(0, $bruno->totalDeLivros);
        }
    }

    #[Test]
    public function naoDevolveLivroQueNaoPegou(): void
    {
        $this->expectExceptionObject(new LogicException('Ana não está com o livro "Iracema".'));

        new Leitor('Ana')->devolver(new Livro('L3', 'Iracema', 'José de Alencar'));
    }

    #[Test]
    public function devolverLiberaOLivro(): void
    {
        $leitor = new Leitor('Ana');
        $livro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        $leitor->pegarEmprestado($livro);

        $leitor->devolver($livro);

        $this->assertTrue($livro->disponivel);
        $this->assertSame([], $leitor->titulos());
    }
}
