<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Composer\Semver\Semver;

// O próprio Composer usa este pacote para decidir quais versões servem.
$versoes = ['2.9.0', '3.0.0', '3.4.1', '3.14.0', '3.14.2', '3.15.0', '4.0.0'];
$restricoes = ['^3.14', '~3.14.0', '>=3.0 <4.0', '3.14.*', '^3.0 || ^4.0', '*'];

echo mb_str_pad('', 13);
foreach ($versoes as $versao) {
    echo mb_str_pad($versao, 13);
}
echo "\n";

foreach ($restricoes as $restricao) {
    echo mb_str_pad($restricao, 13);
    foreach ($versoes as $versao) {
        echo mb_str_pad(Semver::satisfies($versao, $restricao) ? 'sim' : '-', 13);
    }
    echo "\n";
}

// Qual a maior versão que atende a cada restrição?
echo "\n";
foreach ($restricoes as $restricao) {
    $servem = Semver::satisfiedBy($versoes, $restricao);
    echo mb_str_pad($restricao, 13) . '→ ' . (Semver::rsort($servem)[0] ?? 'nenhuma') . "\n";
}
