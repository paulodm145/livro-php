<?php

declare(strict_types=1);

namespace Exemplos\Paginas;

use InvalidArgumentException;

/**
 * Calcula as páginas de uma listagem (a lista de posts do blog, por exemplo).
 * Escrita com TDD: cada comportamento nasceu de um teste que falhava.
 */
final readonly class Paginacao
{
    public int $totalDePaginas;
    public int $paginaAtual;
    public int $deslocamento;

    public function __construct(
        public int $totalDeItens,
        public int $porPagina = 10,
        int $paginaPedida = 1,
    ) {
        if ($totalDeItens < 0 || $porPagina < 1) {
            throw new InvalidArgumentException('Total de itens não pode ser negativo e cada página precisa de ao menos 1 item.');
        }

        $this->totalDePaginas = max(1, (int) ceil($totalDeItens / $porPagina));
        $this->paginaAtual = min(max(1, $paginaPedida), $this->totalDePaginas);
        $this->deslocamento = ($this->paginaAtual - 1) * $porPagina;
    }

    public function temAnterior(): bool
    {
        return $this->paginaAtual > 1;
    }

    public function temProxima(): bool
    {
        return $this->paginaAtual < $this->totalDePaginas;
    }

    /**
     * Os números a mostrar na tela; null marca um salto ("…").
     * Exemplo com 20 páginas, na 10: [1, null, 8, 9, 10, 11, 12, null, 20].
     *
     * @return list<int|null>
     */
    public function links(int $vizinhas = 2): array
    {
        $visiveis = array_unique([
            1,
            ...range(max(1, $this->paginaAtual - $vizinhas), min($this->totalDePaginas, $this->paginaAtual + $vizinhas)),
            $this->totalDePaginas,
        ]);
        sort($visiveis);

        $links = [];
        $anterior = 0;
        foreach ($visiveis as $pagina) {
            $salto = $pagina - $anterior;
            if ($salto === 2) {
                $links[] = $pagina - 1; // um salto de uma página só: melhor mostrar o número
            } elseif ($salto > 2) {
                $links[] = null;
            }
            $links[] = $pagina;
            $anterior = $pagina;
        }

        return $links;
    }
}
