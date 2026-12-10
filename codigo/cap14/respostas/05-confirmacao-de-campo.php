<?php

declare(strict_types=1);

// Exercício 5 (desafio): #[Confirmacao('senha')] precisa olhar OUTRO campo do formulário,
// o que a interface Regra não permite. Em vez de mudar o Validador, criamos um
// segundo validador que o ENVOLVE (composição) e junta os erros dos dois.

require_once __DIR__ . '/../projeto/src/carregar.php';

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Confirmacao
{
    public function __construct(
        public string $campo,
    ) {
    }
}

final readonly class ValidadorComConfirmacao
{
    public function __construct(
        private Validador $validador,
    ) {
    }

    public function validar(object $dados): void
    {
        $erros = [];

        try {
            $this->validador->validar($dados);
        } catch (DadosInvalidos $erro) {
            $erros = $erro->erros;
        }

        foreach (new ReflectionObject($dados)->getProperties() as $propriedade) {
            foreach ($propriedade->getAttributes(Confirmacao::class) as $atributo) {
                $outro = $atributo->newInstance()->campo;

                if ($propriedade->getValue($dados) !== $dados->$outro) {
                    $erros[$propriedade->getName()][] = 'A confirmação não confere com o campo ' . $outro . '.';
                }
            }
        }

        if ($erros !== []) {
            throw new DadosInvalidos($erros);
        }
    }
}

final readonly class NovoUsuario
{
    public function __construct(
        #[Rotulo('E-mail')] #[Obrigatorio, Email] public string $email,
        #[Rotulo('Senha')] #[Obrigatorio, TamanhoMinimo(8)] #[\SensitiveParameter] public string $senha,
        #[Confirmacao('senha')] #[\SensitiveParameter] public string $confirmacao,
    ) {
    }
}

$validador = new ValidadorComConfirmacao(new Validador());

$casos = [
    'tudo certo' => new NovoUsuario('ana@exemplo.com', 'segredo123', 'segredo123'),
    'não confere' => new NovoUsuario('ana@exemplo.com', 'segredo123', 'segredo321'),
    'vários erros' => new NovoUsuario('ana', 'curta', 'outra'),
];

foreach ($casos as $descricao => $usuario) {
    try {
        $validador->validar($usuario);
        echo "$descricao: válido\n";
    } catch (DadosInvalidos $erro) {
        echo "$descricao:\n";
        foreach ($erro as $campo => $mensagens) {
            echo "  $campo: " . implode(' ', $mensagens) . "\n";
        }
    }
}
