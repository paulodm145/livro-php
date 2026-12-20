<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use InvalidArgumentException;

#[Canal('webhook', 'POST em JSON para um endereço (Slack, Discord, outro sistema)')]
final class NotificadorPorWebhook implements Notificador
{
    /** @var list<array{url: string, cabecalhos: list<string>, corpo: string}> */
    public private(set) array $requisicoes = [];

    public function __construct(
        #[Configuracao('webhook.url')] private string $url,
        #[Configuracao('webhook.token')] #[\SensitiveParameter] private string $token,
    ) {
        if (!str_starts_with($url, 'https://')) {
            throw new InvalidArgumentException('O webhook precisa de um endereço https://');
        }
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $corpo = json_encode([
            'evento' => 'comentario.recebido',
            'texto' => "{$notificacao->assunto}: {$notificacao->mensagem}",
            'link' => $notificacao->link,
            'quando' => $notificacao->criadaEm->format(DATE_ATOM),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        // O envio real, com uma requisição HTTP, aparece no Capítulo 22.
        // Aqui guardamos a requisição que seria feita.
        $this->requisicoes[] = [
            'url' => $this->url,
            'cabecalhos' => ['Content-Type: application/json', "Authorization: Bearer {$this->token}"],
            'corpo' => $corpo,
        ];
    }
}
