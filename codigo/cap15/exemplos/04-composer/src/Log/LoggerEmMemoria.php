<?php

declare(strict_types=1);

namespace Exemplos\Log;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Um logger PSR-3 mínimo, que só guarda as mensagens. Útil em testes.
 * AbstractLogger (do pacote psr/log) cria debug(), info(), error()... a partir de log().
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<string> */
    public private(set) array $linhas = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // Troca os marcadores {chave} pelos valores do contexto, como pede a PSR-3
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->linhas[] = strtoupper((string) $level) . ': ' . strtr((string) $message, $substituicoes);
    }
}
