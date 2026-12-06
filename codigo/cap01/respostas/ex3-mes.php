<?php

date_default_timezone_set('America/Sao_Paulo');

$meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$mes = $meses[(int) date('n')];
?>
<p>Estamos em <?= $mes ?>.</p>
