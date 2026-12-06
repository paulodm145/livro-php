<?php

declare(strict_types=1);

// Texto para array
$csv = 'PHP,PostgreSQL,Docker,Nginx';
$tecnologias = explode(',', $csv);
print_r($tecnologias);

// Array para texto
echo implode(' + ', $tecnologias) . "\n";

// Separando palavras
$frase = 'o rato roeu a roupa do rei de roma';
$palavras = explode(' ', $frase);
echo count($palavras) . " palavras\n";

$comR = array_filter($palavras, fn (string $p) => str_starts_with($p, 'r'));
echo implode(', ', $comR) . "\n";

// Tags de um post: limpar, padronizar e remover repetidas
$entrada = ' PHP, docker ,php,  Postgres, Docker ';
$tags = array_unique(array_map(
    fn (string $tag) => mb_strtolower(trim($tag)),
    explode(',', $entrada),
));
echo implode(', ', $tags) . "\n";
