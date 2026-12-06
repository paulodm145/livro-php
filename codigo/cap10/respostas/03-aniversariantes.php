<?php

declare(strict_types=1);

// Exercício 3: aniversariantes de um mês (o atual, se nenhum for informado).
// Uso: php cap10/respostas/03-aniversariantes.php [mês]

require_once __DIR__ . '/../projeto/src/conexao.php';

$mes = (int) ($argv[1] ?? date('n'));

if ($mes < 1 || $mes > 12) {
    fwrite(STDERR, "Informe um mês de 1 a 12.\n");
    exit(1);
}

$consulta = conectar()->prepare(
    "SELECT nome, to_char(aniversario, 'DD/MM') AS dia
       FROM contatos
      WHERE extract(month FROM aniversario) = :mes
      ORDER BY extract(day FROM aniversario), nome"
);
$consulta->execute(['mes' => $mes]);
$aniversariantes = $consulta->fetchAll(PDO::FETCH_KEY_PAIR);

$nomeDoMes = IntlDateFormatter::formatObject(new DateTimeImmutable("2000-$mes-01"), 'MMMM', 'pt_BR');
echo "Aniversariantes de $nomeDoMes: " . count($aniversariantes) . "\n";

foreach ($aniversariantes as $nome => $dia) {
    echo "  $dia  $nome\n";
}
