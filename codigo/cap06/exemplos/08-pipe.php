<?php

declare(strict_types=1);

$titulo = '   Aprendendo PHP Moderno   ';

// Sem o pipe: lê-se de dentro para fora
$resultado = mb_strtoupper(trim($titulo));
echo $resultado . "\n";

// Com o pipe (PHP 8.5): lê-se da esquerda para a direita
$resultado = $titulo
    |> trim(...)
    |> mb_strtoupper(...);
echo $resultado . "\n";

// Arrow functions no pipe precisam de parênteses
$tags = ' PHP, docker ,php,  Postgres '
    |> (fn (string $s) => explode(',', $s))
    |> (fn (array $partes) => array_map(trim(...), $partes))
    |> (fn (array $partes) => array_map(mb_strtolower(...), $partes))
    |> array_unique(...);

echo implode(', ', $tags) . "\n";
