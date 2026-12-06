<?php

declare(strict_types=1);

// Exercício 1: validar e formatar CEPs com expressões regulares

/**
 * Devolve o CEP no formato 00000-000, ou null se ele não for válido.
 */
function formatarCep(string $cep): ?string
{
    $algarismos = preg_replace('/\D/', '', $cep);

    if (preg_match('/^(\d{5})(\d{3})$/', $algarismos, $partes) !== 1) {
        return null;
    }

    return "{$partes[1]}-{$partes[2]}";
}

$testes = ['29101-010', '29101010', '29.101-010', ' 29101 010 ', '2910-010', 'abcde-fgh', '291010100'];

foreach ($testes as $cep) {
    $formatado = formatarCep($cep);
    printf("%-14s => %s\n", "'$cep'", $formatado ?? 'inválido');
}
