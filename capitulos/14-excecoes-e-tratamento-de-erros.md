# Capítulo 14: Exceções e tratamento de erros

Neste capítulo, você vai:

- entender a diferença entre `Error` e `Exception` e a família de classes que o PHP lança;
- usar `try`, `catch` e `finally`, inclusive com vários tipos no mesmo `catch` e com `throw` como expressão;
- escolher a exceção certa entre as que o PHP já oferece;
- criar exceções próprias, com construtores nomeados e dados úteis para quem as captura;
- encadear exceções, traduzindo erros técnicos em erros que o seu programa entende;
- configurar o tratamento global de erros, com páginas diferentes em desenvolvimento e em produção;
- lidar com funções antigas que devolvem `false` em vez de lançar exceções;
- ver técnicas avançadas: códigos de erro com enum, novas tentativas automáticas e exceções que juntam vários erros;
- construir o validador do blog, com regras escritas como **atributos**, como `#[Obrigatorio]`, `#[TamanhoMaximo(200)]` e `#[Email]`.

**Pré-requisitos:** Capítulos 1 a 13. O projeto usa os atributos e a Reflection do Capítulo 13 e as funções web do Capítulo 7. Um dos exemplos usa o banco do blog, criado no Capítulo 9.

**Código do capítulo:** pasta `codigo/cap14` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap14` para dentro de `ambiente-nginx` e rode os exemplos no contêiner do PHP:

```bash
docker compose exec php php cap14/exemplos/01-error-e-exception.php
```

As páginas do projeto rodam no servidor embutido do PHP, como no Capítulo 7:

```bash
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap14/projeto/public
```

## 14.1 Quando as coisas dão errado: `Error` e `Exception`

Até aqui, os erros apareceram aos poucos: um `TypeError` quando o tipo não batia, uma `PDOException` quando o banco recusava um dado, uma `InvalidArgumentException` lançada pelas entidades do Capítulo 12. Todos eles são **exceções**: objetos que representam um problema e que interrompem o caminho normal do programa até que alguém os capture (PHP GROUP, 2026a).

Tudo o que pode ser lançado com `throw` implementa a interface `Throwable`. Abaixo dela, há dois ramos (PHP GROUP, 2026b):

- **`Error`**: problemas detectados pelo próprio PHP, quase sempre defeitos no código: tipo errado, função chamada com argumentos faltando, divisão por zero, método que não existe;
- **`Exception`**: problemas do programa, que o código prevê e pode tratar: um registro que não existe, um dado inválido, um serviço fora do ar.

O exemplo provoca vários problemas e mostra a "árvore genealógica" de cada um:

```php
<?php

declare(strict_types=1);

// Tudo o que pode ser lançado com throw implementa Throwable.
// Os problemas do próprio PHP são Error; os do programa costumam ser Exception.

function dividirConta(int $totalEmCentavos, int $pessoas): int
{
    return intdiv($totalEmCentavos, $pessoas);
}

class Post
{
}

$problemas = [
    'divisão por zero' => fn () => dividirConta(100_00, 0),
    'tipo errado' => fn () => dividirConta('cem', 2),
    'argumento faltando' => fn () => dividirConta(100_00),
    'valor inválido' => fn () => str_repeat('-', -1),
    'método inexistente' => fn () => new Post()->publicar(),
    'data inválida' => fn () => new DateTimeImmutable('31/02/2026'),
    'exceção do programa' => fn () => throw new InvalidArgumentException('O título é obrigatório.'),
];

foreach ($problemas as $descricao => $codigo) {
    try {
        $codigo();
    } catch (Throwable $problema) {
        // A "árvore genealógica" da classe lançada
        $familia = [$problema::class, ...array_values(class_parents($problema))];
        echo mb_str_pad($descricao, 21) . implode(' → ', $familia) . "\n";
        echo mb_str_pad('', 21) . $problema->getMessage() . "\n";
    }
}
```

Resultado:

```text
divisão por zero     DivisionByZeroError → ArithmeticError → Error
                     Division by zero
tipo errado          TypeError → Error
                     dividirConta(): Argument #1 ($totalEmCentavos) must be of type int, string given, called in cap14/exemplos/01-error-e-exception.php on line 19
argumento faltando   ArgumentCountError → TypeError → Error
                     Too few arguments to function dividirConta(), 1 passed in cap14/exemplos/01-error-e-exception.php on line 20 and exactly 2 expected
valor inválido       ValueError → Error
                     str_repeat(): Argument #2 ($times) must be greater than or equal to 0
método inexistente   Error
                     Call to undefined method Post::publicar()
data inválida        DateMalformedStringException → DateException → Exception
                     Failed to parse time string (31/02/2026) at position 0 (3): Unexpected character
exceção do programa  InvalidArgumentException → LogicException → Exception
                     O título é obrigatório.
```

A Figura 14.1 organiza essa família. Os ramos mais importantes do lado `Exception` são `LogicException`, para defeitos que uma correção no código resolve, e `RuntimeException`, para problemas que só aparecem com o programa rodando.

![Figura 14.1 – A família de exceções do PHP (as principais)](../figuras/cap14/hierarquia-throwable.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** `catch (Exception $e)` **não** captura um `Error`. Se você precisa de uma rede que pegue tudo, use `catch (Throwable $e)`. Mas faça isso só nas bordas do programa, como no tratador global da Seção 14.6, e nunca para esconder defeitos.

## 14.2 `try`, `catch` e `finally`

O bloco `try` marca o trecho em que uma exceção pode acontecer. Cada `catch` diz que tipo de exceção sabe tratar. O `finally` roda **sempre**: quando tudo dá certo, quando um `catch` trata o problema e até quando a exceção segue adiante sem ser capturada.

```php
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
```

Resultado:

```text
ok.json:
  abrindo /tmp/config-1/ok.json
  finally: fim da tentativa com /tmp/config-1/ok.json
  resultado: {"tema":"escuro","postsPorPagina":10}
quebrado.json:
  abrindo /tmp/config-1/quebrado.json
  problema: JsonException: Syntax error near location 1:19
  finally: fim da tentativa com /tmp/config-1/quebrado.json
  resultado: {"tema":"claro"}
nao-existe.json:
  abrindo /tmp/config-1/nao-existe.json
  problema: RuntimeException: Não consegui ler /tmp/config-1/nao-existe.json.
  finally: fim da tentativa com /tmp/config-1/nao-existe.json
  resultado: {"tema":"claro"}
bool(true)
bool(false)
```

O exemplo mostra quatro recursos do PHP 8:

- **`throw` como expressão** (PHP 8.0): ele pode aparecer depois de `?:`, `??` ou em uma arrow function. Em `lerConfiguracao()`, se `file_get_contents()` falhar, a exceção é lançada ali mesmo;
- **vários tipos no mesmo `catch`**, separados por `|`, quando o tratamento é o mesmo;
- **`catch` sem variável** (PHP 8.0), como em `ehJsonValido()`, quando a exceção em si não interessa;
- o `finally` roda até depois do `return` que está dentro do `try`. Por isso, é o lugar de liberar recursos: fechar arquivos, desfazer transações, apagar arquivos temporários.

A Figura 14.2 resume o caminho que o PHP percorre.

![Figura 14.2 – O caminho de um try com catch e finally](../figuras/cap14/try-catch-finally.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** o `@` antes de `file_get_contents()` silencia o aviso que o PHP mostraria quando o arquivo não existe. Ele só é aceitável quando o retorno é conferido logo em seguida, como no exemplo. Usado à toa, ele esconde problemas. A Seção 14.6 mostra um jeito melhor: transformar avisos em exceções.

## 14.3 Escolhendo a exceção certa

O PHP traz uma família de exceções prontas, a SPL (PHP GROUP, 2026c). Escolher a mais específica diz a quem lê o código **que tipo** de problema aconteceu, e permite que quem captura trate cada tipo de um jeito.

```php
<?php

declare(strict_types=1);

