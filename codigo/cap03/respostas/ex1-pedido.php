<?php

declare(strict_types=1);

$produto = 'Caderno';
$preco = 24.9;
$quantidade = 3;
$total = $preco * $quantidade;
$totalBr = number_format($total, 2, ',', '.');

echo <<<PEDIDO
    Produto: $produto
    Quantidade: $quantidade
    Total: R$ $totalBr

    PEDIDO;
