<?php

declare(strict_types=1);

$pasta = __DIR__ . '/saida';
$arquivo = $pasta . '/diario.txt';

// Cria a pasta, se ainda não existir
if (!is_dir($pasta)) {
    mkdir($pasta, 0775, recursive: true);
}

// file_put_contents(): grava um texto inteiro (substitui o conteúdo)
file_put_contents($arquivo, "Diário de estudos\n");

// FILE_APPEND acrescenta no fim; LOCK_EX trava o arquivo durante a escrita
file_put_contents($arquivo, date('d/m/Y') . ": estudei arquivos\n", FILE_APPEND | LOCK_EX);
file_put_contents($arquivo, date('d/m/Y') . ": estudei JSON\n", FILE_APPEND | LOCK_EX);

// file_get_contents(): lê o arquivo inteiro para uma string
echo file_get_contents($arquivo);

// file(): lê o arquivo como um array de linhas
$linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
echo 'O arquivo tem ' . count($linhas) . " linhas.\n";

// Informações sobre o arquivo
echo 'Existe? ' . (file_exists($arquivo) ? 'sim' : 'não') . "\n";
echo 'Tamanho: ' . filesize($arquivo) . " bytes\n";
echo 'Modificado em: ' . date('d/m/Y H:i', filemtime($arquivo)) . "\n";

// Para arquivos grandes, leia linha por linha com fopen() e fgets()
$recurso = fopen($arquivo, 'r');
$numero = 0;

while (($linha = fgets($recurso)) !== false) {
    $numero++;
    echo "$numero: " . rtrim($linha) . "\n";
}

fclose($recurso);

// Listando arquivos de uma pasta
print_r(glob($pasta . '/*.txt'));

// Apagando
unlink($arquivo);
echo 'Depois de unlink(): ' . (file_exists($arquivo) ? 'existe' : 'não existe') . "\n";
