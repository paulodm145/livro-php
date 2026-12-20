<?php

declare(strict_types=1);

// Exercício 1: o projeto do Capítulo 11 com o namespace Biblioteca e o autoload do Composer.
// Antes: composer dump-autoload (não há pacotes para baixar, só o autoload para gerar)

require __DIR__ . '/vendor/autoload.php';

use Biblioteca\Biblioteca;
use Biblioteca\Leitor;
use Biblioteca\Livro;

$reais = fn (int $centavos): string => 'R$ ' . number_format($centavos / 100, 2, ',', '.');
$dia = fn (string $data): DateTimeImmutable => new DateTimeImmutable($data);

$biblioteca = new Biblioteca();
$biblioteca->cadastrar(new Livro('L001', 'Dom Casmurro', 'Machado de Assis'));
$biblioteca->cadastrar(new Livro('L002', 'Vidas Secas', 'Graciliano Ramos'));
$biblioteca->cadastrar(new Livro('L003', 'A Hora da Estrela', 'Clarice Lispector'));
$biblioteca->cadastrar(new Livro('L004', 'O Cortiço', 'Aluísio Azevedo'));

$ana = new Leitor('Ana', 'ana@exemplo.com');
$bruno = new Leitor('Bruno', 'bruno@exemplo.com');

echo "Acervo: {$biblioteca->totalDeLivros()} livros\n\n";

// 1. Empréstimos
$e1 = $biblioteca->emprestar('L001', $ana, $dia('2026-11-02'));
$e2 = $biblioteca->emprestar('L002', $ana, $dia('2026-11-20'));
$e3 = $biblioteca->emprestar('L003', $bruno, $dia('2026-11-25'));

foreach ([$e1, $e2, $e3] as $e) {
    echo "{$e->leitor->nome} pegou \"{$e->livro->titulo}\" em {$e->retirada->format('d/m')}, "
        . "prazo até {$e->prazo->format('d/m')}\n";
}

echo "Disponíveis agora: {$biblioteca->livrosDisponiveis()}\n";

// 2. As regras protegem o sistema
echo "\nBruno tenta pegar \"Dom Casmurro\":\n";
try {
    $biblioteca->emprestar('L001', $bruno, $dia('2026-11-26'));
} catch (LogicException $erro) {
    echo "  Recusado: {$erro->getMessage()}\n";
}

// 3. Atrasos em 6 de dezembro
$hoje = $dia('2026-12-06');
echo "\nAtrasados em {$hoje->format('d/m/Y')}:\n";

foreach ($biblioteca->atrasados($hoje) as $e) {
    echo "  \"{$e->livro->titulo}\" com {$e->leitor->nome}: {$e->diasDeAtraso($hoje)} dia(s), "
        . "multa até agora de {$reais($e->multaEmCentavos($hoje))}\n";
}

// 4. Devoluções
$multa = $biblioteca->devolver($e1, $hoje);
echo "\nAna devolveu \"Dom Casmurro\". Multa: {$reais($multa)}\n";

$multa = $biblioteca->devolver($e3, $hoje);
echo "Bruno devolveu \"A Hora da Estrela\". Multa: {$reais($multa)}\n";

echo "Ana ainda tem {$ana->quantidadeDeEmprestimos()} empréstimo(s); disponíveis: {$biblioteca->livrosDisponiveis()}\n";

// 5. Agora o livro está livre para o Bruno
$e4 = $biblioteca->emprestar('L001', $bruno, $hoje);
echo "Bruno pegou \"{$e4->livro->titulo}\", prazo até {$e4->prazo->format('d/m')}\n";
