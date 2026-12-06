<?php

declare(strict_types=1);

// Definindo uma função
function saudar(string $nome): string
{
    return "Olá, $nome!";
}

// Chamando a função
echo saudar('Ana') . "\n";
echo saudar('Bruno') . "\n";

// Uma função que não devolve nada
function mostrarLinha(int $tamanho): void
{
    echo str_repeat('-', $tamanho) . "\n";
}

mostrarLinha(20);

// O return encerra a função na hora
function ehPar(int $numero): bool
{
    if ($numero % 2 === 0) {
        return true;
    }

    return false;
}

var_dump(ehPar(4), ehPar(7));
