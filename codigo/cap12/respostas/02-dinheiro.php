<?php

declare(strict_types=1);

// Exercício 2: um objeto de valor (value object) imutável para dinheiro.

final readonly class Dinheiro
{
    private function __construct(
        public int $centavos,
    ) {
    }

    public static function centavos(int $centavos): self
    {
        return new self($centavos);
    }

    public static function reais(string $valor): self
    {
        // "1.234,56" ou "1234.56" → centavos, sem passar por float
        $normalizado = str_contains($valor, ',')
            ? str_replace(['.', ','], ['', '.'], $valor)
            : $valor;

        if (!preg_match('/^-?\d+(\.\d{1,2})?$/', $normalizado)) {
            throw new InvalidArgumentException("Valor inválido: $valor");
        }

        [$inteiro, $fracao] = array_pad(explode('.', $normalizado), 2, '0');
        $sinal = str_starts_with($inteiro, '-') ? -1 : 1;

        return new self($sinal * (abs((int) $inteiro) * 100 + (int) str_pad($fracao, 2, '0')));
    }

    public function somar(self $outro): self
    {
        return new self($this->centavos + $outro->centavos);
    }

    public function multiplicar(int $vezes): self
    {
        return new self($this->centavos * $vezes);
    }

    public function igualA(self $outro): bool
    {
        return $this->centavos === $outro->centavos;
    }

    public function __toString(): string
    {
        return 'R$ ' . number_format($this->centavos / 100, 2, ',', '.');
    }
}

$livro = Dinheiro::reais('89,90');
$frete = Dinheiro::reais('15.5');
$total = $livro->multiplicar(2)->somar($frete);

echo "Livro: $livro | Frete: $frete | Total: $total\n";
echo 'O livro mudou? ' . $livro . "\n"; // somar() e multiplicar() devolvem objetos novos
var_dump(Dinheiro::reais('1.234,50')->igualA(Dinheiro::centavos(123_450)));
