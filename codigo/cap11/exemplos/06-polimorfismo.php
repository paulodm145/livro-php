<?php

declare(strict_types=1);

require_once __DIR__ . '/acervo.php';

// Um "DVD" chega ao acervo: mais uma forma de item, com a sua regra
class Dvd extends ItemDoAcervo
{
    public function prazoEmDias(): int
    {
        return 3;
    }
}

/**
 * Calcula a data de devolução de QUALQUER item do acervo.
 * A função não sabe (nem precisa saber) se é livro, revista ou DVD:
 * cada objeto responde do seu jeito à mesma pergunta.
 */
function dataDeDevolucao(ItemDoAcervo $item, DateTimeImmutable $retirada): string
{
    return $retirada->modify("+{$item->prazoEmDias()} days")->format('d/m/Y');
}

$retirada = new DateTimeImmutable('2026-12-07');

$itens = [
    new Livro('Vidas Secas'),
    new Revista('Ciência Hoje', 412),
    new Dvd('Central do Brasil'),
];

foreach ($itens as $item) {
    echo str_pad($item::class, 8) . $item->titulo . ' → devolver até ' . dataDeDevolucao($item, $retirada) . "\n";
}
