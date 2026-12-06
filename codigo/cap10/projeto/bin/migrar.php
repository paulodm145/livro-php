<?php

declare(strict_types=1);

// Aplica, em ordem, os arquivos de migracoes/ que ainda não rodaram.
// Uso: docker compose exec php php cap10/projeto/bin/migrar.php

require_once __DIR__ . '/../src/conexao.php';

$pdo = conectar();

// 1. A tabela que guarda quais migrações já foram executadas
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migracoes (
        nome         varchar(200) PRIMARY KEY,
        executada_em timestamptz NOT NULL DEFAULT now()
    )'
);

// 2. O que já rodou e o que existe na pasta
$executadas = $pdo->query('SELECT nome FROM migracoes')->fetchAll(PDO::FETCH_COLUMN);
$arquivos = glob(__DIR__ . '/../migracoes/*.sql');
sort($arquivos); // 001, 002, 003...

$pendentes = array_filter(
    $arquivos,
    fn (string $arquivo): bool => !in_array(basename($arquivo), $executadas, true),
);

if ($pendentes === []) {
    echo "Nada a fazer: o banco já está atualizado.\n";
    exit(0);
}

// 3. Cada migração roda na sua própria transação
$registrar = $pdo->prepare('INSERT INTO migracoes (nome) VALUES (:nome)');

foreach ($pendentes as $arquivo) {
    $nome = basename($arquivo);
    $pdo->beginTransaction();

    try {
        $pdo->exec(file_get_contents($arquivo));
        $registrar->execute(['nome' => $nome]);
        $pdo->commit();
        echo "✔ $nome\n";
    } catch (PDOException $erro) {
        $pdo->rollBack();
        fwrite(STDERR, "✘ $nome\n  {$erro->getMessage()}\n");
        exit(1);
    }
}

echo count($pendentes) . " migração(ões) aplicada(s).\n";