// O PHP traz uma família de exceções prontas (SPL). Escolher a certa
// diz a quem lê o código QUE tipo de problema aconteceu.

final class Carrinho
{
    /** @var array<string, int> código => quantidade */
    private array $itens = [];

    public const int MAXIMO_POR_ITEM = 10;

    public function adicionar(string $codigo, int $quantidade): void
    {
        // Quem chamou passou um argumento que não faz sentido: InvalidArgumentException
        if ($quantidade < 1) {
            throw new InvalidArgumentException("Quantidade deve ser positiva, recebi $quantidade.");
        }

        // O valor é válido, mas fica fora do intervalo permitido: RangeException
        // (OutOfRangeException é para índices; RangeException, para resultados)
        $nova = ($this->itens[$codigo] ?? 0) + $quantidade;
        if ($nova > self::MAXIMO_POR_ITEM) {
            throw new RangeException('No máximo ' . self::MAXIMO_POR_ITEM . " unidades de $codigo.");
        }

        $this->itens[$codigo] = $nova;
    }

    public function quantidade(string $codigo): int
    {
        // Pediram algo que não existe na coleção: OutOfBoundsException
        return $this->itens[$codigo] ?? throw new OutOfBoundsException("$codigo não está no carrinho.");
    }

    public function fechar(): void
    {
        // Uma regra do negócio foi violada: DomainException
        if ($this->itens === []) {
            throw new DomainException('Não é possível fechar um carrinho vazio.');
        }
    }

    public static function aPartirDoJson(string $json): self
    {
        $dados = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        // Um dado de fora veio num formato inesperado: UnexpectedValueException
        if (!is_array($dados) || !array_is_list($dados)) {
            throw new UnexpectedValueException('Esperava uma lista de itens.');
        }

        $carrinho = new self();
        foreach ($dados as ['codigo' => $codigo, 'quantidade' => $quantidade]) {
            $carrinho->adicionar($codigo, $quantidade);
        }

        return $carrinho;
    }
}

$tentativas = [
    fn () => new Carrinho()->adicionar('LIVRO-PHP', 0),
    fn () => new Carrinho()->adicionar('LIVRO-PHP', 11),
    fn () => new Carrinho()->quantidade('CANECA'),
    fn () => new Carrinho()->fechar(),
    fn () => Carrinho::aPartirDoJson('{"codigo": "LIVRO-PHP"}'),
];

foreach ($tentativas as $tentativa) {
    try {
        $tentativa();
    } catch (LogicException | RuntimeException $erro) {
        $grupo = $erro instanceof LogicException ? 'Logic  ' : 'Runtime';
        echo "[$grupo] " . mb_str_pad($erro::class, 26) . $erro->getMessage() . "\n";
    }
}

$carrinho = Carrinho::aPartirDoJson('[{"codigo": "LIVRO-PHP", "quantidade": 2}]');
echo "\nLIVRO-PHP no carrinho: {$carrinho->quantidade('LIVRO-PHP')}\n";
```

Resultado:

```text
[Logic  ] InvalidArgumentException  Quantidade deve ser positiva, recebi 0.
[Runtime] RangeException            No máximo 10 unidades de LIVRO-PHP.
[Runtime] OutOfBoundsException      CANECA não está no carrinho.
[Logic  ] DomainException           Não é possível fechar um carrinho vazio.
[Runtime] UnexpectedValueException  Esperava uma lista de itens.

LIVRO-PHP no carrinho: 2
```

A tabela resume quando usar cada uma:

| Exceção | Ramo | Use quando… |
|---|---|---|
| `InvalidArgumentException` | Logic | quem chamou passou um argumento que não faz sentido |
| `DomainException` | Logic | uma regra do negócio foi violada |
| `LengthException` | Logic | um tamanho é inválido |
| `OutOfRangeException` | Logic | um índice está fora de uma faixa fixa, conhecida ao escrever o código |
| `OutOfBoundsException` | Runtime | uma chave ou um índice não existe nos dados atuais |
| `RangeException` | Runtime | um resultado ficou fora do intervalo permitido |
| `UnexpectedValueException` | Runtime | um dado de fora veio em um formato inesperado |
| `RuntimeException` | Runtime | outros problemas que só aparecem com o programa rodando |

Não decore a tabela. A pergunta que resolve a maioria dos casos é: **"corrigir o código resolve?"** Se sim, é uma `LogicException` (ou uma filha dela). Se o problema depende dos dados, do usuário ou do ambiente, é uma `RuntimeException`.

## 14.4 Criando suas próprias exceções

Exceções da SPL dizem o tipo do problema, mas não o assunto. Quando o programa precisa reagir a um problema específico, como mostrar uma página 404 quando um post não existe, vale criar uma exceção própria. Ela é uma classe comum, filha de alguma exceção existente:

```php
<?php

declare(strict_types=1);

// Uma família de exceções do blog. A mãe abstrata permite capturar
// "qualquer problema do blog" de uma vez; as filhas dizem exatamente o que houve.
abstract class ExcecaoDoBlog extends RuntimeException
{
}

final class PostNaoEncontrado extends ExcecaoDoBlog
{
    // Construtores nomeados (Capítulo 12) deixam o "throw" legível
    // e guardam o dado que causou o problema, para quem capturar
    private function __construct(
        string $mensagem,
        public readonly string|int $procurado,
    ) {
        parent::__construct($mensagem);
    }

    public static function comSlug(string $slug): self
    {
        return new self("Nenhum post com o endereço \"$slug\".", $slug);
    }

    public static function comId(int $id): self
    {
        return new self("Nenhum post com o id $id.", $id);
    }
}

final class SlugJaUsado extends ExcecaoDoBlog
{
    public function __construct(
        public readonly string $slug,
        public readonly string $sugestao,
    ) {
        parent::__construct("O endereço \"$slug\" já está em uso. Que tal \"$sugestao\"?");
    }
}

final class RepositorioDePosts
{
    /** @var array<string, array{id: int, titulo: string}> */
    private array $posts = [
        'novidades-do-php-86' => ['id' => 1, 'titulo' => 'Novidades do PHP 8.6'],
        'arrays-em-php' => ['id' => 2, 'titulo' => 'Arrays em PHP'],
    ];

    public function buscarPorSlug(string $slug): array
    {
        return $this->posts[$slug] ?? throw PostNaoEncontrado::comSlug($slug);
    }

    public function reservarSlug(string $slug): void
    {
        if (isset($this->posts[$slug])) {
            throw new SlugJaUsado($slug, "$slug-2");
        }
    }
}

$repositorio = new RepositorioDePosts();

// 1. Capturando o tipo específico: a página mostra um 404 caprichado
foreach (['arrays-em-php', 'post-que-sumiu'] as $slug) {
    try {
        echo '200 ' . $repositorio->buscarPorSlug($slug)['titulo'] . "\n";
    } catch (PostNaoEncontrado $erro) {
        echo "404 {$erro->getMessage()} (procurado: {$erro->procurado})\n";
    }
}

// 2. A exceção carrega dados úteis para a tela
try {
    $repositorio->reservarSlug('arrays-em-php');
} catch (SlugJaUsado $erro) {
    echo "\nFormulário: {$erro->getMessage()}\n";
    echo "Campo slug preenchido com: {$erro->sugestao}\n";
}

// 3. Capturando a família inteira de uma vez
foreach ([fn () => $repositorio->buscarPorSlug('x'), fn () => $repositorio->reservarSlug('novidades-do-php-86')] as $acao) {
    try {
        $acao();
    } catch (ExcecaoDoBlog $erro) {
        echo "\nProblema do blog (" . $erro::class . ')';
    }
}
echo "\n";
```

Resultado:

```text
200 Arrays em PHP
404 Nenhum post com o endereço "post-que-sumiu". (procurado: post-que-sumiu)

Formulário: O endereço "arrays-em-php" já está em uso. Que tal "arrays-em-php-2"?
Campo slug preenchido com: arrays-em-php-2

