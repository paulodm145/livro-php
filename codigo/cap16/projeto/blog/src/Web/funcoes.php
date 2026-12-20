<?php

declare(strict_types=1);

namespace Blog\Web;

// Funções web do Capítulo 7. Como são funções, o composer.json lista este
// arquivo em "autoload.files".

/**
 * Escapa um texto para exibir com segurança dentro do HTML.
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Inicia a sessão com opções seguras.
 */
function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/**
 * Devolve o token CSRF da sessão, criando um na primeira vez.
 */
function tokenCsrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

    return $_SESSION['csrf'];
}

/**
 * Confere se o token enviado pelo formulário é o mesmo da sessão.
 */
function csrfValido(?string $tokenEnviado): bool
{
    return is_string($tokenEnviado)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $tokenEnviado);
}

/**
 * Guarda uma mensagem para ser exibida na próxima página (e só nela).
 */
function definirFlash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/**
 * Lê e apaga a mensagem guardada por definirFlash().
 */
function lerFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/**
 * Redireciona o navegador e encerra o script.
 */
function redirecionar(string $url): never
{
    header('Location: ' . $url, response_code: 303);
    exit;
}
