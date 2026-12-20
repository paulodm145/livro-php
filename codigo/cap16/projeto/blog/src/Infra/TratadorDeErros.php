<?php

declare(strict_types=1);

namespace Blog\Infra;

use ErrorException;
use Psr\Log\LoggerInterface;
use Throwable;

use function Blog\Web\e;

/**
 * O tratamento global de erros do Capítulo 14, agora como classe e com log PSR-3.
 */
final readonly class TratadorDeErros
{
    public function __construct(
        private LoggerInterface $log,
        private bool $desenvolvimento,
    ) {
    }

    public function registrar(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');

        set_error_handler($this->converterEmExcecao(...));
        set_exception_handler($this->tratar(...));
    }

    private function converterEmExcecao(int $nivel, string $mensagem, string $arquivo, int $linha): bool
    {
        if (!(error_reporting() & $nivel)) {
            return false;
        }

        throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
    }

    private function tratar(Throwable $erro): void
    {
        $codigo = strtoupper(bin2hex(random_bytes(4)));

        // A PSR-3 recomenda passar a exceção na chave 'exception' do contexto
        $this->log->error('[{codigo}] {mensagem}', ['codigo' => $codigo, 'mensagem' => $erro->getMessage(), 'exception' => $erro]);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Erro $codigo: {$erro->getMessage()}\n");
            exit(1);
        }

        if (!headers_sent()) {
            http_response_code(500);
        }

        echo $this->pagina($codigo, $this->desenvolvimento ? $erro : null);
    }

    private function pagina(string $codigo, ?Throwable $detalhes): string
    {
        $tecnico = $detalhes === null ? '' : '<section class="detalhes"><h2>Detalhes (só em desenvolvimento)</h2><pre>'
            . e((string) $detalhes) . '</pre></section>';

        return <<<HTML
            <!DOCTYPE html>
            <html lang="pt-BR">
            <head><meta charset="UTF-8"><title>Algo deu errado</title><link rel="stylesheet" href="/estilo.css"></head>
            <body><main class="pagina-de-erro">
                <h1>Ops! Algo deu errado.</h1>
                <p>Se precisar de ajuda, informe o código <code>$codigo</code>.</p>
                $tecnico
            </main></body>
            </html>
            HTML;
    }
}
