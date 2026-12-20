<?php

declare(strict_types=1);

namespace Blog\Testes\Dubles;

use Blog\Notificacoes\FalhaAoNotificar;
use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;

/**
 * Um canal que sempre falha, para testar o que acontece quando um envio dá errado.
 */
final class NotificadorQueFalha implements Notificador
{
    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        throw new FalhaAoNotificar('servidor fora do ar');
    }
}
