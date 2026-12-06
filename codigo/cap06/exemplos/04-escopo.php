<?php

declare(strict_types=1);

$mensagem = 'Sou global';

function tentarLer(): string
{
    // $mensagem não existe aqui dentro
    return isset($mensagem) ? 'Achei' : 'Não achei';
}

echo tentarLer() . "\n";

// O certo: passar como parâmetro
function ler(string $mensagem): string
{
    return "Recebi: $mensagem";
}

echo ler($mensagem) . "\n";

// Variável estática: lembra o valor entre chamadas
function proximoNumero(): int
{
    static $contador = 0;
    $contador++;

    return $contador;
}

echo proximoNumero() . ' ' . proximoNumero() . ' ' . proximoNumero() . "\n";
