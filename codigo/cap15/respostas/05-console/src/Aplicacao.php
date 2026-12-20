<?php

declare(strict_types=1);

namespace Console;

use Composer\Autoload\ClassLoader;
use LogicException;
use ReflectionClass;

/**
 * Descobre os comandos sem nenhuma lista escrita à mão: percorre o mapa de classes
 * que o Composer gera com "optimize-autoloader" e lê o atributo #[Comando] de cada uma.
 */
final class Aplicacao
{
    /** @var array<string, array{Comando, class-string<Executavel>}> */
    private array $comandos = [];

    public function __construct(ClassLoader $carregador, string $namespace = 'Console\\Comandos\\')
    {
        $classes = array_filter(
            array_keys($carregador->getClassMap()),
            fn (string $classe): bool => str_starts_with($classe, $namespace),
        );

        if ($classes === []) {
            throw new LogicException('Nenhuma classe no mapa. Rode "composer dump-autoload -o".');
        }

        foreach ($classes as $classe) {
            $reflexao = new ReflectionClass($classe);
            $atributo = $reflexao->getAttributes(Comando::class)[0] ?? null;

            if ($atributo !== null && $reflexao->implementsInterface(Executavel::class)) {
                $comando = $atributo->newInstance();
                $this->comandos[$comando->nome] = [$comando, $classe];
            }
        }

        ksort($this->comandos);
    }

    /** @param list<string> $argv */
    public function rodar(array $argv): int
    {
        $nome = $argv[1] ?? null;

        if ($nome === null || !isset($this->comandos[$nome])) {
            echo "Uso: bin/console <comando> [argumentos]\n\nComandos:\n";
            foreach ($this->comandos as [$comando]) {
                echo '  ' . str_pad($comando->nome, 16) . $comando->descricao . "\n";
            }

            return $nome === null ? 0 : 1;
        }

        [, $classe] = $this->comandos[$nome];

        return new $classe()->executar(array_slice($argv, 2));
    }
}
