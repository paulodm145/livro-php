<?php

declare(strict_types=1);

$entrada = readline('Digite um valor: ');

// Primeiro remove os pontos de milhar, depois troca a vírgula decimal por ponto
$entrada = str_replace('.', '', trim((string) $entrada));
$entrada = str_replace(',', '.', $entrada);

echo is_numeric($entrada)
    ? 'Valor lido: ' . (float) $entrada . PHP_EOL
    : 'Valor inválido.' . PHP_EOL;
