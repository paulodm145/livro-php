<?php

declare(strict_types=1);

namespace Console\Comandos;

use Console\Comando;
use Console\Executavel;

#[Comando('saudar', 'Diz olá para alguém')]
final class Saudar implements Executavel
{
    #[\Override]
    public function executar(array $argumentos): int
    {
        echo 'Olá, ' . ($argumentos[0] ?? 'mundo') . "!\n";

        return 0;
    }
}
