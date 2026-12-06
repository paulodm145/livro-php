<?php

declare(strict_types=1);

// Carrega os usuários e os posts do banco do blog (Capítulo 9) como objetos.
// Uso: docker compose exec php php cap12/projeto/bin/carregar-do-banco.php

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/Usuario.php';
require_once __DIR__ . '/../src/Post.php';

$pdo = conectar();

// Cada linha vira um objeto; array_map com um callable de primeira classe (Capítulo 6)
$usuarios = array_map(
    Usuario::reconstituir(...),
    $pdo->query('SELECT id, nome, email, papel, senha_hash FROM usuarios ORDER BY id')->fetchAll(),
);
$autores = array_column(array_map(fn (Usuario $u) => [$u->id, $u], $usuarios), 1, 0);

$posts = array_map(
    Post::reconstituir(...),
    $pdo->query('SELECT * FROM posts ORDER BY publicado_em DESC NULLS LAST')->fetchAll(),
);

foreach ($posts as $post) {
    $situacao = $post->estaPublicado ? $post->publicadoEm->format('d/m/Y') : 'rascunho';
    printf(
        "%-10s %s, por %s (%d min)\n",
        $situacao,
        $post->titulo,
        $autores[$post->autorId]->nome,
        $post->minutosDeLeitura,
    );
}

$publicados = array_filter($posts, fn (Post $post): bool => $post->estaPublicado);
echo "\n" . count($publicados) . ' de ' . count($posts) . " posts publicados.\n";
