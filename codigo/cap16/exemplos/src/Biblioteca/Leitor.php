<?php

declare(strict_types=1);

namespace Exemplos\Biblioteca;

use InvalidArgumentException;
use LogicException;

final class Leitor
{
    public const int LIMITE = 3;

    /** @var array<string, Livro> código => livro */
    private array $livros = [];

    public int $totalDeLivros {
        get => count($this->livros);
    }

    public function __construct(public readonly string $nome)
    {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('O leitor precisa de um nome.');
        }
    }

    /**
     * @throws LimiteDeEmprestimos se o leitor já estiver com o limite de livros
     * @throws LivroIndisponivel se o livro estiver com outra pessoa
     */
    public function pegarEmprestado(Livro $livro): void
    {
        if ($this->totalDeLivros >= self::LIMITE) {
            throw new LimiteDeEmprestimos(self::LIMITE);
        }

        $livro->marcarComoEmprestado();
        $this->livros[$livro->codigo] = $livro;
    }

    public function devolver(Livro $livro): void
    {
        if (!isset($this->livros[$livro->codigo])) {
            throw new LogicException("{$this->nome} não está com o livro \"{$livro->titulo}\".");
        }

        unset($this->livros[$livro->codigo]);
        $livro->marcarComoDevolvido();
    }

    /**
     * @return list<string>
     */
    public function titulos(): array
    {
        return array_values(array_map(fn (Livro $livro): string => $livro->titulo, $this->livros));
    }
}
