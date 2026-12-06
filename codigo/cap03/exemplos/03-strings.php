<?php

$linguagem = 'PHP';
$versao = 8.6;

// Aspas simples: o texto é usado exatamente como está
echo 'Aprendendo $linguagem\n';
echo "\n";

// Aspas duplas: variáveis e sequências como \n são interpretadas
echo "Aprendendo $linguagem $versao\n";
echo "Versão entre chaves: {$linguagem}-{$versao}\n";

// Concatenação com o ponto
echo 'Linguagem: ' . $linguagem . "\n";

// Heredoc: texto de várias linhas, com variáveis
$produto = 'Livro de PHP';
$preco = 59.9;
$mensagem = <<<TEXTO
    Produto: $produto
    Preço: R$ $preco
    Obrigado pela compra!
    TEXTO;
echo $mensagem . "\n";

// Nowdoc: várias linhas, sem interpretar variáveis
$exemplo = <<<'CODIGO'
    echo $nome;
    CODIGO;
echo $exemplo . "\n";

// Funções úteis
$frase = '  Olá, mundo  ';
echo strlen('Olá') . "\n";
echo mb_strlen('Olá') . "\n";
echo mb_strtoupper('ação') . "\n";
echo trim($frase) . "|\n";
echo str_replace('mundo', 'PHP', $frase) . "\n";
echo str_contains('Olá, mundo', 'mundo') ? "Contém\n" : "Não contém\n";
