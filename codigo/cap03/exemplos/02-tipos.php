<?php

$inteiro = 42;
$decimal = 3.14;
$texto = 'PHP';
$logico = false;
$nada = null;

var_dump($inteiro, $decimal, $texto, $logico, $nada);

echo gettype($decimal) . "\n";
echo get_debug_type($decimal) . "\n";

// Inteiros em outras bases e com separador de milhar
$milhao = 1_000_000;
$hexadecimal = 0xFF;
$binario = 0b1010;
var_dump($milhao, $hexadecimal, $binario);

// O cuidado com números decimais
var_dump(0.1 + 0.2 == 0.3);
var_dump(round(0.1 + 0.2, 2) == 0.3);
