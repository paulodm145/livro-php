<?php

declare(strict_types=1);

// Exercício 4: um logger PSR-3 que grava uma linha JSON por registro (o formato que
// ferramentas de monitoramento costumam ler). Usa o psr/log instalado no exemplo 04-composer.
// Uso: docker compose exec php php cap15/respostas/04-logger-json.php

require __DIR__ . '/../exemplos/04-composer/vendor/autoload.php';

use Psr\Clock\ClockInterface;
use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

final class LoggerJson extends AbstractLogger
{
    private const array NIVEIS = [
        LogLevel::EMERGENCY, LogLevel::ALERT, LogLevel::CRITICAL, LogLevel::ERROR,
        LogLevel::WARNING, LogLevel::NOTICE, LogLevel::INFO, LogLevel::DEBUG,
    ];

    /** @param resource $destino */
    public function __construct(
        private $destino,
        private ClockInterface $relogio,
    ) {
    }

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // A PSR-3 manda lançar esta exceção para níveis desconhecidos
        if (!in_array($level, self::NIVEIS, true)) {
            throw new InvalidArgumentException("Nível de log desconhecido: $level");
        }

        $registro = [
            'quando' => $this->relogio->now()->format(DATE_ATOM),
            'nivel' => $level,
            'mensagem' => strtr((string) $message, $this->substituicoes($context)),
        ];

        // A chave "exception" tem significado especial na PSR-3
        if (($context['exception'] ?? null) instanceof Throwable) {
            $registro['excecao'] = $context['exception']::class . ': ' . $context['exception']->getMessage();
            unset($context['exception']);
        }

        if ($context !== []) {
            $registro['contexto'] = $context;
        }

        fwrite($this->destino, json_encode($registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    }

    /** @return array<string, string> */
    private function substituicoes(array $contexto): array
    {
        $trocas = [];
        foreach ($contexto as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $trocas['{' . $chave . '}'] = (string) $valor;
            }
        }

        return $trocas;
    }
}

$relogio = new class implements ClockInterface {
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('2026-12-20 10:15:00', new DateTimeZone('America/Sao_Paulo'));
    }
};

function registrarVisita(LoggerInterface $log, string $slug): void
{
    $log->info('Visita em /{slug}', ['slug' => $slug, 'navegador' => 'Firefox']);
}

$log = new LoggerJson(STDOUT, $relogio);
registrarVisita($log, 'namespaces-no-php');
$log->error('Falha ao enviar e-mail', ['exception' => new RuntimeException('SMTP fora do ar')]);

try {
    $log->log('importante', 'nível inventado');
} catch (InvalidArgumentException $erro) {
    echo $erro->getMessage() . "\n";
}
