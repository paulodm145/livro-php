<?php

declare(strict_types=1);

// Exercício 4: o leitor acumula multas e fica bloqueado até pagar.
// Mudanças em relação ao projeto: $multaPendenteEmCentavos e os métodos
// cobrarMulta(), pagarMulta() e multaPendente(); podePegarEmprestado() olha a multa.

class Leitor
{
    public const LIMITE_DE_EMPRESTIMOS = 3;

    /** @var list<Emprestimo> */
    private array $emprestimosAbertos = [];

    private int $multaPendenteEmCentavos = 0;

    public function __construct(
        public readonly string $nome,
        public readonly string $email,
    ) {
    }

    public function podePegarEmprestado(): bool
    {
        return $this->multaPendenteEmCentavos === 0
            && count($this->emprestimosAbertos) < self::LIMITE_DE_EMPRESTIMOS;
    }

    public function quantidadeDeEmprestimos(): int
    {
        return count($this->emprestimosAbertos);
    }

    public function multaPendente(): int
    {
        return $this->multaPendenteEmCentavos;
    }

    public function cobrarMulta(int $centavos): void
    {
        if ($centavos < 0) {
            throw new InvalidArgumentException('A multa não pode ser negativa.');
        }

        $this->multaPendenteEmCentavos += $centavos;
    }

    public function pagarMulta(int $centavos): void
    {
        if ($centavos <= 0 || $centavos > $this->multaPendenteEmCentavos) {
            throw new InvalidArgumentException('Valor de pagamento inválido.');
        }

        $this->multaPendenteEmCentavos -= $centavos;
    }

    public function registrarEmprestimo(Emprestimo $emprestimo): void
    {
        if (!$this->podePegarEmprestado()) {
            throw new LogicException("{$this->nome} não pode pegar livros agora.");
        }

        $this->emprestimosAbertos[] = $emprestimo;
    }

    public function registrarDevolucao(Emprestimo $emprestimo): void
    {
        $this->emprestimosAbertos = array_values(array_filter(
            $this->emprestimosAbertos,
            fn (Emprestimo $aberto): bool => $aberto !== $emprestimo,
        ));
    }
}
