<?php

declare(strict_types=1);

// Sintaxe de callable de primeira classe (PHP 8.1): nomeDaFuncao(...)
$tamanho = strlen(...);
echo $tamanho('PHP') . "\n";

// Muito útil com as funções de array
$nomes = ['  ana ', ' bruno', 'carla  '];
$limpos = array_map(trim(...), $nomes);
print_r($limpos);

$maiusculos = array_map(mb_strtoupper(...), $limpos);
print_r($maiusculos);

// Também funciona com as suas funções
function ehMaiorDeIdade(int $idade): bool
{
    return $idade >= 18;
}

$idades = [12, 18, 25, 16, 40];
print_r(array_values(array_filter($idades, ehMaiorDeIdade(...))));
