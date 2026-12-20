<?php

declare(strict_types=1);

// O "Comentario" do blog (Capítulo 13)
final class Comentario
{
    public function __construct(
        public string $texto,
    ) {
    }
}
