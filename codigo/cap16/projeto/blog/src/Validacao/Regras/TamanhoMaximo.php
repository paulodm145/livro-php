<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use Blog\Validacao\Regra;
use LogicException;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class TamanhoMaximo implements Regra
{
    public function __construct(
        public int $caracteres,
    ) {
        if ($caracteres < 1) {
            throw new LogicException("TamanhoMaximo precisa ser positivo, recebeu $caracteres.");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        $tamanho = mb_strlen((string) $valor);

        return $tamanho > $this->caracteres
            ? "$rotulo pode ter no máximo {$this->caracteres} caracteres (tem $tamanho)."
            : null;
    }
}
