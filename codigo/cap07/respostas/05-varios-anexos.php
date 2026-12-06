<?php

declare(strict_types=1);

// Exercício 5 (desafio): enviar até 3 anexos de uma vez
require_once __DIR__ . '/../projeto/src/web.php';
require_once __DIR__ . '/../projeto/src/contato.php';

const PASTA_UPLOADS = __DIR__ . '/../projeto/storage/uploads';
const MAXIMO_DE_ANEXOS = 3;

/**
 * Converte $_FILES['campo'] de um input "multiple" em uma lista de arquivos,
 * cada um no mesmo formato de um upload simples.
 *
 * @return list<array{name: string, type: string, tmp_name: string, error: int, size: int}>
 */
function organizarArquivos(array $campo): array
{
    $arquivos = [];

    foreach (array_keys($campo['name']) as $indice) {
        $arquivos[] = [
            'name' => $campo['name'][$indice],
            'type' => $campo['type'][$indice],
            'tmp_name' => $campo['tmp_name'][$indice],
            'error' => $campo['error'][$indice],
            'size' => $campo['size'][$indice],
        ];
    }

    // Descarta os campos vazios
    return array_values(array_filter(
        $arquivos,
        fn (array $arquivo): bool => $arquivo['error'] !== UPLOAD_ERR_NO_FILE,
    ));
}

iniciarSessao();

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        exit('Sessão expirada. Recarregue a página.');
    }

    $arquivos = isset($_FILES['anexos']) ? organizarArquivos($_FILES['anexos']) : [];

    if ($arquivos === []) {
        $erros[] = 'Escolha pelo menos um arquivo.';
    } elseif (count($arquivos) > MAXIMO_DE_ANEXOS) {
        $erros[] = 'Envie no máximo ' . MAXIMO_DE_ANEXOS . ' arquivos.';
    } else {
        // Simplificação: se um arquivo falhar, os anteriores já foram salvos.
        // Em um sistema real, valide todos antes e só depois grave.
        $salvos = [];

        foreach ($arquivos as $arquivo) {
            $resultado = salvarAnexo($arquivo, PASTA_UPLOADS);

            if ($resultado['erro'] !== null) {
                $erros[] = "{$arquivo['name']}: {$resultado['erro']}";
            } else {
                $salvos[] = $resultado['arquivo'];
            }
        }

        if ($erros === []) {
            definirFlash('sucesso', count($salvos) . ' arquivo(s) recebido(s).');
            redirecionar('05-varios-anexos.php');
        }
    }
}

$flash = lerFlash();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Vários anexos</title>
</head>
<body>
    <?php if ($flash !== null): ?>
        <p class="<?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif; ?>

    <?php foreach ($erros as $erro): ?>
        <p class="erro"><?= e($erro) ?></p>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">
        <input type="file" name="anexos[]" multiple accept=".pdf,.jpg,.jpeg,.png">
        <button>Enviar</button>
    </form>
</body>
</html>