Problema do blog (PostNaoEncontrado)
Problema do blog (SlugJaUsado)
```

Três ideias tornam essas exceções úteis:

- **uma mãe abstrata** (`ExcecaoDoBlog`) permite capturar "qualquer problema do blog" de uma vez, sem capturar problemas de outras partes;
- **construtores nomeados**, como `PostNaoEncontrado::comSlug()`, deixam o `throw` legível e mantêm a mensagem padronizada;
- **propriedades `readonly`** levam dados para quem captura: o slug procurado, uma sugestão de slug livre. A tela não precisa extrair informações do texto da mensagem.

> **Boa prática:** escreva mensagens de exceção que ajudem quem vai ler o log: diga o que falhou e com qual valor ("Nenhum post com o endereço \"x\""), e não apenas "Erro". Mas lembre-se de que a mensagem de uma exceção é para o desenvolvedor. O que o usuário vê deve ser decidido por quem captura.

## 14.5 Encadeando exceções

Quando um repositório recebe uma `PDOException`, ele tem duas opções ruins e uma boa. Deixá-la subir obriga a página a conhecer detalhes do banco, como o código `23505`. Capturá-la e lançar outra exceção sem guardar a original apaga a pista de onde o problema começou. A opção boa é **traduzir e encadear**: lançar uma exceção que o resto do programa entende, passando a original no argumento `previous`.

```php
<?php

declare(strict_types=1);

// Uso: docker compose exec php php cap14/exemplos/05-encadeamento.php
// Precisa do banco do blog (Capítulo 9).

final class FalhaNoBanco extends RuntimeException
{
}

final class SlugJaUsado extends RuntimeException
{
}

function conectar(): PDO
{
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: 'db', getenv('DB_PORT') ?: '5432', getenv('POSTGRES_DB'));

    return new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/**
 * Traduz a exceção do PDO (um detalhe técnico) para exceções que o blog entende,
 * sem perder a original: ela vai no terceiro argumento, $previous.
 */
function criarRascunho(PDO $pdo, int $autorId, string $titulo, string $slug): int
{
    try {
        $comando = $pdo->prepare(
            "INSERT INTO posts (autor_id, titulo, slug, conteudo, status) VALUES (:autor, :titulo, :slug, '...', 'rascunho') RETURNING id",
        );
        $comando->execute(['autor' => $autorId, 'titulo' => $titulo, 'slug' => $slug]);

        return $comando->fetchColumn();
    } catch (PDOException $erro) {
        throw match ($erro->getCode()) {
            '23505' => new SlugJaUsado("O endereço \"$slug\" já existe.", previous: $erro),
            default => new FalhaNoBanco('Não foi possível salvar o post.', previous: $erro),
        };
    }
}

/**
 * Mostra a cadeia de causas de uma exceção.
 */
function explicar(Throwable $erro): void
{
    $nivel = 0;
    do {
        $mensagem = strtok($erro->getMessage(), "\n"); // só a primeira linha
        echo str_repeat('  ', $nivel) . ($nivel > 0 ? 'causa: ' : '') . $erro::class . ": $mensagem\n";
        $nivel++;
    } while ($erro = $erro->getPrevious());
}

$pdo = conectar();
$pdo->beginTransaction(); // tudo será desfeito no final: o banco do blog fica como estava

try {
    // 1. Funciona
    echo 'Rascunho criado com id ' . criarRascunho($pdo, 1, 'Exceções no PHP', 'excecoes-no-php') . "\n\n";

    // 2. Slug repetido: a violação de UNIQUE (23505) vira SlugJaUsado
    try {
        criarRascunho($pdo, 1, 'Exceções no PHP, parte 2', 'excecoes-no-php');
    } catch (SlugJaUsado $erro) {
        explicar($erro);
    }
} finally {
    $pdo->rollBack();
}

// 3. Outro erro qualquer (um autor que não existe) vira FalhaNoBanco
echo "\n";
try {
    criarRascunho($pdo, 999, 'Post sem autor', 'post-sem-autor');
} catch (FalhaNoBanco $erro) {
    explicar($erro);
}
```

Resultado:

```text
Rascunho criado com id 15

SlugJaUsado: O endereço "excecoes-no-php" já existe.
  causa: PDOException: SQLSTATE[23505]: Unique violation: 7 ERROR:  duplicate key value violates unique constraint "posts_slug_key"

FalhaNoBanco: Não foi possível salvar o post.
  causa: PDOException: SQLSTATE[23503]: Foreign key violation: 7 ERROR:  insert or update on table "posts" violates foreign key constraint "posts_autor_id_fkey"
```

O `match` com `throw` decide qual exceção lançar conforme o código do erro: `23505` (violação de `UNIQUE`, do Capítulo 10) vira `SlugJaUsado`; qualquer outro vira `FalhaNoBanco`. Em ambos os casos, `getPrevious()` devolve a `PDOException` original, e a função `explicar()` percorre a cadeia inteira. A Figura 14.3 mostra a exceção subindo pelas camadas do blog, que o Capítulo 23 vai construir.

![Figura 14.3 – Uma exceção traduzida no repositório e tratada na página](../figuras/cap14/propagacao.png)

*Fonte: elaborada pelo autor (2026).*

Repare também que o serviço, no meio do caminho, não captura nada. Esta é uma regra importante: **só capture uma exceção se você sabe o que fazer com ela**. Capturar só para lançar de novo, ou pior, para ignorar, deixa o código mais longo e os problemas mais escondidos.

## 14.6 Tratamento global de erros

Duas perguntas ficaram em aberto. O que acontece com os **avisos** do PHP, como o de um arquivo que não existe, que não são exceções? E o que acontece com uma exceção que **ninguém** captura? O PHP permite responder às duas com funções que você registra uma vez, no início do programa (PHP GROUP, 2026d):

```php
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
```

Resultado:

```text
Capturado: file_get_contents(): Failed to open stream: No such file or directory
Capturado: Undefined array key 5
Tratador de exceções instalado? sim

Desculpe, algo deu errado. Se precisar de ajuda, informe o código ebcb0d67.

Conteúdo do log:
[código] RuntimeException: Post 42 não encontrado no cache. em 06-tratamento-global.php:51
```

- `set_error_handler()` registra uma função chamada a cada aviso (*warning*), nota (*notice*) ou aviso de obsolescência. A função do exemplo transforma cada um em uma `ErrorException` (PHP GROUP, 2026e), que um `try` comum consegue capturar. A conferência com `error_reporting()` respeita os níveis desligados e o `@`;
- `set_exception_handler()` registra a última rede de proteção: a função recebe a exceção que ninguém capturou. Depois dela, o script termina. Ela é o lugar de registrar o problema em um log e mostrar ao usuário uma mensagem amigável, com um código que liga a tela ao log;
- desde o PHP 8.5, `get_error_handler()` e `get_exception_handler()` informam quais funções estão registradas, e os erros fatais passaram a mostrar a pilha de chamadas (PHP GROUP, 2025), como o erro do `#[\Override]` no Capítulo 13.

### Desenvolvimento × produção

O que mostrar quando algo dá errado depende de onde o programa está rodando. Na sua máquina, você quer todos os detalhes. No servidor, detalhes técnicos na tela ajudam um atacante e assustam o usuário (OWASP FOUNDATION, 2026). Estas são as diretivas do `php.ini` envolvidas (PHP GROUP, 2026f):

| Diretiva | Desenvolvimento | Produção | Para quê |
|---|---|---|---|
| `error_reporting` | `E_ALL` | `E_ALL` | quais erros são considerados (sempre todos) |
| `display_errors` | `On` | `Off` | mostrar os erros na página |
| `log_errors` | `On` | `On` | gravar os erros no log |
| `error_log` | um arquivo | um arquivo | onde fica o log |
| `zend.exception_ignore_args` | `Off` | `On` | esconder os argumentos nas pilhas de chamadas |

