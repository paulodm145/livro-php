<?php

declare(strict_types=1);

// Valor padrão
function calcularPrecoFinal(float $preco, float $desconto = 0.0, float $frete = 15.0): float
{
    return $preco - $preco * $desconto + $frete;
}

echo calcularPrecoFinal(100.0) . "\n";
echo calcularPrecoFinal(100.0, 0.1) . "\n";

// Argumentos nomeados (PHP 8.0): pule o desconto e informe só o frete
echo calcularPrecoFinal(100.0, frete: 0.0) . "\n";
echo calcularPrecoFinal(frete: 0.0, preco: 100.0, desconto: 0.2) . "\n";

// Tipo que aceita null
function apresentar(string $nome, ?string $apelido = null): string
{
    return $apelido === null ? $nome : "$nome ($apelido)";
}

echo apresentar('Carlos') . "\n";
echo apresentar('Carlos', 'Cadu') . "\n";

// Union types (PHP 8.0): aceita int ou float
function dobrar(int|float $numero): int|float
{
    return $numero * 2;
}

var_dump(dobrar(4), dobrar(2.5));

// Com strict_types, tipos errados geram erro
try {
    echo dobrar('3');
} catch (TypeError $erro) {
    echo 'TypeError: ' . $erro->getMessage() . "\n";
}
