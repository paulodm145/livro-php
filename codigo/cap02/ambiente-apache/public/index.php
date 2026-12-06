<?php

declare(strict_types=1);

$verificacoes = [];

// 1. Versão do PHP
$verificacoes['PHP'] = 'Versão ' . PHP_VERSION;

// 2. Extensão do PostgreSQL
$verificacoes['Extensão pdo_pgsql'] = extension_loaded('pdo_pgsql') ? 'Instalada' : 'Não encontrada';

// 3. Conexão com o banco
try {
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT'), getenv('POSTGRES_DB'));
    $pdo = new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'));
    $versaoBanco = $pdo->query('SHOW server_version')->fetchColumn();
    $verificacoes['PostgreSQL'] = 'Conectado, versão ' . $versaoBanco;
} catch (PDOException $e) {
    $verificacoes['PostgreSQL'] = 'Erro ao conectar: ' . $e->getMessage();
}

// 4. Fuso horário
$verificacoes['Fuso horário'] = date_default_timezone_get() . ' (agora: ' . date('d/m/Y H:i') . ')';

// 5. Servidor web
$verificacoes['Servidor web'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Desconhecido';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Ambiente do livro</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 3rem auto; padding: 0 1rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>O ambiente está funcionando</h1>
    <table>
        <?php foreach ($verificacoes as $item => $resultado): ?>
            <tr>
                <th><?= htmlspecialchars($item) ?></th>
                <td><?= htmlspecialchars($resultado) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
