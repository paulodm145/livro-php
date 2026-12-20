<?php

declare(strict_types=1);

namespace Exemplos\Leitores;

interface Notificador
{
    public function enviar(string $para, string $assunto, string $texto): void;
}
