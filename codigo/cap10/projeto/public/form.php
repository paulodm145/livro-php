<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();
$pdo = conectar();

// Com ?id=7 o formulário edita; sem id, cadastra um contato novo
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$contato = $id !== null ? buscarContato($pdo, $id) : null;

if ($id !== null && $contato === null) {
    http_response_code(404);
    exit('Contato não encontrado.');
}

$dados = $contato ?? lerDadosDoContato([]);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Formulário expirado. Volte e tente de novo.');
    }

    $dados = lerDadosDoContato($_POST);
    $erros = validarContato($dados);

    if ($erros === []) {
        try {
            if ($id === null) {
                $id = criarContato($pdo, $dados);
                definirFlash('sucesso', "Contato \"{$dados['nome']}\" cadastrado.");
            } else {
                atualizarContato($pdo, $id, $dados);
                definirFlash('sucesso', "Contato \"{$dados['nome']}\" atualizado.");
            }

            redirecionar('index.php');
        } catch (PDOException $erro) {
            if (!emailRepetido($erro)) {
                throw $erro; // erro inesperado: deixa o PHP registrar no log
            }

            $erros['email'] = 'Já existe um contato com este e-mail.';
        }
    }
}

$titulo = $contato === null ? 'Novo contato' : 'Editar contato';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <h1><?= e($titulo) ?></h1>

    <form class="contato" method="post">
        <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">

        <label for="nome">Nome</label>
        <input id="nome" name="nome" value="<?= e($dados['nome']) ?>" required maxlength="100">
        <?php if (isset($erros['nome'])): ?><span class="erro"><?= e($erros['nome']) ?></span><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="<?= e($dados['email']) ?>" required>
        <?php if (isset($erros['email'])): ?><span class="erro"><?= e($erros['email']) ?></span><?php endif; ?>

        <label for="telefone">Telefone</label>
        <input id="telefone" name="telefone" value="<?= e($dados['telefone']) ?>" placeholder="(11) 91234-5678">
        <?php if (isset($erros['telefone'])): ?><span class="erro"><?= e($erros['telefone']) ?></span><?php endif; ?>

        <label for="empresa">Empresa</label>
        <input id="empresa" name="empresa" value="<?= e($dados['empresa']) ?>">

        <label for="observacoes">Observações</label>
        <textarea id="observacoes" name="observacoes" rows="3"><?= e($dados['observacoes']) ?></textarea>

        <label><input type="checkbox" name="favorito" <?= $dados['favorito'] ? 'checked' : '' ?>> Favorito</label>

        <p>
            <button class="botao">Salvar</button>
            <a class="botao secundario" href="index.php">Cancelar</a>
        </p>
    </form>
</body>
</html>
