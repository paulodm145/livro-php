<?php

declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// Conta quantas vezes este visitante abriu a página
$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

if (isset($_GET['zerar'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: 04-sessao.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Sessões</title>
</head>
<body>
    <p>Você abriu esta página <?= $_SESSION['visitas'] ?> vez(es).</p>
    <p>Identificador da sessão: <code><?= htmlspecialchars(session_id()) ?></code></p>
    <p><a href="04-sessao.php">Recarregar</a> | <a href="04-sessao.php?zerar=1">Zerar</a></p>
</body>
</html>
