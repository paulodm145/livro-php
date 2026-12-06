<?php

declare(strict_types=1);

// Por valor: a função recebe uma cópia
function aumentarCopia(array $precos): array
{
    foreach ($precos as $i => $preco) {
        $precos[$i] = $preco * 1.1;
    }

    return $precos;
}

// Por referência: a função altera o original
function aumentarOriginal(array &$precos): void
{
    foreach ($precos as $i => $preco) {
        $precos[$i] = $preco * 1.1;
    }
}

$precos = [100.0, 200.0];

$novos = aumentarCopia($precos);
echo implode(', ', $precos) . ' | ' . implode(', ', $novos) . "\n";

aumentarOriginal($precos);
echo implode(', ', $precos) . "\n";
