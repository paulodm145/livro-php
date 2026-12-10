<?php

declare(strict_types=1);

/**
 * O contrato de todo canal de notificação.
 */
interface Notificador
{
    /**
     * @throws FalhaAoNotificar quando o canal não consegue entregar
     */
    public function enviar(Notificacao $notificacao): void;
}
