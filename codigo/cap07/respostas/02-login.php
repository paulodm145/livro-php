<?php

declare(strict_types=1);

// Exercício 2: login e logout com sessão
require_once __DIR__ . '/../projeto/src/web.php';

// Em um sistema real, os usuários ficam no banco de dados (Capítulo 10).
// O hash abaixo foi gerado com password_hash('segredo123', PASSWORD_DEFAULT).
const USUARIOS = [
    'ana@exemplo.com' => '$2y$12$megisOKNtZ9n.2P8.DJuWuGRwUE1M/urzCGUPdVYHa3SrDnqLPydq',
];

iniciarSessao();

$erro = null;
$acao = $_GET['acao'] ?? '';

if ($acao === 'sair' && $_SERVER['REQUEST_METHOD'] === 'POST' && csrfValido($_POST['_csrf'] ?? null)) {
    $_SESSION = [];
    session_destroy();
    redirecionar('02-login.php');
}

if ($acao === 'entrar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        exit('Sessão expirada. Recarregue a página.');
    }

    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');
    $hash = USUARIOS[$email] ?? null;

    if ($hash !== null && password_verify($senha, $hash)) {
        // Novo identificador de sessão a cada login evita a fixação de sessão
        session_regenerate_id(true);
        $_SESSION['usuario'] = $email;
        redirecionar('02-login.php');
    }

    // A mesma mensagem para e-mail ou senha errados: não revele qual dos dois falhou
    $erro = 'E-mail ou senha inválidos.';
}

$usuario = $_SESSION['usuario'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Área restrita</title>
</head>
<body>
<?php if ($usuario !== null): ?>
    <h1>Bem-vindo, <?= e($usuario) ?>!</h1>
    <form method="post" action="?acao=sair">
        <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">
        <button>Sair</button>
    </form>
<?php else: ?>
    <h1>Entrar</h1>
    <?php if ($erro !== null): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
    <form method="post" action="?acao=entrar">
        <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">
        <label>E-mail: <input type="email" name="email"></label>
        <label>Senha: <input type="password" name="senha"></label>
        <button>Entrar</button>
    </form>
<?php endif; ?>
</body>
</html>
