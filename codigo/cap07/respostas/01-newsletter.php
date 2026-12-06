<?php

declare(strict_types=1);

// Exercício 1: inscrição na newsletter com Post/Redirect/Get
require_once __DIR__ . '/../projeto/src/web.php';

iniciarSessao();

$email = '';
$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        exit('Sessão expirada. Recarregue a página.');
    }

    $email = trim((string) ($_POST['email'] ?? ''));

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $erro = 'Informe um e-mail válido.';
    } else {
        definirFlash('sucesso', "Pronto! Enviaremos as novidades para $email.");
        redirecionar('01-newsletter.php');
    }
}

$flash = lerFlash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Newsletter</title>
</head>
<body>
    <h1>Receba as novidades do blog</h1>

    <?php if ($flash !== null): ?>
        <p class="<?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">
        <label>E-mail: <input type="email" name="email" value="<?= e($email) ?>"></label>
        <button>Inscrever</button>
        <?php if ($erro !== null): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
    </form>
</body>
</html>
