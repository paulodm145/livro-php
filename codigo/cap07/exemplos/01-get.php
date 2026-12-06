<?php

declare(strict_types=1);

// Acesse: http://localhost:8000/01-get.php?nome=Ana&idade=30
$nome = $_GET['nome'] ?? 'visitante';
$idade = $_GET['idade'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Parâmetros GET</title>
</head>
<body>
    <h1>Olá, <?= htmlspecialchars($nome) ?>!</h1>

    <?php if ($idade !== null): ?>
        <p>Você tem <?= htmlspecialchars($idade) ?> anos.</p>
    <?php endif; ?>

    <h2>Todos os parâmetros recebidos</h2>
    <pre><?= htmlspecialchars(print_r($_GET, true)) ?></pre>

    <form method="get">
        <input type="text" name="nome" placeholder="Seu nome">
        <button>Enviar</button>
    </form>
</body>
</html>
