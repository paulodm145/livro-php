<?php

declare(strict_types=1);

namespace Blog\Testes\Dubles;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Logger PSR-3 que guarda cada registro em uma lista, para os testes conferirem.
 * Promessa do Capítulo 15: com PSR-3, trocar o Monolog por ele não muda nada no código do blog.
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<array{nivel: string, mensagem: string, contexto: array<string, mixed>}> */
    public private(set) array $registros = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->registros[] = [
            'nivel' => (string) $level,
            'mensagem' => strtr((string) $message, $substituicoes),
            'contexto' => $context,
        ];
    }

    /**
     * @return list<string> só as mensagens, no formato "nivel: texto"
     */
    public function mensagens(): array
    {
        return array_map(fn (array $r): string => "{$r['nivel']}: {$r['mensagem']}", $this->registros);
    }
}
