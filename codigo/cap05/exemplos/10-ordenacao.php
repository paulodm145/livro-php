<?php

declare(strict_types=1);

$numeros = [42, 7, 18, 3, 25];

sort($numeros);
echo implode(', ', $numeros) . "\n";

rsort($numeros);
echo implode(', ', $numeros) . "\n";

// Ordenar mantendo as chaves
$notas = ['Ana' => 8.5, 'Bruno' => 6.0, 'Carla' => 9.5];

asort($notas);
print_r($notas);

arsort($notas);
print_r($notas);

ksort($notas);
print_r($notas);

// Textos com acento: a ordem padrão é a dos bytes
$cidades = ['Vitória', 'Afonso Cláudio', 'Ecoporanga', 'Águia Branca'];
sort($cidades);
print_r($cidades);

// Ordem alfabética do português, com a extensão intl
$collator = new Collator('pt_BR');
$collator->sort($cidades);
print_r($cidades);

// usort: você define a regra
$produtos = [
    ['nome' => 'Teclado', 'preco' => 150.0, 'categoria' => 'Periféricos'],
    ['nome' => 'Monitor', 'preco' => 899.9, 'categoria' => 'Monitores'],
    ['nome' => 'Mouse', 'preco' => 79.9, 'categoria' => 'Periféricos'],
    ['nome' => 'Webcam', 'preco' => 249.0, 'categoria' => 'Periféricos'],
];

usort($produtos, fn (array $a, array $b) => $a['preco'] <=> $b['preco']);
echo implode(', ', array_column($produtos, 'nome')) . "\n";

// Dois critérios: categoria (A-Z) e, dentro dela, preço (maior primeiro)
usort($produtos, fn (array $a, array $b) => [$a['categoria'], $b['preco']] <=> [$b['categoria'], $a['preco']]);

foreach ($produtos as $p) {
    echo "{$p['categoria']} - {$p['nome']} - {$p['preco']}\n";
}

// Sem alterar o original: copie antes de ordenar
$original = [3, 1, 2];
$ordenado = $original;
sort($ordenado);
echo implode(',', $original) . ' | ' . implode(',', $ordenado) . "\n";
