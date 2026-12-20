<?php

declare(strict_types=1);

namespace Blog\Dominio;

final class Comentario
{
    public function __construct(
        public string $texto,
    ) {
    }
}
