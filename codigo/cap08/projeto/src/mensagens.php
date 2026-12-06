<?php

declare(strict_types=1);

/**
 * Lê todas as mensagens gravadas no arquivo JSON.
 *
 * @return list<array{id: int, nome: string, email: string, assunto: string, mensagem: string, anexo: ?string, recebidaEm: string}>
 */
function lerMensagens(string $arquivo): array
{
    if (!is_file($arquivo)) {
        return [];
    }

    $conteudo = file_get_contents($arquivo);

    if ($conteudo === false || trim($conteudo) === '') {
        return [];
    }

    return json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);
}

/**
 * Acrescenta uma mensagem ao arquivo JSON e devolve a mensagem gravada.
 *
 * O arquivo fica travado do momento da leitura até o fim da escrita,
 * para que dois envios ao mesmo tempo não apaguem um ao outro.
 */
function salvarMensagem(array $dados, ?string $anexo, string $arquivo): array
{
    $recurso = fopen($arquivo, 'c+');  // abre para ler e escrever; cria se não existir

    if ($recurso === false || !flock($recurso, LOCK_EX)) {
        throw new RuntimeException("Não foi possível abrir $arquivo.");
    }

    try {
        $conteudo = stream_get_contents($recurso);
        $mensagens = trim($conteudo) === '' ? [] : json_decode($conteudo, true, flags: JSON_THROW_ON_ERROR);

        $ultima = array_last($mensagens);

        $mensagem = [
            'id' => ($ultima['id'] ?? 0) + 1,
            'nome' => $dados['nome'],
            'email' => $dados['email'],
            'assunto' => $dados['assunto'],
            'mensagem' => $dados['mensagem'],
            'anexo' => $anexo,
            // Guardamos em UTC, no formato ISO 8601; a conversão para o fuso
            // de quem lê acontece só na hora de exibir
            'recebidaEm' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format(DATE_ATOM),
        ];

        $mensagens[] = $mensagem;

        $json = json_encode(
            $mensagens,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        // Volta ao início, apaga o conteúdo antigo e grava o novo
        ftruncate($recurso, 0);
        rewind($recurso);
        fwrite($recurso, $json . "\n");
        fflush($recurso);
    } finally {
        flock($recurso, LOCK_UN);
        fclose($recurso);
    }

    return $mensagem;
}

/**
 * Converte a data gravada (UTC) para o fuso de quem vai ler.
 */
function formatarRecebimento(string $dataIso, string $fuso = 'America/Sao_Paulo'): string
{
    return (new DateTimeImmutable($dataIso))
        ->setTimezone(new DateTimeZone($fuso))
        ->format('d/m/Y H:i');
}

/**
 * Impede que uma planilha interprete o texto como fórmula (injeção de CSV).
 */
function protegerCelula(string $valor): string
{
    return preg_match('/^[=+\-@\t\r]/', $valor) === 1 ? "'" . $valor : $valor;
}

/**
 * Escreve as mensagens em formato CSV no recurso informado.
 *
 * @param resource $saida
 */
function exportarCsv(array $mensagens, $saida): void
{
    $opcoes = ['separator' => ';', 'enclosure' => '"', 'escape' => ''];

    fputcsv($saida, ['id', 'recebida em', 'nome', 'e-mail', 'assunto', 'mensagem', 'anexo'], ...$opcoes);

    foreach ($mensagens as $mensagem) {
        fputcsv($saida, [
            $mensagem['id'],
            formatarRecebimento($mensagem['recebidaEm']),
            protegerCelula($mensagem['nome']),
            protegerCelula($mensagem['email']),
            ASSUNTOS[$mensagem['assunto']] ?? $mensagem['assunto'],
            protegerCelula($mensagem['mensagem']),
            $mensagem['anexo'] ?? '',
        ], ...$opcoes);
    }
}
