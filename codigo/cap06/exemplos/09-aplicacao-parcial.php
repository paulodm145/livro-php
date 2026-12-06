<?php

declare(strict_types=1);

// Aplicação parcial (PHP 8.6): ? marca o argumento que fica em aberto
$emReais = number_format(?, 2, ',', '.');
echo $emReais(1234.5) . "\n";
echo $emReais(99) . "\n";

$trocarEspacos = str_replace(' ', '-', ?);
echo $trocarEspacos('aprendendo php moderno') . "\n";

// Com argumentos nomeados
function precoFinal(float $preco, float $desconto = 0.0, float $frete = 15.0): float
{
    return $preco - $preco * $desconto + $frete;
}

$freteGratis = precoFinal(?, frete: 0.0);
echo $freteGratis(200.0) . "\n";

$blackFriday = precoFinal(?, desconto: 0.3, frete: 0.0);
echo $blackFriday(200.0) . "\n";

// ... deixa todos os argumentos restantes em aberto
$juntarComHifen = implode('-', ...);
echo $juntarComHifen(['a', 'b', 'c']) . "\n";

// Pipe + aplicação parcial: sem arrow functions
$slug = '  Aprendendo PHP Moderno  '
    |> trim(...)
    |> mb_strtolower(...)
    |> str_replace(' ', '-', ?);
echo $slug . "\n";
