<?php

declare(strict_types=1);

// Uma família de exceções do blog. A mãe abstrata permite capturar
// "qualquer problema do blog" de uma vez; as filhas dizem exatamente o que houve.
abstract class ExcecaoDoBlog extends RuntimeException
{
}

final class PostNaoEncontrado extends ExcecaoDoBlog
{
    // Construtores nomeados (Capítulo 12) deixam o "throw" legível
    // e guardam o dado que causou o problema, para quem capturar
    private function __construct(
        string $mensagem,
        public readonly string|int $procurado,
    ) {
        parent::__construct($mensagem);
    }

    public static function comSlug(string $slug): self
    {
        return new self("Nenhum post com o endereço \"$slug\".", $slug);
    }

    public static function comId(int $id): self
    {
        return new self("Nenhum post com o id $id.", $id);
    }
}

final class SlugJaUsado extends ExcecaoDoBlog
{
    public function __construct(
        public readonly string $slug,
        public readonly string $sugestao,
    ) {
        parent::__construct("O endereço \"$slug\" já está em uso. Que tal \"$sugestao\"?");
    }
}

final class RepositorioDePosts
{
    /** @var array<string, array{id: int, titulo: string}> */
    private array $posts = [
        'novidades-do-php-86' => ['id' => 1, 'titulo' => 'Novidades do PHP 8.6'],
        'arrays-em-php' => ['id' => 2, 'titulo' => 'Arrays em PHP'],
    ];

    public function buscarPorSlug(string $slug): array
    {
        return $this->posts[$slug] ?? throw PostNaoEncontrado::comSlug($slug);
    }

    public function reservarSlug(string $slug): void
    {
        if (isset($this->posts[$slug])) {
            throw new SlugJaUsado($slug, "$slug-2");
        }
    }
}

$repositorio = new RepositorioDePosts();

// 1. Capturando o tipo específico: a página mostra um 404 caprichado
foreach (['arrays-em-php', 'post-que-sumiu'] as $slug) {
    try {
        echo '200 ' . $repositorio->buscarPorSlug($slug)['titulo'] . "\n";
    } catch (PostNaoEncontrado $erro) {
        echo "404 {$erro->getMessage()} (procurado: {$erro->procurado})\n";
    }
}

// 2. A exceção carrega dados úteis para a tela
try {
    $repositorio->reservarSlug('arrays-em-php');
} catch (SlugJaUsado $erro) {
    echo "\nFormulário: {$erro->getMessage()}\n";
    echo "Campo slug preenchido com: {$erro->sugestao}\n";
}

// 3. Capturando a família inteira de uma vez
foreach ([fn () => $repositorio->buscarPorSlug('x'), fn () => $repositorio->reservarSlug('novidades-do-php-86')] as $acao) {
    try {
        $acao();
    } catch (ExcecaoDoBlog $erro) {
        echo "\nProblema do blog (" . $erro::class . ')';
    }
}
echo "\n";
