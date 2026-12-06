<?php

declare(strict_types=1);

require_once __DIR__ . '/../../projeto/src/Livro.php';
require_once __DIR__ . '/../../projeto/src/Emprestimo.php';
require_once __DIR__ . '/Leitor.php';
require_once __DIR__ . '/Biblioteca.php';

$biblioteca = new Biblioteca();
$biblioteca->cadastrar(new Livro('L001', 'Dom Casmurro', 'Machado de Assis'));
$biblioteca->cadastrar(new Livro('L002', 'Vidas Secas', 'Graciliano Ramos'));

$ana = new Leitor('Ana', 'ana@exemplo.com');

$emprestimo = $biblioteca->emprestar('L001', $ana, new DateTimeImmutable('2026-11-02'));
$multa = $biblioteca->devolver($emprestimo, new DateTimeImmutable('2026-11-20'));
echo "Multa cobrada: $multa centavos. Pendente: {$ana->multaPendente()}\n";

try {
    $biblioteca->emprestar('L002', $ana, new DateTimeImmutable('2026-11-20'));
} catch (LogicException $erro) {
    echo "Recusado: {$erro->getMessage()}\n";
}

$ana->pagarMulta($multa);
$biblioteca->emprestar('L002', $ana, new DateTimeImmutable('2026-11-20'));
echo "Depois de pagar, Ana pegou outro livro. Empréstimos: {$ana->quantidadeDeEmprestimos()}\n";
