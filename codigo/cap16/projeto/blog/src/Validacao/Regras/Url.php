<?php

declare(strict_types=1);

namespace Blog\Validacao\Regras;

use Attribute;
use Blog\Validacao\Regra;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Url implements Regra
{
    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        $valido = filter_var($valor, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($valor, PHP_URL_SCHEME), ['http', 'https'], true); // nada de javascript:

        return $valido ? null : "$rotulo precisa ser um endereço que comece com http:// ou https://.";
    }
}
