<?php

declare(strict_types=1);

function formatarTelefone(string $telefone): string
{
    $numeros = preg_replace('/\D/', '', $telefone);

    return match (strlen($numeros)) {
        11 => sprintf('(%s) %s-%s', substr($numeros, 0, 2), substr($numeros, 2, 5), substr($numeros, 7)),
        10 => sprintf('(%s) %s-%s', substr($numeros, 0, 2), substr($numeros, 2, 4), substr($numeros, 6)),
        default => $telefone,
    };
}

echo formatarTelefone('27999998888') . "\n";
echo formatarTelefone('2733334444') . "\n";
echo formatarTelefone('27 9 9999-8888') . "\n";
echo formatarTelefone('123') . "\n";
