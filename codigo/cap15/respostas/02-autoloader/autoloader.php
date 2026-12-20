<?php

declare(strict_types=1);

// Exercício 2: um autoloader PSR-4 com vários prefixos, cada um com uma ou mais pastas,
// parecido com o que o Composer gera em vendor/composer/autoload_psr4.php.

final class AutoloaderPsr4
{
    /** @var array<string, list<string>> prefixo => pastas */
    private array $prefixos = [];

    public function adicionar(string $prefixo, string ...$pastas): void
    {
        $prefixo = trim($prefixo, '\\') . '\\';
        foreach ($pastas as $pasta) {
            $this->prefixos[$prefixo][] = rtrim($pasta, '/') . '/';
        }

        // Prefixos mais longos primeiro: App\Dominio\ deve ganhar de App\
        uksort($this->prefixos, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    }

    public function registrar(): void
    {
        spl_autoload_register($this->carregar(...));
    }

    public function carregar(string $classe): void
    {
        foreach ($this->prefixos as $prefixo => $pastas) {
            if (!str_starts_with($classe, $prefixo)) {
                continue;
            }

            $relativo = str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
            foreach ($pastas as $pasta) {
                if (is_file($pasta . $relativo)) {
                    require $pasta . $relativo;

                    return;
                }
            }
        }
    }
}

$autoloader = new AutoloaderPsr4();
$autoloader->adicionar('App', __DIR__ . '/app');
$autoloader->adicionar('Lib', __DIR__ . '/lib', __DIR__ . '/lib-extra'); // a segunda pasta nem existe: tudo bem
$autoloader->registrar();

$post = new App\Dominio\Post('Ação e Reação no PHP');
echo "{$post->titulo} → /{$post->slug}\n";
var_dump(class_exists(Lib\Texto\Slug::class, autoload: false)); // já carregada pelo uso acima
var_dump(class_exists('Lib\Texto\Inexistente'));
