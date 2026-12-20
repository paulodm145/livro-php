<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Paginas\Paginacao;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Paginacao::class)]
final class PaginacaoTest extends TestCase
{
    // Passo 1 do TDD: o primeiro teste, escrito antes da classe existir
    #[Test]
    public function calculaOTotalDePaginas(): void
    {
        $this->assertSame(3, new Paginacao(totalDeItens: 25, porPagina: 10)->totalDePaginas);
    }

    // Passo 2: casos de borda que apareceram depois
    #[Test]
    #[TestWith([0, 1], 'lista vazia ainda tem uma página')]
    #[TestWith([10, 1], 'divisão exata')]
    #[TestWith([11, 2], 'um item a mais abre outra página')]
    public function totalDePaginasNasBordas(int $itens, int $esperado): void
    {
        $this->assertSame($esperado, new Paginacao($itens, 10)->totalDePaginas);
    }

    #[Test]
    public function calculaODeslocamentoParaOSql(): void
    {
        // LIMIT 10 OFFSET 20 traz os itens da página 3
        $this->assertSame(20, new Paginacao(95, 10, paginaPedida: 3)->deslocamento);
    }

    #[Test]
    #[TestWith([0, 1])]
    #[TestWith([-5, 1])]
    #[TestWith([99, 10])]
    public function corrigePaginaForaDoIntervalo(int $pedida, int $esperada): void
    {
        $this->assertSame($esperada, new Paginacao(95, 10, $pedida)->paginaAtual);
    }

    #[Test]
    public function sabeSeHaPaginaAnteriorEProxima(): void
    {
        $primeira = new Paginacao(30, 10, 1);
        $ultima = new Paginacao(30, 10, 3);

        $this->assertFalse($primeira->temAnterior());
        $this->assertTrue($primeira->temProxima());
        $this->assertTrue($ultima->temAnterior());
        $this->assertFalse($ultima->temProxima());
    }

    #[Test]
    public function recusaValoresImpossiveis(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Paginacao(10, porPagina: 0);
    }

    /**
     * @return iterable<string, array{int, int, list<int|null>}>
     */
    public static function links(): iterable
    {
        yield 'poucas páginas: todas aparecem' => [5, 3, [1, 2, 3, 4, 5]];
        yield 'no meio: saltos dos dois lados' => [20, 10, [1, null, 8, 9, 10, 11, 12, null, 20]];
        yield 'no começo: salto só no fim' => [20, 1, [1, 2, 3, null, 20]];
        yield 'no fim: salto só no começo' => [20, 20, [1, null, 18, 19, 20]];
        yield 'salto de uma página vira número' => [20, 5, [1, 2, 3, 4, 5, 6, 7, null, 20]];
    }

    // Passo 3: o comportamento mais difícil, guiado por uma tabela de exemplos
    #[Test]
    #[DataProvider('links')]
    public function montaOsLinksComSaltos(int $paginas, int $atual, array $esperado): void
    {
        $paginacao = new Paginacao($paginas * 10, 10, $atual);

        $this->assertSame($esperado, $paginacao->links());
    }
}
