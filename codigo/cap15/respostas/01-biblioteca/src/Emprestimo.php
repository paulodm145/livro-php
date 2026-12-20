<?php

declare(strict_types=1);

namespace Biblioteca;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

class Emprestimo
{
    public const PRAZO_EM_DIAS = 14;
    public const MULTA_POR_DIA_EM_CENTAVOS = 100;

    public readonly DateTimeImmutable $prazo;
    private ?DateTimeImmutable $devolvidoEm = null;

    public function __construct(
        public readonly Livro $livro,
        public readonly Leitor $leitor,
        public readonly DateTimeImmutable $retirada,
    ) {
        $this->prazo = $retirada->modify('+' . self::PRAZO_EM_DIAS . ' days');
    }

    public function estaAberto(): bool
    {
        return $this->devolvidoEm === null;
    }

    /**
     * Dias de atraso em uma data (a da devolução, se já houve).
     */
    public function diasDeAtraso(DateTimeImmutable $hoje): int
    {
        $referencia = $this->devolvidoEm ?? $hoje;

        if ($referencia <= $this->prazo) {
            return 0;
        }

        return $this->prazo->diff($referencia)->days;
    }

    public function multaEmCentavos(DateTimeImmutable $hoje): int
    {
        return $this->diasDeAtraso($hoje) * self::MULTA_POR_DIA_EM_CENTAVOS;
    }

    public function registrarDevolucao(DateTimeImmutable $data): void
    {
        if (!$this->estaAberto()) {
            throw new LogicException('Este empréstimo já foi encerrado.');
        }

        if ($data < $this->retirada) {
            throw new InvalidArgumentException('A devolução não pode ser antes da retirada.');
        }

        $this->devolvidoEm = $data;
    }
}
