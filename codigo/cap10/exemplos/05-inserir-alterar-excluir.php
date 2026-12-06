<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// INSERT com RETURNING: o id gerado volta no mesmo comando
$inserir = $pdo->prepare(
    'INSERT INTO categorias (nome, slug) VALUES (:nome, :slug) RETURNING id'
);
$inserir->execute(['nome' => 'Segurança', 'slug' => 'seguranca']);
$id = $inserir->fetchColumn();
echo "Categoria criada com id $id\n";

// UPDATE: rowCount() diz quantas linhas foram afetadas
$alterar = $pdo->prepare('UPDATE categorias SET nome = :nome WHERE id = :id');
$alterar->execute(['nome' => 'Segurança web', 'id' => $id]);
echo 'Linhas alteradas: ' . $alterar->rowCount() . "\n";

$alterar->execute(['nome' => 'Não existe', 'id' => 9999]);
echo 'Linhas alteradas (id inexistente): ' . $alterar->rowCount() . "\n";

// DELETE
$excluir = $pdo->prepare('DELETE FROM categorias WHERE id = :id');
$excluir->execute(['id' => $id]);
echo 'Linhas excluídas: ' . $excluir->rowCount() . "\n";
