<?php

declare(strict_types=1);

$arquivo = __DIR__ . '/saida/produtos.csv';

if (!is_dir(dirname($arquivo))) {
    mkdir(dirname($arquivo), 0775, recursive: true);
}

$produtos = [
    ['Teclado mecânico', 349.90, 12],
    ['Mouse "gamer"', 189.00, 30],
    ['Monitor 27; 4K', 2199.99, 4],
];

// Gravando: fputcsv() cuida das aspas e dos separadores dentro dos textos
$saida = fopen($arquivo, 'w');
fputcsv($saida, ['produto', 'preco', 'estoque'], separator: ';', escape: '');

foreach ($produtos as $produto) {
    fputcsv($saida, $produto, separator: ';', escape: '');
}

fclose($saida);

echo file_get_contents($arquivo) . "\n";

// Lendo: fgetcsv() devolve cada linha como um array
$entrada = fopen($arquivo, 'r');
$cabecalho = fgetcsv($entrada, separator: ';', escape: '');

while (($linha = fgetcsv($entrada, separator: ';', escape: '')) !== false) {
    $registro = array_combine($cabecalho, $linha);
    echo mb_str_pad($registro['produto'], 18)
        . 'R$ ' . mb_str_pad(number_format((float) $registro['preco'], 2, ',', '.'), 9, ' ', STR_PAD_LEFT)
        . "  ({$registro['estoque']} un.)\n";
}

fclose($entrada);
