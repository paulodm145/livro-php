<?php

declare(strict_types=1);

echo 'Fuso padrão: ' . date_default_timezone_get() . "\n";

$saoPaulo = new DateTimeZone('America/Sao_Paulo');
$manaus = new DateTimeZone('America/Manaus');
$lisboa = new DateTimeZone('Europe/Lisbon');

// O mesmo instante, visto de três lugares
$live = new DateTimeImmutable('2026-12-10 20:00', $saoPaulo);

foreach ([$saoPaulo, $manaus, $lisboa] as $fuso) {
    printf("%-18s %s\n", $fuso->getName(), $live->setTimezone($fuso)->format('d/m H:i'));
}

// Para guardar ou trocar dados, use UTC e o formato ISO 8601
$utc = $live->setTimezone(new DateTimeZone('UTC'));
echo $utc->format(DATE_ATOM) . "\n";   // 2026-12-10T23:00:00+00:00
echo $live->format(DATE_ATOM) . "\n";  // 2026-12-10T20:00:00-03:00

// Lendo de volta: o deslocamento (-03:00) faz parte do texto
$lida = new DateTimeImmutable('2026-12-10T23:00:00+00:00');
echo $lida->setTimezone($saoPaulo)->format('d/m/Y H:i') . "\n";  // 10/12/2026 20:00
