<?php

declare(strict_types=1);

// Tudo o que pode ser lançado com throw implementa Throwable.
// Os problemas do próprio PHP são Error; os do programa costumam ser Exception.

function dividirConta(int $totalEmCentavos, int $pessoas): int
{
    return intdiv($totalEmCentavos, $pessoas);
}

class Post
{
}

$problemas = [
    'divisão por zero' => fn () => dividirConta(100_00, 0),
    'tipo errado' => fn () => dividirConta('cem', 2),
    'argumento faltando' => fn () => dividirConta(100_00),
    'valor inválido' => fn () => str_repeat('-', -1),
    'método inexistente' => fn () => new Post()->publicar(),
    'data inválida' => fn () => new DateTimeImmutable('31/02/2026'),
    'exceção do programa' => fn () => throw new InvalidArgumentException('O título é obrigatório.'),
];

foreach ($problemas as $descricao => $codigo) {
    try {
        $codigo();
    } catch (Throwable $problema) {
        // A "árvore genealógica" da classe lançada
        $familia = [$problema::class, ...array_values(class_parents($problema))];
        echo mb_str_pad($descricao, 21) . implode(' → ', $familia) . "\n";
        echo mb_str_pad('', 21) . $problema->getMessage() . "\n";
    }
}