Repare que `error_reporting` fica em `E_ALL` nos dois casos: o que muda é **para onde** os erros vão, e não **quais** são registrados. O projeto deste capítulo faz essa configuração em uma função, `configurarTratamentoDeErros()`.

## 14.7 Funções que não lançam exceções

Muitas funções do PHP são mais antigas que o uso amplo de exceções. Em vez de lançar, elas devolvem `false` (ou `null`) e guardam o motivo em outro lugar. Se o retorno não for conferido, o problema passa despercebido:

```php
<?php

declare(strict_types=1);

// Muitas funções antigas do PHP não lançam exceções: devolvem false (ou null)
// e guardam o erro em outro lugar. É preciso conferir o retorno.

// 1. json_decode: prefira JSON_THROW_ON_ERROR
$json = <<<JSON
    {
        "titulo": "Exceções",
        "tags": ["php", "erros",]
    }
    JSON;

var_dump(json_decode($json));                           // NULL: mas por quê?
echo 'json_last_error_msg(): ' . json_last_error_msg() . "\n";

try {
    json_decode($json, flags: JSON_THROW_ON_ERROR);
} catch (JsonException $erro) {
    echo "JsonException: {$erro->getMessage()}\n";      // PHP 8.6: linha e coluna do erro
}

// 2. Datas em formato fixo: createFromFormat devolve false
$data = DateTimeImmutable::createFromFormat('!d/m/Y', '31/02/2026');
$avisos = DateTimeImmutable::getLastErrors();
echo "\n31/02/2026 virou " . $data->format('d/m/Y') . ' (avisos: ' . implode(', ', $avisos['warnings'] ?? []) . ")\n";

function dataDoFormulario(string $texto): DateTimeImmutable
{
    $data = DateTimeImmutable::createFromFormat('!d/m/Y', $texto);

    // Rejeita tanto o formato errado (false) quanto datas "ajustadas", como 31/02
    if ($data === false || $data->format('d/m/Y') !== $texto) {
        throw new InvalidArgumentException("Data inválida: $texto");
    }

    return $data;
}

foreach (['10/12/2026', '31/02/2026', '2026-12-10'] as $texto) {
    try {
        echo "$texto → " . dataDoFormulario($texto)->format('Y-m-d') . "\n";
    } catch (InvalidArgumentException $erro) {
        echo "$texto → {$erro->getMessage()}\n";
    }
}

// 3. Expressões regulares: false indica erro, 0 indica "não casou"
$resultado = preg_match('/(a+)+$/', str_repeat('a', 5000) . 'b');
echo "\npreg_match devolveu " . var_export($resultado, true) . ': ' . preg_last_error_msg() . "\n";
```

Resultado:

```text
NULL
json_last_error_msg(): Syntax error near location 3:29
JsonException: Syntax error near location 3:29

31/02/2026 virou 03/03/2026 (avisos: The parsed date was invalid)
10/12/2026 → 2026-12-10
31/02/2026 → Data inválida: 31/02/2026
2026-12-10 → Data inválida: 2026-12-10

preg_match devolveu false: Backtrack limit exhausted
```

- `json_decode()` devolve `null` tanto para um JSON inválido quanto para o JSON `null`. Use sempre a opção `JSON_THROW_ON_ERROR`, que lança uma `JsonException` (PHP GROUP, 2026g). Desde o **PHP 8.6**, a mensagem informa a linha e a coluna do erro, como `near location 3:29`, o que ajuda muito com arquivos grandes (PHP GROUP, 2026h);
- `DateTimeImmutable::createFromFormat()` devolve `false` para um formato errado, mas **aceita** datas impossíveis como 31/02 e as "ajusta" para março. A função `dataDoFormulario()` confere as duas coisas e lança uma exceção clara;
- `preg_match()` devolve `1` (casou), `0` (não casou) ou `false` (erro), e `preg_last_error_msg()` explica o erro. Comparar com `=== 1` evita confundir erro com "não casou".

> **Boa prática:** quando você usa uma função que devolve `false` em caso de erro, confira o retorno na linha seguinte e transforme o problema em exceção, como fizemos com `?: throw` na Seção 14.2. Assim, o resto do código só precisa lidar com um jeito de errar.

## 14.8 Exceções na prática: exemplos avançados

### Códigos de erro com enum

O construtor de toda exceção aceita um código numérico, `getCode()`, mas números soltos são difíceis de entender. Um enum, do Capítulo 13, descreve cada tipo de erro de uma API com tudo o que se sabe sobre ele: a mensagem, o status HTTP e se vale a pena tentar de novo:

```php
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
```

Resultado:

```text
HTTP 404
{
    "erro": {
        "codigo": "post_nao_encontrado",
        "mensagem": "O post pedido não existe.",
        "tentarDeNovo": false,
        "detalhes": {
            "slug": "post-que-sumiu"
        }
    }
}

HTTP 503
{
    "erro": {
        "codigo": "servico_indisponivel",
        "mensagem": "Serviço temporariamente fora do ar.",
        "tentarDeNovo": true
    }
}

só estatística | alerta para a equipe
```

A exceção `ErroDaApi` guarda o caso do enum em uma propriedade `readonly` e sabe se transformar na resposta JSON. O `match` final mostra a vantagem do enum: se um caso novo for criado, o `match` acusa um `UnhandledMatchError` até que alguém decida o que fazer com ele.

### Tentando de novo

Alguns erros são temporários: um serviço externo que demorou demais, uma conexão que caiu. Para eles, a resposta certa é esperar um pouco e tentar de novo, esperando mais a cada tentativa (*backoff* exponencial). Uma função que recebe a operação como `Closure` resolve isso de uma vez para todo o programa:

```php
<?php

declare(strict_types=1);

final class ServicoForaDoAr extends RuntimeException
{
}

/**
 * Executa $operacao; se ela lançar uma das exceções "temporárias",
 * espera um pouco (cada vez o dobro) e tenta de novo.
 *
 * @template T
 * @param Closure(): T $operacao
 * @param list<class-string<Throwable>> $temporarias
 * @param Closure(int): void $esperar recebe os milissegundos (trocável nos testes)
 * @return T
 */
function tentarNovamente(
    Closure $operacao,
    int $maximoDeTentativas = 3,
    array $temporarias = [ServicoForaDoAr::class],
    ?Closure $esperar = null,
): mixed {
    $esperar ??= fn (int $ms) => usleep($ms * 1000);

    for ($tentativa = 1; ; $tentativa++) {
        try {
            return $operacao();
        } catch (Throwable $erro) {
            $ehTemporaria = array_any($temporarias, fn (string $classe): bool => $erro instanceof $classe);

            if (!$ehTemporaria || $tentativa >= $maximoDeTentativas) {
                throw $erro; // relança: o problema não é nosso para resolver
            }

            $espera = 100 * 2 ** ($tentativa - 1); // 100, 200, 400 ms...
            echo "  tentativa $tentativa falhou ({$erro->getMessage()}); esperando {$espera} ms\n";
            $esperar($espera);
        }
    }
}

// Um serviço de tradução que falha nas primeiras chamadas
function servicoInstavel(int $falhasAntesDeFuncionar): Closure
{
    $chamadas = 0;

    return function () use (&$chamadas, $falhasAntesDeFuncionar): string {
        $chamadas++;
        if ($chamadas <= $falhasAntesDeFuncionar) {
            throw new ServicoForaDoAr("tempo esgotado na chamada $chamadas");
        }

        return "resumo gerado na chamada $chamadas";
    };
}

$semEsperar = fn (int $ms) => null; // para o exemplo rodar rápido

echo "Falha 2 vezes, depois funciona:\n";
echo '  → ' . tentarNovamente(servicoInstavel(2), esperar: $semEsperar) . "\n";

echo "\nFalha sempre:\n";
try {
    tentarNovamente(servicoInstavel(10), esperar: $semEsperar);
} catch (ServicoForaDoAr $erro) {
    echo "  → desisti: {$erro->getMessage()}\n";
}

echo "\nErro que não é temporário: não adianta repetir\n";
try {
    tentarNovamente(fn () => throw new InvalidArgumentException('texto vazio'), esperar: $semEsperar);
} catch (InvalidArgumentException $erro) {
    echo "  → na primeira: {$erro->getMessage()}\n";
}
```

