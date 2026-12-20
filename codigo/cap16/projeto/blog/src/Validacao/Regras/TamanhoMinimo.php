<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use Blog\Validacao\Regra;
use LogicException;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class TamanhoMinimo implements Regra
{
    public function __construct(
        public int $caracteres,
    ) {
        // Erro de quem escreveu o código, não do usuário: LogicException
        if ($caracteres < 1) {
            throw new LogicException("TamanhoMinimo precisa ser positivo, recebeu $caracteres.");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        return mb_strlen((string) $valor) < $this->caracteres
            ? "$rotulo precisa ter pelo menos {$this->caracteres} caracteres."
            : null;
    }
}
