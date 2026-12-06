<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Os detalhes técnicos vão para um arquivo de log, longe da tela
$arquivoDeLog = sys_get_temp_dir() . '/erros-do-banco.log';
ini_set('error_log', $arquivoDeLog);
file_put_contents($arquivoDeLog, ''); // começa com o log vazio a cada execução

/**
 * Traduz os erros mais comuns do banco em mensagens para o usuário.
 */
function mensagemDeErro(PDOException $erro): string
{
    // O código SQLSTATE identifica o tipo de erro, em qualquer banco
    return match ($erro->getCode()) {
        '23505' => 'Já existe um registro com esse valor.',
        '23503', '23001' => 'O registro relacionado não existe ou ainda está em uso.',
        '23514' => 'Algum valor não respeita as regras do cadastro.',
        '23502' => 'Um campo obrigatório ficou em branco.',
        default => 'Não foi possível concluir a operação. Tente de novo mais tarde.',
    };
}

$testes = [
    'slug repetido' => "INSERT INTO categorias (nome, slug) VALUES ('PHP de novo', 'php')",
    'autor inexistente' => "INSERT INTO posts (autor_id, titulo, slug, conteudo) VALUES (999, 'T', 't', 'C')",
    'status inválido' => "UPDATE posts SET status = 'arquivado' WHERE id = 1",
    'excluir usuário com posts' => 'DELETE FROM usuarios WHERE id = 1',
    'tabela que não existe' => 'SELECT * FROM artigos',
];

foreach ($testes as $descricao => $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $erro) {
        echo mb_str_pad($descricao, 27) . "SQLSTATE {$erro->getCode()} → " . mensagemDeErro($erro) . "\n";

        // A mensagem técnica vai para o log, nunca para a tela do usuário
        error_log('[banco] ' . $erro->getMessage());
    }
}

echo "\nDetalhes técnicos gravados em $arquivoDeLog:\n";
echo file_get_contents($arquivoDeLog);
