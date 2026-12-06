<?php

declare(strict_types=1);

// Exercício 4: importa contatos de um CSV em uma única transação.
// E-mails que já existem são ignorados; qualquer outro erro desfaz tudo.
// Uso: php cap10/respostas/04-importar-csv.php cap10/respostas/04-contatos.csv

require_once __DIR__ . '/../projeto/src/conexao.php';

$arquivo = $argv[1] ?? __DIR__ . '/04-contatos.csv';
$csv = fopen($arquivo, 'r') ?: exit("Não consegui abrir $arquivo.\n");
$opcoes = ['separator' => ';', 'enclosure' => '"', 'escape' => ''];

$cabecalho = fgetcsv($csv, ...$opcoes);

$pdo = conectar();
$inserir = $pdo->prepare(
    'INSERT INTO contatos (nome, email, telefone, empresa)
     VALUES (:nome, :email, :telefone, :empresa)
     ON CONFLICT (email) DO NOTHING'
);

$inseridos = 0;
$ignorados = 0;
$pdo->beginTransaction();

try {
    while (($linha = fgetcsv($csv, ...$opcoes)) !== false) {
        $dados = array_combine($cabecalho, $linha);
        $dados = array_map(fn (string $valor): ?string => trim($valor) === '' ? null : trim($valor), $dados);

        $inserir->execute($dados);

        // rowCount() é 0 quando o ON CONFLICT ignorou a linha
        $inserir->rowCount() === 1 ? $inseridos++ : $ignorados++;
    }

    $pdo->commit();
    echo "Importação concluída: $inseridos inserido(s), $ignorados ignorado(s) (e-mail repetido).\n";
} catch (Throwable $erro) {
    $pdo->rollBack();
    echo "Nada foi importado. Erro: {$erro->getMessage()}\n";
    exit(1);
} finally {
    fclose($csv);
}
