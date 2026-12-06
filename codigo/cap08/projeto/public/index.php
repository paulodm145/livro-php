<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contato.php';
require_once __DIR__ . '/../src/mensagens.php';

const PASTA_UPLOADS = __DIR__ . '/../storage/uploads';
const ARQUIVO_MENSAGENS = __DIR__ . '/../storage/mensagens.json';

iniciarSessao();

$dados = lerDadosDoContato([]);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        exit('Sessão expirada. Volte, recarregue a página e tente de novo.');
    }

    $dados = lerDadosDoContato($_POST);
    $erros = validarContato($dados);

    if ($erros === []) {
        $anexo = salvarAnexo($_FILES['anexo'] ?? null, PASTA_UPLOADS);

        if ($anexo['erro'] !== null) {
            $erros['anexo'] = $anexo['erro'];
        }
    }

    if ($erros === []) {
        salvarMensagem($dados, $anexo['arquivo'] ?? null, ARQUIVO_MENSAGENS);

        $complemento = isset($anexo['arquivo']) ? ' O anexo foi recebido.' : '';
        definirFlash('sucesso', "Obrigado, {$dados['nome']}! Sua mensagem foi enviada.$complemento");
        redirecionar('/');
    }
}

$flash = lerFlash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fale conosco</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 560px; margin: 2rem auto; padding: 0 1rem; }
        label { display: block; margin-top: 1rem; font-weight: bold; }
        input, select, textarea { width: 100%; padding: .5rem; margin-top: .25rem; box-sizing: border-box; }
        .erro { color: #b00020; font-size: .9rem; margin: .25rem 0 0; }
        .campo-com-erro { border: 2px solid #b00020; }
        .sucesso { background: #e5f4e4; padding: 1rem; border-radius: 4px; }
        button { margin-top: 1.5rem; padding: .75rem 1.5rem; }
    </style>
</head>
<body>
    <h1>Fale conosco</h1>

    <?php if ($flash !== null): ?>
        <p class="<?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">

        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="<?= e($dados['nome']) ?>"
               class="<?= isset($erros['nome']) ? 'campo-com-erro' : '' ?>">
        <?php if (isset($erros['nome'])): ?><p class="erro"><?= e($erros['nome']) ?></p><?php endif; ?>

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="<?= e($dados['email']) ?>"
               class="<?= isset($erros['email']) ? 'campo-com-erro' : '' ?>">
        <?php if (isset($erros['email'])): ?><p class="erro"><?= e($erros['email']) ?></p><?php endif; ?>

        <label for="assunto">Assunto</label>
        <select id="assunto" name="assunto" class="<?= isset($erros['assunto']) ? 'campo-com-erro' : '' ?>">
            <option value="">Escolha...</option>
            <?php foreach (ASSUNTOS as $valor => $rotulo): ?>
                <option value="<?= e($valor) ?>" <?= $dados['assunto'] === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($erros['assunto'])): ?><p class="erro"><?= e($erros['assunto']) ?></p><?php endif; ?>

        <label for="mensagem">Mensagem</label>
        <textarea id="mensagem" name="mensagem" rows="6"
                  class="<?= isset($erros['mensagem']) ? 'campo-com-erro' : '' ?>"><?= e($dados['mensagem']) ?></textarea>
        <?php if (isset($erros['mensagem'])): ?><p class="erro"><?= e($erros['mensagem']) ?></p><?php endif; ?>

        <label for="anexo">Anexo (opcional: PDF, JPG ou PNG, até 2 MB)</label>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= TAMANHO_MAXIMO_ANEXO ?>">
        <input type="file" id="anexo" name="anexo" accept=".pdf,.jpg,.jpeg,.png">
        <?php if (isset($erros['anexo'])): ?><p class="erro"><?= e($erros['anexo']) ?></p><?php endif; ?>

        <button type="submit">Enviar mensagem</button>
    </form>
</body>
</html>
