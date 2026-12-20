<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use Blog\Validacao\Regra;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Obrigatorio implements Regra
{
    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        return self::estaVazio($valor) ? "Preencha o campo $rotulo." : null;
    }

    public static function estaVazio(mixed $valor): bool
    {
        return $valor === null || $valor === '' || $valor === [];
    }
}
