<?php

declare(strict_types=1);

// Um timestamp é o número de segundos desde 01/01/1970 00:00 UTC
echo time() . "\n";

// date() formata o momento atual (ou um timestamp)
echo date('d/m/Y H:i:s') . "\n";
echo gmdate('d/m/Y H:i', 0) . "\n";  // 01/01/1970 00:00 (gmdate usa o horário UTC)

// DateTimeImmutable: uma data como objeto
$hoje = new DateTimeImmutable();
$lancamento = new DateTimeImmutable('2026-11-19 10:00');

echo $lancamento->format('d/m/Y \à\s H\hi') . "\n";   // 19/11/2026 às 10h00
echo $lancamento->format('l, j \d\e F') . "\n";        // em inglês: Thursday, 19 de November

// Imutável: modify() devolve uma NOVA data, sem alterar a original
$semanaQueVem = $hoje->modify('+7 days');
echo $hoje->format('d/m') . ' → ' . $semanaQueVem->format('d/m') . "\n";

// Comparando datas com os operadores de sempre
if ($lancamento < $hoje) {
    echo "O PHP 8.6 já foi lançado.\n";
}

// Lendo uma data digitada no formato brasileiro
$digitada = DateTimeImmutable::createFromFormat('!d/m/Y', '25/12/2026');
echo $digitada->format('Y-m-d') . "\n";  // 2026-12-25

// Cuidado: datas impossíveis "transbordam" para o mês seguinte
$estranha = DateTimeImmutable::createFromFormat('!d/m/Y', '31/02/2026');
echo $estranha->format('d/m/Y') . "\n";  // 03/03/2026
print_r(DateTimeImmutable::getLastErrors()['warnings']);

// Textos inválidos lançam uma exceção (PHP 8.3)
try {
    new DateTimeImmutable('ontem à tarde');
} catch (DateMalformedStringException $erro) {
    echo 'Data inválida: ' . $erro->getMessage() . "\n";
}
