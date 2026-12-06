<?php

declare(strict_types=1);

$peso = 72.5;
$altura = 1.75;
$imc = $peso / $altura ** 2;

if ($imc < 18.5) {
    $classificacao = 'Abaixo do peso';
} elseif ($imc < 25) {
    $classificacao = 'Peso normal';
} elseif ($imc < 30) {
    $classificacao = 'Sobrepeso';
} else {
    $classificacao = 'Obesidade';
}

echo 'IMC ' . number_format($imc, 1, ',', '.') . ": $classificacao\n";
