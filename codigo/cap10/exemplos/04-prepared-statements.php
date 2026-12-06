<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Marcadores com nome (:nome) e os valores em um array
$consulta = $pdo->prepare(
    'SELECT titulo FROM posts WHERE autor_id = :autor AND status = :status ORDER BY publicado_em'
);
$consulta->execute(['autor' => 1, 'status' => 'publicado']);
echo implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// O mesmo comando preparado pode ser executado várias vezes
$consulta->execute(['autor' => 2, 'status' => 'publicado']);
echo implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Marcadores de posição (?), na ordem dos valores
$consulta = $pdo->prepare('SELECT nome FROM tags WHERE slug = ? OR slug = ?');
$consulta->execute(['php', 'docker']);
echo implode(', ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// bindValue() informa o tipo, útil para LIMIT e OFFSET
$porPagina = 2;
$pagina = 2;
$consulta = $pdo->prepare(
    "SELECT titulo FROM posts WHERE status = 'publicado' ORDER BY publicado_em DESC LIMIT :limite OFFSET :pular"
);
$consulta->bindValue('limite', $porPagina, PDO::PARAM_INT);
$consulta->bindValue('pular', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
$consulta->execute();
echo "Página $pagina: " . implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Busca com LIKE: o % vai no valor, nunca no SQL montado à mão
$busca = 'php';
$consulta = $pdo->prepare("SELECT titulo FROM posts WHERE titulo ILIKE :busca AND status = 'publicado'");
$consulta->execute(['busca' => '%' . $busca . '%']);
echo 'Busca: ' . implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Uma lista de valores (IN): um marcador para cada item
$ids = [1, 3, 4];
$marcadores = implode(', ', array_fill(0, count($ids), '?'));
$consulta = $pdo->prepare("SELECT id, titulo FROM posts WHERE id IN ($marcadores) ORDER BY id");
$consulta->execute($ids);
echo "IN ($marcadores): " . implode(' | ', $consulta->fetchAll(PDO::FETCH_KEY_PAIR)) . "\n";

// Mais simples no PostgreSQL: um único parâmetro do tipo array
$consulta = $pdo->prepare('SELECT count(*) FROM posts WHERE id = ANY(:ids::bigint[])');
$consulta->execute(['ids' => '{' . implode(',', $ids) . '}']);
echo 'ANY: ' . $consulta->fetchColumn() . " posts\n";
