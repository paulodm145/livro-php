<?php

declare(strict_types=1);

$turmaA = ['Ana', 'Bruno', 'Carla', 'Diego'];
$turmaB = ['Carla', 'Eduardo', 'Ana', 'Fábio'];

// Quem está nas duas turmas
print_r(array_values(array_intersect($turmaA, $turmaB)));

// Quem está só na turma A
print_r(array_values(array_diff($turmaA, $turmaB)));

// Todos, sem repetição
print_r(array_values(array_unique([...$turmaA, ...$turmaB])));

// Juntando chaves e valores
$campos = ['nome', 'email', 'cidade'];
$valores = ['Gabi', 'gabi@exemplo.com', 'Cariacica'];
print_r(array_combine($campos, $valores));

// Invertendo chaves e valores
print_r(array_flip(['a' => 1, 'b' => 2]));

// Gerando arrays
print_r(range(1, 5));
print_r(range('a', 'e'));
print_r(range(0, 100, 25));
print_r(array_fill(0, 3, 'vazio'));

// Fatiando
$letras = range('a', 'h');
print_r(array_slice($letras, 2, 3));
print_r(array_chunk($letras, 3));
