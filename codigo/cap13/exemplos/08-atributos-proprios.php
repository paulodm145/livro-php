<?php

declare(strict_types=1);

// 1. Um atributo é uma classe marcada com #[Attribute]
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Rota
{
    public function __construct(
        public string $metodo,
        public string $caminho,
        public ?string $nome = null,
    ) {
    }
}

// 2. Ele é usado como "etiqueta" em métodos, sem mudar o que eles fazem
final class PostController
{
    #[Rota('GET', '/')]
    #[Rota('GET', '/posts', nome: 'posts.lista')]
    public function lista(): string
    {
        return 'Lista de posts';
    }

    #[Rota('GET', '/posts/{slug}', nome: 'posts.ver')]
    public function ver(string $slug): string
    {
        return "Post: $slug";
    }

    #[Rota('POST', '/posts/{slug}/comentarios')]
    public function comentar(string $slug): string
    {
        return "Comentário recebido no post $slug";
    }

    // Sem atributo: não vira rota
    public function auxiliar(): void
    {
    }
}

// 3. Quem dá sentido à etiqueta é o código que a lê, com a Reflection
final class Roteador
{
    /** @var list<array{rota: Rota, padrao: string, acao: array{object, string}}> */
    private array $rotas = [];

    public function registrar(object $controller): void
    {
        foreach (new ReflectionObject($controller)->getMethods() as $metodo) {
            foreach ($metodo->getAttributes(Rota::class) as $atributo) {
                $rota = $atributo->newInstance(); // cria o objeto Rota com os argumentos
                $padrao = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>[a-z0-9-]+)', $rota->caminho) . '$#';
                $this->rotas[] = ['rota' => $rota, 'padrao' => $padrao, 'acao' => [$controller, $metodo->getName()]];
            }
        }
    }

    public function atender(string $metodo, string $caminho): string
    {
        foreach ($this->rotas as ['rota' => $rota, 'padrao' => $padrao, 'acao' => $acao]) {
            if ($rota->metodo === $metodo && preg_match($padrao, $caminho, $partes)) {
                $parametros = array_filter($partes, is_string(...), ARRAY_FILTER_USE_KEY);

                return $acao(...$parametros);
            }
        }

        return '404 Não encontrado';
    }

    public function listar(): void
    {
        foreach ($this->rotas as ['rota' => $r, 'acao' => [, $nomeDoMetodo]]) {
            echo rtrim(sprintf("  %-5s %-28s → %-11s %s", $r->metodo, $r->caminho, $nomeDoMetodo . '()', $r->nome ?? '')) . "\n";
        }
    }
}

$roteador = new Roteador();
$roteador->registrar(new PostController());

echo "Rotas encontradas nos atributos:\n";
$roteador->listar();

echo "\nRequisições:\n";
foreach ([['GET', '/'], ['GET', '/posts/novidades-do-php-86'], ['POST', '/posts/novidades-do-php-86/comentarios'], ['DELETE', '/posts/x']] as [$metodo, $caminho]) {
    echo "  $metodo $caminho → " . $roteador->atender($metodo, $caminho) . "\n";
}
