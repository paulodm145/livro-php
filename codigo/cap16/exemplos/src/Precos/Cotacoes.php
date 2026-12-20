<?php

declare(strict_types=1);

namespace Exemplos\Precos;

/**
 * De onde vêm as cotações. A implementação de verdade consultaria uma API na internet.
 */
interface Cotacoes
{
    /**
     * Quantos reais vale 1 unidade da moeda (por exemplo, 'USD' => 5.12).
     *
     * @throws CotacaoIndisponivel
     */
    public function emReais(string $moeda): float;
}
