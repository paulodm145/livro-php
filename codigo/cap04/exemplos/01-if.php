<?php

declare(strict_types=1);

$media = 6.5;

if ($media >= 7) {
    echo "Aprovado\n";
} elseif ($media >= 5) {
    echo "Recuperação\n";
} else {
    echo "Reprovado\n";
}

// Condições combinadas
$idade = 17;
$autorizadoPelosPais = true;

if ($idade >= 18 || $autorizadoPelosPais) {
    echo "Pode participar da excursão\n";
}

// Valores "verdadeiros" e "falsos"
$nome = '';

if (!$nome) {
    echo "O nome está vazio\n";
}
