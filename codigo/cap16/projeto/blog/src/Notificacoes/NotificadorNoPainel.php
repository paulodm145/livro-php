<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use Countable;
use Iterator;
use IteratorAggregate;

/**
 * Guarda os avisos para o sininho do painel administrativo.
 * (No blog final eles vão para uma tabela; por enquanto, ficam na memória.)
 *
 * @implements IteratorAggregate<int, Notificacao>
 */
#[Canal('painel', 'Aviso no painel administrativo')]
final class NotificadorNoPainel implements Notificador, Countable, IteratorAggregate
{
    /** @var list<Notificacao> */
    private array $avisos = [];

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->avisos[] = $notificacao;
    }

    #[\Override]
    public function count(): int
    {
        return count($this->avisos);
    }

    #[\Override]
    public function getIterator(): Iterator
    {
        yield from $this->avisos;
    }
}
