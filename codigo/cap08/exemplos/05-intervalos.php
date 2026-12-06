<?php

declare(strict_types=1);

$inicio = new DateTimeImmutable('2026-12-05');
$natal = new DateTimeImmutable('2026-12-25');

// diff() devolve um DateInterval com a diferença
$falta = $inicio->diff($natal);
echo "Faltam {$falta->days} dias para o Natal.\n";

$nascimento = new DateTimeImmutable('1990-07-15');
$idade = $nascimento->diff($inicio);
echo "Idade: {$idade->y} anos, {$idade->m} meses e {$idade->d} dias.\n";

// add() e sub() recebem um DateInterval
// P = período, 1M = 1 mês, 10D = 10 dias, T2H = 2 horas
$vencimento = $inicio->add(new DateInterval('P1M10D'));
echo 'Vencimento: ' . $vencimento->format('d/m/Y') . "\n";

$lembrete = $vencimento->sub(new DateInterval('PT2H'));
echo 'Lembrete: ' . $lembrete->format('d/m/Y H:i') . "\n";

// Cuidado com o fim do mês
$janeiro = new DateTimeImmutable('2026-01-31');
echo $janeiro->modify('+1 month')->format('d/m') . "\n";                  // 03/03
echo $janeiro->modify('last day of next month')->format('d/m') . "\n";    // 28/02

// DatePeriod: todas as segundas-feiras de dezembro de 2026
$periodo = new DatePeriod(
    new DateTimeImmutable('first monday of december 2026'),
    new DateInterval('P1W'),
    new DateTimeImmutable('2027-01-01'),
);

foreach ($periodo as $segunda) {
    echo $segunda->format('d/m') . ' ';
}
echo "\n";
