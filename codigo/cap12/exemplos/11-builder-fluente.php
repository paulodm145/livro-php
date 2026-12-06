<?php

declare(strict_types=1);

/**
 * Monta um SELECT de posts com segurança, peça por peça.
 * Imutável: cada método devolve uma NOVA consulta, então uma consulta-base
 * pode ser reaproveitada sem que um uso interfira no outro.
 */
final readonly class ConsultaDePosts
{
    // Lista de permissões: só estas colunas podem ir no ORDER BY (Capítulo 10)
    private const array ORDENAVEIS = ['titulo', 'publicado_em', 'criado_em'];

    /**
     * @param list<string> $condicoes
     * @param array<string, mixed> $parametros
     */
    private function __construct(
        private array $condicoes = [],
        private array $parametros = [],
        private string $ordem = 'publicado_em DESC',
        private ?int $limite = null,
    ) {
    }

    public static function nova(): static
    {
        return new static();
    }

    public function publicados(): static
    {
        return $this->onde("status = 'publicado'");
    }

    public function daCategoria(int $categoriaId): static
    {
        return $this->onde('categoria_id = :categoria', ['categoria' => $categoriaId]);
    }

    public function buscando(string $texto): static
    {
        return trim($texto) === ''
            ? $this
            : $this->onde('titulo ILIKE :busca', ['busca' => '%' . trim($texto) . '%']);
    }

    public function ordenadaPor(string $coluna, bool $crescente = false): static
    {
        if (!in_array($coluna, self::ORDENAVEIS, true)) {
            throw new InvalidArgumentException("Não é possível ordenar por '$coluna'.");
        }

        return clone($this, ['ordem' => $coluna . ($crescente ? ' ASC' : ' DESC')]);
    }

    public function limitadaA(int $limite): static
    {
        return clone($this, ['limite' => max(1, $limite)]);
    }

    /** @return array{sql: string, parametros: array<string, mixed>} */
    public function montar(): array
    {
        $sql = 'SELECT id, titulo FROM posts';
        $sql .= $this->condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $this->condicoes);
        $sql .= " ORDER BY {$this->ordem}";
        $sql .= $this->limite === null ? '' : " LIMIT {$this->limite}";

        return ['sql' => $sql, 'parametros' => $this->parametros];
    }

    private function onde(string $condicao, array $parametros = []): static
    {
        return clone($this, [
            'condicoes' => [...$this->condicoes, $condicao],
            'parametros' => [...$this->parametros, ...$parametros],
        ]);
    }
}

$base = ConsultaDePosts::nova()->publicados();

// A mesma base gera duas consultas diferentes, sem uma afetar a outra
$recentes = $base->limitadaA(3);
$busca = $base->daCategoria(1)->buscando('php')->ordenadaPor('titulo', crescente: true);

foreach (['base' => $base, 'recentes' => $recentes, 'busca' => $busca] as $nome => $consulta) {
    ['sql' => $sql, 'parametros' => $parametros] = $consulta->montar();
    echo str_pad($nome, 9) . "$sql\n" . str_repeat(' ', 9) . json_encode($parametros, JSON_UNESCAPED_UNICODE) . "\n";
}

try {
    $base->ordenadaPor('titulo; DROP TABLE posts');
} catch (InvalidArgumentException $erro) {
    echo "Recusado: {$erro->getMessage()}\n";
}
