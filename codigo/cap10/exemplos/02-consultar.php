<?php

declare(strict_types=1);

// Usa o banco do blog criado no Capítulo 9
require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// query() executa um SQL sem parâmetros e devolve um PDOStatement
$consulta = $pdo->query("SELECT id, titulo, status FROM posts ORDER BY id");

// fetch() lê uma linha por vez; devolve false quando acabam as linhas
while (($post = $consulta->fetch()) !== false) {
    echo '#' . $post['id'] . ' ' . mb_str_pad($post['titulo'], 34) . $post['status'] . "\n";
}

// fetchAll() lê todas as linhas de uma vez, em um array
$categorias = $pdo->query('SELECT nome, slug FROM categorias ORDER BY nome')->fetchAll();
echo "\nCategorias: " . implode(', ', array_column($categorias, 'nome')) . "\n";

// fetchColumn() lê só o primeiro valor da primeira linha
$total = $pdo->query("SELECT count(*) FROM posts WHERE status = 'publicado'")->fetchColumn();
echo "Posts publicados: $total\n";

// FETCH_KEY_PAIR monta um array chave => valor com as duas colunas
$tags = $pdo->query('SELECT id, nome FROM tags ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
print_r($tags);

// Os tipos do PostgreSQL chegam como tipos do PHP
$linha = $pdo->query('SELECT id, aprovado, criado_em FROM comentarios LIMIT 1')->fetch();
var_dump($linha);
