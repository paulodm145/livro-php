<?php

declare(strict_types=1);

namespace Exemplos\Biblioteca;

use DomainException;

final class LimiteDeEmprestimos extends DomainException
{
    public function __construct(public readonly int $limite)
    {
        parent::__construct("Cada leitor pode ficar com no máximo $limite livros.", code: 409);
    }
}
