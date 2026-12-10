<?php

declare(strict_types=1);

/**
 * Classe abstrata: não pode ser instanciada; serve de base para as filhas.
 * O método exportar() define o roteiro (o "molde do algoritmo"),
 * e cada filha preenche só as etapas que mudam.
 */
abstract class Exportador
{
    /** @param list<array<string, string|int>> $linhas */
    final public function exportar(array $linhas): string
    {
        if ($linhas === []) {
            return $this->vazio();
        }

        $saida = $this->cabecalho(array_keys($linhas[0]));
        foreach ($linhas as $linha) {
            $saida .= $this->linha($linha);
        }

        return $saida;
    }

    // Etapas que toda filha É OBRIGADA a escrever
    abstract protected function cabecalho(array $colunas): string;

    abstract protected function linha(array $valores): string;

    // Etapa com comportamento padrão, que a filha PODE trocar
    protected function vazio(): string
    {
        return "(nenhum dado)\n";
    }
}

final class ExportadorCsv extends Exportador
{
    protected function cabecalho(array $colunas): string
    {
        return implode(';', $colunas) . "\n";
    }

    protected function linha(array $valores): string
    {
        return implode(';', $valores) . "\n";
    }
}

final class ExportadorMarkdown extends Exportador
{
    protected function cabecalho(array $colunas): string
    {
        return '| ' . implode(' | ', $colunas) . " |\n" . str_repeat('|---', count($colunas)) . "|\n";
    }

    protected function linha(array $valores): string
    {
        return '| ' . implode(' | ', $valores) . " |\n";
    }

    #[\Override]
    protected function vazio(): string
    {
        return "_Nenhum post encontrado._\n";
    }
}

$posts = [
    ['titulo' => 'Novidades do PHP 8.6', 'visitas' => 1520],
    ['titulo' => 'Docker para quem está começando', 'visitas' => 980],
];

foreach ([new ExportadorCsv(), new ExportadorMarkdown()] as $exportador) {
    echo $exportador->exportar($posts) . "\n";
}
echo (new ExportadorMarkdown())->exportar([]);

try {
    new Exportador();
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
