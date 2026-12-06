<?php

declare(strict_types=1);

$soma = 0;
$somaPares = 0;

for ($i = 1; $i <= 100; $i++) {
    $soma += $i;

    if ($i % 2 === 0) {
        $somaPares += $i;
    }
}

echo "Soma de 1 a 100: $soma\n";
echo "Soma dos pares: $somaPares\n";
