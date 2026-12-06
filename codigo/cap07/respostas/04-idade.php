<?php

declare(strict_types=1);

// Exercício 4: validar a idade com filter_var e um intervalo
function validarIdade(mixed $valor): ?int
{
    $idade = filter_var($valor, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 130],
    ]);

    return $idade === false ? null : $idade;
}

$testes = ['30', ' 42 ', '0', '130', '131', '-1', '25.5', 'abc', '', '1e2'];

foreach ($testes as $teste) {
    $resultado = validarIdade($teste);
    printf("%-8s => %s\n", var_export($teste, true), $resultado === null ? 'inválida' : $resultado);
}
