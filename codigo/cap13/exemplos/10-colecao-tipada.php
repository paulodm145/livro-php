<?php

declare(strict_types=1);

final readonly class Post
{
    public function __construct(
        public string $titulo,
        public string $categoria,
        public int $visitas,
    ) {
    }
}

/**
 * Uma coleção que só aceita posts e se comporta como um array:
 * foreach (IteratorAggregate), count() (Countable) e [] (ArrayAccess).
 *
 * @implements IteratorAggregate<int, Post>
 * @implements ArrayAccess<int, Post>
 */
final class ColecaoDePosts implements IteratorAggregate, Countable, ArrayAccess
{
    /** @var list<Post> */
    private array $posts;

    public function __construct(Post ...$posts)
    {
        $this->posts = $posts; // o tipo do parâmetro variádico garante: só Post
    }

    // Métodos que devolvem NOVAS coleções podem ser encadeados
    public function filtrar(callable $criterio): self
    {
        return new self(...array_filter($this->posts, $criterio));
    }

    public function ordenarPor(callable $chave, SortDirection $direcao = SortDirection::Descending): self
    {
        $posts = $this->posts;
        usort($posts, fn (Post $a, Post $b): int => $direcao === SortDirection::Ascending
            ? $chave($a) <=> $chave($b)
            : $chave($b) <=> $chave($a));

        return new self(...$posts);
    }

    public function primeiros(int $quantidade): self
    {
        return new self(...array_slice($this->posts, 0, $quantidade));
    }

    /** @return array<string, self> */
    public function agruparPor(callable $chave): array
    {
        $grupos = [];
        foreach ($this->posts as $post) {
            $grupos[$chave($post)][] = $post;
        }

        return array_map(fn (array $posts): self => new self(...$posts), $grupos);
    }

    public function somar(callable $valor): int
    {
        return array_sum(array_map($valor, $this->posts));
    }

    // IteratorAggregate: um gerador (yield) entrega os posts um a um
    public function getIterator(): Generator
    {
        yield from $this->posts;
    }

    public function count(): int
    {
        return count($this->posts);
    }

    public function offsetExists(mixed $indice): bool
    {
        return isset($this->posts[$indice]);
    }

    public function offsetGet(mixed $indice): Post
    {
        return $this->posts[$indice] ?? throw new OutOfRangeException("Não há post na posição $indice.");
    }

    public function offsetSet(mixed $indice, mixed $valor): never
    {
        throw new LogicException('A coleção é imutável: use os métodos que devolvem uma nova coleção.');
    }

    public function offsetUnset(mixed $indice): never
    {
        throw new LogicException('A coleção é imutável.');
    }
}

$posts = new ColecaoDePosts(
    new Post('Novidades do PHP 8.6', 'PHP', 1520),
    new Post('Arrays em PHP', 'PHP', 870),
    new Post('Docker para iniciantes', 'Docker', 980),
    new Post('Índices no PostgreSQL', 'Banco de dados', 410),
    new Post('Enums na prática', 'PHP', 1105),
);

$visitas = fn (Post $p): int => $p->visitas;

echo "Top 3 de PHP:\n";
$top = $posts
    ->filtrar(fn (Post $p): bool => $p->categoria === 'PHP')
    ->ordenarPor($visitas)
    ->primeiros(3);
foreach ($top as $posicao => $post) {
    echo '  ' . ($posicao + 1) . ". {$post->titulo} ({$post->visitas})\n";
}

echo "\nVisitas por categoria:\n";
foreach ($posts->agruparPor(fn (Post $p) => $p->categoria) as $categoria => $grupo) {
    echo "  $categoria: " . count($grupo) . " post(s), {$grupo->somar($visitas)} visitas\n";
}

echo "\nO primeiro: {$posts[0]->titulo}\n";
try {
    $posts[] = new Post('Intruso', 'PHP', 0);
} catch (LogicException $erro) {
    echo "Erro: {$erro->getMessage()}\n";
}
try {
    new ColecaoDePosts(new Post('Ok', 'PHP', 1), 'não sou um post');
} catch (TypeError $erro) {
    echo 'Erro de tipo: só aceita Post' . "\n";
}
