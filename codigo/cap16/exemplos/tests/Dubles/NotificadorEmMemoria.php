<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use Exemplos\Leitores\Notificador;

/**
 * Um dublê escrito à mão (um "fake"): guarda as mensagens em vez de enviá-las.
 */
final class NotificadorEmMemoria implements Notificador
{
    /** @var list<array{para: string, assunto: string, texto: string}> */
    public private(set) array $enviadas = [];

    #[\Override]
    public function enviar(string $para, string $assunto, string $texto): void
    {
        $this->enviadas[] = ['para' => $para, 'assunto' => $assunto, 'texto' => $texto];
    }
}
