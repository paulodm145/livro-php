<?php

declare(strict_types=1);

// Array indexado: as chaves são 0, 1, 2...
$cores = ['vermelho', 'verde', 'azul'];

echo $cores[0] . "\n";
echo $cores[2] . "\n";
echo count($cores) . "\n";

// Array associativo: você escolhe as chaves
$livro = [
    'titulo' => 'PHP Moderno',
    'paginas' => 420,
    'disponivel' => true,
];

echo $livro['titulo'] . "\n";

// Visualizando arrays
print_r($cores);
var_dump($livro);
