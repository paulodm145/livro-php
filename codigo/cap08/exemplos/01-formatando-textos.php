<?php

declare(strict_types=1);

// sprintf() monta um texto a partir de um modelo com marcadores
$produto = 'Teclado';
$preco = 149.9;
$estoque = 7;

echo sprintf('%s custa R$ %.2f e há %d no estoque.', $produto, $preco, $estoque) . "\n";

// printf() faz o mesmo, mas já escreve na saída
printf("%05d\n", 42);            // completa com zeros: 00042
printf("%-10s|\n", 'PHP');       // alinha à esquerda em 10 posições
printf("%10s|\n", 'PHP');        // alinha à direita
printf("%.1f%%\n", 87.456);      // %% escreve o próprio sinal de porcentagem

// number_format() formata números no padrão brasileiro
echo number_format(1234567.891, 2, ',', '.') . "\n";  // 1.234.567,89

// Completar textos: str_pad() conta bytes, mb_str_pad() conta caracteres
echo str_pad('ação', 8, '.') . "|\n";     // ação..|
echo mb_str_pad('ação', 8, '.') . "|\n";  // ação....|

// Uma pequena tabela alinhada
$itens = ['Café' => 18.5, 'Pão de queijo' => 7.25, 'Suco' => 9.0];

foreach ($itens as $nome => $valor) {
    echo mb_str_pad($nome, 15, '.') . mb_str_pad(number_format($valor, 2, ',', '.'), 8, ' ', STR_PAD_LEFT) . "\n";
}

// Outras funções úteis
echo mb_ucfirst('árvore') . "\n";                 // Árvore
echo mb_trim('  espaços  ') . "|\n";              // espaços|
echo ucwords('maria da silva') . "\n";            // Maria Da Silva
echo wordwrap('O PHP é uma linguagem feita para a web.', 15, "\n", true) . "\n";
echo str_repeat('=-', 10) . "\n";
