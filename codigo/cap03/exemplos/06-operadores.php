<?php

$a = 17;
$b = 5;

// Aritméticos
echo $a + $b . "\n";
echo $a - $b . "\n";
echo $a * $b . "\n";
echo $a / $b . "\n";
echo intdiv($a, $b) . "\n";
echo $a % $b . "\n";
echo $a ** 2 . "\n";

// Atribuição combinada
$total = 100;
$total += 50;
$total -= 20;
$total *= 2;
echo $total . "\n";

$texto = 'PHP';
$texto .= ' 8.6';
echo $texto . "\n";

// Incremento e decremento
$contador = 0;
$contador++;
$contador++;
$contador--;
echo $contador . "\n";

// Lógicos
$temIngresso = true;
$maiorDeIdade = false;
var_dump($temIngresso && $maiorDeIdade);
var_dump($temIngresso || $maiorDeIdade);
var_dump(!$maiorDeIdade);

// Ternário e coalescência nula
$idade = 20;
echo ($idade >= 18 ? 'Adulto' : 'Menor') . "\n";

$apelido = null;
echo ($apelido ?? 'Sem apelido') . "\n";

$config = null;
$config ??= 'padrão';
echo $config . "\n";

// Limitando um valor a um intervalo: novidade do PHP 8.6
echo clamp(150, 0, 100) . "\n";
echo clamp(-10, 0, 100) . "\n";
echo clamp(42, 0, 100) . "\n";
