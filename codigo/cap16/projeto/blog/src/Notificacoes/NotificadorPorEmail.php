<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use InvalidArgumentException;

#[Canal('email', 'E-mail para o autor do post')]
final class NotificadorPorEmail implements Notificador
{
    /** @var list<string> as mensagens "enviadas" (aqui o envio é simulado) */
    public private(set) array $caixaDeSaida = [];

    public function __construct(
        #[Configuracao('email.remetente')] private string $remetente,
        #[Configuracao('email.senha_smtp')] #[\SensitiveParameter] private string $senhaSmtp,
    ) {
        if (filter_var($remetente, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("Remetente inválido: $remetente");
        }
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        // Envio simulado. No blog final (Parte 6), aqui entra uma biblioteca de SMTP.
        $this->caixaDeSaida[] = <<<MENSAGEM
            De: {$this->remetente}
            Para: {$notificacao->destinatario}
            Assunto: {$notificacao->assunto}

            {$notificacao->mensagem}
            Responder: {$notificacao->link}
            MENSAGEM;
    }

    public function __debugInfo(): array
    {
        return ['remetente' => $this->remetente, 'senhaSmtp' => '***', 'enviadas' => count($this->caixaDeSaida)];
    }
}
