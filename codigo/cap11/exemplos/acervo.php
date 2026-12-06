<?php

declare(strict_types=1);

// Classes usadas pelos exemplos 05 e 06

// A classe-mãe reúne o que todo item do acervo tem em comum
class ItemDoAcervo
{
    public function __construct(
        public readonly string $titulo,
    ) {
    }

    public function prazoEmDias(): int
    {
        return 14;
    }

    public function descricao(): string
    {
        return "{$this->titulo} (prazo: {$this->prazoEmDias()} dias)";
    }
}

// Livro "é um" item do acervo: herda tudo e não muda nada
class Livro extends ItemDoAcervo
{
}

// Revista também é um item, mas com prazo menor: sobrescreve o método
class Revista extends ItemDoAcervo
{
    public function __construct(
        string $titulo,
        public readonly int $edicao,
    ) {
        parent::__construct($titulo); // aproveita o construtor da mãe
    }

    public function prazoEmDias(): int
    {
        return 7;
    }

    public function descricao(): string
    {
        return "{$this->titulo}, edição {$this->edicao} (prazo: {$this->prazoEmDias()} dias)";
    }
}
