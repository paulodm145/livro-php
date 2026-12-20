<?php

declare(strict_types=1);

// Uma biblioteca de loja virtual que também tem uma classe Comentario (de produto)
final class Comentario
{
    public function __construct(
        public string $produto,
        public int $estrelas,
    ) {
    }
}
