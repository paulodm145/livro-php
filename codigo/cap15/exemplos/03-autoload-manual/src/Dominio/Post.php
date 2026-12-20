<?php

declare(strict_types=1);

namespace App\Dominio;

final class Post
{
    public function __construct(
        public string $titulo,
    ) {
    }
}
