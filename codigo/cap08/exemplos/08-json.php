<?php

declare(strict_types=1);

$post = [
    'titulo' => 'Novidades do PHP 8.6',
    'tags' => ['php', 'lançamento'],
    'publicado' => true,
    'comentarios' => 3,
    'url' => 'https://meublog.dev/posts/php-86',
];

// Do PHP para JSON
echo json_encode($post) . "\n\n";

// As opções que você vai usar quase sempre
$json = json_encode(
    $post,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
);
echo $json . "\n\n";

// Do JSON para o PHP: true pede arrays associativos em vez de objetos
$dados = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
echo $dados['titulo'] . ' (' . implode(', ', $dados['tags']) . ")\n";
var_dump($dados['publicado'], $dados['comentarios']);

// json_validate() confere a sintaxe sem montar o array (PHP 8.3)
var_dump(json_validate('{"ok": true}'));
var_dump(json_validate('{"ok": true,}'));

// JSON com erro: a exceção diz onde está o problema (posição no PHP 8.6)
try {
    json_decode("{\n  \"titulo\": \"Teste\",\n  \"tags\": [\"php\",]\n}", true, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $erro) {
    echo 'JSON inválido: ' . $erro->getMessage() . "\n";
}
