<?php

declare(strict_types=1);

// Uma biblioteca no estilo dos capítulos anteriores: arrays e funções.

$livro = ['titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'disponivel' => true];
$leitor = ['nome' => 'Ana', 'emprestimos' => 0];

function emprestar(array &$livro, array &$leitor): void
{
    if (!$livro['disponivel']) {
        throw new RuntimeException("{$livro['titulo']} já está emprestado.");
    }

    $livro['disponivel'] = false;
    $leitor['emprestimos']++;
}

emprestar($livro, $leitor);
echo "{$leitor['nome']} pegou {$livro['titulo']}. Empréstimos: {$leitor['emprestimos']}\n";

// O problema: nada impede que outro trecho do código mexa nos dados direto,
// pulando a regra de emprestar()...
$livro['disponivel'] = true;          // "devolvido" sem passar pela devolução
$leitor['emprestimos'] = -5;          // um número que não faz sentido
$livro['disponivle'] = false;         // erro de digitação: cria outra chave, sem aviso

var_export($livro);
echo "\n";
var_export($leitor);
echo "\n";
