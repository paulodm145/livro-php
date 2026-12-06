<?php

declare(strict_types=1);

// Exercício 2: o prazo passa a ser responsabilidade do item emprestado.
// Mudanças em relação ao projeto: o método prazoEmDias().

class Livro
{
    private bool $disponivel = true;

    public function __construct(
        public readonly string $codigo,
        public readonly string $titulo,
        public readonly string $autor,
    ) {
    }

    public function prazoEmDias(): int
    {
        return 14;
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
