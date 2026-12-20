<?php

declare(strict_types=1);

namespace App\Dominio;

use Lib\Texto\Slug;

final class Post
{
    public string $slug;

    public function __construct(
        public string $titulo,
    ) {
        $this->slug = Slug::de($titulo);
    }
}
