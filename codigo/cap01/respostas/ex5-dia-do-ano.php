<?php

date_default_timezone_set('America/Sao_Paulo');

$diaDoAno = (int) date('z') + 1;

echo "Hoje é o {$diaDoAno}º dia do ano.\n";
