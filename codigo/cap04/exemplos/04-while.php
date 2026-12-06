<?php

declare(strict_types=1);

// while: repete enquanto a condição for verdadeira
$contagem = 3;

while ($contagem > 0) {
    echo "$contagem...\n";
    $contagem--;
}

echo "Fogo!\n";

// do-while: executa pelo menos uma vez
$tentativas = 0;

do {
    $tentativas++;
    $dado = random_int(1, 6);
    echo "Tentativa $tentativas: tirei $dado\n";
} while ($dado !== 6);

echo "Consegui um 6 em $tentativas tentativa(s)\n";
