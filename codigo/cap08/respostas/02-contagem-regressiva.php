<?php

declare(strict_types=1);

// Exercício 2: quantos dias faltam para uma data digitada
// Uso: php 02-contagem-regressiva.php 25/12/2026

/**
 * Converte "dd/mm/aaaa" em data, recusando datas impossíveis como 31/02.
 */
function lerData(string $texto): ?DateTimeImmutable
{
    $data = DateTimeImmutable::createFromFormat('!d/m/Y', $texto);
    $erros = DateTimeImmutable::getLastErrors();

    if ($data === false || ($erros !== false && $erros['warning_count'] > 0)) {
        return null;
    }

    return $data;
}

$texto = $argv[1] ?? (string) readline('Data (dd/mm/aaaa): ');
$data = lerData(trim($texto));

if ($data === null) {
    echo "Data inválida. Use o formato dd/mm/aaaa.\n";
    exit(1);
}

$hoje = new DateTimeImmutable('today');
$diferenca = $hoje->diff($data);

echo match (true) {
    $diferenca->days === 0 => "É hoje!\n",
    $diferenca->invert === 1 => "Essa data já passou há {$diferenca->days} dia(s).\n",
    default => "Faltam {$diferenca->days} dia(s) para {$data->format('d/m/Y')}.\n",
};
