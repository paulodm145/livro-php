<?php

declare(strict_types=1);

// O DSN diz qual driver usar e onde está o banco
$dsn = 'pgsql:host=db;port=5432;dbname=livro';

try {
    $pdo = new PDO($dsn, 'livro', 'livro123');
    echo "Conectado!\n";
    echo $pdo->query('SELECT version()')->fetchColumn() . "\n";
} catch (PDOException $erro) {
    echo 'Falha na conexão: ' . $erro->getMessage() . "\n";
}

// Senha errada: a conexão lança uma PDOException
try {
    new PDO($dsn, 'livro', 'senha-errada');
} catch (PDOException $erro) {
    echo "\nCom a senha errada:\n" . $erro->getMessage() . "\n";
}

// Na prática, os dados vêm do ambiente, e não do código (veja conexao.php)
require_once __DIR__ . '/conexao.php';

$pdo = conectar();
echo "\nConectado ao banco '" . getenv('POSTGRES_DB') . "' pelo .env\n";

// PDO::connect() devolve uma classe específica do driver (PHP 8.4)
$pg = PDO::connect($dsn, 'livro', 'livro123');
echo 'Classe da conexão: ' . $pg::class . "\n";
