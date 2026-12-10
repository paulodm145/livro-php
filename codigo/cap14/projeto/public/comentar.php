<?php

declare(strict_types=1);

// Formulário de comentário com validação por atributos.
// Uso: docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap14/projeto/public
// e abra http://localhost:8000/comentar.php

require_once __DIR__ . '/../src/carregar.php';

configurarTratamentoDeErros(
    desenvolvimento: getenv('APP_AMBIENTE') === 'desenvolvimento',
    arquivoDeLog: __DIR__ . '/../storage/erros.log',
);

iniciarSessao();

$dados = NovoComentario::aPartirDe([]);
$erros = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Formulário expirado. Volte e envie de novo.');
    }

    $dados = NovoComentario::aPartirDe($_POST);

    try {
        new Validador()->validar($dados);

        // No blog final, aqui o comentário é gravado no banco
        definirFlash('sucesso', "Obrigado, {$dados->autor}! Seu comentário aguarda aprovação.");
        redirecionar('/comentar.php');
    } catch (DadosInvalidos $excecao) {
        http_response_code(422); // Unprocessable Content: os dados chegaram, mas não servem
        $erros = $excecao;
    }
}

$flash = lerFlash();

/**
 * Monta um campo do formulário, com a mensagem de erro dele.
 */
function campo(string $nome, string $rotulo, string $valor, ?DadosInvalidos $erros, string $tipo = 'text'): string
{
    $classe = $erros?->temErro($nome) ? ' class="campo-com-erro"' : '';
    $mensagem = $erros?->primeiroErro($nome);
    $entrada = $tipo === 'textarea'
        ? '<textarea id="' . $nome . '" name="' . $nome . '" rows="5">' . e($valor) . '</textarea>'
        : '<input id="' . $nome . '" name="' . $nome . '" type="' . $tipo . '" value="' . e($valor) . '">';

    return "<div$classe><label for=\"$nome\">" . e($rotulo) . "</label>$entrada"
        . ($mensagem !== null ? '<div class="erro">' . e($mensagem) . '</div>' : '') . '</div>';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Comentar</title>
    <link rel="stylesheet" href="/estilo.css">
</head>
<body>
    <h1>Deixe seu comentário</h1>

    <?php if ($flash !== null): ?>
        <p class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif ?>

    <?php if ($erros !== null): ?>
        <div class="resumo-de-erros">
            <strong>Corrija <?= count($erros) ?> problema(s) para enviar:</strong>
            <ul>
                <?php foreach ($erros as $mensagens): ?>
                    <?php foreach ($mensagens as $mensagem): ?>
                        <li><?= e($mensagem) ?></li>
                    <?php endforeach ?>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <form method="post" class="contato" novalidate>
        <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
        <?= campo('autor', 'Nome', $dados->autor, $erros) ?>
        <?= campo('email', 'E-mail', $dados->email, $erros, 'email') ?>
        <?= campo('site', 'Site (opcional)', $dados->site, $erros, 'url') ?>
        <?= campo('texto', 'Comentário', $dados->texto, $erros, 'textarea') ?>
        <p><button class="botao">Enviar comentário</button></p>
    </form>
</body>
</html>
