<?php

declare(strict_types=1);

$diaDaSemana = 6;

switch ($diaDaSemana) {
    case 0:
    case 6:
        echo "Fim de semana\n";
        break;
    case 5:
        echo "Sexta-feira!\n";
        break;
    default:
        echo "Dia útil\n";
}

// O perigo de esquecer o break
$nivel = 1;

switch ($nivel) {
    case 1:
        echo "Acesso ao painel\n";
    case 2:
        echo "Acesso aos relatórios\n";
    case 3:
        echo "Acesso às configurações\n";
}
