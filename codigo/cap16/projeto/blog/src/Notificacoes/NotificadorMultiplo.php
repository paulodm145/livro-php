<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

/**
 * Composite: vários canais vistos como um só Notificador.
 * Se um canal falhar, os outros ainda recebem a notificação.
 */
final class NotificadorMultiplo implements Notificador
{
    /** @var list<Notificador> */
    private array $canais;

    /** @var list<string> */
    public private(set) array $falhas = [];

    public function __construct(Notificador ...$canais)
    {
        $this->canais = $canais;
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        foreach ($this->canais as $canal) {
            try {
                $canal->enviar($notificacao);
            } catch (FalhaAoNotificar $erro) {
                $this->falhas[] = get_debug_type($canal) . ': ' . $erro->getMessage();
            }
        }
    }
}
