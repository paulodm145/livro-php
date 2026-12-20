<?php

declare(strict_types=1);

namespace Blog\Dominio;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Um comentário recém-enviado por um leitor. Imutável: readonly class (PHP 8.2).
 */
final readonly class Comentario
{
    public function __construct(
        public int $postId,
        public string $autor,
        public string $texto,
        public DateTimeImmutable $recebidoEm,
    ) {
        if (trim($autor) === '' || trim($texto) === '') {
            throw new InvalidArgumentException('Comentário sem autor ou sem texto.');
        }
    }
}