Resultado:

```text
Falha 2 vezes, depois funciona:
  tentativa 1 falhou (tempo esgotado na chamada 1); esperando 100 ms
  tentativa 2 falhou (tempo esgotado na chamada 2); esperando 200 ms
  → resumo gerado na chamada 3

Falha sempre:
  tentativa 1 falhou (tempo esgotado na chamada 1); esperando 100 ms
  tentativa 2 falhou (tempo esgotado na chamada 2); esperando 200 ms
  → desisti: tempo esgotado na chamada 3

Erro que não é temporário: não adianta repetir
  → na primeira: texto vazio
```

Alguns detalhes:

- só as exceções listadas em `$temporarias` são repetidas. A conferência usa `array_any()`, do PHP 8.4, e `instanceof` com o nome da classe em uma variável;
- depois da última tentativa, ou para erros que não são temporários, o `throw $erro` **relança** a mesma exceção: quem chamou decide o que fazer;
- a espera é recebida como parâmetro. No exemplo, ela é trocada por uma função vazia para rodar na hora. Nos testes do Capítulo 16, a mesma técnica evita testes lentos.

O Capítulo 22 usa essa função ao chamar a API de um modelo de linguagem, que às vezes responde "tente de novo em alguns segundos".

### Juntando vários erros

Parar no primeiro erro nem sempre ajuda. Em uma importação de 500 linhas, o usuário quer saber **todos** os problemas de uma vez. Uma exceção pode carregar uma lista de erros e, implementando `Countable` e `IteratorAggregate`, ser percorrida com `foreach`:

```php
<?php

declare(strict_types=1);

/**
 * Às vezes, parar no primeiro erro não ajuda: numa importação de 500 linhas,
 * o usuário quer a lista de TODOS os problemas. Esta exceção junta vários erros.
 *
 * @implements IteratorAggregate<int, string>
 */
final class ImportacaoComErros extends RuntimeException implements Countable, IteratorAggregate
{
    /** @param array<int, string> $erros linha => mensagem */
    public function __construct(
        public readonly array $erros,
        public readonly int $linhasValidas,
    ) {
        parent::__construct(count($erros) . ' linha(s) com problema; nada foi importado.');
    }

    #[\Override]
    public function count(): int
    {
        return count($this->erros);
    }

    #[\Override]
    public function getIterator(): Generator
    {
        foreach ($this->erros as $linha => $mensagem) {
            yield "linha $linha: $mensagem";
        }
    }
}

/**
 * @return list<array{nome: string, email: string, nascimento: string}>
 */
function importarLeitores(string $csv): array
{
    $leitores = [];
    $erros = [];

    foreach (array_slice(explode("\n", trim($csv)), 1) as $indice => $texto) {
        $linha = $indice + 2; // +1 do cabeçalho, +1 porque a contagem humana começa em 1

        try {
            [$nome, $email, $nascimento] = str_getcsv($texto, ';', escape: '') + [null, null, null];

            $leitores[] = [
                'nome' => trim($nome ?? '') ?: throw new InvalidArgumentException('nome vazio'),
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ?: throw new InvalidArgumentException("e-mail inválido ($email)"),
                'nascimento' => new DateTimeImmutable($nascimento ?? throw new InvalidArgumentException('sem data'))->format('Y-m-d'),
            ];
        } catch (InvalidArgumentException | DateMalformedStringException $erro) {
            $erros[$linha] = $erro instanceof DateMalformedStringException ? "data inválida ($nascimento)" : $erro->getMessage();
        }
    }

    if ($erros !== []) {
        throw new ImportacaoComErros($erros, count($leitores));
    }

    return $leitores;
}

$csv = <<<CSV
    nome;email;nascimento
    Ana Souza;ana@exemplo.com;1990-04-12
    ;bruno@exemplo.com;1985-01-30
    Carla Dias;carla.exemplo.com;2001-09-09
    Davi Lima;davi@exemplo.com;30/09/1999
    Eva Rocha;eva@exemplo.com
    CSV;

try {
    importarLeitores($csv);
} catch (ImportacaoComErros $erro) {
    echo $erro->getMessage() . " ({$erro->linhasValidas} linha(s) válida(s))\n";
    foreach ($erro as $problema) {
        echo "  - $problema\n";
    }
}
```

Resultado:

```text
4 linha(s) com problema; nada foi importado. (1 linha(s) válida(s))
  - linha 3: nome vazio
  - linha 4: e-mail inválido (carla.exemplo.com)
  - linha 5: data inválida (30/09/1999)
  - linha 6: sem data
```

Cada linha é processada dentro do próprio `try`. Os erros são anotados e o laço continua. Só no fim, se houver algum erro, a função lança uma única exceção com todos eles, e nada é importado. Essa ideia de "juntar e lançar no fim" é a base do validador do projeto.

### Quando não usar exceções

Exceções servem para situações **excepcionais**: aquilo que impede uma função de cumprir o que promete. Elas não devem controlar o fluxo normal do programa. Alguns exemplos:

- procurar um post e não achar pode ser normal: uma função `buscar()` pode devolver `?Post`, e uma `buscarOuFalhar()` pode lançar a exceção. Os dois estilos aparecem em bibliotecas conhecidas;
- conferir se um e-mail tem formato válido é uma pergunta de sim ou não: uma função que devolve `bool` basta;
- validar um formulário inteiro e mostrar os erros na tela faz parte do fluxo normal de um site. Por isso, alguns autores preferem devolver um objeto com os erros em vez de lançar uma exceção (FOWLER, 2014). Neste livro, o validador lança uma exceção que carrega **todos** os erros, porque isso mantém o código de quem chama curto: o caminho feliz fica no `try`, o tratamento fica no `catch`.

## 14.9 Projeto prático: o validador do blog com atributos

Todo formulário do blog precisa de validação: o comentário dos leitores, o cadastro de posts, o login. Escrever `if` atrás de `if` em cada página espalha as regras e repete código. O projeto deste capítulo junta tudo o que você viu até aqui:

- as regras são **atributos** colocados nas propriedades de uma classe de formulário, como `#[Obrigatorio]`, `#[TamanhoMaximo(200)]` e `#[Email]`. É o mesmo estilo usado pelos validadores de frameworks como o Symfony e o Laravel;
- todas as regras implementam uma **interface**, `Regra`, e um único `Validador` lê os atributos com a **Reflection**;
- os erros são reunidos em uma **exceção** própria, `DadosInvalidos`, que a página captura para mostrar cada mensagem no seu campo;
- um atributo mal configurado, como `#[TamanhoMaximo(0)]`, é um defeito no código, e gera uma `LogicException`;
- as páginas usam um **tratamento global de erros**, com uma página de erro para desenvolvimento e outra para produção.

### O desenho

A Figura 14.4 mostra as classes do validador. O projeto fica em `codigo/cap14/projeto`, com as regras em `src/Validacao/Regras`, os formulários em `src/Formularios` e as páginas em `public`.

![Figura 14.4 – As classes do validador](../figuras/cap14/diagrama-validacao.png)

*Fonte: elaborada pelo autor (2026).*

### A interface e as regras

O contrato de uma regra é pequeno: recebe o valor e o rótulo do campo e devolve a mensagem de erro, ou `null` se o valor estiver correto:

```php
<?php

declare(strict_types=1);

/**
 * Toda regra de validação é um atributo que implementa esta interface.
 */
interface Regra
{
    /**
     * Devolve a mensagem de erro, ou null se o valor estiver correto.
     * Só é chamada para valores preenchidos: campos vazios são assunto da regra Obrigatorio.
     */
    public function validar(mixed $valor, string $rotulo): ?string;
}
```

