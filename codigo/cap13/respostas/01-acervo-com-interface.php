<?php

declare(strict_types=1);

// Exercício 1: a Revista do Capítulo 11 sem herdar de Livro.
// Livro e Revista assinam o mesmo contrato (ItemDoAcervo); o Emprestimo só conhece o contrato.

interface ItemDoAcervo
{
    public string $codigo { get; }   // propriedades em interface: PHP 8.4
    public string $titulo { get; }

    public function prazoEmDias(): int;
}

final readonly class Livro implements ItemDoAcervo
{
    public function __construct(
        public string $codigo,
        public string $titulo,
        public string $autor,
    ) {
    }

    #[\Override]
    public function prazoEmDias(): int
    {
        return 14;
    }
}

final readonly class Revista implements ItemDoAcervo
{
    public function __construct(
        public string $codigo,
        public string $titulo,
        public int $edicao,
    ) {
    }

    #[\Override]
    public function prazoEmDias(): int
    {
        return 3; // revistas circulam mais rápido
    }
}

final readonly class Emprestimo
{
    public DateTimeImmutable $prazo;

    public function __construct(
        public ItemDoAcervo $item,
        public DateTimeImmutable $retirada,
    ) {
        $this->prazo = $retirada->modify("+{$item->prazoEmDias()} days");
    }
}

$retirada = new DateTimeImmutable('2026-12-10');
$itens = [
    new Livro('L001', 'Dom Casmurro', 'Machado de Assis'),
    new Revista('R001', 'Revista PHP Brasil', 42),
];

foreach ($itens as $item) {
    $emprestimo = new Emprestimo($item, $retirada);
    printf("%s %-20s devolver até %s\n", $item->codigo, $item->titulo, $emprestimo->prazo->format('d/m/Y'));
}

// Com herança, uma Revista "era um" Livro e ganhava um $autor que não fazia sentido.
// Com a interface, cada classe tem só o que é dela:
var_dump(property_exists(Revista::class, 'autor'));
