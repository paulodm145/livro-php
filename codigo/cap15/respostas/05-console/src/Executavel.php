<?php

declare(strict_types=1);

namespace Console;

interface Executavel
{
    /** @param list<string> $argumentos */
    public function executar(array $argumentos): int;
}
