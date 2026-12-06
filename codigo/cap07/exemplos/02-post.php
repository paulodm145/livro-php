<?php

declare(strict_types=1);

$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peso = (float) str_replace(',', '.', $_POST['peso'] ?? '0');
    $altura = (float) str_replace(',', '.', $_POST['altura'] ?? '0');

    if ($peso > 0 && $altura > 0) {
        $resultado = $peso / $altura ** 2;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Calculadora de IMC</title>
</head>
<body>
    <h1>Calculadora de IMC</h1>

    <form method="post">
        <label>Peso (kg): <input type="text" name="peso" value="<?= htmlspecialchars($_POST['peso'] ?? '') ?>"></label>
        <label>Altura (m): <input type="text" name="altura" value="<?= htmlspecialchars($_POST['altura'] ?? '') ?>"></label>
        <button>Calcular</button>
    </form>

    <?php if ($resultado !== null): ?>
        <p>Seu IMC é <strong><?= number_format($resultado, 1, ',', '.') ?></strong>.</p>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <p>Informe peso e altura válidos.</p>
    <?php endif; ?>
</body>
</html>
