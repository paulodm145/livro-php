<?php

declare(strict_types=1);

namespace Blog\Infra;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/**
 * O relógio de verdade, no fuso do blog. Implementa a PSR-20.
 */
final readonly class RelogioDoSistema implements ClockInterface
{
    public function __construct(
        private DateTimeZone $fuso = new DateTimeZone('America/Sao_Paulo'),
    ) {
    }

    #[\Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->fuso);
    }
}
