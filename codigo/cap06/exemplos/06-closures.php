<?php

declare(strict_types=1);

// Função anônima guardada em uma variável
$dobrar = function (int $n): int {
    return $n * 2;
};

echo $dobrar(5) . "\n";

// use: traz uma variável de fora para dentro
$taxa = 0.1;

$comTaxa = function (float $valor) use ($taxa): float {
    return $valor + $valor * $taxa;
};

echo $comTaxa(100.0) . "\n";

// O valor é copiado no momento em que a closure é criada
$taxa = 0.5;
echo $comTaxa(100.0) . "\n";

// Arrow function: captura as variáveis de fora sozinha
$desconto = 0.2;
$comDesconto = fn (float $valor): float => $valor - $valor * $desconto;
echo $comDesconto(100.0) . "\n";

// Função que recebe outra função
function aplicarEmTodos(array $itens, callable $regra): array
{
    $resultado = [];

    foreach ($itens as $item) {
        $resultado[] = $regra($item);
    }

    return $resultado;
}

print_r(aplicarEmTodos([1, 2, 3], $dobrar));

// Função que cria e devolve outra função
function criarMultiplicador(int $fator): Closure
{
    return fn (int $n): int => $n * $fator;
}

$triplicar = criarMultiplicador(3);
$decuplicar = criarMultiplicador(10);
echo $triplicar(7) . ' ' . $decuplicar(7) . "\n";
