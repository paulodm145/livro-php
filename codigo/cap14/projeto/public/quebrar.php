<?php

declare(strict_types=1);

// Uma página com defeito, para ver a página de erro.
// Em desenvolvimento (APP_AMBIENTE=desenvolvimento no .env), mostra os detalhes;
// em produção, só o código, que também aparece no log (storage/erros.log).

require_once __DIR__ . '/../src/carregar.php';

configurarTratamentoDeErros(
    desenvolvimento: getenv('APP_AMBIENTE') === 'desenvolvimento',
    arquivoDeLog: __DIR__ . '/../storage/erros.log',
);

function lerAgendaDePublicacao(string $arquivo): array
{
    try {
        // O arquivo não existe: o aviso do PHP vira ErrorException
        return json_decode(file_get_contents($arquivo), true, flags: JSON_THROW_ON_ERROR);
    } catch (ErrorException $erro) {
        throw new RuntimeException('Não foi possível carregar a agenda de publicação.', previous: $erro);
    }
}

$agenda = lerAgendaDePublicacao(__DIR__ . '/../storage/agenda.json');
echo 'Nunca chega aqui.';
