<?php

declare(strict_types=1);

$peso = 72.5;
$altura = 1.75;

$imc = $peso / $altura ** 2;

echo 'IMC: ' . number_format($imc, 1, ',', '.') . PHP_EOL;
