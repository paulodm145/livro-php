<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Exemplos\Log\LoggerEmMemoria;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Esta função depende só da INTERFACE da PSR-3. Ela não sabe (nem precisa saber)
 * qual biblioteca de log está do outro lado.
 */
function importarPosts(array $titulos, LoggerInterface $log): int
{
    $importados = 0;
    foreach ($titulos as $titulo) {
        if (trim($titulo) === '') {
            $log->warning('Linha sem título ignorada');
            continue;
        }

        $importados++;
        $log->info('Importado: {titulo}', ['titulo' => $titulo]);
    }

    return $importados;
}

$titulos = ['Namespaces', '', 'Composer'];

echo "1. Com o Monolog:\n";
$monolog = new Logger('importacao', [new StreamHandler('php://stdout')], [new PsrLogMessageProcessor()]);
importarPosts($titulos, $monolog);

echo "\n2. Com o nosso logger em memória:\n";
$memoria = new LoggerEmMemoria();
importarPosts($titulos, $memoria);
echo '   ' . implode("\n   ", $memoria->linhas) . "\n";

echo "\n3. Com o NullLogger (do pacote psr/log), que descarta tudo:\n";
echo '   importados: ' . importarPosts($titulos, new NullLogger()) . "\n";
