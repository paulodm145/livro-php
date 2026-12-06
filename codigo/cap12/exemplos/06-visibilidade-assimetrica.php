<?php

declare(strict_types=1);

class Pedido
{
    // Leitura pública, escrita só dentro da classe (PHP 8.4)
    public private(set) string $status = 'aberto';
    public private(set) int $totalEmCentavos = 0;

    /** @var list<string> */
    public private(set) array $itens = [];

    // Também vale para propriedades estáticas (PHP 8.5)
    public private(set) static int $criados = 0;

    public function __construct(
        // E para propriedades promovidas
        public private(set) string $cliente,
    ) {
        self::$criados++;
    }

    public function adicionar(string $item, int $precoEmCentavos): void
    {
        if ($this->status !== 'aberto') {
            throw new LogicException('O pedido já foi fechado.');
        }

        $this->itens[] = $item;
        $this->totalEmCentavos += $precoEmCentavos;
    }

    public function fechar(): void
    {
        $this->status = 'fechado';
    }
}

$pedido = new Pedido('Ana');
$pedido->adicionar('Livro de PHP', 89_90);
$pedido->adicionar('Caneca', 35_00);
$pedido->fechar();

// Ler, de fora, é permitido: sem nenhum get
echo "{$pedido->cliente}: " . implode(', ', $pedido->itens) . " | {$pedido->totalEmCentavos} centavos | {$pedido->status}\n";
echo 'Pedidos criados: ' . Pedido::$criados . "\n";

// Escrever, de fora, não
foreach ([fn () => $pedido->status = 'aberto', fn () => $pedido->itens[] = 'Brinde', fn () => Pedido::$criados = 0] as $tentativa) {
    try {
        $tentativa();
    } catch (Error $erro) {
        echo 'Erro: ' . $erro->getMessage() . "\n";
    }
}
