<?php

declare(strict_types=1);

$compras = ['arroz', 'feijão'];

// Adicionando no fim
$compras[] = 'café';
array_push($compras, 'leite', 'pão');

// Adicionando no início
array_unshift($compras, 'açúcar');

// Alterando um item
$compras[1] = 'arroz integral';

print_r($compras);

// Removendo do fim e do início
$ultimo = array_pop($compras);
$primeiro = array_shift($compras);
echo "Removidos: $primeiro e $ultimo\n";

// Removendo pela chave
unset($compras[1]);
print_r($compras);

// Reorganizando as chaves depois do unset
$compras = array_values($compras);
print_r($compras);
