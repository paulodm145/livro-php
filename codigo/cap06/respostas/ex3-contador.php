<?php

declare(strict_types=1);

function criarContador(int $inicio = 0): Closure
{
    $valor = $inicio;

    return function () use (&$valor): int {
        $valor++;

        return $valor;
    };
}

$visitas = criarContador();
$downloads = criarContador(100);

echo $visitas() . ' ' . $visitas() . ' ' . $visitas() . "\n";
echo $downloads() . ' ' . $downloads() . "\n";
