<?php

declare(strict_types=1);

// HERANÇA MAL USADA: uma pilha "é um" ArrayObject?
// Ela herda TODOS os métodos da mãe, inclusive os que quebram a regra da pilha.
class PilhaHerdada extends ArrayObject
{
    public function empilhar(string $item): void
    {
        $this->append($item);
    }

    public function desempilhar(): ?string
    {
        $itens = $this->getArrayCopy();
        $topo = array_pop($itens);
        $this->exchangeArray($itens);

        return $topo;
    }
}

$pilha = new PilhaHerdada();
$pilha->empilhar('a');
$pilha->empilhar('b');
$pilha[0] = 'z';           // método herdado: mexe no FUNDO da pilha!
$pilha->offsetUnset(1);    // outro: remove do meio
echo 'Herdada: ' . implode(', ', $pilha->getArrayCopy()) . "\n";

// COMPOSIÇÃO: a pilha "tem um" array, e só expõe o que faz sentido
final class Pilha implements Countable
{
    /** @var list<string> */
    private array $itens = [];

    public function empilhar(string $item): void
    {
        $this->itens[] = $item;
    }

    public function desempilhar(): ?string
    {
        return array_pop($this->itens);
    }

    public function topo(): ?string
    {
        return array_last($this->itens);
    }

    public function count(): int
    {
        return count($this->itens);
    }
}

$pilha = new Pilha();
$pilha->empilhar('a');
$pilha->empilhar('b');
$pilha->empilhar('c');
echo "Composta: topo {$pilha->topo()}, " . count($pilha) . " itens; desempilhei {$pilha->desempilhar()}\n";

try {
    $pilha[0] = 'z';
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
