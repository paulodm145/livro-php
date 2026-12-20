<?php

declare(strict_types=1);

// Exercício 4: copie para projeto/blog/src/Servicos/.

namespace Blog\Servicos;

use DateTimeImmutable;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * Limita quantos comentários a mesma pessoa (e-mail) envia em uma janela de tempo.
 * Escrito com TDD: veja os passos em ../PASSOS.md.
 */
final class LimitadorDeComentarios
{
    /** @var array<string, list<DateTimeImmutable>> e-mail => horários dos envios */
    private array $envios = [];

    public function __construct(
        private readonly ClockInterface $relogio,
        private readonly int $maximo = 3,
        private readonly int $janelaEmSegundos = 600,
    ) {
        if ($maximo < 1 || $janelaEmSegundos < 1) {
            throw new InvalidArgumentException('O máximo e a janela precisam ser positivos.');
        }
    }

    public function podeComentar(string $email): bool
    {
        return count($this->enviosRecentes($email)) < $this->maximo;
    }

    public function registrar(string $email): void
    {
        $chave = $this->chave($email);
        $this->envios[$chave] = [...$this->enviosRecentes($email), $this->relogio->now()];
    }

    /**
     * Quantos segundos faltam para a pessoa poder comentar de novo (0 = já pode).
     */
    public function segundosParaLiberar(string $email): int
    {
        if ($this->podeComentar($email)) {
            return 0;
        }

        $maisAntigo = $this->enviosRecentes($email)[0];
        $liberaEm = $maisAntigo->getTimestamp() + $this->janelaEmSegundos;

        return max(0, $liberaEm - $this->relogio->now()->getTimestamp());
    }

    /**
     * @return list<DateTimeImmutable>
     */
    private function enviosRecentes(string $email): array
    {
        $limite = $this->relogio->now()->getTimestamp() - $this->janelaEmSegundos;

        return array_values(array_filter(
            $this->envios[$this->chave($email)] ?? [],
            fn (DateTimeImmutable $quando): bool => $quando->getTimestamp() > $limite,
        ));
    }

    private function chave(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
