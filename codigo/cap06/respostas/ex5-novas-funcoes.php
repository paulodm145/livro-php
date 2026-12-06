<?php

declare(strict_types=1);

require_once __DIR__ . '/../projeto/src/utilitarios.php';

/**
 * Devolve as iniciais de um nome: "Paulo Roberto Bolsanello" vira "PRB".
 */
function iniciais(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome), flags: PREG_SPLIT_NO_EMPTY);
    $letras = array_map(fn (string $parte) => mb_strtoupper(mb_substr($parte, 0, 1)), $partes);

    return implode('', $letras);
}

/**
 * Escolhe entre singular e plural conforme a quantidade.
 */
function pluralizar(int $quantidade, string $singular, string $plural): string
{
    return $quantidade . ' ' . ($quantidade === 1 ? $singular : $plural);
}

echo iniciais('Paulo Roberto Bolsanello') . "\n";
echo iniciais('  ana   clara ') . "\n";
echo pluralizar(1, 'comentário', 'comentários') . "\n";
echo pluralizar(5, 'comentário', 'comentários') . "\n";
echo pluralizar(tempoDeLeitura(str_repeat('a ', 300)), 'minuto', 'minutos') . " de leitura\n";
