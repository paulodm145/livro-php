<?php

declare(strict_types=1);

namespace Biblioteca;

use DateTimeImmutable;
use InvalidArgumentException;
use LogicException;

class Biblioteca
{
    /** @var array<string, Livro> livros indexados pelo código */
    private array $acervo = [];

    /** @var list<Emprestimo> */
    private array $emprestimos = [];

    public function cadastrar(Livro $livro): void
    {
        $this->acervo[$livro->codigo] = $livro;
    }

    public function buscarLivro(string $codigo): Livro
    {
        return $this->acervo[$codigo]
            ?? throw new InvalidArgumentException("Nenhum livro com o código $codigo.");
    }

    /**
     * Coordena o empréstimo: confere as regras do livro e do leitor
     * e só então cria o registro.
     */
    public function emprestar(string $codigo, Leitor $leitor, DateTimeImmutable $data): Emprestimo
    {
        $livro = $this->buscarLivro($codigo);

        if (!$livro->estaDisponivel()) {
            throw new LogicException("\"{$livro->titulo}\" já está emprestado.");
        }

        if (!$leitor->podePegarEmprestado()) {
            throw new LogicException("{$leitor->nome} atingiu o limite de empréstimos.");
        }

        $emprestimo = new Emprestimo($livro, $leitor, $data);
        $livro->marcarComoEmprestado();
        $leitor->registrarEmprestimo($emprestimo);
        $this->emprestimos[] = $emprestimo;

        return $emprestimo;
    }

    /**
     * Registra a devolução e devolve a multa, em centavos.
     */
    public function devolver(Emprestimo $emprestimo, DateTimeImmutable $data): int
    {
        $emprestimo->registrarDevolucao($data);
        $emprestimo->livro->marcarComoDevolvido();
        $emprestimo->leitor->registrarDevolucao($emprestimo);

        return $emprestimo->multaEmCentavos($data);
    }

    /**
     * @return list<Emprestimo> os empréstimos abertos e vencidos em uma data
     */
    public function atrasados(DateTimeImmutable $hoje): array
    {
        return array_values(array_filter(
            $this->emprestimos,
            fn (Emprestimo $e): bool => $e->estaAberto() && $e->diasDeAtraso($hoje) > 0,
        ));
    }

    public function livrosDisponiveis(): int
    {
        return count(array_filter($this->acervo, fn (Livro $livro): bool => $livro->estaDisponivel()));
    }

    public function totalDeLivros(): int
    {
        return count($this->acervo);
    }
}
