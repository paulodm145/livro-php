<?php

declare(strict_types=1);

$frutas = ['maçã', 'banana'];
$verduras = ['alface', 'couve'];

// Espalhando arrays dentro de outro
$feira = [...$frutas, 'tomate', ...$verduras];
print_r($feira);

// Com chaves de texto (desde o PHP 8.1): a última vence
$padrao = ['tema' => 'claro', 'idioma' => 'pt-BR', 'itensPorPagina' => 10];
$escolhas = ['tema' => 'escuro'];

$configuracao = [...$padrao, ...$escolhas];
print_r($configuracao);

// array_merge faz o mesmo
print_r(array_merge($padrao, $escolhas));

// O operador + mantém o valor da esquerda
print_r($escolhas + $padrao);
