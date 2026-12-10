<?php

declare(strict_types=1);

// Em vez de números mágicos em getCode(), um enum descreve cada erro da API do blog:
// a mensagem para o usuário, o status HTTP e se vale a pena tentar de novo.
enum CodigoDeErro: string
{
    case PostNaoEncontrado = 'post_nao_encontrado';
    case SemPermissao = 'sem_permissao';
    case DadosInvalidos = 'dados_invalidos';
    case ServicoIndisponivel = 'servico_indisponivel';

    public function statusHttp(): int
    {
        return match ($this) {
            self::PostNaoEncontrado => 404,
            self::SemPermissao => 403,
            self::DadosInvalidos => 422,
            self::ServicoIndisponivel => 503,
        };
    }

    public function mensagem(): string
    {
        return match ($this) {
            self::PostNaoEncontrado => 'O post pedido não existe.',
            self::SemPermissao => 'Você não tem permissão para isso.',
            self::DadosInvalidos => 'Alguns dados estão incorretos.',
            self::ServicoIndisponivel => 'Serviço temporariamente fora do ar.',
        };
    }

    public function podeTentarDeNovo(): bool
    {
        return $this === self::ServicoIndisponivel;
    }
}

final class ErroDaApi extends RuntimeException
{
    /**
     * @param array<string, mixed> $detalhes
     */
    public function __construct(
        public readonly CodigoDeErro $codigo,
        public readonly array $detalhes = [],
        ?Throwable $anterior = null,
    ) {
        parent::__construct($codigo->mensagem(), $codigo->statusHttp(), $anterior);
    }

    /**
     * A resposta JSON que a API devolve.
     */
    public function paraJson(): string
    {
        return json_encode([
            'erro' => [
                'codigo' => $this->codigo->value,
                'mensagem' => $this->getMessage(),
                'tentarDeNovo' => $this->codigo->podeTentarDeNovo(),
            ] + ($this->detalhes !== [] ? ['detalhes' => $this->detalhes] : []),
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }
}

$falhas = [
    new ErroDaApi(CodigoDeErro::PostNaoEncontrado, ['slug' => 'post-que-sumiu']),
    new ErroDaApi(CodigoDeErro::ServicoIndisponivel),
];

foreach ($falhas as $falha) {
    try {
        throw $falha;
    } catch (ErroDaApi $erro) {
        // Em uma API de verdade: http_response_code($erro->getCode()); echo $erro->paraJson();
        echo "HTTP {$erro->getCode()}\n{$erro->paraJson()}\n\n";
    }
}

// O match sobre o enum obriga a pensar em todos os casos
$registrar = fn (ErroDaApi $erro): string => match ($erro->codigo) {
    CodigoDeErro::ServicoIndisponivel => 'alerta para a equipe',
    CodigoDeErro::PostNaoEncontrado, CodigoDeErro::SemPermissao, CodigoDeErro::DadosInvalidos => 'só estatística',
};
echo implode(' | ', array_map($registrar, $falhas)) . "\n";
