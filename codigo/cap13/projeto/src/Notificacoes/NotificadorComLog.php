<?php

declare(strict_types=1);

/**
 * Decorator: envolve outro Notificador e registra cada envio, sem mudar o original.
 */
final class NotificadorComLog implements Notificador
{
    use RegistraEmLog;

    public function __construct(
        private Notificador $original,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->original->enviar($notificacao);
        $this->registrar("Enviado para {$notificacao->destinatario}: {$notificacao->assunto}", $notificacao->criadaEm);
    }
}
