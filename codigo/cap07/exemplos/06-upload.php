<?php

declare(strict_types=1);

$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $arquivo = $_FILES['foto'] ?? null;

    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        $mensagem = 'Escolha um arquivo.';
    } elseif ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $mensagem = 'Erro no envio (código ' . $arquivo['error'] . ').';
    } else {
        // Confere o tipo real pelo conteúdo, e não pelo nome
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        $mensagem = sprintf(
            'Recebido: %s, %s, %d bytes.',
            $arquivo['name'],
            $tipo,
            $arquivo['size'],
        );
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Upload</title>
</head>
<body>
    <form method="post" enctype="multipart/form-data">
        <input type="file" name="foto">
        <button>Enviar</button>
    </form>

    <?php if ($mensagem !== null): ?>
        <p><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <pre><?= htmlspecialchars(print_r($_FILES, true)) ?></pre>
</body>
</html>
