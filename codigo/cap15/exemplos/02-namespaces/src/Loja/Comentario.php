<?php

declare(strict_types=1);

namespace Loja;

final class Comentario
{
    public function __construct(
        public string $produto,
        public int $estrelas,
    ) {
    }
}
