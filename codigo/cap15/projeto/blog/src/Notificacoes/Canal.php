<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use Attribute;

/**
 * Marca uma classe como canal de notificação.
 * Faz o papel que, antes do PHP 8, seria de uma annotation em comentário: @Canal("email").
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Canal
{
    public function __construct(
        public string $nome,
        public string $descricao,
    ) {
    }
}
