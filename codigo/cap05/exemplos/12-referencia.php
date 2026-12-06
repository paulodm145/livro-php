<?php

declare(strict_types=1);

$precos = [10.0, 20.0, 30.0];

// Sem &: $preco é uma cópia, e o array não muda
foreach ($precos as $preco) {
    $preco *= 2;
}
print_r($precos);

// Com &: $preco aponta para o item, e o array muda
foreach ($precos as &$preco) {
    $preco *= 2;
}
unset($preco);
print_r($precos);
