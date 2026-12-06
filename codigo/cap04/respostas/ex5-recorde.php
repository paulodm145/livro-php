<?php

declare(strict_types=1);

echo "=============================\n";
echo "    JOGO DE ADIVINHAÇÃO\n";
echo "=============================\n";

$partidas = 0;
$vitorias = 0;
$recorde = null; // menor número de tentativas em uma vitória

do {
    // 1. Escolha da dificuldade
    echo "\nEscolha a dificuldade:\n";
    echo "  1 - Fácil   (1 a 50, 10 tentativas)\n";
    echo "  2 - Médio   (1 a 100, 7 tentativas)\n";
    echo "  3 - Difícil (1 a 500, 9 tentativas)\n";

    $opcao = trim((string) readline('Opção: '));

    [$maximo, $limiteTentativas] = match ($opcao) {
        '1' => [50, 10],
        '2' => [100, 7],
        '3' => [500, 9],
        default => [100, 7],
    };

    if (!in_array($opcao, ['1', '2', '3'], true)) {
        echo "Opção inválida. Vamos no nível médio.\n";
    }

    // 2. Sorteio do número secreto
    $secreto = random_int(1, $maximo);
    $tentativas = 0;
    $acertou = false;

    echo "\nPensei em um número de 1 a $maximo. Você tem $limiteTentativas tentativas.\n";

    // 3. Laço das tentativas
    while ($tentativas < $limiteTentativas) {
        $restantes = $limiteTentativas - $tentativas;
        $entrada = trim((string) readline("[$restantes restante(s)] Seu palpite: "));

        // Entrada inválida não gasta tentativa
        if (!ctype_digit($entrada)) {
            echo "Digite apenas números inteiros positivos.\n";
            continue;
        }

        $palpite = (int) $entrada;

        if ($palpite < 1 || $palpite > $maximo) {
            echo "O número está entre 1 e $maximo.\n";
            continue;
        }

        $tentativas++;

        if ($palpite === $secreto) {
            $acertou = true;
            break;
        }

        // 4. Dica de direção e de distância
        $direcao = $palpite < $secreto ? 'maior' : 'menor';
        $distancia = abs($secreto - $palpite);

        $temperatura = match (true) {
            $distancia <= 3 => 'Está fervendo!',
            $distancia <= 10 => 'Está quente.',
            $distancia <= 25 => 'Está morno.',
            default => 'Está frio.',
        };

        echo "O número secreto é $direcao que $palpite. $temperatura\n";
    }

    // 5. Resultado da partida
    $partidas++;

    if ($acertou) {
        $vitorias++;
        echo "\nParabéns! Você acertou o número $secreto em $tentativas tentativa(s).\n";

        if ($recorde === null || $tentativas < $recorde) {
            $recorde = $tentativas;
            echo "Novo recorde: $recorde tentativa(s)!\n";
        }
    } else {
        echo "\nSuas tentativas acabaram. O número era $secreto.\n";
    }

    $jogarDeNovo = mb_strtolower(trim((string) readline('Jogar de novo? (s/n): ')));
} while ($jogarDeNovo === 's');

// 6. Placar final
echo "\nVocê jogou $partidas partida(s) e venceu $vitorias.\n";
echo $recorde !== null
    ? "Seu recorde: $recorde tentativa(s).\n"
    : "Você ainda não tem um recorde.\n";
echo "Até a próxima!\n";