Cada regra é, ao mesmo tempo, uma classe de atributo e uma implementação de `Regra`. A `TamanhoMaximo` confere o próprio argumento no construtor: um tamanho zero ou negativo é um erro de quem escreveu o formulário, não de quem o preencheu:

```php
<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class TamanhoMaximo implements Regra
{
    public function __construct(
        public int $caracteres,
    ) {
        if ($caracteres < 1) {
            throw new LogicException("TamanhoMaximo precisa ser positivo, recebeu $caracteres.");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        $tamanho = mb_strlen((string) $valor);

        return $tamanho > $this->caracteres
            ? "$rotulo pode ter no máximo {$this->caracteres} caracteres (tem $tamanho)."
            : null;
    }
}
```

As outras regras seguem o mesmo modelo. Vale a pena ver três delas. A `Obrigatorio` tem um método estático que o validador usa para decidir o que é "vazio":

```php
<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Obrigatorio implements Regra
{
    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        return self::estaVazio($valor) ? "Preencha o campo $rotulo." : null;
    }

    public static function estaVazio(mixed $valor): bool
    {
        return $valor === null || $valor === '' || $valor === [];
    }
}
```

A `Url` aceita só endereços `http` e `https`, porque um "site" como `javascript:alert(1)` viraria um ataque quando exibido como link, um assunto do Capítulo 19:

```php
<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class Url implements Regra
{
    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        $valido = filter_var($valor, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($valor, PHP_URL_SCHEME), ['http', 'https'], true); // nada de javascript:

        return $valido ? null : "$rotulo precisa ser um endereço que comece com http:// ou https://.";
    }
}
```

E a `ValorDeEnum` recebe o nome de um enum, como `PostStatus::class`, e aceita só os valores dele:

```php
<?php

declare(strict_types=1);

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class ValorDeEnum implements Regra
{
    /** @param class-string<BackedEnum> $enum */
    public function __construct(
        public string $enum,
    ) {
        if (!is_subclass_of($enum, BackedEnum::class)) {
            throw new LogicException("$enum não é um enum com valores (backed enum).");
        }
    }

    #[\Override]
    public function validar(mixed $valor, string $rotulo): ?string
    {
        if ($this->enum::tryFrom($valor) !== null) {
            return null;
        }

        $opcoes = array_map(fn (BackedEnum $caso) => $caso->value, $this->enum::cases());

        return "$rotulo precisa ser um destes: " . implode(', ', $opcoes) . '.';
    }
}
```

As regras `TamanhoMinimo`, `Email` e `Padrao` estão na mesma pasta. Há também um atributo que não é regra, o `Rotulo`, com o nome do campo como o usuário o vê: "E-mail", e não `email`.

### Os formulários

Uma classe de formulário é uma `readonly class` com uma propriedade por campo. Os atributos ficam nos parâmetros do construtor, e o PHP os aplica também às propriedades promovidas. Vários atributos podem ser agrupados em um só `#[...]`, separados por vírgula:

```php
<?php

declare(strict_types=1);

/**
 * Os dados do formulário de comentário, já com as regras de cada campo.
 */
final readonly class NovoComentario
{
    public function __construct(
        #[Rotulo('Nome')]
        #[Obrigatorio, TamanhoMaximo(100)]
        public string $autor,

        #[Rotulo('E-mail')]
        #[Obrigatorio, Email, TamanhoMaximo(200)]
        public string $email,

        #[Rotulo('Site')]
        #[Url, TamanhoMaximo(200)]
        public string $site,

        #[Rotulo('Comentário')]
        #[Obrigatorio, TamanhoMinimo(3), TamanhoMaximo(2000)]
        public string $texto,
    ) {
    }

    /**
     * Cria a partir de $_POST. Campos ausentes viram texto vazio; arrays (campo[]=...) são recusados.
     *
     * @param array<string, mixed> $entrada
     */
    public static function aPartirDe(array $entrada): self
    {
        $texto = fn (string $campo): string => is_string($entrada[$campo] ?? '') ? trim($entrada[$campo] ?? '') : '';

        return new self(
            autor: $texto('autor'),
            email: mb_strtolower($texto('email')),
            site: $texto('site'),
            texto: $texto('texto'),
        );
    }
}
```

O construtor nomeado `aPartirDe()` recebe o `$_POST` e o transforma em dados limpos: campos ausentes viram texto vazio, espaços nas pontas são removidos e um campo enviado como array (`autor[]=...`), um truque comum de quem testa a segurança de formulários, é recusado. O formulário de posts usa as regras `Padrao` e `ValorDeEnum`:

```php
<?php

declare(strict_types=1);

final readonly class NovoPost
{
    public function __construct(
        #[Rotulo('Título')]
        #[Obrigatorio, TamanhoMinimo(3), TamanhoMaximo(200)]
        public string $titulo,

        #[Rotulo('Endereço (slug)')]
        #[Padrao('/^[a-z0-9]+(-[a-z0-9]+)*$/', 'use só letras minúsculas, números e hifens entre as palavras')]
        #[TamanhoMaximo(80)]
        public string $slug,

        #[Rotulo('Conteúdo')]
        #[Obrigatorio, TamanhoMinimo(50)]
        public string $conteudo,

        #[Rotulo('Status')]
        #[Obrigatorio, ValorDeEnum(PostStatus::class)]
        public string $status,
    ) {
    }

    /** @param array<string, mixed> $entrada */
    public static function aPartirDe(array $entrada): self
    {
        $texto = fn (string $campo): string => is_string($entrada[$campo] ?? '') ? trim($entrada[$campo] ?? '') : '';

        return new self(
            titulo: $texto('titulo'),
            slug: $texto('slug'),
            conteudo: $texto('conteudo'),
            status: $texto('status') ?: PostStatus::Rascunho->value,
        );
    }
}
```

### A exceção com os erros

A `DadosInvalidos` é filha de `InvalidArgumentException` e guarda os erros agrupados por campo. Os métodos `temErro()` e `primeiroErro()` facilitam a vida da página:

```php
<?php

declare(strict_types=1);

/**
 * Os dados enviados pelo usuário não passaram na validação.
 * Carrega TODOS os erros, agrupados por campo, para a tela mostrar cada um no seu lugar.
 *
 * @implements IteratorAggregate<string, list<string>>
 */
final class DadosInvalidos extends InvalidArgumentException implements Countable, IteratorAggregate
{
    /**
     * @param array<string, list<string>> $erros campo => mensagens
     */
    public function __construct(
        public readonly array $erros,
    ) {
        if ($erros === []) {
            throw new LogicException('DadosInvalidos precisa de pelo menos um erro.');
        }

        parent::__construct(sprintf('%d campo(s) com problema: %s.', count($erros), implode(', ', array_keys($erros))));
    }

    public function temErro(string $campo): bool
    {
        return isset($this->erros[$campo]);
    }

    public function primeiroErro(string $campo): ?string
    {
        return array_first($this->erros[$campo] ?? []);
    }

    #[\Override]
    public function count(): int
    {
        return array_sum(array_map(count(...), $this->erros));
    }

    #[\Override]
    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->erros);
    }
}
```

### O validador

O `Validador` percorre as propriedades públicas do objeto, lê os atributos e aplica as regras. Erros são acumulados, e a exceção só é lançada no fim:

```php
<?php

declare(strict_types=1);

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
```

Os pontos mais interessantes:

- `getAttributes(Regra::class, ReflectionAttribute::IS_INSTANCEOF)` traz **todo** atributo cuja classe implementa `Regra`. Sem essa opção, o filtro só aceitaria a classe exata. Por isso, uma regra nova funciona sem mudar o validador;
- se o campo está vazio, só a regra `Obrigatorio` importa. As outras não fazem sentido: um site em branco não precisa ser uma URL válida;
- a lista de regras de cada classe é montada uma única vez e guardada em `$cache`, porque a Reflection tem custo;
- `array_first()` (PHP 8.5) e `array_any()` (PHP 8.4) mantêm o código curto.

