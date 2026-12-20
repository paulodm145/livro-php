<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use InvalidArgumentException;
use LogicException;
use ReflectionClass;

/**
 * Descobre os canais pelo atributo #[Canal] e monta cada um
 * preenchendo os parâmetros marcados com #[Configuracao].
 */
final class RegistroDeCanais
{
    /** @var array<string, ReflectionClass<Notificador>> nome do canal => classe */
    private array $classes = [];

    /**
     * @param list<class-string> $classes classes candidatas
     * @param array<string, string> $configuracao chave => valor (normalmente vindo do .env)
     */
    public function __construct(
        array $classes,
        #[\SensitiveParameter] private array $configuracao,
    ) {
        foreach ($classes as $classe) {
            $reflexao = new ReflectionClass($classe);
            $atributos = $reflexao->getAttributes(Canal::class);

            if ($atributos === []) {
                continue; // não é um canal: ignorada
            }

            if (!$reflexao->implementsInterface(Notificador::class)) {
                throw new LogicException("$classe tem #[Canal], mas não implementa Notificador.");
            }

            $canal = $atributos[0]->newInstance();
            $this->classes[$canal->nome] = $reflexao;
        }
    }

    /** @return array<string, string> nome => descrição */
    public function disponiveis(): array
    {
        return array_map(
            fn (ReflectionClass $r): string => $r->getAttributes(Canal::class)[0]->newInstance()->descricao,
            $this->classes,
        );
    }

    public function criar(string $nome): Notificador
    {
        $reflexao = $this->classes[$nome]
            ?? throw new InvalidArgumentException("Canal desconhecido: $nome. Opções: " . implode(', ', array_keys($this->classes)));

        $argumentos = [];

        foreach ($reflexao->getConstructor()?->getParameters() ?? [] as $parametro) {
            $chave = array_first($parametro->getAttributes(Configuracao::class))?->newInstance()->chave
                ?? throw new LogicException("O parâmetro \${$parametro->name} de {$reflexao->name} não tem #[Configuracao].");

            $argumentos[$parametro->name] = $this->configuracao[$chave]
                ?? throw new LogicException("Falta a configuração '$chave' para o canal $nome.");
        }

        return $reflexao->newInstanceArgs($argumentos); // argumentos nomeados (chaves do array)
    }

    public function criarVarios(string ...$nomes): NotificadorMultiplo
    {
        return new NotificadorMultiplo(...array_map($this->criar(...), $nomes));
    }
}
