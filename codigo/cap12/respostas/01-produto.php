<?php

declare(strict_types=1);

// Exercício 1: a classe Produto do enunciado, sem getters e setters.
// Antes: 4 propriedades privadas, 4 getters, 3 setters (cerca de 60 linhas).

final class Produto
{
    public string $nome {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '') {
                throw new InvalidArgumentException('O produto precisa de um nome.');
            }

            $this->nome = $valor;
        }
    }

    public int $precoEmCentavos {
        set(int $valor) {
            if ($valor < 0) {
                throw new InvalidArgumentException('O preço não pode ser negativo.');
            }

            $this->precoEmCentavos = $valor;
        }
    }

    // O estoque só muda por entrada e saída, nunca por atribuição direta
    public private(set) int $estoque = 0;

    public bool $disponivel {
        get => $this->estoque > 0;
    }

    public function __construct(
        public readonly string $codigo,
        string $nome,
        int $precoEmCentavos,
    ) {
        $this->nome = $nome;
        $this->precoEmCentavos = $precoEmCentavos;
    }

    public function darEntrada(int $quantidade): void
    {
        if ($quantidade <= 0) {
            throw new InvalidArgumentException('A quantidade precisa ser positiva.');
        }

        $this->estoque += $quantidade;
    }

    public function darSaida(int $quantidade): void
    {
        if ($quantidade <= 0 || $quantidade > $this->estoque) {
            throw new LogicException("Não há $quantidade unidade(s) de {$this->nome} em estoque.");
        }

        $this->estoque -= $quantidade;
    }
}

$caneca = new Produto('CAN-01', 'Caneca do PHP', 35_00);
$caneca->darEntrada(10);
$caneca->darSaida(3);
$caneca->precoEmCentavos = 39_90;
echo "{$caneca->nome}: {$caneca->precoEmCentavos} centavos, estoque {$caneca->estoque}, disponível? "
    . ($caneca->disponivel ? 'sim' : 'não') . "\n";

foreach ([fn () => $caneca->darSaida(50), fn () => $caneca->precoEmCentavos = -1, fn () => $caneca->estoque = 100] as $t) {
    try {
        $t();
    } catch (InvalidArgumentException | LogicException | Error $erro) {
        echo "Recusado: {$erro->getMessage()}\n";
    }
}
