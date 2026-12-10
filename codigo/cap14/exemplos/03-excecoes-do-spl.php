<?php

declare(strict_types=1);

// O PHP traz uma família de exceções prontas (SPL). Escolher a certa
// diz a quem lê o código QUE tipo de problema aconteceu.

final class Carrinho
{
    /** @var array<string, int> código => quantidade */
    private array $itens = [];

    public const int MAXIMO_POR_ITEM = 10;

    public function adicionar(string $codigo, int $quantidade): void
    {
        // Quem chamou passou um argumento que não faz sentido: InvalidArgumentException
        if ($quantidade < 1) {
            throw new InvalidArgumentException("Quantidade deve ser positiva, recebi $quantidade.");
        }

        // O valor é válido, mas fica fora do intervalo permitido: RangeException
        // (OutOfRangeException é para índices; RangeException, para resultados)
        $nova = ($this->itens[$codigo] ?? 0) + $quantidade;
        if ($nova > self::MAXIMO_POR_ITEM) {
            throw new RangeException('No máximo ' . self::MAXIMO_POR_ITEM . " unidades de $codigo.");
        }

        $this->itens[$codigo] = $nova;
    }

    public function quantidade(string $codigo): int
    {
        // Pediram algo que não existe na coleção: OutOfBoundsException
        return $this->itens[$codigo] ?? throw new OutOfBoundsException("$codigo não está no carrinho.");
    }

    public function fechar(): void
    {
        // Uma regra do negócio foi violada: DomainException
        if ($this->itens === []) {
            throw new DomainException('Não é possível fechar um carrinho vazio.');
        }
    }

    public static function aPartirDoJson(string $json): self
    {
        $dados = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        // Um dado de fora veio num formato inesperado: UnexpectedValueException
        if (!is_array($dados) || !array_is_list($dados)) {
            throw new UnexpectedValueException('Esperava uma lista de itens.');
        }

        $carrinho = new self();
        foreach ($dados as ['codigo' => $codigo, 'quantidade' => $quantidade]) {
            $carrinho->adicionar($codigo, $quantidade);
        }

        return $carrinho;
    }
}

$tentativas = [
    fn () => new Carrinho()->adicionar('LIVRO-PHP', 0),
    fn () => new Carrinho()->adicionar('LIVRO-PHP', 11),
    fn () => new Carrinho()->quantidade('CANECA'),
    fn () => new Carrinho()->fechar(),
    fn () => Carrinho::aPartirDoJson('{"codigo": "LIVRO-PHP"}'),
];

foreach ($tentativas as $tentativa) {
    try {
        $tentativa();
    } catch (LogicException | RuntimeException $erro) {
        $grupo = $erro instanceof LogicException ? 'Logic  ' : 'Runtime';
        echo "[$grupo] " . mb_str_pad($erro::class, 26) . $erro->getMessage() . "\n";
    }
}

$carrinho = Carrinho::aPartirDoJson('[{"codigo": "LIVRO-PHP", "quantidade": 2}]');
echo "\nLIVRO-PHP no carrinho: {$carrinho->quantidade('LIVRO-PHP')}\n";
