<?php

declare(strict_types=1);

// Parte 1: a nota sempre fica entre 0 e 10 (clamp, desde o PHP 8.6)
$notaDigitada = 11.5;
$nota = clamp($notaDigitada, 0, 10);
echo "Nota registrada: $nota" . PHP_EOL;

// Parte 2: segundos em horas, minutos e segundos
$totalSegundos = 7384;
$horas = intdiv($totalSegundos, 3600);
$minutos = intdiv($totalSegundos % 3600, 60);
$segundos = $totalSegundos % 60;

echo "$totalSegundos segundos = {$horas}h {$minutos}min {$segundos}s" . PHP_EOL;
