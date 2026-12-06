<?php

declare(strict_types=1);

// readonly class (PHP 8.2): todas as propriedades são readonly
final readonly class Periodo
{
    public function __construct(
        public DateTimeImmutable $inicio,
        public DateTimeImmutable $fim,
    ) {
        if ($fim < $inicio) {
            throw new InvalidArgumentException('O fim não pode ser antes do início.');
        }
    }

    public function dias(): int
    {
        return $this->inicio->diff($this->fim)->days;
    }

    // "with-er": devolve um NOVO período, com o fim trocado (clone with, PHP 8.5)
    public function comFim(DateTimeImmutable $fim): self
    {
        return clone($this, ['fim' => $fim]);
    }
}

$novembro = new Periodo(new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-30'));
$quinzena = $novembro->comFim(new DateTimeImmutable('2026-11-15'));

echo "Novembro: {$novembro->dias()} dias\n";
echo "Quinzena: {$quinzena->dias()} dias\n";

try {
    $novembro->fim = new DateTimeImmutable('2026-12-31');
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}

// Propriedade readonly com valor padrão (PHP 8.6)
final readonly class ConfiguracaoDoBlog
{
    public int $postsPorPagina = 10;

    public function __construct(
        public string $nome,
    ) {
    }
}

$config = new ConfiguracaoDoBlog('Blog do Paulo');
echo "{$config->nome}: {$config->postsPorPagina} posts por página\n";
