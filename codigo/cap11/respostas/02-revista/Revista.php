<?php

declare(strict_types=1);

// Uma revista é um item que se empresta como um livro, mas por 7 dias.
// A "autoria" de uma revista é a editora.
//
// Revista herda de Livro para que a Biblioteca, que só conhece Livro,
// aceite revistas sem nenhuma mudança. A rigor, uma revista não "é um" livro:
// no Capítulo 13, com interfaces, faremos uma solução melhor.
class Revista extends Livro
{
    public function __construct(
        string $codigo,
        string $titulo,
        string $editora,
        public readonly int $edicao,
    ) {
        parent::__construct($codigo, "$titulo nº $edicao", $editora);
    }

    public function prazoEmDias(): int
    {
        return 7;
    }
}
