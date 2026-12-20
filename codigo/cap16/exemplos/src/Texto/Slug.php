<?php

declare(strict_types=1);

namespace Exemplos\Texto;

final class Slug
{
    /**
     * "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
     */
    public static function de(string $texto, int $limite = 80): string
    {
        $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $semAcentos), '-');

        return rtrim(substr($slug, 0, $limite), '-');
    }
}
