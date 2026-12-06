<?php

declare(strict_types=1);

// Exercício 4: ler um CSV de vendas e gerar um resumo em JSON

$csv = <<<CSV
    data;produto;quantidade;preco
    01/12/2026;Teclado;2;349.90
    01/12/2026;Mouse;5;89.90
    02/12/2026;Teclado;1;349.90
    03/12/2026;Monitor;1;2199.99
    03/12/2026;Mouse;3;89.90
    CSV;

$arquivo = fopen('php://memory', 'w+');
fwrite($arquivo, $csv);
rewind($arquivo);

$cabecalho = fgetcsv($arquivo, separator: ';', escape: '');
$porProduto = [];

while (($linha = fgetcsv($arquivo, separator: ';', escape: '')) !== false) {
    $venda = array_combine($cabecalho, $linha);
    $produto = $venda['produto'];
    $total = (int) $venda['quantidade'] * (float) $venda['preco'];

    $porProduto[$produto] ??= ['quantidade' => 0, 'total' => 0.0];
    $porProduto[$produto]['quantidade'] += (int) $venda['quantidade'];
    $porProduto[$produto]['total'] = round($porProduto[$produto]['total'] + $total, 2);
}

fclose($arquivo);

$resumo = [
    'geradoEm' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
    'produtos' => $porProduto,
    'totalGeral' => round(array_sum(array_column($porProduto, 'total')), 2),
];

echo json_encode($resumo, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
