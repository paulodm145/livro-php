<?php

declare(strict_types=1);

namespace Biblioteca;

use LogicException;

class Leitor
{
    public const LIMITE_DE_EMPRESTIMOS = 3;

    /** @var list<Emprestimo> */
    private array $emprestimosAbertos = [];

    public function __construct(
        public readonly string $nome,
        public readonly string $email,
    ) {
    }

    public function podePegarEmprestado(): bool
    {
        return count($this->emprestimosAbertos) < self::LIMITE_DE_EMPRESTIMOS;
    }

    public function quantidadeDeEmprestimos(): int
    {
        return count($this->emprestimosAbertos);
    }

    public function registrarEmprestimo(Emprestimo $emprestimo): void
    {
        if (!$this->podePegarEmprestado()) {
            throw new LogicException(
                "{$this->nome} já tem " . self::LIMITE_DE_EMPRESTIMOS . ' livros emprestados.'
            );
        }

        $this->emprestimosAbertos[] = $emprestimo;
    }

    public function registrarDevolucao(Emprestimo $emprestimo): void
    {
        // Mantém só os empréstimos que não são este (=== compara se é o mesmo objeto)
        $this->emprestimosAbertos = array_values(array_filter(
            $this->emprestimosAbertos,
            fn (Emprestimo $aberto): bool => $aberto !== $emprestimo,
        ));
    }
}
