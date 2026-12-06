<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Imagine que $slug veio da URL: /post.php?slug=...
// Um visitante mal-intencionado digitou isto:
$slug = "x' OR '1'='1";

// ERRADO: o texto do usuário vira parte do comando SQL
$sql = "SELECT titulo, status FROM posts WHERE status = 'publicado' AND slug = '$slug'";
echo "SQL montado:\n$sql\n\n";

echo "Resultado (vazou o rascunho!):\n";
foreach ($pdo->query($sql) as $post) {
    echo "  {$post['titulo']} ({$post['status']})\n";
}

// CERTO: o comando e os dados viajam separados
$consulta = $pdo->prepare("SELECT titulo, status FROM posts WHERE status = 'publicado' AND slug = :slug");
$consulta->execute(['slug' => $slug]);

echo "\nCom prepared statement:\n";
var_dump($consulta->fetchAll());

// E com um slug de verdade, funciona normalmente
$consulta->execute(['slug' => 'novidades-do-php-86']);
echo $consulta->fetch()['titulo'] . "\n";
