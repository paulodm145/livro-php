<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Um logger PSR-3 que guarda as mensagens em uma lista, para o teste conferir.
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<string> cada item no formato "nivel: mensagem" */
    public private(set) array $registros = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // Troca {chave} pelo valor do contexto, como o PsrLogMessageProcessor do Monolog
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->registros[] = $level . ': ' . strtr((string) $message, $substituicoes);
    }
}
