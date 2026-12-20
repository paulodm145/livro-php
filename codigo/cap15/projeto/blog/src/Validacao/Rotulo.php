<?php

declare(strict_types=1);

namespace Blog\Validacao;

use Attribute;

/**
 * O nome do campo como o usuário o vê, usado nas mensagens de erro.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Rotulo
{
    public function __construct(
        public string $texto,
    ) {
    }
}
