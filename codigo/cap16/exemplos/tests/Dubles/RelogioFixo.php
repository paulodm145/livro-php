<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Um relógio parado: o teste decide que horas são.
 */
final class RelogioFixo implements ClockInterface
{
    private DateTimeImmutable $agora;

    public function __construct(string $agora)
    {
        $this->agora = new DateTimeImmutable($agora);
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
