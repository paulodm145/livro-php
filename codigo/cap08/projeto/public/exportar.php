<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/contato.php';
require_once __DIR__ . '/../src/mensagens.php';

const ARQUIVO_MENSAGENS = __DIR__ . '/../storage/mensagens.json';

$nomeDoArquivo = 'mensagens-' . date('Y-m-d') . '.csv';

// Os cabeçalhos dizem ao navegador que a resposta é um arquivo para baixar
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nomeDoArquivo . '"');

$saida = fopen('php://output', 'w');

// O BOM faz o Excel reconhecer o arquivo como UTF-8 e mostrar os acentos
fwrite($saida, "\u{FEFF}");

exportarCsv(lerMensagens(ARQUIVO_MENSAGENS), $saida);

fclose($saida);
