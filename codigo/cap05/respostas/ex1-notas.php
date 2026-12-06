<?php

declare(strict_types=1);

$notas = ['Ana' => 8.5, 'Bruno' => 5.0, 'Carla' => 9.5, 'Diego' => 6.5, 'Elisa' => 7.0];

$media = array_sum($notas) / count($notas);
$maior = max($notas);
$menor = min($notas);
$aprovados = array_filter($notas, fn (float $nota) => $nota >= 7);

echo 'Média da turma: ' . number_format($media, 1, ',', '.') . "\n";
echo 'Maior nota: ' . array_search($maior, $notas, true) . " ($maior)\n";
echo 'Menor nota: ' . array_search($menor, $notas, true) . " ($menor)\n";
echo 'Aprovados: ' . implode(', ', array_keys($aprovados)) . "\n";
