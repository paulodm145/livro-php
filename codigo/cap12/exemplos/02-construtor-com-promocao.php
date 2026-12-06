<?php

declare(strict_types=1);

// Sem promoção: cada propriedade aparece três vezes
class CategoriaLonga
{
    public string $nome;
    public string $slug;
    public int $ordem;

    public function __construct(string $nome, string $slug, int $ordem = 0)
    {
        $this->nome = $nome;
        $this->slug = $slug;
        $this->ordem = $ordem;
    }
}

// Com promoção (PHP 8.0): o parâmetro com visibilidade já é a propriedade
class Categoria
{
    public function __construct(
        public string $nome,
        public string $slug,
        public int $ordem = 0,
        // new como valor padrão (PHP 8.1): cada objeto ganha a sua própria data
        public DateTimeImmutable $criadaEm = new DateTimeImmutable('2026-12-06 10:00'),
    ) {
    }
}

$longa = new CategoriaLonga('PHP', 'php', 1);
$curta = new Categoria('PHP', 'php', 1);
echo "{$longa->nome} / {$curta->nome} / criada em {$curta->criadaEm->format('d/m/Y')}\n";

// Argumentos nomeados (PHP 8.0): a ordem não importa, e dá para pular os opcionais
$docker = new Categoria(slug: 'docker', nome: 'Docker');
echo "{$docker->nome} (ordem {$docker->ordem})\n";

// Promoção e propriedades comuns podem conviver; o corpo do construtor pode validar
class Tag
{
    public string $slug;

    public function __construct(
        public string $nome,
    ) {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('A tag precisa de um nome.');
        }

        $this->slug = strtolower(str_replace(' ', '-', trim($nome)));
    }
}

$tag = new Tag('PHP 8.6');
echo "Tag {$tag->nome} → {$tag->slug}\n";
