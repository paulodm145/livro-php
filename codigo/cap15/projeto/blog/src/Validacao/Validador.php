<?php

declare(strict_types=1);

namespace Blog\Validacao;

use Blog\Validacao\Regras\Obrigatorio;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;

/**
 * Lê os atributos de validação das propriedades de um objeto e confere cada valor.
 */
final class Validador
{
    /** @var array<class-string, array<string, array{rotulo: string, obrigatorio: bool, regras: list<Regra>}>> */
    private array $cache = [];

    /**
     * @throws DadosInvalidos com todos os erros encontrados
     */
    public function validar(object $dados): void
    {
        $erros = [];

        foreach ($this->regrasDe($dados::class) as $campo => ['rotulo' => $rotulo, 'obrigatorio' => $obrigatorio, 'regras' => $regras]) {
            $valor = $dados->$campo;

            // Vazio: só importa se for obrigatório; as outras regras não se aplicam
            if (Obrigatorio::estaVazio($valor)) {
                if ($obrigatorio) {
                    $erros[$campo][] = new Obrigatorio()->validar($valor, $rotulo);
                }
                continue;
            }

            foreach ($regras as $regra) {
                $mensagem = $regra->validar($valor, $rotulo);
                if ($mensagem !== null) {
                    $erros[$campo][] = $mensagem;
                }
            }
        }

        if ($erros !== []) {
            throw new DadosInvalidos($erros);
        }
    }

    /**
     * Monta (uma vez por classe) a lista de regras de cada propriedade.
     *
     * @return array<string, array{rotulo: string, obrigatorio: bool, regras: list<Regra>}>
     */
    private function regrasDe(string $classe): array
    {
        if (isset($this->cache[$classe])) {
            return $this->cache[$classe];
        }

        $campos = [];

        foreach (new ReflectionClass($classe)->getProperties(ReflectionProperty::IS_PUBLIC) as $propriedade) {
            // IS_INSTANCEOF: traz todo atributo que implementa Regra, seja qual for a classe
            $regras = array_map(
                fn (ReflectionAttribute $atributo): Regra => $atributo->newInstance(),
                $propriedade->getAttributes(Regra::class, ReflectionAttribute::IS_INSTANCEOF),
            );

            if ($regras === []) {
                continue;
            }

            $rotulo = array_first($propriedade->getAttributes(Rotulo::class))?->newInstance()->texto
                ?? ucfirst($propriedade->getName());

            $campos[$propriedade->getName()] = [
                'rotulo' => $rotulo,
                'obrigatorio' => array_any($regras, fn (Regra $regra): bool => $regra instanceof Obrigatorio),
                'regras' => array_values(array_filter($regras, fn (Regra $regra): bool => !$regra instanceof Obrigatorio)),
            ];
        }

        return $this->cache[$classe] = $campos;
    }
}
