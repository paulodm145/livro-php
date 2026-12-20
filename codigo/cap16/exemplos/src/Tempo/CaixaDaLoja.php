<?php

declare(strict_types=1);

namespace Exemplos\Tempo;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Aplica cupons de desconto. Depende de um relógio (PSR-20) e de um logger (PSR-3):
 * no teste, os dois são trocados por versões que nós controlamos.
 */
final class CaixaDaLoja
{
    /** @var array<string, Cupom> */
    private array $cupons = [];

    public function __construct(
        private readonly ClockInterface $relogio,
        private readonly LoggerInterface $log,
    ) {
    }

    public function cadastrar(Cupom $cupom): void
    {
        $this->cupons[strtoupper($cupom->codigo)] = $cupom;
    }

    /**
     * Devolve o total com desconto, em centavos. Cupom desconhecido ou vencido não muda o total.
     */
    public function aplicar(string $codigo, int $totalEmCentavos): int
    {
        $cupom = $this->cupons[strtoupper($codigo)] ?? null;

        if ($cupom === null) {
            $this->log->notice('Cupom desconhecido: {codigo}', ['codigo' => $codigo]);

            return $totalEmCentavos;
        }

        if ($this->relogio->now() > $cupom->validoAte) {
            $this->log->warning('Cupom vencido: {codigo}', ['codigo' => $cupom->codigo]);

            return $totalEmCentavos;
        }

        $this->log->info('Cupom aplicado: {codigo}', ['codigo' => $cupom->codigo]);

        return (int) round($totalEmCentavos * (100 - $cupom->porcentagem) / 100);
    }
}
