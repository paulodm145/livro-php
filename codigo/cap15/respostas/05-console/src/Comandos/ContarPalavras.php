<?php

declare(strict_types=1);

namespace Console\Comandos;

use Console\Comando;
use Console\Executavel;

#[Comando('texto:palavras', 'Conta as palavras de um texto')]
final class ContarPalavras implements Executavel
{
    #[\Override]
    public function executar(array $argumentos): int
    {
        $texto = implode(' ', $argumentos);
        echo str_word_count($texto) . " palavra(s)\n";

        return 0;
    }
}
