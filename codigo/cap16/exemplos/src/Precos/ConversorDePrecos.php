<?php

declare(strict_types=1);

namespace Exemplos\Precos;

use DomainException;

final readonly class ConversorDePrecos
{
    public function __construct(private Cotacoes $cotacoes)
    {
    }

    /**
     * Converte um preço em centavos de real para centavos de outra moeda.
     * Devolve null quando a cotação não está disponível: a tela mostra só o preço em reais.
     */
    public function converter(int $centavosEmReais, string $moeda): ?int
    {
        try {
            $cotacao = $this->cotacoes->emReais($moeda);
        } catch (CotacaoIndisponivel) {
            return null;
        }

        if ($cotacao <= 0) {
            throw new DomainException("Cotação inválida para $moeda: $cotacao.");
        }

        return (int) round($centavosEmReais / $cotacao);
    }
}
