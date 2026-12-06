<?php

declare(strict_types=1);

// Tabuada do 1 ao 3, com laços aninhados
for ($tabuada = 1; $tabuada <= 3; $tabuada++) {
    echo "Tabuada do $tabuada: ";

    for ($i = 1; $i <= 5; $i++) {
        echo $tabuada * $i . ' ';
    }

    echo "\n";
}
