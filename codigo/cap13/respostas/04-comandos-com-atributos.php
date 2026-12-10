<?php

declare(strict_types=1);

// Exercício 4: um mini console. Cada método marcado com #[Comando] vira um comando;
// a ajuda é montada lendo os atributos, sem nenhuma lista escrita à mão.

#[Attribute(Attribute::TARGET_METHOD)]
final readonly class Comando
{
    public function __construct(
        public string $nome,
        public string $descricao,
    ) {
    }
}

final class ComandosDoBlog
{
    #[Comando('posts:contar', 'Mostra quantos posts existem por status')]
    public function contarPosts(): string
    {
        return 'rascunho: 1, publicado: 4';
    }

    #[Comando('cache:limpar', 'Apaga o cache de páginas')]
    public function limparCache(string $pasta = '/tmp/cache'): string
    {
        return "cache de $pasta apagado";
    }

    // Sem atributo: é um método comum, não aparece no console
    public function auxiliar(): void
    {
    }
}

final class Console
{
    /** @var array<string, array{Comando, ReflectionMethod}> */
    private array $comandos = [];

    public function __construct(private object $alvo)
    {
        foreach (new ReflectionObject($alvo)->getMethods(ReflectionMethod::IS_PUBLIC) as $metodo) {
            foreach ($metodo->getAttributes(Comando::class) as $atributo) {
                $comando = $atributo->newInstance();
                $this->comandos[$comando->nome] = [$comando, $metodo];
            }
        }

        ksort($this->comandos);
    }

    /** @param list<string> $argumentos */
    public function executar(array $argumentos): string
    {
        $nome = array_shift($argumentos) ?? 'ajuda';

        if (!isset($this->comandos[$nome])) {
            return $this->ajuda();
        }

        [, $metodo] = $this->comandos[$nome];

        return $metodo->invokeArgs($this->alvo, $argumentos);
    }

    private function ajuda(): string
    {
        $linhas = ['Comandos disponíveis:'];
        foreach ($this->comandos as [$comando]) {
            $linhas[] = '  ' . mb_str_pad($comando->nome, 15) . $comando->descricao;
        }

        return implode("\n", $linhas);
    }
}

$console = new Console(new ComandosDoBlog());

// Em um script de verdade, os argumentos viriam de $argv
foreach ([[], ['posts:contar'], ['cache:limpar', '/var/cache/blog']] as $argumentos) {
    echo '$ php console ' . implode(' ', $argumentos) . "\n" . $console->executar($argumentos) . "\n\n";
}
