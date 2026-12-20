<?php

declare(strict_types=1);

namespace Exemplos\Biblioteca;

final class Livro
{
    public private(set) bool $disponivel = true;

    public function __construct(
        public readonly string $codigo,
        public readonly string $titulo,
        public readonly string $autor,
    ) {
    }

    public function marcarComoEmprestado(): void
    {
        if (!$this->disponivel) {
            throw new LivroIndisponivel($this);
        }

        $this->disponivel = false;
    }

    public function marcarComoDevolvido(): void
    {
        $this->disponivel = true;
    }
}
