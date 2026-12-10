<?php

declare(strict_types=1);

/**
 * Lê um arquivo de configuração em JSON.
 */
function lerConfiguracao(string $arquivo): array
{
    echo "  abrindo $arquivo\n";
    $conteudo = @file_get_contents($arquivo)
        ?: throw new RuntimeException("Não consegui ler $arquivo."); // throw como expressão (PHP 8.0)

    return json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);
}

function carregar(string $arquivo): array
{
    try {
        return lerConfiguracao($arquivo);
    } catch (RuntimeException | JsonException $erro) { // vários tipos no mesmo catch
        echo '  problema: ' . $erro::class . ': ' . $erro->getMessage() . "\n";

        return ['tema' => 'claro']; // um padrão seguro
    } finally {
        // Roda SEMPRE: depois do return do try, depois do catch, e até se nada for capturado
        echo "  finally: fim da tentativa com $arquivo\n";
    }
}

$pasta = sys_get_temp_dir() . '/config-' . getmypid();
mkdir($pasta);
file_put_contents("$pasta/ok.json", '{"tema": "escuro", "postsPorPagina": 10}');
file_put_contents("$pasta/quebrado.json", '{"tema": "escuro",}');

foreach (['ok.json', 'quebrado.json', 'nao-existe.json'] as $nome) {
    echo "$nome:\n";
    $configuracao = carregar("$pasta/$nome");
    echo '  resultado: ' . json_encode($configuracao) . "\n";
}

// catch sem variável (PHP 8.0): quando a exceção em si não interessa
function ehJsonValido(string $texto): bool
{
    try {
        json_decode($texto, flags: JSON_THROW_ON_ERROR);

        return true;
    } catch (JsonException) {
        return false;
    }
}

var_dump(ehJsonValido('[1, 2]'), ehJsonValido('[1, 2'));
array_map(unlink(...), glob("$pasta/*"));
rmdir($pasta);
