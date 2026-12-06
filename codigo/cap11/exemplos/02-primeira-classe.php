<?php

declare(strict_types=1);

// A classe é o molde: diz que dados (propriedades) e que ações (métodos)
// todo livro tem.
class Livro
{
    public string $titulo;
    public string $autor;
    public bool $disponivel = true;

    // O construtor roda quando o objeto é criado, com new
    public function __construct(string $titulo, string $autor)
    {
        $this->titulo = $titulo;
        $this->autor = $autor;
    }

    // $this é "este objeto": o livro em que o método foi chamado
    public function descricao(): string
    {
        $situacao = $this->disponivel ? 'disponível' : 'emprestado';

        return "{$this->titulo}, de {$this->autor} ({$situacao})";
    }
}

// Os objetos são feitos a partir do molde: cada um com os seus dados
$livro1 = new Livro('Dom Casmurro', 'Machado de Assis');
$livro2 = new Livro('Vidas Secas', 'Graciliano Ramos');

$livro2->disponivel = false;

echo $livro1->descricao() . "\n";
echo $livro2->descricao() . "\n";

var_dump($livro1);
var_dump($livro1 instanceof Livro);
