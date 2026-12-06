<?php

declare(strict_types=1);

$codigoStatus = 404;

$mensagem = match ($codigoStatus) {
    200 => 'OK',
    301, 302 => 'Redirecionamento',
    404 => 'Página não encontrada',
    500 => 'Erro no servidor',
    default => 'Status desconhecido',
};

echo $mensagem . "\n";

// match com condições: o padrão match (true)
$temperatura = 31;

$sensacao = match (true) {
    $temperatura < 15 => 'Frio',
    $temperatura < 25 => 'Agradável',
    $temperatura < 30 => 'Quente',
    default => 'Muito quente',
};

echo $sensacao . "\n";

// match usa comparação estrita (===)
$valor = '1';

echo match ($valor) {
    1 => "Inteiro 1\n",
    '1' => "Texto '1'\n",
};

// Sem default e sem correspondência, o match lança um erro
try {
    echo match (99) {
        1 => 'um',
        2 => 'dois',
    };
} catch (\UnhandledMatchError $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
