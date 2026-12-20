<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use Attribute;

/**
 * Marca um parâmetro do construtor com a chave de configuração que o preenche.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class Configuracao
{
    public function __construct(
        public string $chave,
    ) {
    }
}
