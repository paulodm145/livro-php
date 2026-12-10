<?php

declare(strict_types=1);

/**
 * Uma interface é um contrato: diz QUE métodos existem, não COMO funcionam.
 */
interface Cache
{
    public const int VALIDADE_PADRAO = 3600; // em segundos

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void;

    public function buscar(string $chave): mixed;
}

final class CacheEmMemoria implements Cache, Countable
{
    /** @var array<string, array{valor: mixed, expiraEm: int}> */
    private array $itens = [];

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void
    {
        $this->itens[$chave] = ['valor' => $valor, 'expiraEm' => time() + $segundos];
    }

    public function buscar(string $chave): mixed
    {
        $item = $this->itens[$chave] ?? null;

        return $item !== null && $item['expiraEm'] > time() ? $item['valor'] : null;
    }

    public function count(): int
    {
        return count($this->itens);
    }
}

final class CacheEmArquivo implements Cache
{
    public function __construct(
        private readonly string $pasta,
    ) {
        is_dir($pasta) || mkdir($pasta, recursive: true);
    }

    public function guardar(string $chave, mixed $valor, int $segundos = self::VALIDADE_PADRAO): void
    {
        $conteudo = json_encode(['valor' => $valor, 'expiraEm' => time() + $segundos]);
        file_put_contents($this->caminho($chave), $conteudo);
    }

    public function buscar(string $chave): mixed
    {
        $arquivo = $this->caminho($chave);
        if (!is_file($arquivo)) {
            return null;
        }

        $item = json_decode(file_get_contents($arquivo), true);

        return $item['expiraEm'] > time() ? $item['valor'] : null;
    }

    private function caminho(string $chave): string
    {
        return $this->pasta . '/' . hash('xxh3', $chave) . '.json';
    }
}

/**
 * Esta função depende do CONTRATO, não de uma classe específica.
 * Ela funciona com qualquer cache, inclusive um que ainda não foi escrito.
 */
function postsMaisLidos(Cache $cache): array
{
    $emCache = $cache->buscar('posts-mais-lidos');
    if ($emCache !== null) {
        return ['origem' => 'cache', 'posts' => $emCache];
    }

    $posts = ['Novidades do PHP 8.6', 'Arrays em PHP']; // imagine uma consulta lenta
    $cache->guardar('posts-mais-lidos', $posts, 60);

    return ['origem' => 'banco', 'posts' => $posts];
}

foreach ([new CacheEmMemoria(), new CacheEmArquivo(sys_get_temp_dir() . '/cache-livro-' . getmypid())] as $cache) {
    $primeira = postsMaisLidos($cache);
    $segunda = postsMaisLidos($cache);
    printf("%-15s 1ª vez: %s, 2ª vez: %s\n", $cache::class, $primeira['origem'], $segunda['origem']);
}

$memoria = new CacheEmMemoria();
$memoria->guardar('a', 1);
var_dump($memoria instanceof Cache, $memoria instanceof Countable, count($memoria));
echo 'Validade padrão: ' . Cache::VALIDADE_PADRAO . " s\n";
