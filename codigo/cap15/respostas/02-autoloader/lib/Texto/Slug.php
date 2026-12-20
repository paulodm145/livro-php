<?php

declare(strict_types=1);

namespace Lib\Texto;

final class Slug
{
    public static function de(string $texto): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $texto))), '-');
    }
}
