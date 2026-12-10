<?php

declare(strict_types=1);

// Lista os posts do banco do blog (Capítulo 9), agora com o status como enum.
// Uso: docker compose exec php php cap13/projeto/bin/listar-posts.php

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/carregar.php';

$pdo = conectar();

$posts = array_map(
    Post::reconstituir(...), // PostStatus::from() converte a coluna status
    $pdo->query('SELECT * FROM posts ORDER BY publicado_em DESC NULLS LAST')->fetchAll(),
);

// Agrupa por status usando o próprio enum
foreach (PostStatus::cases() as $status) {
    $doStatus = array_filter($posts, fn (Post $post): bool => $post->status === $status);
    echo ucfirst($status->rotulo()) . ' (' . count($doStatus) . "):\n";

    foreach ($doStatus as $post) {
        echo "  - {$post->titulo}\n";
    }
}

// Consultas com o valor do enum: sempre com parâmetro
$consulta = $pdo->prepare('SELECT count(*) FROM posts WHERE status = :status');
$consulta->execute(['status' => PostStatus::Publicado->value]);
echo "\nPublicados, segundo o banco: {$consulta->fetchColumn()}\n";
