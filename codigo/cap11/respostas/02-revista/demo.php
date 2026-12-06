<?php

declare(strict_types=1);

require_once __DIR__ . '/Livro.php';
require_once __DIR__ . '/Revista.php';
require_once __DIR__ . '/Emprestimo.php';
require_once __DIR__ . '/../../projeto/src/Leitor.php';
require_once __DIR__ . '/../../projeto/src/Biblioteca.php';

$biblioteca = new Biblioteca();
$biblioteca->cadastrar(new Livro('L001', 'Dom Casmurro', 'Machado de Assis'));
$biblioteca->cadastrar(new Revista('R001', 'Ciência Hoje', 'Instituto Ciência Hoje', 412));

$ana = new Leitor('Ana', 'ana@exemplo.com');
$retirada = new DateTimeImmutable('2026-12-07');

// A Biblioteca não mudou nada: ela trata a revista como um Livro qualquer
foreach (['L001', 'R001'] as $codigo) {
    $e = $biblioteca->emprestar($codigo, $ana, $retirada);
    echo str_pad($e->livro::class, 8) . "\"{$e->livro->titulo}\": devolver até {$e->prazo->format('d/m/Y')}\n";
}
