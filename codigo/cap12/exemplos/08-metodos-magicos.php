<?php

declare(strict_types=1);

class Dinheiro
{
    public function __construct(
        public readonly int $centavos,
    ) {
    }

    // __toString: usado quando o objeto é tratado como texto
    public function __toString(): string
    {
        return 'R$ ' . number_format($this->centavos / 100, 2, ',', '.');
    }
}

$preco = new Dinheiro(1_234_50);
echo "Preço: $preco\n";
echo 'Com strlen(): ' . strlen((string) $preco) . " caracteres\n";

// __invoke: o objeto pode ser chamado como uma função
class Desconto
{
    public function __construct(
        private int $percentual,
    ) {
    }

    public function __invoke(Dinheiro $valor): Dinheiro
    {
        return new Dinheiro(intdiv($valor->centavos * (100 - $this->percentual), 100));
    }
}

$blackFriday = new Desconto(30);
echo 'Com desconto: ' . $blackFriday($preco) . "\n";

// Como é "chamável", serve onde o PHP espera um callable, como no array_map
$precos = [new Dinheiro(100_00), new Dinheiro(59_90)];
echo implode(' | ', array_map($blackFriday, $precos)) . "\n";

// __clone: roda na cópia, logo depois do clone; útil para copiar objetos internos
class Carrinho
{
    public function __construct(
        public ArrayObject $itens = new ArrayObject(),
    ) {
    }

    public function __clone(): void
    {
        $this->itens = clone $this->itens; // sem isto, os dois carrinhos dividiriam a lista
    }
}

$carrinho = new Carrinho();
$carrinho->itens[] = 'Livro';
$copia = clone $carrinho;
$copia->itens[] = 'Caneca';
echo 'Original: ' . count($carrinho->itens) . ' item(ns); cópia: ' . count($copia->itens) . "\n";

// __get e __set: interceptam propriedades que não existem
class Configuracao
{
    private array $valores = ['tema' => 'claro'];

    public function __get(string $nome): mixed
    {
        return $this->valores[$nome] ?? throw new OutOfRangeException("Configuração '$nome' não existe.");
    }

    public function __set(string $nome, mixed $valor): void
    {
        $this->valores[$nome] = $valor;
    }
}

$config = new Configuracao();
$config->idioma = 'pt-BR';
echo "Tema {$config->tema}, idioma {$config->idioma}\n";
