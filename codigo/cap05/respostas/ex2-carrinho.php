<?php

declare(strict_types=1);

$carrinho = [
    ['produto' => 'Camiseta', 'preco' => 59.9, 'quantidade' => 2],
    ['produto' => 'Boné', 'preco' => 39.9, 'quantidade' => 1],
    ['produto' => 'Meia', 'preco' => 14.9, 'quantidade' => 3],
];

$subtotais = array_map(fn (array $item) => $item['preco'] * $item['quantidade'], $carrinho);
$total = array_sum($subtotais);
$desconto = $total > 200 ? $total * 0.1 : 0;

foreach ($carrinho as $i => $item) {
    echo "{$item['quantidade']}x {$item['produto']}: R$ " . number_format($subtotais[$i], 2, ',', '.') . "\n";
}

echo 'Total: R$ ' . number_format($total, 2, ',', '.') . "\n";
echo 'Desconto: R$ ' . number_format($desconto, 2, ',', '.') . "\n";
echo 'A pagar: R$ ' . number_format($total - $desconto, 2, ',', '.') . "\n";
