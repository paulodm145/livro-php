<?php

declare(strict_types=1);

$numero = (int) date('w');

$nome = match ($numero) {
    0 => 'domingo',
    1 => 'segunda-feira',
    2 => 'terça-feira',
    3 => 'quarta-feira',
    4 => 'quinta-feira',
    5 => 'sexta-feira',
    6 => 'sábado',
};

echo "Hoje é $nome\n";