A Figura 14.5 mostra o caminho de um envio do formulário.

![Figura 14.5 – Do envio do formulário à mensagem de erro](../figuras/cap14/validador-sequencia.png)

*Fonte: elaborada pelo autor (2026).*

### Testando no terminal

O `demo.php` testa formulários corretos e com problemas, inclusive um atributo mal configurado:

```php
<?php

declare(strict_types=1);

// O validador em ação, no terminal.
// Uso: docker compose exec php php cap14/projeto/demo.php

require_once __DIR__ . '/src/carregar.php';

$validador = new Validador();

function testar(Validador $validador, object $dados): void
{
    try {
        $validador->validar($dados);
        echo "  ✔ válido\n";
    } catch (DadosInvalidos $erro) {
        echo "  ✘ {$erro->getMessage()}\n";
        foreach ($erro as $campo => $mensagens) {
            foreach ($mensagens as $mensagem) {
                echo "    - $mensagem\n";
            }
        }
    }
}

echo "1. Comentário correto\n";
testar($validador, NovoComentario::aPartirDe([
    'autor' => 'Ana', 'email' => 'ANA@exemplo.com', 'site' => '', 'texto' => 'Ótimo post!',
]));

echo "\n2. Comentário com problemas (e um campo enviado como array)\n";
testar($validador, NovoComentario::aPartirDe([
    'autor' => ['Ana'], 'email' => 'ana@', 'site' => 'javascript:alert(1)', 'texto' => 'ok',
]));

echo "\n3. Post com vários erros no mesmo campo\n";
testar($validador, NovoPost::aPartirDe([
    'titulo' => 'Oi', 'slug' => str_repeat('Meu Post! ', 9), 'conteudo' => 'Curto demais.', 'status' => 'arquivado',
]));

echo "\n4. Post correto\n";
testar($validador, NovoPost::aPartirDe([
    'titulo' => 'Exceções no PHP',
    'slug' => 'excecoes-no-php',
    'conteudo' => str_repeat('Exceções separam o caminho feliz do tratamento de erros. ', 2),
]));

// 5. Um atributo mal configurado é um erro de PROGRAMAÇÃO, não do usuário:
//    ele aparece como LogicException, na primeira vez que a classe é validada
final readonly class FormularioComDefeito
{
    public function __construct(
        #[TamanhoMaximo(0)] public string $nome = 'x',
    ) {
    }
}

echo "\n5. Atributo mal configurado\n";
try {
    $validador->validar(new FormularioComDefeito());
} catch (LogicException $erro) {
    echo '  ' . $erro::class . ": {$erro->getMessage()}\n";
}
```

A Figura 14.6 mostra o resultado. Repare no slug, com dois erros, e na diferença entre os dois tipos de problema: dados inválidos viram `DadosInvalidos`, com mensagens para o usuário; o atributo com defeito vira `LogicException`, com uma mensagem para o programador.

![Figura 14.6 – O validador no terminal](../figuras/cap14/terminal-demo.png)

*Fonte: elaborada pelo autor (2026).*

### O formulário de comentário

A página `comentar.php` junta o validador às funções web do Capítulo 7: sessão, CSRF, flash e redirecionamento. O caminho feliz fica dentro do `try`; o `catch` guarda a exceção para a tela mostrar os erros:

```php
<?php

declare(strict_types=1);

// Formulário de comentário com validação por atributos.
// Uso: docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap14/projeto/public
// e abra http://localhost:8000/comentar.php

require_once __DIR__ . '/../src/carregar.php';

configurarTratamentoDeErros(
    desenvolvimento: getenv('APP_AMBIENTE') === 'desenvolvimento',
    arquivoDeLog: __DIR__ . '/../storage/erros.log',
);

iniciarSessao();

$dados = NovoComentario::aPartirDe([]);
$erros = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Formulário expirado. Volte e envie de novo.');
    }

    $dados = NovoComentario::aPartirDe($_POST);

    try {
        new Validador()->validar($dados);

        // No blog final, aqui o comentário é gravado no banco
        definirFlash('sucesso', "Obrigado, {$dados->autor}! Seu comentário aguarda aprovação.");
        redirecionar('/comentar.php');
    } catch (DadosInvalidos $excecao) {
        http_response_code(422); // Unprocessable Content: os dados chegaram, mas não servem
        $erros = $excecao;
    }
}

$flash = lerFlash();

/**
 * Monta um campo do formulário, com a mensagem de erro dele.
 */
function campo(string $nome, string $rotulo, string $valor, ?DadosInvalidos $erros, string $tipo = 'text'): string
{
    $classe = $erros?->temErro($nome) ? ' class="campo-com-erro"' : '';
    $mensagem = $erros?->primeiroErro($nome);
    $entrada = $tipo === 'textarea'
        ? '<textarea id="' . $nome . '" name="' . $nome . '" rows="5">' . e($valor) . '</textarea>'
        : '<input id="' . $nome . '" name="' . $nome . '" type="' . $tipo . '" value="' . e($valor) . '">';

    return "<div$classe><label for=\"$nome\">" . e($rotulo) . "</label>$entrada"
        . ($mensagem !== null ? '<div class="erro">' . e($mensagem) . '</div>' : '') . '</div>';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Comentar</title>
    <link rel="stylesheet" href="/estilo.css">
</head>
<body>
    <h1>Deixe seu comentário</h1>

    <?php if ($flash !== null): ?>
        <p class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif ?>

    <?php if ($erros !== null): ?>
        <div class="resumo-de-erros">
            <strong>Corrija <?= count($erros) ?> problema(s) para enviar:</strong>
            <ul>
                <?php foreach ($erros as $mensagens): ?>
                    <?php foreach ($mensagens as $mensagem): ?>
                        <li><?= e($mensagem) ?></li>
                    <?php endforeach ?>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <form method="post" class="contato" novalidate>
        <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
        <?= campo('autor', 'Nome', $dados->autor, $erros) ?>
        <?= campo('email', 'E-mail', $dados->email, $erros, 'email') ?>
        <?= campo('site', 'Site (opcional)', $dados->site, $erros, 'url') ?>
        <?= campo('texto', 'Comentário', $dados->texto, $erros, 'textarea') ?>
        <p><button class="botao">Enviar comentário</button></p>
    </form>
</body>
</html>
```

Quando a validação falha, a página responde com o status **422** (*Unprocessable Content*), que indica dados recebidos, mas inválidos (FIELDING; NOTTINGHAM; RESCHKE, 2022). Os valores digitados voltam para os campos, escapados com `e()`, e cada campo com problema ganha a sua mensagem, como na Figura 14.7. O atributo `novalidate` no formulário desliga a validação do navegador, para que você veja a do PHP funcionando. Em um site de verdade, as duas convivem: a do navegador é mais rápida para o usuário, mas só a do servidor é confiável.

![Figura 14.7 – O formulário de comentário com os erros de validação](../figuras/cap14/formulario-com-erros.png)

*Fonte: elaborada pelo autor (2026).*

### Quando a página quebra

O arquivo `src/erros.php` reúne a configuração da Seção 14.6 em uma função, chamada no início de cada página:

