<?php

declare(strict_types=1);

namespace Exemplos\Biblioteca;

use DomainException;

final class LivroIndisponivel extends DomainException
{
    public function __construct(public readonly Livro $livro)
    {
        parent::__construct("O livro \"{$livro->titulo}\" já está emprestado.");
    }
}
