<?php

declare(strict_types=1);

namespace Blog\Validacao;

/**
 * Toda regra de validação é um atributo que implementa esta interface.
 */
interface Regra
{
    /**
     * Devolve a mensagem de erro, ou null se o valor estiver correto.
     * Só é chamada para valores preenchidos: campos vazios são assunto da regra Obrigatorio.
     */
    public function validar(mixed $valor, string $rotulo): ?string;
}
