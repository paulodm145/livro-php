<?php

declare(strict_types=1);

// Guarda o tema escolhido por 30 dias
if (isset($_GET['tema']) && in_array($_GET['tema'], ['claro', 'escuro'], true)) {
    setcookie('tema', $_GET['tema'], [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    header('Location: 05-cookies.php');
    exit;
}

// O cookie vem do navegador e pode ter sido alterado: só aceite valores conhecidos
$tema = in_array($_COOKIE['tema'] ?? null, ['claro', 'escuro'], true) ? $_COOKIE['tema'] : 'claro';
$fundo = $tema === 'escuro' ? '#222' : '#fff';
$texto = $tema === 'escuro' ? '#eee' : '#222';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cookies</title>
    <style>body { background: <?= $fundo ?>; color: <?= $texto ?>; font-family: sans-serif; }</style>
</head>
<body>
    <p>Tema atual: <strong><?= $tema ?></strong></p>
    <p><a href="?tema=claro">Claro</a> | <a href="?tema=escuro">Escuro</a></p>
</body>
</html>
