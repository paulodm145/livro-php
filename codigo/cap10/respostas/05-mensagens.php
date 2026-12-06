<?php

declare(strict_types=1);

// Exercício 5: as funções do Capítulo 8, agora gravando no PostgreSQL.
// Elas devolvem os mesmos arrays de antes, então as páginas mensagens.php
// e exportar.php continuam funcionando; só troca o arquivo pelo $pdo.

/**
 * Lê as mensagens, da mais antiga para a mais nova.
 */
function lerMensagens(PDO $pdo): array
{
    return $pdo->query(
        "SELECT id, nome, email, assunto, mensagem, anexo,
                to_char(recebida_em AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"+00:00\"') AS \"recebidaEm\"
           FROM mensagens
          ORDER BY id"
    )->fetchAll();
}

/**
 * Grava uma mensagem e devolve a mensagem gravada.
 * Sem flock(): o banco cuida de vários envios ao mesmo tempo, e o id
 * vem da coluna IDENTITY, que nunca se repete.
 */
function salvarMensagem(PDO $pdo, array $dados, ?string $anexo): array
{
    $consulta = $pdo->prepare(
        "INSERT INTO mensagens (nome, email, assunto, mensagem, anexo)
         VALUES (:nome, :email, :assunto, :mensagem, :anexo)
         RETURNING id, nome, email, assunto, mensagem, anexo,
                   to_char(recebida_em AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"+00:00\"') AS \"recebidaEm\""
    );
    $consulta->execute([
        'nome' => $dados['nome'],
        'email' => $dados['email'],
        'assunto' => $dados['assunto'],
        'mensagem' => $dados['mensagem'],
        'anexo' => $anexo,
    ]);

    return $consulta->fetch();
}

// Demonstração (rode no terminal)
if (PHP_SAPI === 'cli' && realpath($argv[0]) === __FILE__) {
    require_once __DIR__ . '/../projeto/src/conexao.php';

    $pdo = conectar();
    $pdo->exec(file_get_contents(__DIR__ . '/05-mensagens.sql'));

    $gravada = salvarMensagem($pdo, [
        'nome' => 'Rita',
        'email' => 'rita@exemplo.com',
        'assunto' => 'duvida',
        'mensagem' => 'O livro tem versão impressa?',
    ], null);

    print_r($gravada);
    echo 'Total no banco: ' . count(lerMensagens($pdo)) . "\n";

    $pdo->exec('DROP TABLE mensagens'); // limpa a demonstração
}
