<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use Psr\Log\LoggerInterface;

/**
 * Decorator: envolve outro Notificador e registra cada envio.
 * No Capítulo 13, o registro vinha de um trait; agora ele depende da interface
 * LoggerInterface (PSR-3), e qualquer biblioteca de log compatível serve.
 */
final readonly class NotificadorComLog implements Notificador
{
    public function __construct(
        private Notificador $original,
        private LoggerInterface $log,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->original->enviar($notificacao);

        // Marcadores {assim} são trocados pelos valores do contexto (regra da PSR-3)
        $this->log->info('Notificação enviada para {destinatario}: {assunto}', [
            'destinatario' => $notificacao->destinatario,
            'assunto' => $notificacao->assunto,
        ]);
    }
}
