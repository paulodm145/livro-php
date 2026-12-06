<?php

declare(strict_types=1);

$produtos = [
    ['nome' => 'Teclado', 'categoria' => 'Periféricos'],
    ['nome' => 'Monitor', 'categoria' => 'Monitores'],
    ['nome' => 'Mouse', 'categoria' => 'Periféricos'],
    ['nome' => 'Webcam', 'categoria' => 'Periféricos'],
    ['nome' => 'Monitor curvo', 'categoria' => 'Monitores'],
];

$grupos = [];

foreach ($produtos as $produto) {
    $grupos[$produto['categoria']][] = $produto['nome'];
}

ksort($grupos);

foreach ($grupos as $categoria => $nomes) {
    echo "$categoria (" . count($nomes) . '): ' . implode(', ', $nomes) . "\n";
}
