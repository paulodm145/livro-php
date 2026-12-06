<?php

declare(strict_types=1);

$frutas = ['maçã', 'banana', 'uva'];

foreach ($frutas as $fruta) {
    echo "Eu gosto de $fruta\n";
}

$precos = ['café' => 4.5, 'pão de queijo' => 6.0, 'suco' => 8.0];

foreach ($precos as $produto => $preco) {
    echo "$produto: R$ " . number_format($preco, 2, ',', '.') . "\n";
}
