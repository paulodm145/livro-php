<?php

declare(strict_types=1);

// Exercício 3: registrar acessos em um arquivo de log e mostrar os últimos

const ARQUIVO_LOG = __DIR__ . '/saida/acessos.log';

function registrarAcesso(string $pagina, string $ip): void
{
    if (!is_dir(dirname(ARQUIVO_LOG))) {
        mkdir(dirname(ARQUIVO_LOG), 0775, recursive: true);
    }

    $linha = sprintf("%s %s %s\n", (new DateTimeImmutable())->format(DATE_ATOM), $ip, $pagina);
    file_put_contents(ARQUIVO_LOG, $linha, FILE_APPEND | LOCK_EX);
}

/**
 * @return list<string>
 */
function ultimosAcessos(int $quantidade): array
{
    if (!is_file(ARQUIVO_LOG)) {
        return [];
    }

    $linhas = file(ARQUIVO_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    return array_slice($linhas, -$quantidade);
}

// Simulando alguns acessos
$paginas = ['/', '/contato', '/posts/php-86', '/sobre', '/', '/posts/docker', '/contato'];

foreach ($paginas as $indice => $pagina) {
    registrarAcesso($pagina, '192.168.0.' . ($indice + 10));
}

echo "Últimos 5 acessos:\n";

foreach (ultimosAcessos(5) as $acesso) {
    echo "  $acesso\n";
}
