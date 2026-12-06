<?php

// Fuso horário usado em todas as datas desta página
date_default_timezone_set('America/Sao_Paulo');

// 1. Dados pessoais: troque pelos seus
$nome = 'Maria Silva';
$profissao = 'Estudante de programação';
$cidade = 'Vitória - ES';
$anoQueComecei = 2025;
$interesses = ['PHP', 'Banco de dados', 'Docker'];

// 2. Saudação de acordo com a hora atual
$hora = (int) date('G');

if ($hora < 12) {
    $saudacao = 'Bom dia';
} elseif ($hora < 18) {
    $saudacao = 'Boa tarde';
} else {
    $saudacao = 'Boa noite';
}

// 3. Data por extenso em português
$diasDaSemana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

$diaDaSemana = $diasDaSemana[(int) date('w')];
$mes = $meses[(int) date('n')];
$dataPorExtenso = $diaDaSemana . ', ' . date('j') . ' de ' . $mes . ' de ' . date('Y');

// 4. Há quanto tempo estou estudando
$anosEstudando = (int) date('Y') - $anoQueComecei;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $nome ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 3rem auto; padding: 0 1rem; line-height: 1.6; color: #222; }
        .data { color: #666; font-size: .9rem; }
        h1 { margin-bottom: 0; }
        .profissao { margin-top: 0; color: #4f5b93; font-weight: bold; }
    </style>
</head>
<body>
    <p class="data">Hoje é <?= $dataPorExtenso ?>.</p>

    <h1><?= $saudacao ?>! Eu sou <?= $nome ?>.</h1>
    <p class="profissao"><?= $profissao ?></p>

    <p>Moro em <?= $cidade ?> e comecei a estudar programação em <?= $anoQueComecei ?>.</p>

    <?php if ($anosEstudando === 0): ?>
        <p>Este é o meu primeiro ano estudando programação.</p>
    <?php else: ?>
        <p>Estudo programação há <?= $anosEstudando ?> <?= $anosEstudando === 1 ? 'ano' : 'anos' ?>.</p>
    <?php endif; ?>

    <h2>O que estou aprendendo</h2>
    <ul>
        <?php foreach ($interesses as $interesse): ?>
            <li><?= $interesse ?></li>
        <?php endforeach; ?>
    </ul>

    <footer>
        <p class="data">Página gerada pelo PHP <?= PHP_VERSION ?> às <?= date('H:i') ?>.</p>
    </footer>
</body>
</html>
