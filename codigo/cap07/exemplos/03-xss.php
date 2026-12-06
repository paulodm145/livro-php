<?php

declare(strict_types=1);

// Acesse: http://localhost:8000/03-xss.php?busca=<script>alert('invadido')</script>
$busca = $_GET['busca'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>XSS</title>
</head>
<body>
    <!-- ERRADO: o texto vai direto para o HTML -->
    <p>Você buscou por: <?= $busca ?></p>

    <!-- CERTO: os caracteres especiais viram texto -->
    <p>Você buscou por: <?= htmlspecialchars($busca) ?></p>
</body>
</html>
