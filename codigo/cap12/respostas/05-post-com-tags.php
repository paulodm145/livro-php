<?php

declare(strict_types=1);

// Exercício 5: tags no Post. Para não repetir a classe inteira, a resposta
// mostra só o que muda, em uma classe com o mesmo comportamento das tags.
// No projeto, copie a propriedade e os três métodos para dentro de Post.

require_once __DIR__ . '/../projeto/src/utilitarios.php';

final class TagsDoPost
{
    public const int MAXIMO = 5;

    /** @var array<string, string> slug => nome, em ordem de inclusão */
    public private(set) array $tags = [];

    public function adicionarTag(string $nome): void
    {
        $nome = trim($nome);
        $slug = gerarSlug($nome);

        if ($slug === '') {
            throw new InvalidArgumentException('A tag precisa de um nome.');
        }

        if (isset($this->tags[$slug])) {
            return; // já existe: nada a fazer
        }

        if (count($this->tags) >= self::MAXIMO) {
            throw new LogicException('Um post pode ter no máximo ' . self::MAXIMO . ' tags.');
        }

        $this->tags[$slug] = $nome;
    }

    public function removerTag(string $nome): void
    {
        unset($this->tags[gerarSlug($nome)]);
    }

    public function temTag(string $nome): bool
    {
        return isset($this->tags[gerarSlug($nome)]);
    }
}

$post = new TagsDoPost();
foreach (['PHP', 'php', 'PHP 8.6', 'Orientação a Objetos', 'iniciantes', 'boas práticas'] as $tag) {
    $post->adicionarTag($tag);
}

print_r($post->tags);
var_dump($post->temTag('Php 8.6'));

$post->removerTag('iniciantes');
try {
    $post->adicionarTag('Docker');
    $post->adicionarTag('PostgreSQL');
} catch (LogicException $erro) {
    echo $erro->getMessage() . "\n";
}
echo implode(', ', $post->tags) . "\n";
