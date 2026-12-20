<?php

declare(strict_types=1);

namespace Exemplos\Texto;

/**
 * Conta as palavras de um texto, ignorando espaços repetidos e tags HTML.
 */
final class ContadorDePalavras
{
    public function contar(string $texto): int
    {
        $palavras = preg_split('/\s+/u', trim(strip_tags($texto)), flags: PREG_SPLIT_NO_EMPTY);

        return count($palavras);
    }
}
