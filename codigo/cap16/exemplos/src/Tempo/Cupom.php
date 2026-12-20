<?php

declare(strict_types=1);

namespace Exemplos\Tempo;

use DateTimeImmutable;

final readonly class Cupom
{
    public function __construct(
        public string $codigo,
        public int $porcentagem,
        public DateTimeImmutable $validoAte,
    ) {
    }
}
