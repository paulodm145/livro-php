<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Exemplos\Relogio\RelogioFixo;
use Psr\Clock\ClockInterface;

/**
 * Um cupom de desconto com validade. Em vez de perguntar a hora com
 * "new DateTimeImmutable()", a classe recebe um relógio (PSR-20).
 */
final readonly class Cupom
{
    public function __construct(
        public string $codigo,
        public DateTimeImmutable $validoAte,
        private ClockInterface $relogio,
    ) {
    }

    public function estaValido(): bool
    {
        return $this->relogio->now() <= $this->validoAte;
    }

    public function diasRestantes(): int
    {
        return $this->estaValido() ? $this->relogio->now()->diff($this->validoAte)->days : 0;
    }
}

$fimDoAno = new DateTimeImmutable('2026-12-31 23:59:59');

// Com relógios fixos, o resultado não depende do dia em que o exemplo roda
foreach (['2026-12-20 10:00', '2026-12-31 23:00', '2027-01-02 08:00'] as $momento) {
    $cupom = new Cupom('NATAL26', $fimDoAno, new RelogioFixo(new DateTimeImmutable($momento)));
    printf("Em %s: %s, %d dia(s) restante(s)\n", $momento, $cupom->estaValido() ? 'válido' : 'vencido', $cupom->diasRestantes());
}

// O relógio de verdade é só mais uma implementação da mesma interface
$relogioDoSistema = new class implements ClockInterface {
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
};
var_dump($relogioDoSistema->now() instanceof DateTimeImmutable);
