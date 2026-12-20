<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use Blog\Validacao\Regra;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Email implements Regra
{
    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        return filter_var($valor, FILTER_VALIDATE_EMAIL) === false
            ? "$rotulo precisa ser um e-mail válido."
            : null;
    }
}
