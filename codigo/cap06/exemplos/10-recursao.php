<?php

declare(strict_types=1);

// Fatorial: n! = n x (n - 1)!
function fatorial(int $n): int
{
    if ($n <= 1) {
        return 1;
    }

    return $n * fatorial($n - 1);
}

echo fatorial(5) . "\n";

// Recursão de verdade útil: percorrer uma árvore de categorias
$categorias = [
    ['nome' => 'Programação', 'filhas' => [
        ['nome' => 'PHP', 'filhas' => [
            ['nome' => 'Laravel', 'filhas' => []],
            ['nome' => 'Symfony', 'filhas' => []],
        ]],
        ['nome' => 'JavaScript', 'filhas' => []],
    ]],
    ['nome' => 'Banco de dados', 'filhas' => [
        ['nome' => 'PostgreSQL', 'filhas' => []],
    ]],
];

function mostrarArvore(array $categorias, int $nivel = 0): void
{
    foreach ($categorias as $categoria) {
        echo str_repeat('  ', $nivel) . '- ' . $categoria['nome'] . "\n";
        mostrarArvore($categoria['filhas'], $nivel + 1);
    }
}

mostrarArvore($categorias);
