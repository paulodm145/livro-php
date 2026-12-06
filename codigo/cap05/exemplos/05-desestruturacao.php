<?php

declare(strict_types=1);

// Desestruturando uma lista
$coordenadas = [-20.3155, -40.3128];
[$latitude, $longitude] = $coordenadas;
echo "Lat: $latitude, Long: $longitude\n";

// Pulando posições
[, , $terceiro] = ['ouro', 'prata', 'bronze'];
echo $terceiro . "\n";

// Desestruturando pelas chaves
$pessoa = ['nome' => 'Caio', 'idade' => 34, 'cidade' => 'Vila Velha'];
['nome' => $nome, 'cidade' => $cidade] = $pessoa;
echo "$nome mora em $cidade\n";

// Trocando dois valores sem variável auxiliar
$a = 1;
$b = 2;
[$a, $b] = [$b, $a];
echo "a = $a, b = $b\n";

// Dentro do foreach
$pontos = [[0, 0], [3, 4], [6, 8]];

foreach ($pontos as [$x, $y]) {
    echo "Ponto ($x, $y)\n";
}
