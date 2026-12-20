<?php

declare(strict_types=1);

namespace Blog\Servicos;

use Blog\Dominio\Post;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Publica posts. A hora vem de um relógio (PSR-20) e não de "new DateTimeImmutable()":
 * assim, a demonstração e os testes do Capítulo 16 controlam o tempo.
 */
final readonly class PublicacaoDePosts
{
    public function __construct(
        private ClockInterface $relogio,
        private LoggerInterface $log,
    ) {
    }

    public function publicar(Post $post): void
    {
        $post->publicar($this->relogio->now());
        $this->log->info('Post publicado: {titulo}', ['titulo' => $post->titulo]);
    }
}
