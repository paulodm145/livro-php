<?php

declare(strict_types=1);

abstract class Notificador
{
    abstract public function enviar(string $mensagem): void;
}

final class NotificadorPorEmail extends Notificador
{
    public function enviar(string $mensagem): void
    {
        echo "E-mail: $mensagem\n";
    }

    // #[\Override] (PHP 8.3): "este método substitui um da classe-mãe".
    // Um erro de digitação no nome agora é pego na hora, em vez de virar
    // um método novo que ninguém chama.
    #[\Override]
    public function enivar(string $mensagem): void
    {
        echo "E-mail (com erro de digitação): $mensagem\n";
    }
}

(new NotificadorPorEmail())->enviar('Olá');
