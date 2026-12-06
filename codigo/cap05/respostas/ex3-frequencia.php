<?php

declare(strict_types=1);

$texto = 'PHP é legal. PHP roda na web. A web usa PHP e a web usa banco de dados.';

$limpo = mb_strtolower(str_replace(['.', ','], '', $texto));
$palavras = explode(' ', $limpo);
$frequencia = array_count_values($palavras);
arsort($frequencia);

$top3 = array_slice($frequencia, 0, 3, true);

foreach ($top3 as $palavra => $vezes) {
    echo "$palavra: $vezes\n";
}
