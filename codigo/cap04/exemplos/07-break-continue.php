<?php

declare(strict_types=1);

// continue: pula para a próxima volta
for ($i = 1; $i <= 10; $i++) {
    if ($i % 2 !== 0) {
        continue;
    }

    echo $i . ' ';
}

echo "\n";

// break: sai do laço
$numeros = [4, 8, 15, 16, 23, 42];

foreach ($numeros as $numero) {
    if ($numero > 20) {
        echo "Primeiro número maior que 20: $numero\n";
        break;
    }
}
