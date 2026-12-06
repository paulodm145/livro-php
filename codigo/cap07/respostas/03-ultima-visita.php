<?php

declare(strict_types=1);

// Exercício 3: mostrar a data da última visita guardada em um cookie
$ultimaVisita = null;
$valor = $_COOKIE['ultima_visita'] ?? '';

// O cookie pode ter sido alterado pelo usuário: aceite só um número inteiro positivo
if (ctype_digit($valor)) {
    $ultimaVisita = (int) $valor;
}

setcookie('ultima_visita', (string) time(), [
    'expires' => time() + 60 * 60 * 24 * 365,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Última visita</title>
</head>
<body>
<?php if ($ultimaVisita === null): ?>
    <p>Esta é a sua primeira visita. Seja bem-vindo!</p>
<?php else: ?>
    <p>Que bom ver você de novo! Sua última visita foi em <?= date('d/m/Y \à\s H:i', $ultimaVisita) ?>.</p>
<?php endif; ?>
</body>
</html>
