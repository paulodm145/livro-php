<?php

declare(strict_types=1);

namespace Blog\Infra;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Um relógio parado em um instante: deixa demonstrações e testes previsíveis.
 */
final class RelogioFixo implements ClockInterface
{
    public function __construct(
        private DateTimeImmutable $agora,
    ) {
    }

    #[\Override]
    public function now(): DateTimeImmutable
    {
        return $this->agora;
    }

    public function avancar(string $intervalo): void
    {
        $this->agora = $this->agora->modify($intervalo);
    }
}
