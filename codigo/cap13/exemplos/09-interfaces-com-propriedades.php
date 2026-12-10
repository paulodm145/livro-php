<?php

declare(strict_types=1);

// PHP 8.4: interfaces podem exigir PROPRIEDADES, dizendo se elas precisam
// poder ser lidas ({ get; }), escritas ({ set; }) ou as duas coisas
interface Publicavel
{
    public string $titulo { get; }
    public string $url { get; }
    public ?DateTimeImmutable $publicadoEm { get; }
}

interface TemAutor
{
    public string $autor { get; }
}

// Cada classe cumpre o contrato do seu jeito: propriedade comum,
// readonly, private(set) ou virtual (hook get)
final class Post implements Publicavel, TemAutor
{
    public private(set) ?DateTimeImmutable $publicadoEm = null;

    public string $url {
        get => '/posts/' . $this->slug;
    }

    public function __construct(
        public readonly string $titulo,
        public readonly string $autor,
        private readonly string $slug,
    ) {
    }

    public function publicar(DateTimeImmutable $agora): void
    {
        $this->publicadoEm = $agora;
    }
}

final readonly class Pagina implements Publicavel
{
    public string $url;
    public ?DateTimeImmutable $publicadoEm;

    public function __construct(
        public string $titulo,
    ) {
        $this->url = '/' . strtolower($titulo);
        $this->publicadoEm = new DateTimeImmutable('2026-01-15');
    }
}

// Classes abstratas também podem ter propriedades abstratas
abstract class Midia implements Publicavel
{
    abstract public string $tipo { get; }

    public ?DateTimeImmutable $publicadoEm = null;

    public string $url {
        get => "/midias/{$this->tipo}/" . rawurlencode($this->titulo);
    }

    public function __construct(
        public readonly string $titulo,
    ) {
    }
}

final class Video extends Midia
{
    public string $tipo {
        get => 'video';
    }
}

/** @param list<Publicavel> $itens */
function mapaDoSite(array $itens): void
{
    foreach ($itens as $item) {
        $data = $item->publicadoEm?->format('d/m/Y') ?? 'não publicado';
        $autor = $item instanceof TemAutor ? " por {$item->autor}" : '';
        echo "  {$item->url} — {$item->titulo}{$autor} ($data)\n";
    }
}

$post = new Post('Novidades do PHP 8.6', 'Maria', 'novidades-do-php-86');
$post->publicar(new DateTimeImmutable('2026-11-20'));

mapaDoSite([$post, new Pagina('Sobre'), new Video('Instalando o Docker')]);
