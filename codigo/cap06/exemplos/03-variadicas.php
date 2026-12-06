<?php

declare(strict_types=1);

// Recebe quantos números forem passados
function somar(int|float ...$numeros): int|float
{
    return array_sum($numeros);
}

echo somar(1, 2) . "\n";
echo somar(1, 2, 3, 4, 5) . "\n";
echo somar() . "\n";

// Espalhando um array como argumentos
$valores = [10, 20, 30];
echo somar(...$valores) . "\n";

// Parâmetro fixo + variádico
function montarFrase(string $separador, string ...$palavras): string
{
    return implode($separador, $palavras);
}

echo montarFrase(' > ', 'Início', 'Blog', 'PHP') . "\n";
