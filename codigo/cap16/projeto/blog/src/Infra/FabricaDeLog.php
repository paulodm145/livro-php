<?php

declare(strict_types=1);

namespace Blog\Infra;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * O único lugar do blog que sabe que o log é feito com o Monolog.
 * O resto do código recebe um LoggerInterface (PSR-3).
 */
final class FabricaDeLog
{
    /**
     * O relógio (PSR-20) é opcional: com ele, a hora do log segue o relógio do blog.
     */
    public static function criar(string $arquivo, bool $desenvolvimento, ?ClockInterface $relogio = null): LoggerInterface
    {
        $destino = new StreamHandler($arquivo, $desenvolvimento ? Level::Debug : Level::Info);
        $destino->setFormatter(new LineFormatter("[%datetime%] %level_name%: %message% %context%\n", 'Y-m-d H:i:s', ignoreEmptyContextAndExtra: true));

        // O processador troca {marcadores} pelos valores do contexto e tira do contexto o que já foi usado
        return new Logger('blog', [$destino], [new PsrLogMessageProcessor(removeUsedContextFields: true)], $relogio?->now()->getTimezone(), $relogio);
    }
}
