<?php

declare(strict_types=1);

namespace Exemplos\Relogio;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

final readonly class RelogioFixo implements ClockInterface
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
}
