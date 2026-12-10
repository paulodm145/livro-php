<?php

declare(strict_types=1);

// 1. Avisos (warnings) do PHP viram exceções: assim, um try/catch consegue tratá-los
set_error_handler(function (int $nivel, string $mensagem, string $arquivo, int $linha): bool {
    if (!(error_reporting() & $nivel)) {
        return false; // nível desligado (ou silenciado com @): deixa o PHP seguir
    }

    throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
});

try {
    $conteudo = file_get_contents('/arquivo/que/nao/existe.txt');
} catch (ErrorException $erro) {
    echo "Capturado: {$erro->getMessage()}\n";
}

try {
    $lista = ['a', 'b'];
    echo $lista[5];
} catch (ErrorException $erro) {
    echo "Capturado: {$erro->getMessage()}\n";
}

// 2. A última rede de proteção: exceções que ninguém capturou
$arquivoDeLog = sys_get_temp_dir() . '/erros-' . getmypid() . '.log';

set_exception_handler(function (Throwable $erro) use ($arquivoDeLog): void {
    $codigo = bin2hex(random_bytes(4)); // identifica a ocorrência no log

    // Para o desenvolvedor: tudo, no log
    error_log(
        sprintf("[%s] %s: %s em %s:%d\n", $codigo, $erro::class, $erro->getMessage(), basename($erro->getFile()), $erro->getLine()),
        3,
        $arquivoDeLog,
    );

    // Para o usuário: uma mensagem curta, sem detalhes técnicos
    echo "\nDesculpe, algo deu errado. Se precisar de ajuda, informe o código $codigo.\n";
    echo "\nConteúdo do log:\n" . preg_replace('/\[\w{8}\]/', '[código]', file_get_contents($arquivoDeLog));
    unlink($arquivoDeLog);
});

// PHP 8.5: dá para consultar quem está tratando os erros
echo 'Tratador de exceções instalado? ' . (get_exception_handler() !== null ? 'sim' : 'não') . "\n";

function carregarPost(int $id): never
{
    throw new RuntimeException("Post $id não encontrado no cache.");
}

carregarPost(42);
echo "Esta linha nunca roda: depois do tratador global, o script termina.\n";
