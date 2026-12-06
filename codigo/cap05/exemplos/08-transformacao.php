<?php

declare(strict_types=1);

$produtos = [
    ['nome' => 'Teclado', 'preco' => 150.0, 'categoria' => 'Periféricos', 'estoque' => 12],
    ['nome' => 'Monitor', 'preco' => 899.9, 'categoria' => 'Monitores', 'estoque' => 0],
    ['nome' => 'Mouse', 'preco' => 79.9, 'categoria' => 'Periféricos', 'estoque' => 30],
    ['nome' => 'Webcam', 'preco' => 249.0, 'categoria' => 'Periféricos', 'estoque' => 5],
];

// array_map: transforma cada item
$nomesMaiusculos = array_map(fn (array $p) => mb_strtoupper($p['nome']), $produtos);
print_r($nomesMaiusculos);

$comDesconto = array_map(
    fn (array $p) => [...$p, 'preco' => round($p['preco'] * 0.9, 2)],
    $produtos,
);
echo $comDesconto[0]['preco'] . "\n";

// array_filter: mantém só os itens que passam no teste
$emEstoque = array_filter($produtos, fn (array $p) => $p['estoque'] > 0);
echo count($emEstoque) . " produtos em estoque\n";
print_r(array_keys($emEstoque));

// array_reduce: junta tudo em um único valor
$valorDoEstoque = array_reduce(
    $produtos,
    fn (float $total, array $p) => $total + $p['preco'] * $p['estoque'],
    0.0,
);
echo 'Valor do estoque: R$ ' . number_format($valorDoEstoque, 2, ',', '.') . "\n";

// array_column: extrai uma coluna
$nomes = array_column($produtos, 'nome');
print_r($nomes);

$precoPorNome = array_column($produtos, 'preco', 'nome');
print_r($precoPorNome);

// Somas e contagens
echo array_sum(array_column($produtos, 'estoque')) . " unidades\n";
print_r(array_count_values(array_column($produtos, 'categoria')));
