<?php

declare(strict_types=1);

function calcularMedia(float ...$notas): float
{
    if (count($notas) === 0) {
        return 0.0;
    }

    return array_sum($notas) / count($notas);
}

echo calcularMedia(7.5, 8.0, 9.0) . "\n";
echo calcularMedia() . "\n";
echo calcularMedia(...[10.0, 5.0]) . "\n";
