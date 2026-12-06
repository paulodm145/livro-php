<?php

declare(strict_types=1);

// Exercício 1: uma conta bancária que protege o próprio saldo.

class ContaBancaria
{
    private int $saldoEmCentavos = 0;

    /** @var list<string> */
    private array $extrato = [];

    public function __construct(
        public readonly string $titular,
        private readonly int $limiteEmCentavos = 0,
    ) {
    }

    public function saldo(): int
    {
        return $this->saldoEmCentavos;
    }

    public function depositar(int $centavos): void
    {
        if ($centavos <= 0) {
            throw new InvalidArgumentException('O depósito precisa ser maior que zero.');
        }

        $this->saldoEmCentavos += $centavos;
        $this->extrato[] = '+ ' . self::emReais($centavos);
    }

    public function sacar(int $centavos): void
    {
        if ($centavos <= 0) {
            throw new InvalidArgumentException('O saque precisa ser maior que zero.');
        }

        if ($centavos > $this->saldoEmCentavos + $this->limiteEmCentavos) {
            throw new LogicException('Saldo insuficiente para sacar ' . self::emReais($centavos) . '.');
        }

        $this->saldoEmCentavos -= $centavos;
        $this->extrato[] = '- ' . self::emReais($centavos);
    }

    /** @return list<string> */
    public function extrato(): array
    {
        return [...$this->extrato, 'Saldo: ' . self::emReais($this->saldoEmCentavos)];
    }

    private static function emReais(int $centavos): string
    {
        return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
    }
}

$conta = new ContaBancaria('Ana', limiteEmCentavos: 50_00);
$conta->depositar(200_00);
$conta->sacar(230_00);

foreach ([fn () => $conta->sacar(100_00), fn () => $conta->depositar(-10)] as $operacao) {
    try {
        $operacao();
    } catch (InvalidArgumentException | LogicException $erro) {
        echo "Recusado: {$erro->getMessage()}\n";
    }
}

echo implode("\n", $conta->extrato()) . "\n";
