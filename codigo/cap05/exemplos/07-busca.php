<?php

declare(strict_types=1);

$numeros = [10, 25, 3, 42, 7, 18];

// Existe?
var_dump(in_array(42, $numeros, true));
var_dump(in_array('42', $numeros, true));

// Em que posição?
var_dump(array_search(3, $numeros, true));
var_dump(array_search(99, $numeros, true));

$produtos = [
    ['nome' => 'Teclado', 'preco' => 150.0, 'estoque' => 12],
    ['nome' => 'Monitor', 'preco' => 899.9, 'estoque' => 0],
    ['nome' => 'Mouse', 'preco' => 79.9, 'estoque' => 30],
];

// PHP 8.4: o primeiro item que atende a uma condição
$caro = array_find($produtos, fn (array $p) => $p['preco'] > 500);
echo $caro['nome'] . "\n";

// PHP 8.4: a chave desse item
$posicao = array_find_key($produtos, fn (array $p) => $p['nome'] === 'Mouse');
echo $posicao . "\n";

// PHP 8.4: algum item atende? Todos atendem?
var_dump(array_any($produtos, fn (array $p) => $p['estoque'] === 0));
var_dump(array_all($produtos, fn (array $p) => $p['preco'] < 1000));
