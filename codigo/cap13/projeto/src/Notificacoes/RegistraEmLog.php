<?php

declare(strict_types=1);

/**
 * Trait com o registro de log que qualquer classe pode reaproveitar.
 */
trait RegistraEmLog
{
    /** @var list<string> */
    public private(set) array $log = [];

    private function registrar(string $mensagem, DateTimeImmutable $quando): void
    {
        $this->log[] = '[' . $quando->format('d/m H:i') . '] ' . $mensagem;
    }
}
