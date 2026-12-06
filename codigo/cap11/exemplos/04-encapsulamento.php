<?php

declare(strict_types=1);

class Livro
{
    // readonly: só pode receber valor uma vez, no construtor (PHP 8.1)
    public readonly string $titulo;

    // private: só o código da própria classe enxerga e altera
    private bool $disponivel = true;

    public function __construct(string $titulo)
    {
        $this->titulo = $titulo;
    }

    public function estaDisponivel(): bool
    {
        return $this->disponivel;
    }

    // A única forma de mudar a situação é pelos métodos, que garantem as regras
    public function emprestar(): void
    {
        if (!$this->disponivel) {
            throw new LogicException("{$this->titulo} já está emprestado.");
        }

        $this->disponivel = false;
    }

    public function devolver(): void
    {
        if ($this->disponivel) {
            throw new LogicException("{$this->titulo} não estava emprestado.");
        }

        $this->disponivel = true;
    }
}

$livro = new Livro('Dom Casmurro');
$livro->emprestar();
echo 'Disponível? ' . ($livro->estaDisponivel() ? 'sim' : 'não') . "\n";

$tentativas = [
    'emprestar de novo' => fn () => $livro->emprestar(),
    'mudar a propriedade privada' => fn () => $livro->disponivel = true,
    'trocar o título' => fn () => $livro->titulo = 'Outro título',
];

foreach ($tentativas as $descricao => $tentativa) {
    try {
        $tentativa();
    } catch (Error | LogicException $erro) {
        echo "$descricao: " . $erro::class . ': ' . $erro->getMessage() . "\n";
    }
}

$livro->devolver();
echo 'Depois de devolver: ' . ($livro->estaDisponivel() ? 'disponível' : 'emprestado') . "\n";
