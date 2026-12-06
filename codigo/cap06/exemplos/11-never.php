<?php

declare(strict_types=1);

// never (PHP 8.1): a função nunca termina normalmente
function encerrarComErro(string $mensagem): never
{
    fwrite(STDERR, "Erro: $mensagem\n");
    exit(1);
}

$arquivo = 'config.ini';

if (!file_exists($arquivo)) {
    encerrarComErro("o arquivo $arquivo não existe.");
}

echo "Esta linha não é executada.\n";
