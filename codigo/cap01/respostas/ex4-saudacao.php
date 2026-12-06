<?php

date_default_timezone_set('America/Sao_Paulo');

$hora = (int) date('G');

if ($hora < 6) {
    $saudacao = 'Boa madrugada';
} elseif ($hora < 12) {
    $saudacao = 'Bom dia';
} elseif ($hora < 18) {
    $saudacao = 'Boa tarde';
} else {
    $saudacao = 'Boa noite';
}

echo $saudacao . "!\n";
