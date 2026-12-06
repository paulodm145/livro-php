<?php

declare(strict_types=1);

final class Relatorio
{
    public array $linhas;

    public function __construct(
        public readonly string $nome,
    ) {
        echo "  (gerando o relatório '$nome': consulta lenta ao banco...)\n";
        $this->linhas = ['jan' => 120, 'fev' => 98, 'mar' => 143];
    }

    public function total(): int
    {
        return array_sum($this->linhas);
    }
}

// Um objeto "fantasma" (lazy ghost, PHP 8.4): existe desde já, mas só roda
// o construtor no primeiro acesso a uma propriedade
$criarPreguicoso = fn (string $nome): Relatorio => new ReflectionClass(Relatorio::class)
    ->newLazyGhost(fn (Relatorio $relatorio) => $relatorio->__construct($nome));

echo "Criando três relatórios...\n";
$nomes = ['vendas', 'visitas', 'comentarios'];
$relatorios = array_combine($nomes, array_map($criarPreguicoso, $nomes));

echo 'É um Relatorio? ' . ($relatorios['vendas'] instanceof Relatorio ? 'sim' : 'não') . "\n";
echo "Nenhum foi gerado ainda. Usando só o de visitas:\n";
echo "Total de visitas: {$relatorios['visitas']->total()}\n";

$reflexao = new ReflectionClass(Relatorio::class);
foreach ($relatorios as $nome => $relatorio) {
    // Perguntar à reflexão se o objeto já foi inicializado não o inicializa
    $estado = $reflexao->isUninitializedLazyObject($relatorio) ? 'ainda não gerado' : 'gerado';
    echo "  $nome: $estado\n";
}
