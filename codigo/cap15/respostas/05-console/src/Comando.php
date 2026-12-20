<?php

declare(strict_types=1);

namespace Console;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Comando
{
    public function __construct(
        public string $nome,
        public string $descricao,
    ) {
    }
}
