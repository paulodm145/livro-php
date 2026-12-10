<?php

declare(strict_types=1);

// Uso: docker compose exec php php cap14/exemplos/05-encadeamento.php
// Precisa do banco do blog (Capítulo 9).

final class FalhaNoBanco extends RuntimeException
{
}

final class SlugJaUsado extends RuntimeException
{
}

function conectar(): PDO
{
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: 'db', getenv('DB_PORT') ?: '5432', getenv('POSTGRES_DB'));

    return new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/**
 * Traduz a exceção do PDO (um detalhe técnico) para exceções que o blog entende,
 * sem perder a original: ela vai no terceiro argumento, $previous.
 */
function criarRascunho(PDO $pdo, int $autorId, string $titulo, string $slug): int
{
    try {
        $comando = $pdo->prepare(
            "INSERT INTO posts (autor_id, titulo, slug, conteudo, status) VALUES (:autor, :titulo, :slug, '...', 'rascunho') RETURNING id",
        );
        $comando->execute(['autor' => $autorId, 'titulo' => $titulo, 'slug' => $slug]);

        return $comando->fetchColumn();
    } catch (PDOException $erro) {
        throw match ($erro->getCode()) {
            '23505' => new SlugJaUsado("O endereço \"$slug\" já existe.", previous: $erro),
            default => new FalhaNoBanco('Não foi possível salvar o post.', previous: $erro),
        };
    }
}

/**
 * Mostra a cadeia de causas de uma exceção.
 */
function explicar(Throwable $erro): void
{
    $nivel = 0;
    do {
        $mensagem = strtok($erro->getMessage(), "\n"); // só a primeira linha
        echo str_repeat('  ', $nivel) . ($nivel > 0 ? 'causa: ' : '') . $erro::class . ": $mensagem\n";
        $nivel++;
    } while ($erro = $erro->getPrevious());
}

$pdo = conectar();
$pdo->beginTransaction(); // tudo será desfeito no final: o banco do blog fica como estava

try {
    // 1. Funciona
    echo 'Rascunho criado com id ' . criarRascunho($pdo, 1, 'Exceções no PHP', 'excecoes-no-php') . "\n\n";

    // 2. Slug repetido: a violação de UNIQUE (23505) vira SlugJaUsado
    try {
        criarRascunho($pdo, 1, 'Exceções no PHP, parte 2', 'excecoes-no-php');
    } catch (SlugJaUsado $erro) {
        explicar($erro);
    }
} finally {
    $pdo->rollBack();
}

// 3. Outro erro qualquer (um autor que não existe) vira FalhaNoBanco
echo "\n";
try {
    criarRascunho($pdo, 999, 'Post sem autor', 'post-sem-autor');
} catch (FalhaNoBanco $erro) {
    explicar($erro);
}
