<?php

declare(strict_types=1);

$produtos = [
    ['id' => 1, 'nome' => 'Teclado', 'preco' => 150.0, 'categoria' => 'Periféricos', 'estoque' => 12],
    ['id' => 2, 'nome' => 'Monitor', 'preco' => 899.9, 'categoria' => 'Monitores', 'estoque' => 0],
    ['id' => 3, 'nome' => 'Mouse', 'preco' => 79.9, 'categoria' => 'Periféricos', 'estoque' => 30],
    ['id' => 4, 'nome' => 'Webcam', 'preco' => 249.0, 'categoria' => 'Periféricos', 'estoque' => 5],
];

echo $produtos[1]['nome'] . "\n";

foreach ($produtos as $produto) {
    $preco = number_format($produto['preco'], 2, ',', '.');
    echo "{$produto['nome']}: R$ $preco\n";
}

// Uma matriz: tabuleiro de jogo da velha
$tabuleiro = [
    ['X', 'O', 'X'],
    [' ', 'X', 'O'],
    ['O', ' ', 'X'],
];

echo "Centro: {$tabuleiro[1][1]}\n";
