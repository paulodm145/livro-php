<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

/**
 * Cria um post com as suas tags. Ou tudo é gravado, ou nada é.
 *
 * @param list<string> $tags
 */
function criarPostComTags(PDO $pdo, string $titulo, string $slug, array $tags): int
{
    $pdo->beginTransaction();

    try {
        $post = $pdo->prepare(
            "INSERT INTO posts (autor_id, titulo, slug, conteudo)
             VALUES (1, :titulo, :slug, 'Em breve...')
             RETURNING id"
        );
        $post->execute(['titulo' => $titulo, 'slug' => $slug]);
        $postId = (int) $post->fetchColumn();

        // Busca a tag ou cria uma nova (ON CONFLICT DO SELECT, PostgreSQL 19)
        $tag = $pdo->prepare(
            'INSERT INTO tags (nome, slug) VALUES (:nome, :slug)
             ON CONFLICT (slug) DO SELECT
             RETURNING id'
        );
        $ligar = $pdo->prepare('INSERT INTO post_tag (post_id, tag_id) VALUES (:post, :tag)');

        foreach ($tags as $nome) {
            $tag->execute(['nome' => $nome, 'slug' => $nome]);
            $ligar->execute(['post' => $postId, 'tag' => $tag->fetchColumn()]);
        }

        $pdo->commit();

        return $postId;
    } catch (Throwable $erro) {
        $pdo->rollBack();

        throw $erro;
    }
}

$id = criarPostComTags($pdo, 'Transações com PDO', 'transacoes-com-pdo', ['php', 'postgresql', 'pdo']);
echo "Post $id criado com 3 tags.\n";

// Agora um post com uma tag repetida: a ligação duplicada falha no meio
try {
    criarPostComTags($pdo, 'Post com problema', 'post-com-problema', ['php', 'php']);
} catch (PDOException $erro) {
    echo 'Falhou: ' . $erro->getMessage() . "\n";
}

$existe = $pdo->query("SELECT count(*) FROM posts WHERE slug = 'post-com-problema'")->fetchColumn();
echo "O post com problema ficou no banco? " . ($existe ? 'sim' : 'não, o rollBack desfez tudo') . "\n";

// Limpeza, para os exemplos poderem rodar de novo
$pdo->exec("DELETE FROM posts WHERE slug = 'transacoes-com-pdo'");
$pdo->exec("DELETE FROM tags WHERE slug = 'pdo'");
