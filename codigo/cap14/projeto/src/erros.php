<?php

declare(strict_types=1);

/**
 * Liga o tratamento de erros do blog. Chame no início de cada página.
 *
 * Em desenvolvimento, a página de erro mostra os detalhes.
 * Em produção, mostra só uma mensagem e um código; os detalhes vão para o log.
 */
function configurarTratamentoDeErros(bool $desenvolvimento, string $arquivoDeLog): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', '0');      // nunca despeje erros crus na página
    ini_set('log_errors', '1');
    ini_set('error_log', $arquivoDeLog);

    // Avisos e notices viram ErrorException: nenhum problema passa em silêncio
    set_error_handler(function (int $nivel, string $mensagem, string $arquivo, int $linha): bool {
        if (!(error_reporting() & $nivel)) {
            return false;
        }

        throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
    });

    // A última rede: exceção que ninguém capturou
    set_exception_handler(function (Throwable $erro) use ($desenvolvimento): void {
        $codigo = strtoupper(bin2hex(random_bytes(4)));
        error_log("[$codigo] $erro"); // (string) de uma exceção inclui a pilha de chamadas

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Erro $codigo: {$erro->getMessage()}\n");
            exit(1);
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo paginaDeErro($codigo, $desenvolvimento ? $erro : null);
    });
}

function paginaDeErro(string $codigo, ?Throwable $detalhes = null): string
{
    $tecnico = '';

    if ($detalhes !== null) {
        $causas = [];
        for ($atual = $detalhes; $atual !== null; $atual = $atual->getPrevious()) {
            $causas[] = '<li><strong>' . e($atual::class) . '</strong>: ' . e($atual->getMessage())
                . '<br><small>' . e(basename($atual->getFile())) . ', linha ' . $atual->getLine() . '</small></li>';
        }

        $tecnico = '<section class="detalhes"><h2>Detalhes (só em desenvolvimento)</h2><ol>' . implode('', $causas) . '</ol>'
            . '<pre>' . e($detalhes->getTraceAsString()) . '</pre></section>';
    }

    return <<<HTML
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head><meta charset="UTF-8"><title>Algo deu errado</title><link rel="stylesheet" href="/estilo.css"></head>
        <body>
            <main class="pagina-de-erro">
                <h1>Ops! Algo deu errado.</h1>
                <p>Não foi culpa sua. O problema foi registrado e vamos verificar.</p>
                <p>Se precisar de ajuda, informe o código <code>$codigo</code>.</p>
                <p><a href="/">Voltar para o início</a></p>
                $tecnico
            </main>
        </body>
        </html>
        HTML;
}