```php
<?php

declare(strict_types=1);

/**
 * Liga o tratamento de erros do blog. Chame no início de cada página.
 *
 * Em desenvolvimento, a página de erro mostra os detalhes.
 * Em produção, mostra só uma mensagem e um código; os detalhes vão para o log.
 */
function configurarTratamentoDeErros(bool $desenvolvimento, string $arquivoDeLog): void
{
    error_reporting(E_ALL);
    ini_set('display_errors', '0');      // nunca despeje erros crus na página
    ini_set('log_errors', '1');
    ini_set('error_log', $arquivoDeLog);

    // Avisos e notices viram ErrorException: nenhum problema passa em silêncio
    set_error_handler(function (int $nivel, string $mensagem, string $arquivo, int $linha): bool {
        if (!(error_reporting() & $nivel)) {
            return false;
        }

        throw new ErrorException($mensagem, 0, $nivel, $arquivo, $linha);
    });

    // A última rede: exceção que ninguém capturou
    set_exception_handler(function (Throwable $erro) use ($desenvolvimento): void {
        $codigo = strtoupper(bin2hex(random_bytes(4)));
        error_log("[$codigo] $erro"); // (string) de uma exceção inclui a pilha de chamadas

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Erro $codigo: {$erro->getMessage()}\n");
            exit(1);
        }

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
        }

        echo paginaDeErro($codigo, $desenvolvimento ? $erro : null);
    });
}

function paginaDeErro(string $codigo, ?Throwable $detalhes = null): string
{
    $tecnico = '';

    if ($detalhes !== null) {
        $causas = [];
        for ($atual = $detalhes; $atual !== null; $atual = $atual->getPrevious()) {
            $causas[] = '<li><strong>' . e($atual::class) . '</strong>: ' . e($atual->getMessage())
                . '<br><small>' . e(basename($atual->getFile())) . ', linha ' . $atual->getLine() . '</small></li>';
        }

        $tecnico = '<section class="detalhes"><h2>Detalhes (só em desenvolvimento)</h2><ol>' . implode('', $causas) . '</ol>'
            . '<pre>' . e($detalhes->getTraceAsString()) . '</pre></section>';
    }

    return <<<HTML
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head><meta charset="UTF-8"><title>Algo deu errado</title><link rel="stylesheet" href="/estilo.css"></head>
        <body>
            <main class="pagina-de-erro">
                <h1>Ops! Algo deu errado.</h1>
                <p>Não foi culpa sua. O problema foi registrado e vamos verificar.</p>
                <p>Se precisar de ajuda, informe o código <code>$codigo</code>.</p>
                <p><a href="/">Voltar para o início</a></p>
                $tecnico
            </main>
        </body>
        </html>
        HTML;
}
```

A página `quebrar.php` tem um defeito de propósito: tenta ler um arquivo que não existe. O aviso do PHP vira `ErrorException`, que a função captura e encadeia em uma `RuntimeException`, que ninguém captura:

```php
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
```

Com `APP_AMBIENTE=desenvolvimento` no arquivo `.env` do ambiente Docker, a página mostra as causas encadeadas e a pilha de chamadas (Figura 14.8). Sem essa variável, o padrão é o modo de produção, que mostra só uma mensagem e um código (Figura 14.9). O padrão seguro é importante: se alguém esquecer de configurar o servidor, os detalhes ficam escondidos.

![Figura 14.8 – A página de erro em desenvolvimento](../figuras/cap14/erro-desenvolvimento.png)

*Fonte: elaborada pelo autor (2026).*

![Figura 14.9 – A mesma página de erro em produção](../figuras/cap14/erro-producao.png)

*Fonte: elaborada pelo autor (2026).*

O código mostrado ao usuário é a chave para achar o problema no log, que guarda a exceção completa, com a cadeia de causas (Figura 14.10). Quando um leitor do blog escrever "deu erro 25756442", você sabe exatamente o que aconteceu.

![Figura 14.10 – O log com a exceção completa](../figuras/cap14/terminal-log.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** a pasta `storage` guarda o log e não pode ficar dentro de `public`, ou qualquer pessoa poderia baixá-lo pelo navegador. O arquivo `storage/.gitignore` impede que o log vá para o Git.

## Resumo

- Tudo o que pode ser lançado implementa `Throwable`. **`Error`** representa problemas detectados pelo PHP; **`Exception`**, problemas que o programa prevê.
- `try`, `catch` e `finally` controlam o tratamento. O PHP 8 trouxe `throw` como expressão, vários tipos no mesmo `catch` e `catch` sem variável. O `finally` roda sempre: é o lugar de liberar recursos.
- Prefira a exceção mais específica: `LogicException` e filhas para defeitos no código, `RuntimeException` e filhas para problemas que dependem dos dados ou do ambiente.
- Crie exceções próprias com uma mãe abstrata, construtores nomeados e propriedades com os dados do problema.
- Traduza exceções técnicas em exceções do seu programa, encadeando a original com `previous`. Só capture uma exceção se souber o que fazer com ela.
- `set_error_handler()` transforma avisos em `ErrorException`; `set_exception_handler()` é a última rede. Em produção, `display_errors` fica desligado e tudo vai para o log.
- Confira o retorno de funções que devolvem `false`, e use `JSON_THROW_ON_ERROR`. No PHP 8.6, os erros de JSON informam a linha e a coluna.
- O blog ganhou um validador com regras escritas como atributos, uma exceção que reúne todos os erros e páginas de erro diferentes para desenvolvimento e produção.

## Exercícios

1. Crie a regra `#[Entre(minimo, maximo)]` para números, que lance uma `LogicException` se o mínimo for maior que o máximo, e use-a em um formulário de avaliação com nota de 1 a 5.
2. Crie a regra `#[Data(formato)]`, que recuse tanto datas no formato errado quanto datas impossíveis, como 31/02/2026, e use-a em um formulário de agendamento de publicação.
3. Crie uma exceção abstrata `ExcecaoHttp`, com uma propriedade abstrata `status`, e as filhas `NaoEncontrado` (404) e `Proibido` (403). Escreva uma função que receba qualquer `Throwable` e devolva o status e a mensagem para o usuário: o status da `ExcecaoHttp`, 422 para `DadosInvalidos` e 500, com uma mensagem genérica, para todo o resto.
4. Escreva a função `emTransacao(PDO $pdo, Closure $trabalho)`, que abre uma transação, executa o trabalho, confirma se deu certo e desfaz e relança a exceção se algo falhar. Teste com uma transferência entre contas em que o saldo não pode ficar negativo.
5. Desafio: crie o atributo `#[Confirmacao('senha')]`, que confere se um campo é igual a outro, como a confirmação de senha. Como a interface `Regra` só recebe o valor do próprio campo, não mude o `Validador`: crie um `ValidadorComConfirmacao` que o envolva (composição) e junte os erros dos dois.

As respostas estão na pasta `codigo/cap14/respostas` do repositório.

## Referências

FIELDING, R.; NOTTINGHAM, M.; RESCHKE, J. (ed.). **RFC 9110**: HTTP semantics. [*S. l.*]: IETF, jun. 2022. Disponível em: https://www.rfc-editor.org/rfc/rfc9110. Acesso em: 10 dez. 2026.

FOWLER, M. **Replacing throwing exceptions with notification in validations**. [*S. l.*], 9 dez. 2014. Disponível em: https://martinfowler.com/articles/replaceThrowWithNotification.html. Acesso em: 10 dez. 2026.

OWASP FOUNDATION. **Error handling cheat sheet**. OWASP Cheat Sheet Series. [*S. l.*], 2026. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html. Acesso em: 10 dez. 2026.

PHP GROUP. **PHP 8.5 released!** [*S. l.*], 20 nov. 2025. Disponível em: https://www.php.net/releases/8.5/pt_BR.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Exceptions**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.exceptions.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Errors**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/language.errors.php. Acesso em: 10 dez. 2026.

PHP GROUP. **SPL exceptions**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/spl.exceptions.php. Acesso em: 10 dez. 2026.

PHP GROUP. **set_exception_handler**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/function.set-exception-handler.php. Acesso em: 10 dez. 2026.

PHP GROUP. **ErrorException**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/class.errorexception.php. Acesso em: 10 dez. 2026.

PHP GROUP. **Runtime configuration**: error handling and logging. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/errorfunc.configuration.php. Acesso em: 10 dez. 2026.

PHP GROUP. **json_decode**. Manual do PHP. [*S. l.*], 2026g. Disponível em: https://www.php.net/manual/pt_BR/function.json-decode.php. Acesso em: 10 dez. 2026.

PHP GROUP. **PHP 8.6 released!** [*S. l.*], 19 nov. 2026h. Disponível em: https://www.php.net/releases/8.6/pt_BR.php. Acesso em: 10 dez. 2026.
