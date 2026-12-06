<?php

declare(strict_types=1);

// Exercício 5: relatório de cobrança, usando só os métodos públicos da Biblioteca.

require_once __DIR__ . '/../projeto/src/Livro.php';
require_once __DIR__ . '/../projeto/src/Leitor.php';
require_once __DIR__ . '/../projeto/src/Emprestimo.php';
require_once __DIR__ . '/../projeto/src/Biblioteca.php';

/**
 * Soma, por leitor, as multas dos empréstimos atrasados, do maior para o menor.
 *
 * @return list<array{leitor: Leitor, livros: list<string>, multa: int}>
 */
function relatorioDeCobranca(Biblioteca $biblioteca, DateTimeImmutable $hoje): array
{
    $porLeitor = [];

    foreach ($biblioteca->atrasados($hoje) as $emprestimo) {
        // O e-mail identifica o leitor; spl_object_id() também serviria
        $chave = $emprestimo->leitor->email;
        $porLeitor[$chave] ??= ['leitor' => $emprestimo->leitor, 'livros' => [], 'multa' => 0];
        $porLeitor[$chave]['livros'][] = $emprestimo->livro->titulo;
        $porLeitor[$chave]['multa'] += $emprestimo->multaEmCentavos($hoje);
    }

    usort($porLeitor, fn (array $a, array $b): int => $b['multa'] <=> $a['multa']);

    return $porLeitor;
}

$biblioteca = new Biblioteca();
$codigos = ['L001' => 'Dom Casmurro', 'L002' => 'Vidas Secas', 'L003' => 'A Hora da Estrela', 'L004' => 'O Cortiço'];
foreach ($codigos as $codigo => $titulo) {
    $biblioteca->cadastrar(new Livro($codigo, $titulo, '—'));
}

$ana = new Leitor('Ana', 'ana@exemplo.com');
$bruno = new Leitor('Bruno', 'bruno@exemplo.com');
$biblioteca->emprestar('L001', $ana, new DateTimeImmutable('2026-11-10'));
$biblioteca->emprestar('L002', $bruno, new DateTimeImmutable('2026-11-01'));
$biblioteca->emprestar('L003', $bruno, new DateTimeImmutable('2026-11-15'));
$biblioteca->emprestar('L004', $ana, new DateTimeImmutable('2026-12-01'));

foreach (relatorioDeCobranca($biblioteca, new DateTimeImmutable('2026-12-06')) as $linha) {
    printf(
        "%-6s R$ %6s  (%s)\n",
        $linha['leitor']->nome,
        number_format($linha['multa'] / 100, 2, ',', '.'),
        implode(', ', $linha['livros']),
    );
}
