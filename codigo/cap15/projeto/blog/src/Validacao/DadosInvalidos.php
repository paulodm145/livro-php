<?php

declare(strict_types=1);

namespace Blog\Validacao;

use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use LogicException;

/**
 * Os dados enviados pelo usuário não passaram na validação.
 * Carrega TODOS os erros, agrupados por campo, para a tela mostrar cada um no seu lugar.
 *
 * @implements IteratorAggregate<string, list<string>>
 */
final class DadosInvalidos extends InvalidArgumentException implements Countable, IteratorAggregate
{
    /**
     * @param array<string, list<string>> $erros campo => mensagens
     */
    public function __construct(
        public readonly array $erros,
    ) {
        if ($erros === []) {
            throw new LogicException('DadosInvalidos precisa de pelo menos um erro.');
        }

        parent::__construct(sprintf('%d campo(s) com problema: %s.', count($erros), implode(', ', array_keys($erros))));
    }

    public function temErro(string $campo): bool
    {
        return isset($this->erros[$campo]);
    }

    public function primeiroErro(string $campo): ?string
    {
        return array_first($this->erros[$campo] ?? []);
    }

    #[\Override]
    public function count(): int
    {
        return array_sum(array_map(count(...), $this->erros));
    }

    #[\Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->erros);
    }
}
