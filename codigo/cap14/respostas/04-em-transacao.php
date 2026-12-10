<?php

declare(strict_types=1);

// Exercício 4: uma função que executa um trabalho dentro de uma transação:
// confirma se deu certo; desfaz e relança a exceção se algo falhou.
// Uso: docker compose exec php php cap14/respostas/04-em-transacao.php

require_once __DIR__ . '/../projeto/src/conexao.php';

/**
 * @template T
 * @param Closure(PDO): T $trabalho
 * @return T
 */
function emTransacao(PDO $pdo, Closure $trabalho): mixed
{
    $pdo->beginTransaction();

    try {
        $resultado = $trabalho($pdo);
        $pdo->commit();

        return $resultado;
    } catch (Throwable $erro) {
        $pdo->rollBack();

        throw $erro; // desfazer não é "resolver": quem chamou precisa saber
    }
}

$pdo = conectar();
$pdo->exec('CREATE TEMPORARY TABLE contas (nome text PRIMARY KEY, saldo int NOT NULL CHECK (saldo >= 0))');
$pdo->exec("INSERT INTO contas VALUES ('Ana', 100), ('Bruno', 50)");

function transferir(PDO $pdo, string $de, string $para, int $valor): void
{
    emTransacao($pdo, function (PDO $pdo) use ($de, $para, $valor): void {
        $pdo->prepare('UPDATE contas SET saldo = saldo + :v WHERE nome = :n')->execute(['v' => $valor, 'n' => $para]);
        $pdo->prepare('UPDATE contas SET saldo = saldo - :v WHERE nome = :n')->execute(['v' => $valor, 'n' => $de]); // CHECK pode falhar aqui
    });
}

$saldos = fn () => json_encode($pdo->query('SELECT nome, saldo FROM contas ORDER BY nome')->fetchAll(PDO::FETCH_KEY_PAIR));

transferir($pdo, 'Ana', 'Bruno', 30);
echo 'Depois de transferir 30: ' . $saldos() . "\n";

try {
    transferir($pdo, 'Bruno', 'Ana', 500); // Bruno não tem 500
} catch (PDOException $erro) {
    echo "Falhou ({$erro->getCode()}): nada mudou → " . $saldos() . "\n";
}
