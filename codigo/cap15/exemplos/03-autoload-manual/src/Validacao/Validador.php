<?php

declare(strict_types=1);

namespace App\Validacao;

use App\Dominio\Post;

final class Validador
{
    public function tituloValido(Post $post): bool
    {
        return mb_strlen(trim($post->titulo)) >= 3;
    }
}
