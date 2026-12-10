<?php

declare(strict_types=1);

// ANTES: um switch que cresce a cada regra nova
function descontoComSwitch(string $tipo, int $totalEmCentavos): int
{
    switch ($tipo) {
        case 'cupom10':
            return intdiv($totalEmCentavos, 10);
        case 'frete':
            return $totalEmCentavos >= 200_00 ? 25_00 : 0;
        default:
            return 0;
    }
}

// DEPOIS: cada regra é uma classe; a lista de regras pode crescer sem mexer em nada
interface RegraDeDesconto
{
    public function descricao(): string;

    public function calcular(int $totalEmCentavos): int;
}

final readonly class CupomPercentual implements RegraDeDesconto
{
    public function __construct(
        private string $codigo,
        private int $percentual,
    ) {
    }

    public function descricao(): string
    {
        return "Cupom {$this->codigo} ({$this->percentual}%)";
    }

    public function calcular(int $totalEmCentavos): int
    {
        return intdiv($totalEmCentavos * $this->percentual, 100);
    }
}

final readonly class FreteGratis implements RegraDeDesconto
{
    public function __construct(
        private int $minimoEmCentavos,
        private int $freteEmCentavos,
    ) {
    }

    public function descricao(): string
    {
        return 'Frete grátis acima de R$ ' . number_format($this->minimoEmCentavos / 100, 2, ',', '.');
    }

    public function calcular(int $totalEmCentavos): int
    {
        return $totalEmCentavos >= $this->minimoEmCentavos ? $this->freteEmCentavos : 0;
    }
}

final readonly class LeveTresPagueDois implements RegraDeDesconto
{
    public function __construct(
        private int $precoUnitarioEmCentavos,
        private int $quantidade,
    ) {
    }

    public function descricao(): string
    {
        return 'Leve 3, pague 2';
    }

    public function calcular(int $totalEmCentavos): int
    {
        return intdiv($this->quantidade, 3) * $this->precoUnitarioEmCentavos;
    }
}

$total = 3 * 89_90;
$regras = [
    new CupomPercentual('LIVRO10', 10),
    new FreteGratis(200_00, 25_00),
    new LeveTresPagueDois(89_90, 3),
];

echo 'Total: ' . number_format($total / 100, 2, ',', '.') . "\n";
$descontoTotal = 0;
foreach ($regras as $regra) {
    $desconto = $regra->calcular($total);
    $descontoTotal += $desconto;
    echo '  - ' . mb_str_pad($regra->descricao(), 36) . 'R$ ' . str_pad(number_format($desconto / 100, 2, ',', '.'), 6, ' ', STR_PAD_LEFT) . "\n";
}
echo 'A pagar: ' . number_format(($total - $descontoTotal) / 100, 2, ',', '.') . "\n";
echo 'Com o switch, o cupom daria: ' . descontoComSwitch('cupom10', $total) . " centavos\n";
