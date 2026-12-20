<?php

declare(strict_types=1);

namespace Biblioteca;

use LogicException;

class Livro
{
    private bool $disponivel = true;

    public function __construct(
        public readonly string $codigo, // o número de tombo, que identifica o exemplar
        public readonly string $titulo,
        public readonly string $autor,
    ) {
    }

    public function estaDisponivel(): bool
    {
        return $this->disponivel;
    }

    public function marcarComoEmprestado(): void
    {
        if (!$this->disponivel) {
            throw new LogicException("\"{$this->titulo}\" já está emprestado.");
        }

        $this->disponivel = false;
    }

    public function marcarComoDevolvido(): void
    {
        $this->disponivel = true;
    }
}
