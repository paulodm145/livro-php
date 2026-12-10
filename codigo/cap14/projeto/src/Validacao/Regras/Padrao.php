<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Padrao implements Regra
{
    public function __construct(
        public string $expressao,
        public string $explicacao,
    ) {
        // Uma expressão regular quebrada é um defeito no código: melhor descobrir já
        if (@preg_match($expressao, '') === false) {
            throw new LogicException("Expressão regular inválida em #[Padrao]: $expressao");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        return preg_match($this->expressao, (string) $valor) === 1 ? null : "$rotulo: {$this->explicacao}.";
    }
}
