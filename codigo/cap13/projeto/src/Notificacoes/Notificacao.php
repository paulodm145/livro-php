<?php

declare(strict_types=1);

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
