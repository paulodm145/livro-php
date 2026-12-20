<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use DateTimeImmutable;

final readonly class Notificacao
{
    public function __construct(
        public string $destinatario,
        public string $assunto,
        public string $mensagem,
        public string $link,
        public DateTimeImmutable $criadaEm,
    ) {
    }
}
