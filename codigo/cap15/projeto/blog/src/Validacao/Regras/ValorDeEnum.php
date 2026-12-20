<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use BackedEnum;
use Blog\Validacao\Regra;
use LogicException;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class ValorDeEnum implements Regra
{
    /** @param class-string<BackedEnum> $enum */
    public function __construct(
        public string $enum,
    ) {
        if (!is_subclass_of($enum, BackedEnum::class)) {
            throw new LogicException("$enum não é um enum com valores (backed enum).");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        if ($this->enum::tryFrom($valor) !== null) {
            return null;
        }

        $opcoes = array_map(fn (BackedEnum $caso) => $caso->value, $this->enum::cases());

        return "$rotulo precisa ser um destes: " . implode(', ', $opcoes) . '.';
    }
}
