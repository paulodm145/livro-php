# Capítulo 12: Classes e objetos

Neste capítulo, você vai:

- conhecer em detalhe as propriedades, os métodos e o construtor de uma classe;
- escrever construtores curtos com a promoção de propriedades;
- usar propriedades e métodos estáticos, constantes de classe e construtores nomeados;
- criar objetos imutáveis com `readonly` e "copiá-los com mudanças" com o `clone` do PHP 8.5;
- reconhecer o estilo antigo, com *getters* e *setters*, e substituí-lo pelos recursos do PHP 8.4: visibilidade assimétrica e property hooks;
- usar os métodos mágicos mais comuns e comparar objetos;
- dominar os operadores modernos para objetos e `null`, como o nullsafe `?->`;
- conhecer técnicas avançadas: interfaces fluentes imutáveis, mapa de identidade com `WeakMap` e objetos preguiçosos;
- criar as entidades `Usuario` e `Post` do blog.

**Pré-requisitos:** Capítulos 1 a 11. O Capítulo 11 apresenta as ideias da orientação a objetos que este capítulo põe em prática. O último arquivo do projeto usa o banco do blog, criado no Capítulo 9.

**Código do capítulo:** pasta `codigo/cap12` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap12` para dentro de `ambiente-nginx` e rode os exemplos no contêiner do PHP:

```bash
docker compose exec php php cap12/exemplos/01-propriedades-e-metodos.php
```

Este capítulo usa vários recursos recentes do PHP. Cada um traz a versão em que apareceu, para você saber o que esperar de um servidor com uma versão mais antiga. Os exemplos foram testados no PHP 8.6.

## 12.1 Propriedades e métodos em detalhe

No Capítulo 11, você criou as primeiras classes. Agora, vamos olhar cada parte com mais cuidado, começando por uma classe de comentários do blog:

```php
<?php

declare(strict_types=1);

class Comentario
{
    // Propriedades tipadas, com valor padrão quando faz sentido
    public string $autor;
    public string $texto;
    public bool $aprovado = false;
    public ?string $resposta = null; // ? permite null: ainda não respondido
    public ?DateTimeImmutable $respondidoEm = null;

    public function __construct(string $autor, string $texto)
    {
        $this->autor = $autor;
        $this->texto = $texto;
    }

    public function aprovar(): void
    {
        $this->aprovado = true;
    }

    // Um método pode chamar outro do mesmo objeto com $this->
    public function responder(string $resposta): void
    {
        $this->aprovar();
        $this->resposta = $resposta;
        $this->respondidoEm = new DateTimeImmutable('2026-12-06 15:30');
    }

    public function resumo(): string
    {
        $situacao = $this->aprovado ? 'aprovado' : 'aguardando';

        return "{$this->autor}: \"{$this->texto}\" ({$situacao})";
    }
}

$comentario = new Comentario('Rita', 'Ótimo post!');
echo $comentario->resumo() . "\n";

$comentario->responder('Obrigado, Rita!');
echo $comentario->resumo() . "\n";

// Operador nullsafe (PHP 8.0): se $respondidoEm for null, para ali e devolve null,
// em vez de dar erro ao chamar format() em nada
echo 'Respondido em: ' . $comentario->respondidoEm?->format('d/m/Y H:i') . "\n";

$outro = new Comentario('Caio', 'Tenho uma dúvida.');
var_dump($outro->respondidoEm?->format('d/m/Y H:i'));

// new sem parênteses em volta (PHP 8.4): cria e já chama um método
echo new Comentario('Lia', 'Muito bom.')->resumo() . "\n";

// Ler uma propriedade tipada antes de ela receber valor é um erro
class Rascunho
{
    public string $titulo;
}

try {
    echo (new Rascunho())->titulo;
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
Rita: "Ótimo post!" (aguardando)
Rita: "Ótimo post!" (aprovado)
Respondido em: 06/12/2026 15:30
NULL
Lia: "Muito bom." (aguardando)
Erro: Typed property Rascunho::$titulo must not be accessed before initialization
```

Alguns detalhes que este exemplo mostra:

- **Propriedades tipadas** só aceitam valores do tipo declarado (PHP GROUP, 2026g). O `?` antes do tipo, como em `?string`, permite também `null`.
- Uma propriedade tipada **sem valor padrão** começa "não inicializada". Lê-la antes de receber um valor gera um erro, como na classe `Rascunho`. Por isso, toda propriedade precisa ganhar um valor no construtor ou ter um valor padrão.
- Dentro de um método, `$this->` acessa as propriedades e os outros métodos do mesmo objeto, como `responder()`, que chama `aprovar()`.
- O **operador nullsafe** `?->` (PHP 8.0) para a cadeia quando encontra `null` e devolve `null`, sem erro. Sem ele, seria preciso um `if` para conferir se `$respondidoEm` existe antes de chamar `format()`.
- Desde o PHP 8.4, é possível criar um objeto e já chamar um método dele sem parênteses em volta do `new`: `new Comentario(...)->resumo()`. Antes, era preciso escrever `(new Comentario(...))->resumo()` (PHP GROUP, 2026a).

> **Cuidado:** em versões antigas do PHP, atribuir um valor a uma propriedade que não foi declarada, como `$comentario->nota = 5`, criava a propriedade na hora, sem aviso. Um erro de digitação virava uma propriedade nova, como os arrays do Capítulo 11. Desde o PHP 8.2, essas **propriedades dinâmicas** geram um aviso de obsolescência, e a tendência é que virem erro em uma versão futura. Declare sempre as propriedades na classe.

## 12.2 O construtor e a promoção de propriedades

O construtor, `__construct()`, prepara o objeto (PHP GROUP, 2026f): recebe os valores iniciais, confere se fazem sentido e preenche as propriedades. Na forma tradicional, cada propriedade aparece três vezes: na declaração, no parâmetro e na atribuição. A **promoção de propriedades**, do PHP 8.0, reduz isso a uma vez só, como compara a Figura 12.1.

![Figura 12.1 – O mesmo construtor, sem e com promoção de propriedades](../figuras/cap12/promocao.png)

*Fonte: elaborada pelo autor (2026).*

Quando um parâmetro do construtor tem visibilidade (`public`, `private`, `protected`) ou `readonly`, o PHP declara a propriedade e guarda o valor nela automaticamente:

```php
<?php

declare(strict_types=1);

// Sem promoção: cada propriedade aparece três vezes
class CategoriaLonga
{
    public string $nome;
    public string $slug;
    public int $ordem;

    public function __construct(string $nome, string $slug, int $ordem = 0)
    {
        $this->nome = $nome;
        $this->slug = $slug;
        $this->ordem = $ordem;
    }
}

// Com promoção (PHP 8.0): o parâmetro com visibilidade já é a propriedade
class Categoria
{
    public function __construct(
        public string $nome,
        public string $slug,
        public int $ordem = 0,
        // new como valor padrão (PHP 8.1): cada objeto ganha a sua própria data
        public DateTimeImmutable $criadaEm = new DateTimeImmutable('2026-12-06 10:00'),
    ) {
    }
}

$longa = new CategoriaLonga('PHP', 'php', 1);
$curta = new Categoria('PHP', 'php', 1);
echo "{$longa->nome} / {$curta->nome} / criada em {$curta->criadaEm->format('d/m/Y')}\n";

// Argumentos nomeados (PHP 8.0): a ordem não importa, e dá para pular os opcionais
$docker = new Categoria(slug: 'docker', nome: 'Docker');
echo "{$docker->nome} (ordem {$docker->ordem})\n";

// Promoção e propriedades comuns podem conviver; o corpo do construtor pode validar
class Tag
{
    public string $slug;

    public function __construct(
        public string $nome,
    ) {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('A tag precisa de um nome.');
        }

        $this->slug = strtolower(str_replace(' ', '-', trim($nome)));
    }
}

$tag = new Tag('PHP 8.6');
echo "Tag {$tag->nome} → {$tag->slug}\n";
```

Resultado:

```text
PHP / PHP / criada em 06/12/2026
Docker (ordem 0)
Tag PHP 8.6 → php-8.6
```

O exemplo combina a promoção com outros recursos:

- **Argumentos nomeados** (PHP 8.0), que você conheceu no Capítulo 6, deixam claro o que é cada valor e permitem pular os parâmetros opcionais. Em construtores com muitos parâmetros, eles fazem muita diferença na leitura.
- Desde o PHP 8.1, um parâmetro pode ter um objeto como **valor padrão**, criado com `new`, como `new DateTimeImmutable(...)`. Cada objeto criado ganha a sua própria instância.
- Parâmetros promovidos e comuns convivem no mesmo construtor, e o corpo do construtor continua disponível para validar e calcular, como na classe `Tag`.

> **Boa prática:** use a promoção sempre que a propriedade só recebe o valor do parâmetro. Quando a propriedade é calculada, como o slug da tag, declare-a do jeito tradicional e calcule no corpo do construtor.

## 12.3 Membros estáticos e constantes de classe

Até aqui, toda propriedade pertencia a um objeto: cada livro tem o seu título. Às vezes, porém, um dado ou uma ação pertencem à **classe**, e não a um objeto específico. Para isso existem os membros **estáticos**, declarados com `static`, e as **constantes de classe**, declaradas com `const` (PHP GROUP, 2026c).

```php
<?php

declare(strict_types=1);

class Senha
{
    // Constante de classe com tipo (PHP 8.3)
    public const int TAMANHO_MINIMO = 8;

    // Propriedade estática: pertence à classe, compartilhada por todos os objetos
    private static int $geradas = 0;

    private function __construct(
        public readonly string $hash,
    ) {
    }

    // Construtor nomeado: um método estático que cria o objeto
    public static function aPartirDoTexto(string $texto): self
    {
        if (mb_strlen($texto) < self::TAMANHO_MINIMO) {
            throw new InvalidArgumentException(
                'A senha precisa de pelo menos ' . self::TAMANHO_MINIMO . ' caracteres.'
            );
        }

        self::$geradas++;

        return new self(password_hash($texto, PASSWORD_DEFAULT));
    }

    // Outro construtor nomeado: quando o hash já veio do banco
    public static function aPartirDoHash(string $hash): self
    {
        return new self($hash);
    }

    public static function quantasForamGeradas(): int
    {
        return self::$geradas;
    }

    public function confere(string $texto): bool
    {
        return password_verify($texto, $this->hash);
    }
}

echo 'Mínimo: ' . Senha::TAMANHO_MINIMO . " caracteres\n";

$senha = Senha::aPartirDoTexto('segredo123');
var_dump($senha->confere('segredo123'), $senha->confere('errada'));

$doBanco = Senha::aPartirDoHash($senha->hash);
var_dump($doBanco->confere('segredo123'));

try {
    Senha::aPartirDoTexto('123');
} catch (InvalidArgumentException $erro) {
    echo $erro->getMessage() . "\n";
}

echo 'Senhas geradas: ' . Senha::quantasForamGeradas() . "\n";

// O construtor é privado: só os métodos da classe podem usar new Senha(...)
try {
    $invalida = new Senha('qualquer coisa');
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}
```

Resultado:

```text
Mínimo: 8 caracteres
bool(true)
bool(false)
bool(true)
A senha precisa de pelo menos 8 caracteres.
Senhas geradas: 1
Erro: Call to private Senha::__construct() from global scope
```

A Figura 12.2 mostra a diferença: a constante e a propriedade estática `$geradas` existem uma vez só, na classe, enquanto cada objeto tem o seu próprio `hash`.

![Figura 12.2 – Membros da classe e membros de cada objeto](../figuras/cap12/estatico.png)

*Fonte: elaborada pelo autor (2026).*

- Dentro da classe, os membros estáticos e as constantes são acessados com `self::`, como em `self::TAMANHO_MINIMO`. De fora, com o nome da classe: `Senha::TAMANHO_MINIMO`.
- Um método estático não tem `$this`, porque não roda "em" um objeto. Ele é chamado direto na classe: `Senha::aPartirDoTexto(...)`.
- Desde o PHP 8.3, as constantes de classe podem ter tipo, como em `public const int TAMANHO_MINIMO = 8`.

O uso mais valioso dos métodos estáticos é o **construtor nomeado**: um método que cria o objeto e tem um nome que explica como. `Senha::aPartirDoTexto()` gera o hash; `Senha::aPartirDoHash()` aproveita um hash que veio do banco. Com o construtor `private`, essas são as únicas portas de entrada, e ninguém consegue criar uma `Senha` com um texto que não é um hash.

> **Cuidado:** propriedades estáticas que mudam, como `$geradas`, são variáveis globais disfarçadas: qualquer parte do programa enxerga e altera o mesmo valor, o que dificulta entender e testar o código. Use-as com moderação. Constantes e construtores nomeados, por outro lado, são sempre bem-vindos.

## 12.4 Objetos imutáveis com `readonly`

Uma propriedade `readonly` (PHP 8.1) recebe valor uma única vez, dentro da classe. Depois disso, não muda mais. Quando **todas** as propriedades de um objeto são `readonly`, ele é **imutável**: uma vez criado, nunca muda. Desde o PHP 8.2, basta marcar a classe inteira como `readonly`.

Objetos imutáveis são ótimos para representar **valores**: um período, uma quantia em dinheiro, um e-mail. Você pode passá-los para qualquer função sem medo de que sejam alterados no caminho, o problema que o Capítulo 11 mostrou com objetos compartilhados.

Mas como "mudar" um objeto imutável? Criando outro, com a diferença. É o que fazem os métodos conhecidos como *withers*, como `comFim()` no exemplo:

```php
<?php

declare(strict_types=1);

// readonly class (PHP 8.2): todas as propriedades são readonly
final readonly class Periodo
{
    public function __construct(
        public DateTimeImmutable $inicio,
        public DateTimeImmutable $fim,
    ) {
        if ($fim < $inicio) {
            throw new InvalidArgumentException('O fim não pode ser antes do início.');
        }
    }

    public function dias(): int
    {
        return $this->inicio->diff($this->fim)->days;
    }

    // "with-er": devolve um NOVO período, com o fim trocado (clone with, PHP 8.5)
    public function comFim(DateTimeImmutable $fim): self
    {
        return clone($this, ['fim' => $fim]);
    }
}

$novembro = new Periodo(new DateTimeImmutable('2026-11-01'), new DateTimeImmutable('2026-11-30'));
$quinzena = $novembro->comFim(new DateTimeImmutable('2026-11-15'));

echo "Novembro: {$novembro->dias()} dias\n";
echo "Quinzena: {$quinzena->dias()} dias\n";

try {
    $novembro->fim = new DateTimeImmutable('2026-12-31');
} catch (Error $erro) {
    echo 'Erro: ' . $erro->getMessage() . "\n";
}

// Propriedade readonly com valor padrão (PHP 8.6)
final readonly class ConfiguracaoDoBlog
{
    public int $postsPorPagina = 10;

    public function __construct(
        public string $nome,
    ) {
    }
}

$config = new ConfiguracaoDoBlog('Blog do Paulo');
echo "{$config->nome}: {$config->postsPorPagina} posts por página\n";
```

Resultado:

```text
Novembro: 29 dias
Quinzena: 14 dias
Erro: Cannot modify readonly property Periodo::$fim
Blog do Paulo: 10 posts por página
```

> **Novidade do PHP 8.5:** o `clone` aceita um array com as propriedades que devem mudar na cópia: `clone($this, ['fim' => $fim])`. Antes, um *wither* em uma classe `readonly` precisava chamar o construtor de novo, repetindo todas as outras propriedades (PHP GROUP, 2025).

> **Novidade do PHP 8.6:** propriedades `readonly` podem ter valor padrão, como `public int $postsPorPagina = 10` na classe `ConfiguracaoDoBlog`. O valor fica fixo: nem o construtor pode trocá-lo (PHP GROUP, 2026h).

Objetos imutáveis que representam valores são chamados de **objetos de valor** (*value objects*), uma ideia que vem do *Domain-Driven Design* (EVANS, 2016). Dois objetos de valor com os mesmos dados são, para todos os efeitos, iguais, como duas notas de dez reais. Eles voltam no Capítulo 17, com o `Slug` e o `Email` do blog.

## 12.5 O estilo antigo: *getters* e *setters*

Antes de ver os recursos mais novos, vale conhecer um estilo que você vai encontrar em muito código PHP, em tutoriais e em outras linguagens, como Java. Nele, todas as propriedades são privadas, e cada uma ganha um método para ler, o *getter* (`getNome()`), e um para alterar, o *setter* (`setNome()`):

```php
<?php

declare(strict_types=1);

// O estilo "Java": propriedades privadas, e um get e um set para cada uma.
// Você vai encontrar muito código assim, e é bom saber ler.
class UsuarioAntigo
{
    private string $nome;
    private string $email;

    public function __construct(string $nome, string $email)
    {
        $this->setNome($nome);
        $this->setEmail($email);
    }

    public function getNome(): string
    {
        return $this->nome;
    }

    public function setNome(string $nome): void
    {
        $this->nome = trim($nome);
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("E-mail inválido: $email");
        }

        $this->email = strtolower($email);
    }
}

$usuario = new UsuarioAntigo('  Maria Silva ', 'MARIA@exemplo.com');
echo $usuario->getNome() . ' <' . $usuario->getEmail() . ">\n";

$usuario->setEmail('maria.silva@exemplo.com');
echo $usuario->getNome() . ' <' . $usuario->getEmail() . ">\n";

// 30 linhas para duas propriedades. Nas próximas seções, o PHP 8.4
// faz o mesmo com bem menos código (veja 07-property-hooks.php).
```

Resultado:

```text
Maria Silva <maria@exemplo.com>
Maria Silva <maria.silva@exemplo.com>
```

O estilo tem um motivo: o *setter* é o lugar da validação, e o *getter* permite mudar a forma de guardar o dado sem mudar quem o lê. Mas o custo é alto. São cerca de 30 linhas para duas propriedades, e a maioria dos *getters* só devolve o valor. Pior: quando todo dado tem um *setter* público, o encapsulamento do Capítulo 11 fica só na aparência, porque qualquer código continua podendo mudar qualquer coisa, só que com uma chamada de método.

Até o PHP 8.3, não havia alternativa melhor. O PHP 8.4 trouxe duas, que você vai ver nas próximas seções.

## 12.6 Visibilidade assimétrica

E se uma propriedade pudesse ser **lida** de qualquer lugar, mas **alterada** só dentro da classe? É exatamente o que a **visibilidade assimétrica**, do PHP 8.4, permite (PHP GROUP, 2026b). Escreve-se a visibilidade de leitura e, em seguida, a de escrita, com `(set)`:

```php
<?php

declare(strict_types=1);

class Pedido
{
    // Leitura pública, escrita só dentro da classe (PHP 8.4)
    public private(set) string $status = 'aberto';
    public private(set) int $totalEmCentavos = 0;

    /** @var list<string> */
    public private(set) array $itens = [];

    // Também vale para propriedades estáticas (PHP 8.5)
    public private(set) static int $criados = 0;

    public function __construct(
        // E para propriedades promovidas
        public private(set) string $cliente,
    ) {
        self::$criados++;
    }

    public function adicionar(string $item, int $precoEmCentavos): void
    {
        if ($this->status !== 'aberto') {
            throw new LogicException('O pedido já foi fechado.');
        }

        $this->itens[] = $item;
        $this->totalEmCentavos += $precoEmCentavos;
    }

    public function fechar(): void
    {
        $this->status = 'fechado';
    }
}

$pedido = new Pedido('Ana');
$pedido->adicionar('Livro de PHP', 89_90);
$pedido->adicionar('Caneca', 35_00);
$pedido->fechar();

// Ler, de fora, é permitido: sem nenhum get
echo "{$pedido->cliente}: " . implode(', ', $pedido->itens) . " | {$pedido->totalEmCentavos} centavos | {$pedido->status}\n";
echo 'Pedidos criados: ' . Pedido::$criados . "\n";

// Escrever, de fora, não
foreach ([fn () => $pedido->status = 'aberto', fn () => $pedido->itens[] = 'Brinde', fn () => Pedido::$criados = 0] as $tentativa) {
    try {
        $tentativa();
    } catch (Error $erro) {
        echo 'Erro: ' . $erro->getMessage() . "\n";
    }
}
```

Resultado:

```text
Ana: Livro de PHP, Caneca | 12490 centavos | fechado
Pedidos criados: 1
Erro: Cannot modify private(set) property Pedido::$status from global scope
Erro: Cannot indirectly modify private(set) property Pedido::$itens from global scope
Erro: Cannot modify private(set) property Pedido::$criados from global scope
```

`public private(set)` substitui o par "propriedade privada mais *getter*": a leitura é direta, `$pedido->status`, e a escrita só acontece pelos métodos `adicionar()` e `fechar()`, que garantem as regras. Repare que nem o `$pedido->itens[] = 'Brinde'` passa: acrescentar um item a um array também é uma escrita.

> **Novidade do PHP 8.5:** a visibilidade assimétrica passou a valer também para propriedades estáticas, como `public private(set) static int $criados`. No PHP 8.4, ela funcionava só nas propriedades de objeto.

A Figura 12.3 reúne as opções de visibilidade que você conhece até agora e o uso típico de cada uma.

![Figura 12.3 – Quem pode ler e escrever cada tipo de propriedade](../figuras/cap12/visibilidade.png)

*Fonte: elaborada pelo autor (2026).*

A diferença entre `readonly` e `private(set)` é que a propriedade `readonly` nunca mais muda, nem por dentro, enquanto a `private(set)` muda quantas vezes a classe quiser.

## 12.7 Property hooks

A visibilidade assimétrica elimina os *getters*. Os **property hooks**, também do PHP 8.4, eliminam os *setters*: eles permitem associar código à leitura (`get`) e à escrita (`set`) de uma propriedade (PHP GROUP, 2026d). Quem usa a classe continua lendo e escrevendo a propriedade normalmente, mas, por trás, o seu código roda:

```php
<?php

declare(strict_types=1);

class Usuario
{
    // Hook set: roda a cada escrita, inclusive no construtor (PHP 8.4)
    public string $nome {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '') {
                throw new InvalidArgumentException('O nome não pode ficar em branco.');
            }

            $this->nome = $valor;
        }
    }

    public string $email {
        set(string $valor) {
            if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException("E-mail inválido: $valor");
            }

            $this->email = mb_strtolower($valor);
        }
    }

    // Propriedade virtual: só tem get, e é calculada a cada leitura
    public string $primeiroNome {
        get => explode(' ', $this->nome)[0];
    }

    public function __construct(string $nome, string $email)
    {
        $this->nome = $nome;
        $this->email = $email;
    }
}

$usuario = new Usuario('  Maria Silva ', 'MARIA@exemplo.com');
echo "[{$usuario->nome}] <{$usuario->email}> primeiro nome: {$usuario->primeiroNome}\n";

// A validação continua valendo depois da criação
$usuario->email = 'Maria.Silva@Exemplo.com';
echo "Novo e-mail: {$usuario->email}\n";

$tentativas = [
    fn () => $usuario->email = 'isso não é um e-mail',
    fn () => $usuario->nome = '   ',
    fn () => $usuario->primeiroNome = 'Joana',
];

foreach ($tentativas as $tentativa) {
    try {
        $tentativa();
    } catch (InvalidArgumentException | Error $erro) {
        echo $erro::class . ': ' . $erro->getMessage() . "\n";
    }
}
```

Resultado:

```text
[Maria Silva] <maria@exemplo.com> primeiro nome: Maria
Novo e-mail: maria.silva@exemplo.com
InvalidArgumentException: E-mail inválido: isso não é um e-mail
InvalidArgumentException: O nome não pode ficar em branco.
Error: Cannot write to get-only virtual property Usuario::$primeiroNome
```

O hook `set` de `$email` roda **em toda escrita**: no construtor, na alteração feita depois e em qualquer outro lugar. Dentro dele, `$this->email = ...` grava o valor de fato. A Figura 12.4 acompanha duas escritas: uma válida, que é normalizada e gravada, e uma inválida, que é recusada e deixa o valor anterior intacto.

![Figura 12.4 – O que acontece em uma escrita com hook set](../figuras/cap12/hook-set.png)

*Fonte: elaborada pelo autor (2026).*

Já `$primeiroNome` é uma **propriedade virtual**: ela só tem o hook `get`, não guarda nada e é calculada a cada leitura, a partir do nome. Para quem usa o objeto, ela parece uma propriedade comum. Como não há onde guardar um valor, tentar escrever nela gera um erro.

Compare com a classe `UsuarioAntigo` da seção 12.5: o mesmo comportamento, com menos código, e quem usa a classe escreve `$usuario->email`, e não `$usuario->getEmail()`.

> **Boa prática:** use hooks `set` para validar e normalizar dados que podem ser alterados livremente, como um e-mail. Quando a mudança é uma **ação** com regras, como publicar um post, prefira um método com nome de ação (`publicar()`) e `private(set)` na propriedade. E mantenha os hooks curtos: se um hook passa de algumas linhas, ele provavelmente quer ser um método.

> **Cuidado:** uma propriedade com hooks não pode ser `readonly`. Hooks e visibilidade assimétrica, por outro lado, combinam bem: `public private(set) string $papel { set { ... } }` valida o papel e só deixa a própria classe trocá-lo, como você vai ver no projeto.

## 12.8 Métodos mágicos

Métodos cujo nome começa com dois sublinhados, como `__construct()`, são **métodos mágicos**: você não os chama diretamente; o PHP os chama em momentos específicos (PHP GROUP, 2026e). Os mais úteis estão no exemplo:

```php
<?php

declare(strict_types=1);

class Dinheiro
{
    public function __construct(
        public readonly int $centavos,
    ) {
    }

    // __toString: usado quando o objeto é tratado como texto
    public function __toString(): string
    {
        return 'R$ ' . number_format($this->centavos / 100, 2, ',', '.');
    }
}

$preco = new Dinheiro(1_234_50);
echo "Preço: $preco\n";
echo 'Com strlen(): ' . strlen((string) $preco) . " caracteres\n";

// __invoke: o objeto pode ser chamado como uma função
class Desconto
{
    public function __construct(
        private int $percentual,
    ) {
    }

    public function __invoke(Dinheiro $valor): Dinheiro
    {
        return new Dinheiro(intdiv($valor->centavos * (100 - $this->percentual), 100));
    }
}

$blackFriday = new Desconto(30);
echo 'Com desconto: ' . $blackFriday($preco) . "\n";

// Como é "chamável", serve onde o PHP espera um callable, como no array_map
$precos = [new Dinheiro(100_00), new Dinheiro(59_90)];
echo implode(' | ', array_map($blackFriday, $precos)) . "\n";

// __clone: roda na cópia, logo depois do clone; útil para copiar objetos internos
class Carrinho
{
    public function __construct(
        public ArrayObject $itens = new ArrayObject(),
    ) {
    }

    public function __clone(): void
    {
        $this->itens = clone $this->itens; // sem isto, os dois carrinhos dividiriam a lista
    }
}

$carrinho = new Carrinho();
$carrinho->itens[] = 'Livro';
$copia = clone $carrinho;
$copia->itens[] = 'Caneca';
echo 'Original: ' . count($carrinho->itens) . ' item(ns); cópia: ' . count($copia->itens) . "\n";

// __get e __set: interceptam propriedades que não existem
class Configuracao
{
    private array $valores = ['tema' => 'claro'];

    public function __get(string $nome): mixed
    {
        return $this->valores[$nome] ?? throw new OutOfRangeException("Configuração '$nome' não existe.");
    }

    public function __set(string $nome, mixed $valor): void
    {
        $this->valores[$nome] = $valor;
    }
}

$config = new Configuracao();
$config->idioma = 'pt-BR';
echo "Tema {$config->tema}, idioma {$config->idioma}\n";
```

Resultado:

```text
Preço: R$ 1.234,50
Com strlen(): 11 caracteres
Com desconto: R$ 864,15
R$ 70,00 | R$ 41,93
Original: 1 item(ns); cópia: 2
Tema claro, idioma pt-BR
```

| Método | Quando o PHP chama |
|---|---|
| `__construct()` | ao criar o objeto com `new` |
| `__toString()` | quando o objeto é usado como texto: `echo`, interpolação, `(string)` |
| `__invoke()` | quando o objeto é chamado como função: `$desconto($preco)` |
| `__clone()` | na cópia, logo depois de um `clone` |
| `__get()` e `__set()` | ao ler ou escrever uma propriedade que não existe ou não é acessível |
| `__debugInfo()` | ao inspecionar o objeto com `var_dump()` ou `print_r()` |

O `__clone()` resolve um detalhe do `clone` (PHP GROUP, 2026i): ele copia as propriedades, mas, se uma delas guarda um objeto, a cópia aponta para o **mesmo** objeto interno. No exemplo, sem o `__clone()`, os dois carrinhos dividiriam a mesma lista de itens.

> **Cuidado:** `__get()` e `__set()` foram muito usados antes do PHP 8.4 para imitar propriedades com regras. Eles funcionam, mas escondem quais propriedades a classe tem: o editor não consegue sugeri-las, e um erro de digitação só aparece quando o programa roda. Hoje, os property hooks fazem o mesmo trabalho de forma explícita. Reserve `__get()` e `__set()` para casos realmente dinâmicos, como a classe de configurações do exemplo.

## 12.9 Comparando objetos

Como os objetos são compartilhados, há duas perguntas diferentes que você pode fazer sobre dois deles:

```php
<?php

declare(strict_types=1);

final readonly class Email
{
    public function __construct(
        public string $endereco,
    ) {
    }
}

$a = new Email('ana@exemplo.com');
$b = new Email('ana@exemplo.com');
$c = $a;

// == compara a classe e os valores das propriedades
var_dump($a == $b);  // mesmos valores
// === compara a identidade: é o mesmo objeto?
var_dump($a === $b); // objetos diferentes
var_dump($a === $c); // a mesma instância

// Cada objeto vivo tem um número de identificação
echo spl_object_id($a) . ' ' . spl_object_id($b) . ' ' . spl_object_id($c) . "\n";
```

Resultado:

```text
bool(true)
bool(false)
bool(true)
1 2 1
```

- `==` pergunta se os objetos são **equivalentes**: da mesma classe e com os mesmos valores nas propriedades.
- `===` pergunta se são **o mesmo objeto**, a mesma instância na memória.

Para objetos de valor, como `Email`, a comparação com `==` costuma fazer sentido. Para entidades, como um usuário ou um post, o que importa é a identidade: dois posts com o mesmo título continuam sendo posts diferentes. Nesses casos, compare pelo `id` ou com `===`.

## 12.10 Operadores modernos para objetos e `null`

Nas últimas versões, o PHP ganhou vários operadores que deixam o código com objetos mais curto e mais seguro. Alguns você já viu em capítulos anteriores, com arrays e funções; aqui eles aparecem juntos, trabalhando com objetos e com valores que podem ser `null`:

```php
<?php

declare(strict_types=1);

final class Endereco
{
    public function __construct(
        public string $cidade,
        public ?string $complemento = null,
    ) {
    }
}

final class Autor
{
    public function __construct(
        public string $nome,
        public ?Endereco $endereco = null,
    ) {
    }

    public function saudacao(string $prefixo): string
    {
        return "$prefixo, {$this->nome}!";
    }
}

final class Post
{
    public function __construct(
        public string $titulo,
        public ?Autor $autor = null,
    ) {
    }
}

$completo = new Post('Novidades do PHP 8.6', new Autor('Maria', new Endereco('Vitória')));
$semAutor = new Post('Post anônimo');

// 1. Nullsafe (?->, PHP 8.0): a cadeia para no primeiro null
echo "1. " . var_export($completo->autor?->endereco?->cidade, true)
    . ' | ' . var_export($semAutor->autor?->endereco?->cidade, true) . "\n";

// 2. Nullsafe + ?? (coalescência nula): um valor padrão no fim da cadeia
echo '2. Cidade: ' . ($semAutor->autor?->endereco?->cidade ?? 'não informada') . "\n";

// 3. Curto-circuito: se a cadeia para, os argumentos nem são avaliados
$contador = 0;
$semAutor->autor?->saudacao(prefixo: (string) ++$contador);
echo "3. Argumento avaliado $contador vez(es)\n";

// 4. ?? com propriedades e chaves que talvez não existam: sem avisos
$dados = ['autor' => ['nome' => 'João']];
echo '4. ' . ($dados['autor']['endereco']['cidade'] ?? 'sem cidade') . "\n";

// 5. ??= : atribui só se estiver null (inicialização preguiçosa)
$completo->autor->endereco->complemento ??= 'sem complemento';
echo "5. {$completo->autor->endereco->complemento}\n";

// 6. ?: (ternário curto): usa a esquerda se ela for "verdadeira"; cuidado com '' e 0
$apelido = '';
echo '6. ' . ($apelido ?: 'sem apelido') . ' | ' . var_export($apelido ?? 'sem apelido', true) . "\n";

// 7. ::class em um objeto (PHP 8.0) e instanceof dentro de um match(true)
$descrever = fn (object $o): string => match (true) {
    $o instanceof Post => "post \"{$o->titulo}\"",
    $o instanceof Autor => "autor {$o->nome}",
    default => 'um ' . $o::class,
};
echo '7. ' . $descrever($completo) . ' | ' . $descrever($completo->autor) . ' | ' . $descrever(new ArrayObject()) . "\n";

// 8. Método como callable de primeira classe (PHP 8.1) e aplicação parcial (PHP 8.6)
$ola = $completo->autor->saudacao(...);
$bomDia = $completo->autor->saudacao('Bom dia', ...);
echo "8. {$ola('Olá')} | {$bomDia()}\n";

// 9. Pipe (|>, PHP 8.5) encadeando métodos e funções
$titulo = $completo->titulo
    |> trim(...)
    |> mb_strtoupper(...)
    |> (fn (string $t): string => "« $t »");
echo "9. $titulo\n";

// 10. Espalhar um array com chaves como argumentos nomeados de um construtor
$linha = ['titulo' => 'Vindo do banco', 'autor' => null];
$doBanco = new Post(...$linha);
echo "10. {$doBanco->titulo}\n";

// 11. new com chamada direta (PHP 8.4)
echo '11. ' . new Autor('Rita')->saudacao('Oi') . "\n";
```

Resultado:

```text
1. 'Vitória' | NULL
2. Cidade: não informada
3. Argumento avaliado 0 vez(es)
4. sem cidade
5. sem complemento
6. sem apelido | ''
7. post "Novidades do PHP 8.6" | autor Maria | um ArrayObject
8. Olá, Maria! | Bom dia, Maria!
9. « NOVIDADES DO PHP 8.6 »
10. Vindo do banco
11. Oi, Rita!
```

O primeiro deles é o **operador nullsafe** `?->` (PHP 8.0). Em uma cadeia como `$post->autor->endereco->cidade`, basta um elo ser `null` para o PHP gerar um erro ou um aviso. Com `?->`, a cadeia **para** no primeiro `null` (PHP GROUP, 2026k) e o resultado da expressão inteira é `null`. Combinado com o `??`, ele substitui uma pilha de `if`s por uma linha, como mostra a Figura 12.5.

![Figura 12.5 – Uma cadeia com nullsafe terminando em um valor padrão](../figuras/cap12/nullsafe.png)

*Fonte: elaborada pelo autor (2026).*

Três detalhes sobre o nullsafe:

- Ele faz **curto-circuito**: quando a cadeia para, o resto da expressão não é avaliado, nem os argumentos dos métodos. No item 3 do exemplo, o `++$contador` nunca roda.
- Ele só serve para **ler**. `$post->autor?->nome = 'Ana'` é um erro de sintaxe: não faz sentido atribuir a algo que pode não existir.
- Use-o quando `null` é um valor esperado, como um post sem autor. Se o `null` indica um erro, como um post que deveria ter sido carregado do banco, é melhor deixar o erro aparecer (ou lançar uma exceção, assunto do Capítulo 14) do que escondê-lo.

A tabela a seguir reúne os operadores modernos do PHP, com a versão de cada um e o capítulo em que ele aparece no livro:

| Operador | Exemplo | O que faz | Versão | Capítulo |
|---|---|---|---|---|
| `??` | `$a ?? 'padrão'` | usa a direita se a esquerda for `null` ou não existir | 7.0 | 3 |
| `??=` | `$a ??= 'padrão'` | atribui só se for `null` ou não existir | 7.4 | 3 |
| `?:` | `$texto ?: 'vazio'` | usa a direita se a esquerda for "falsa" (`''`, `0`, `null`...) | 5.3 | 12 |
| `<=>` | `$a <=> $b` | compara e devolve -1, 0 ou 1 (ótimo em `usort`) | 7.0 | 3 e 5 |
| `...` | `f(...$args)` | espalha um array em argumentos ou em outro array | 5.6 / 8.1 | 5 e 6 |
| `?->` | `$post?->autor?->nome` | acessa um membro só se o objeto não for `null` | 8.0 | 12 |
| `match` | `match ($x) { ... }` | escolhe um valor com comparação estrita | 8.0 | 4 |
| `metodo(...)` | `$obj->salvar(...)` | transforma uma função ou método em *closure* | 8.1 | 6 e 12 |
| `new X()->m()` | `new Post()->publicar()` | chama um método direto no objeto recém-criado | 8.4 | 12 |
| `\|>` | `$x \|> trim(...)` | passa o valor da esquerda para a função da direita | 8.5 | 6 e 12 |
| `clone($o, [...])` | `clone($p, ['fim' => $d])` | copia o objeto trocando propriedades | 8.5 | 12 |
| `f(?, ...)` | `$obj->saudar('Oi', ...)` | aplicação parcial: fixa alguns argumentos | 8.6 | 6 e 12 |

> **Cuidado:** `?:` e `??` parecem iguais, mas não são. O `??` só reage a `null` (e a variáveis ou chaves inexistentes, sem aviso); o `?:` reage a qualquer valor "falso", inclusive `''`, `'0'` e `0`. No item 6 do exemplo, o apelido vazio vira "sem apelido" com `?:`, mas continua vazio com `??`. Para valores padrão de formulários e de propriedades opcionais, prefira o `??`.

## 12.11 POO na prática: exemplos avançados

Com as ferramentas deste capítulo, já dá para escrever classes como as que você vai encontrar em bibliotecas e frameworks profissionais. Os três exemplos a seguir mostram técnicas que voltam no blog, nos Capítulos 18 e 23.

### Um construtor de consultas fluente e imutável

Uma **interface fluente** é uma classe cujos métodos devolvem um objeto, para que as chamadas possam ser encadeadas: `$consulta->publicados()->limitadaA(3)`. A classe abaixo monta um `SELECT` peça por peça. Ela é imutável: cada método devolve uma **nova** consulta, criada com o `clone` do PHP 8.5, e por isso uma consulta-base pode ser reaproveitada sem que um uso interfira no outro:

```php
<?php

declare(strict_types=1);

/**
 * Monta um SELECT de posts com segurança, peça por peça.
 * Imutável: cada método devolve uma NOVA consulta, então uma consulta-base
 * pode ser reaproveitada sem que um uso interfira no outro.
 */
final readonly class ConsultaDePosts
{
    // Lista de permissões: só estas colunas podem ir no ORDER BY (Capítulo 10)
    private const array ORDENAVEIS = ['titulo', 'publicado_em', 'criado_em'];

    /**
     * @param list<string> $condicoes
     * @param array<string, mixed> $parametros
     */
    private function __construct(
        private array $condicoes = [],
        private array $parametros = [],
        private string $ordem = 'publicado_em DESC',
        private ?int $limite = null,
    ) {
    }

    public static function nova(): static
    {
        return new static();
    }

    public function publicados(): static
    {
        return $this->onde("status = 'publicado'");
    }

    public function daCategoria(int $categoriaId): static
    {
        return $this->onde('categoria_id = :categoria', ['categoria' => $categoriaId]);
    }

    public function buscando(string $texto): static
    {
        return trim($texto) === ''
            ? $this
            : $this->onde('titulo ILIKE :busca', ['busca' => '%' . trim($texto) . '%']);
    }

    public function ordenadaPor(string $coluna, bool $crescente = false): static
    {
        if (!in_array($coluna, self::ORDENAVEIS, true)) {
            throw new InvalidArgumentException("Não é possível ordenar por '$coluna'.");
        }

        return clone($this, ['ordem' => $coluna . ($crescente ? ' ASC' : ' DESC')]);
    }

    public function limitadaA(int $limite): static
    {
        return clone($this, ['limite' => max(1, $limite)]);
    }

    /** @return array{sql: string, parametros: array<string, mixed>} */
    public function montar(): array
    {
        $sql = 'SELECT id, titulo FROM posts';
        $sql .= $this->condicoes === [] ? '' : ' WHERE ' . implode(' AND ', $this->condicoes);
        $sql .= " ORDER BY {$this->ordem}";
        $sql .= $this->limite === null ? '' : " LIMIT {$this->limite}";

        return ['sql' => $sql, 'parametros' => $this->parametros];
    }

    private function onde(string $condicao, array $parametros = []): static
    {
        return clone($this, [
            'condicoes' => [...$this->condicoes, $condicao],
            'parametros' => [...$this->parametros, ...$parametros],
        ]);
    }
}

$base = ConsultaDePosts::nova()->publicados();

// A mesma base gera duas consultas diferentes, sem uma afetar a outra
$recentes = $base->limitadaA(3);
$busca = $base->daCategoria(1)->buscando('php')->ordenadaPor('titulo', crescente: true);

foreach (['base' => $base, 'recentes' => $recentes, 'busca' => $busca] as $nome => $consulta) {
    ['sql' => $sql, 'parametros' => $parametros] = $consulta->montar();
    echo str_pad($nome, 9) . "$sql\n" . str_repeat(' ', 9) . json_encode($parametros, JSON_UNESCAPED_UNICODE) . "\n";
}

try {
    $base->ordenadaPor('titulo; DROP TABLE posts');
} catch (InvalidArgumentException $erro) {
    echo "Recusado: {$erro->getMessage()}\n";
}
```

Resultado:

```text
base     SELECT id, titulo FROM posts WHERE status = 'publicado' ORDER BY publicado_em DESC
         []
recentes SELECT id, titulo FROM posts WHERE status = 'publicado' ORDER BY publicado_em DESC LIMIT 3
         []
busca    SELECT id, titulo FROM posts WHERE status = 'publicado' AND categoria_id = :categoria AND titulo ILIKE :busca ORDER BY titulo ASC
         {"categoria":1,"busca":"%php%"}
Recusado: Não é possível ordenar por 'titulo; DROP TABLE posts'.
```

Repare em três detalhes. O tipo de retorno `static` significa "um objeto desta classe", o que mantém a interface fluente funcionando em classes filhas. Os valores vindos do usuário nunca entram no SQL: viram parâmetros, que o `execute()` do PDO vai receber, como no Capítulo 10. E a coluna de ordenação, que não pode ser parâmetro, passa por uma lista de permissões, a regra da seção 10.4.

### Um único objeto por registro: o mapa de identidade

Se o post 7 é carregado do banco em dois pontos da mesma requisição, o programa passa a ter dois objetos diferentes para o mesmo post, e uma alteração em um não aparece no outro. O padrão **Identity Map** resolve isso guardando os objetos já carregados por id (FOWLER, 2006). A versão abaixo usa dois recursos para não segurar objetos na memória sem necessidade: o `WeakReference` e o `WeakMap`, do PHP 8.0, que guardam uma referência "fraca", que não impede o PHP de liberar o objeto quando ninguém mais o usa:

```php
<?php

declare(strict_types=1);

final class Usuario
{
    public function __construct(
        public readonly int $id,
        public string $nome,
    ) {
    }
}

/**
 * Garante um único objeto por id enquanto ele estiver em uso (Identity Map).
 * O WeakMap (PHP 8.0) guarda dados "presos" a um objeto sem impedir que o
 * PHP o libere: quando ninguém mais usa o objeto, a entrada some sozinha.
 */
final class MapaDeUsuarios
{
    /** @var array<int, WeakReference<Usuario>> */
    private array $porId = [];

    /** @var WeakMap<Usuario, int> quantas vezes cada objeto foi pedido */
    private WeakMap $acessos;

    public private(set) int $consultasAoBanco = 0;

    public function __construct(
        private readonly Closure $carregarDoBanco,
    ) {
        $this->acessos = new WeakMap();
    }

    public function buscar(int $id): Usuario
    {
        $usuario = ($this->porId[$id] ?? null)?->get();

        if ($usuario === null) {
            $this->consultasAoBanco++;
            $usuario = ($this->carregarDoBanco)($id);
            $this->porId[$id] = WeakReference::create($usuario);
        }

        $this->acessos[$usuario] = ($this->acessos[$usuario] ?? 0) + 1;

        return $usuario;
    }

    public function objetosVivos(): int
    {
        return count($this->acessos);
    }
}

$mapa = new MapaDeUsuarios(fn (int $id): Usuario => new Usuario($id, "Usuário $id"));

$a = $mapa->buscar(1);
$b = $mapa->buscar(1);
$c = $mapa->buscar(2);

var_dump($a === $b); // o mesmo objeto, não uma cópia
$a->nome = 'Maria';
echo "Pelo \$b: {$b->nome}\n";
echo "Consultas ao banco: {$mapa->consultasAoBanco}, objetos vivos: {$mapa->objetosVivos()}\n";

unset($c); // ninguém mais usa o usuário 2...
echo "Depois do unset: objetos vivos: {$mapa->objetosVivos()}\n"; // ...e ele saiu do mapa

$mapa->buscar(2); // precisa ir ao banco de novo
echo "Consultas ao banco: {$mapa->consultasAoBanco}\n";
```

Resultado:

```text
bool(true)
Pelo $b: Maria
Consultas ao banco: 2, objetos vivos: 2
Depois do unset: objetos vivos: 1
Consultas ao banco: 3
```

O mapa recebe uma `Closure` com o código que carrega um usuário. Assim, ele não sabe nada de banco de dados, e o exemplo pode usar uma função falsa no lugar do PDO. Essa ideia, receber as dependências em vez de criá-las, tem nome: **injeção de dependência**, assunto do Capítulo 18.

### Objetos preguiçosos

Alguns objetos são caros de criar: exigem uma consulta lenta, a leitura de um arquivo grande ou uma chamada a uma API. Se o programa cria vários e só usa alguns, o trabalho dos outros é desperdiçado. Desde o PHP 8.4, a própria linguagem oferece **objetos preguiçosos** (*lazy objects*): o objeto existe desde o início, com a classe certa, mas só é inicializado no primeiro acesso às suas propriedades (PHP GROUP, 2026j):

```php
<?php

declare(strict_types=1);

final class Relatorio
{
    public array $linhas;

    public function __construct(
        public readonly string $nome,
    ) {
        echo "  (gerando o relatório '$nome': consulta lenta ao banco...)\n";
        $this->linhas = ['jan' => 120, 'fev' => 98, 'mar' => 143];
    }

    public function total(): int
    {
        return array_sum($this->linhas);
    }
}

// Um objeto "fantasma" (lazy ghost, PHP 8.4): existe desde já, mas só roda
// o construtor no primeiro acesso a uma propriedade
$criarPreguicoso = fn (string $nome): Relatorio => new ReflectionClass(Relatorio::class)
    ->newLazyGhost(fn (Relatorio $relatorio) => $relatorio->__construct($nome));

echo "Criando três relatórios...\n";
$nomes = ['vendas', 'visitas', 'comentarios'];
$relatorios = array_combine($nomes, array_map($criarPreguicoso, $nomes));

echo 'É um Relatorio? ' . ($relatorios['vendas'] instanceof Relatorio ? 'sim' : 'não') . "\n";
echo "Nenhum foi gerado ainda. Usando só o de visitas:\n";
echo "Total de visitas: {$relatorios['visitas']->total()}\n";

$reflexao = new ReflectionClass(Relatorio::class);
foreach ($relatorios as $nome => $relatorio) {
    // Perguntar à reflexão se o objeto já foi inicializado não o inicializa
    $estado = $reflexao->isUninitializedLazyObject($relatorio) ? 'ainda não gerado' : 'gerado';
    echo "  $nome: $estado\n";
}
```

Resultado:

```text
Criando três relatórios...
É um Relatorio? sim
Nenhum foi gerado ainda. Usando só o de visitas:
  (gerando o relatório 'visitas': consulta lenta ao banco...)
Total de visitas: 361
  vendas: ainda não gerado
  visitas: gerado
  comentarios: ainda não gerado
```

O `newLazyGhost()` cria um objeto "fantasma" e guarda a função que vai preenchê-lo. Para o resto do programa, ele é um `Relatorio` comum: passa no `instanceof` e no tipo dos parâmetros. Só quando alguém acessa uma propriedade, no caso dentro de `total()`, o PHP roda a função, como mostra a Figura 12.6.

![Figura 12.6 – Um objeto preguiçoso sendo inicializado no primeiro uso](../figuras/cap12/objeto-preguicoso.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** objetos preguiçosos são uma ferramenta para bibliotecas, como as que carregam entidades do banco ou montam serviços em um container de dependências, e não para o dia a dia. No código da aplicação, prefira a solução mais simples: só criar o objeto quando for usá-lo.

## 12.12 Projeto prático: as entidades do blog

Chegou a hora de criar as primeiras classes do blog. Elas representam os dados das tabelas `usuarios` e `posts` do Capítulo 9, mas com comportamento: o objeto sabe as suas regras e não aceita ficar em um estado inválido. Classes assim, que representam as "coisas" do sistema e têm identidade própria, são chamadas de **entidades**.

### O desenho

A Figura 12.7 mostra as duas entidades. As anotações entre `« »` indicam os recursos usados em cada propriedade: validação com hook `set`, escrita privada com `private(set)`, propriedade virtual com hook `get`.

![Figura 12.7 – As entidades Usuario e Post](../figuras/cap12/diagrama-entidades.png)

*Fonte: elaborada pelo autor (2026).*

As decisões de projeto seguem tudo o que vimos até aqui:

- Nenhum *getter* nem *setter*. Tudo o que pode ser lido é público; o que muda com regras muda por métodos com nome de ação.
- O hash da senha é `private`: ninguém fora da classe precisa dele. Quem quer saber se uma senha está certa pede ao usuário, com `confereSenha()`.
- Os construtores nomeados separam as duas formas de obter um usuário: `cadastrar()`, para um usuário novo, que recebe a senha digitada, e `reconstituir()`, para um usuário que já está no banco, que recebe o hash.
- As entidades **não sabem nada de banco de dados**: não têm SQL nem PDO. Quem lê e grava é outro código, que no Capítulo 18 vai virar um repositório.

### O usuário

```php
<?php

declare(strict_types=1);

final class Usuario
{
    public const string PAPEL_ADMIN = 'admin';
    public const string PAPEL_AUTOR = 'autor';
    public const int TAMANHO_MINIMO_DA_SENHA = 8;

    public string $nome {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > 100) {
                throw new InvalidArgumentException('O nome deve ter de 1 a 100 caracteres.');
            }

            $this->nome = $valor;
        }
    }

    public string $email {
        set(string $valor) {
            $valor = mb_strtolower(trim($valor));

            if (filter_var($valor, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException("E-mail inválido: $valor");
            }

            $this->email = $valor;
        }
    }

    // Leitura pública; a troca de papel só acontece pelos métodos da classe
    public private(set) string $papel {
        set(string $valor) {
            if (!in_array($valor, [self::PAPEL_ADMIN, self::PAPEL_AUTOR], true)) {
                throw new InvalidArgumentException("Papel inválido: $valor");
            }

            $this->papel = $valor;
        }
    }

    public bool $ehAdmin {
        get => $this->papel === self::PAPEL_ADMIN;
    }

    public private(set) ?int $id = null;

    // O hash da senha nunca sai do objeto: só confereSenha() o usa
    private string $senhaHash;

    private function __construct(string $nome, string $email, string $papel, string $senhaHash, ?int $id)
    {
        $this->nome = $nome;
        $this->email = $email;
        $this->papel = $papel;
        $this->senhaHash = $senhaHash;
        $this->id = $id;
    }

    /**
     * Cria um usuário novo, a partir da senha digitada.
     */
    public static function cadastrar(string $nome, string $email, string $senha, string $papel = self::PAPEL_AUTOR): self
    {
        return new self($nome, $email, $papel, self::gerarHash($senha), null);
    }

    /**
     * Recria um usuário que já existe, a partir de uma linha do banco.
     *
     * @param array{id: int, nome: string, email: string, papel: string, senha_hash: string} $linha
     */
    public static function reconstituir(array $linha): self
    {
        return new self($linha['nome'], $linha['email'], $linha['papel'], $linha['senha_hash'], $linha['id']);
    }

    public function confereSenha(string $senha): bool
    {
        return password_verify($senha, $this->senhaHash);
    }

    public function trocarSenha(string $senhaAtual, string $novaSenha): void
    {
        if (!$this->confereSenha($senhaAtual)) {
            throw new InvalidArgumentException('A senha atual não confere.');
        }

        $this->senhaHash = self::gerarHash($novaSenha);
    }

    public function promoverAAdmin(): void
    {
        $this->papel = self::PAPEL_ADMIN;
    }

    public function atribuirId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Este usuário já tem id.');
        }

        $this->id = $id;
    }

    /**
     * O que var_dump() e print_r() mostram: tudo, menos o hash da senha.
     */
    public function __debugInfo(): array
    {
        return ['id' => $this->id, 'nome' => $this->nome, 'email' => $this->email, 'papel' => $this->papel];
    }

    private static function gerarHash(string $senha): string
    {
        if (mb_strlen($senha) < self::TAMANHO_MINIMO_DA_SENHA) {
            throw new InvalidArgumentException(
                'A senha precisa de pelo menos ' . self::TAMANHO_MINIMO_DA_SENHA . ' caracteres.'
            );
        }

        return password_hash($senha, PASSWORD_DEFAULT);
    }
}
```

A classe é `final`, o que impede que outras classes herdem dela. Como você verá no Capítulo 13, herdar de uma entidade costuma trazer mais problemas do que soluções, e `final` deixa essa decisão explícita. O `__debugInfo()` impede que o hash da senha apareça em um `var_dump()` ou `print_r()` esquecido no código, ou em uma mensagem de erro.

### O post

O post usa as funções `gerarSlug()`, `resumirTexto()` e `tempoDeLeitura()` da biblioteca de utilitários do Capítulo 6, copiada para `src/utilitarios.php`:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/utilitarios.php'; // gerarSlug(), resumirTexto() e tempoDeLeitura(), do Capítulo 6

final class Post
{
    // No Capítulo 13, estas constantes viram um enum
    public const string RASCUNHO = 'rascunho';
    public const string PUBLICADO = 'publicado';

    public private(set) string $titulo {
        set(string $valor) {
            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > 200) {
                throw new InvalidArgumentException('O título deve ter de 1 a 200 caracteres.');
            }

            $this->titulo = $valor;
        }
    }

    public private(set) string $conteudo {
        set(string $valor) {
            if (trim($valor) === '') {
                throw new InvalidArgumentException('O post precisa de conteúdo.');
            }

            $this->conteudo = $valor;
        }
    }

    public private(set) string $slug;
    public private(set) string $status = self::RASCUNHO;
    public private(set) ?DateTimeImmutable $publicadoEm = null;
    public private(set) ?int $id = null;

    // Propriedades virtuais: calculadas a partir do conteúdo, a cada leitura
    public string $resumo {
        get => resumirTexto($this->conteudo, 120);
    }

    public int $minutosDeLeitura {
        get => tempoDeLeitura($this->conteudo);
    }

    public bool $estaPublicado {
        get => $this->status === self::PUBLICADO;
    }

    public function __construct(
        string $titulo,
        string $conteudo,
        public readonly int $autorId,
        ?string $slug = null,
    ) {
        $this->titulo = $titulo;
        $this->conteudo = $conteudo;
        $this->slug = $slug ?? gerarSlug($titulo);
    }

    /**
     * Recria um post que já existe, a partir de uma linha da tabela posts.
     */
    public static function reconstituir(array $linha): self
    {
        $post = new self($linha['titulo'], $linha['conteudo'], $linha['autor_id'], $linha['slug']);
        $post->status = $linha['status'];
        $post->publicadoEm = $linha['publicado_em'] !== null ? new DateTimeImmutable($linha['publicado_em']) : null;
        $post->id = $linha['id'];

        return $post;
    }

    public function editar(string $titulo, string $conteudo): void
    {
        $this->titulo = $titulo;
        $this->conteudo = $conteudo;

        // Enquanto é rascunho, o endereço acompanha o título.
        // Depois de publicado, o slug não muda, para não quebrar links.
        if (!$this->estaPublicado) {
            $this->slug = gerarSlug($titulo);
        }
    }

    public function publicar(DateTimeImmutable $agora): void
    {
        if ($this->estaPublicado) {
            return; // publicar duas vezes não muda a data original
        }

        $this->status = self::PUBLICADO;
        $this->publicadoEm = $agora;
    }

    public function voltarParaRascunho(): void
    {
        $this->status = self::RASCUNHO;
        $this->publicadoEm = null;
    }

    public function atribuirId(int $id): void
    {
        if ($this->id !== null) {
            throw new LogicException('Este post já tem id.');
        }

        $this->id = $id;
    }
}
```

Os pontos principais:

- `$resumo`, `$minutosDeLeitura` e `$estaPublicado` são **propriedades virtuais**. Elas nunca ficam desatualizadas, porque são calculadas a partir do conteúdo e do status a cada leitura.
- O status só muda por `publicar()` e `voltarParaRascunho()`. Assim, um post publicado sempre tem data de publicação, a mesma regra que o `CHECK` da tabela `posts` garante no banco, no Capítulo 9.
- `publicar()` recebe a data como parâmetro, pela mesma razão do Capítulo 11: o comportamento não depende do relógio, e os testes do Capítulo 16 ficam simples.
- O status ainda é um texto, com duas constantes. No Capítulo 13, ele vira um **enum**, um tipo feito para listas fixas de valores.

A Figura 12.8 resume o ciclo de vida de um post.

![Figura 12.8 – O ciclo de vida de um post](../figuras/cap12/ciclo-do-post.png)

*Fonte: elaborada pelo autor (2026).*

### Testando as entidades

O arquivo `demo.php` cria usuários e um post, publica, edita e tenta quebrar as regras:

```php
<?php

declare(strict_types=1);

// As entidades do blog em ação, ainda sem banco de dados.
// Uso: docker compose exec php php cap12/projeto/demo.php

require_once __DIR__ . '/src/Usuario.php';
require_once __DIR__ . '/src/Post.php';

// 1. Usuários
$maria = Usuario::cadastrar('Maria Silva', ' MARIA@Exemplo.com ', 'segredo123', Usuario::PAPEL_ADMIN);
$joao = Usuario::cadastrar('João Pereira', 'joao@exemplo.com', 'outrasenha');
$maria->atribuirId(1);
$joao->atribuirId(2);

echo "{$maria->nome} <{$maria->email}>, admin? " . ($maria->ehAdmin ? 'sim' : 'não') . "\n";
echo "{$joao->nome} <{$joao->email}>, admin? " . ($joao->ehAdmin ? 'sim' : 'não') . "\n";
echo 'Senha da Maria confere? ' . ($maria->confereSenha('segredo123') ? 'sim' : 'não') . "\n";
print_r($maria); // o __debugInfo() esconde o hash da senha

// 2. Um post nasce como rascunho
$post = new Post(
    titulo: 'Property hooks na prática',
    conteudo: str_repeat('Os property hooks do PHP 8.4 validam valores na hora da escrita. ', 40),
    autorId: $joao->id,
);
echo "\n\"{$post->titulo}\" → /{$post->slug} ({$post->status}, {$post->minutosDeLeitura} min de leitura)\n";
echo "Resumo: {$post->resumo}\n";

// 3. Enquanto é rascunho, o slug acompanha o título
$post->editar('Property hooks e visibilidade assimétrica', $post->conteudo);
echo "Editado: /{$post->slug}\n";

// 4. Publicado, o slug fica fixo
$post->publicar(new DateTimeImmutable('2026-12-06 09:00'));
$post->editar('Property hooks e visibilidade assimétrica no PHP 8.4', $post->conteudo);
echo "Publicado em {$post->publicadoEm->format('d/m/Y H:i')}: \"{$post->titulo}\" → /{$post->slug}\n";

// 5. As regras não deixam o objeto ficar inválido
$tentativas = [
    'título vazio' => fn () => $post->editar('   ', 'Texto'),
    'mudar o status direto' => fn () => $post->status = Post::RASCUNHO,
    'papel inexistente' => fn () => Usuario::cadastrar('Ana', 'ana@exemplo.com', 'senha-boa-123', 'superusuario'),
    'senha curta' => fn () => Usuario::cadastrar('Ana', 'ana@exemplo.com', '123'),
    'id duas vezes' => function () use ($post): void {
        $post->atribuirId(7);
        $post->atribuirId(8);
    },
];

echo "\n";
foreach ($tentativas as $descricao => $tentativa) {
    try {
        $tentativa();
    } catch (InvalidArgumentException | LogicException | Error $erro) {
        echo mb_str_pad($descricao, 22) . "→ {$erro->getMessage()}\n";
    }
}
```

O resultado está na Figura 12.9.

![Figura 12.9 – As entidades do blog em ação](../figuras/cap12/terminal-demo.png)

*Fonte: elaborada pelo autor (2026).*

### Carregando do banco de dados

Por fim, o arquivo `bin/carregar-do-banco.php` junta este capítulo ao Capítulo 10: ele lê as linhas das tabelas `usuarios` e `posts` com PDO e transforma cada uma em um objeto, com `reconstituir()`:

```php
<?php

declare(strict_types=1);

// Carrega os usuários e os posts do banco do blog (Capítulo 9) como objetos.
// Uso: docker compose exec php php cap12/projeto/bin/carregar-do-banco.php

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/Usuario.php';
require_once __DIR__ . '/../src/Post.php';

$pdo = conectar();

// Cada linha vira um objeto; array_map com um callable de primeira classe (Capítulo 6)
$usuarios = array_map(
    Usuario::reconstituir(...),
    $pdo->query('SELECT id, nome, email, papel, senha_hash FROM usuarios ORDER BY id')->fetchAll(),
);
$autores = array_column(array_map(fn (Usuario $u) => [$u->id, $u], $usuarios), 1, 0);

$posts = array_map(
    Post::reconstituir(...),
    $pdo->query('SELECT * FROM posts ORDER BY publicado_em DESC NULLS LAST')->fetchAll(),
);

foreach ($posts as $post) {
    $situacao = $post->estaPublicado ? $post->publicadoEm->format('d/m/Y') : 'rascunho';
    printf(
        "%-10s %s, por %s (%d min)\n",
        $situacao,
        $post->titulo,
        $autores[$post->autorId]->nome,
        $post->minutosDeLeitura,
    );
}

$publicados = array_filter($posts, fn (Post $post): bool => $post->estaPublicado);
echo "\n" . count($publicados) . ' de ' . count($posts) . " posts publicados.\n";
```

O resultado, com os dados de exemplo do Capítulo 9, está na Figura 12.10.

![Figura 12.10 – Os posts do banco transformados em objetos](../figuras/cap12/terminal-banco.png)

*Fonte: elaborada pelo autor (2026).*

`Post::reconstituir(...)` é um *callable* de primeira classe, como no Capítulo 6: o `array_map` chama o construtor nomeado para cada linha. A partir daqui, o resto do programa trabalha com objetos, com propriedades tipadas e regras garantidas, e não mais com arrays soltos. Esse caminho, linha do banco para objeto e objeto para linha do banco, é o trabalho do padrão **Repository**, que o blog vai usar a partir do Capítulo 18.

## Resumo

- Propriedades tipadas sem valor padrão começam não inicializadas. Declare todas as propriedades: as dinâmicas são obsoletas desde o PHP 8.2.
- O operador nullsafe `?->` (8.0) interrompe a cadeia em `null`. Desde o 8.4, `new Classe()->metodo()` dispensa os parênteses em volta do `new`.
- A promoção de propriedades (8.0) declara e preenche propriedades direto nos parâmetros do construtor.
- Membros estáticos e constantes pertencem à classe e são acessados com `self::` ou `Classe::`. Constantes podem ter tipo desde o 8.3. Construtores nomeados, com construtor privado, controlam como os objetos nascem.
- `readonly` (8.1) e `readonly class` (8.2) criam objetos imutáveis. O `clone` com array (8.5) facilita os *withers*, e o 8.6 permite valores padrão em propriedades `readonly`.
- *Getters* e *setters* são comuns em código antigo, mas geram muito código e pouco encapsulamento.
- A visibilidade assimétrica (`public private(set)`, 8.4) permite ler de fora e alterar só por dentro.
- Property hooks (8.4) rodam código na leitura (`get`) e na escrita (`set`) de uma propriedade. Propriedades só com `get` são virtuais.
- Métodos mágicos (`__toString`, `__invoke`, `__clone`, `__get`, `__set`, `__debugInfo`) são chamados pelo PHP em situações específicas.
- `==` compara valores; `===` compara a identidade.
- O nullsafe `?->` (8.0) interrompe a cadeia em `null` sem avaliar o resto; combinado com `??`, substitui vários `if`s. Não confunda `??` com `?:`.
- Interfaces fluentes imutáveis, mapas de identidade com `WeakMap` e objetos preguiçosos (8.4) são técnicas avançadas que bibliotecas profissionais usam.

## Exercícios

1. Reescreva a classe abaixo sem *getters* e *setters*, usando property hooks, visibilidade assimétrica e `readonly`. O estoque só pode mudar pelos métodos `darEntrada()` e `darSaida()`, e a saída não pode deixar o estoque negativo. Acrescente uma propriedade virtual `$disponivel`.

    ```php
    class Produto
    {
        private string $codigo;
        private string $nome;
        private int $precoEmCentavos;
        private int $estoque = 0;

        public function __construct(string $codigo, string $nome, int $precoEmCentavos) { /* ... */ }
        public function getCodigo(): string { return $this->codigo; }
        public function getNome(): string { return $this->nome; }
        public function setNome(string $nome): void { /* não pode ser vazio */ }
        public function getPrecoEmCentavos(): int { return $this->precoEmCentavos; }
        public function setPrecoEmCentavos(int $preco): void { /* não pode ser negativo */ }
        public function getEstoque(): int { return $this->estoque; }
        public function setEstoque(int $estoque): void { $this->estoque = $estoque; }
    }
    ```

2. Crie a classe imutável `Dinheiro`, que guarda o valor em centavos, com os construtores nomeados `Dinheiro::centavos(1990)` e `Dinheiro::reais('19,90')`, os métodos `somar()`, `multiplicar()` e `igualA()`, que devolvem objetos novos ou um `bool`, e um `__toString()` que mostre `R$ 19,90`.
3. Crie a entidade `Comentario` do blog, com o id do post, o nome e o e-mail do autor, o texto (obrigatório, até 2.000 caracteres) e a situação de aprovação, que só muda pelos métodos `aprovar()` e `reprovar()`. Acrescente uma propriedade virtual com o texto pronto para ser exibido no HTML, com o escape do Capítulo 7.
4. Crie a classe imutável `Slug`, que só aceita letras minúsculas sem acento, números e hifens entre as palavras, com um construtor nomeado `Slug::aPartirDoTexto()`, que usa o `gerarSlug()` do Capítulo 6, e um método `comSufixo()`, que devolve um novo slug, como `meu-post-2`.
5. Desafio: acrescente tags ao `Post`. Elas devem ser lidas de fora, mas só alteradas pelos métodos `adicionarTag()`, que ignora tags repetidas (comparando pelo slug, para que "PHP" e "php" sejam a mesma tag) e aceita no máximo cinco, `removerTag()` e `temTag()`.

As respostas estão na pasta `codigo/cap12/respostas` do repositório.

## Referências

EVANS, E. **Domain-Driven Design**: atacando as complexidades no coração do software. 3. ed. Rio de Janeiro: Alta Books, 2016.

FOWLER, M. **Padrões de arquitetura de aplicações corporativas**. Porto Alegre: Bookman, 2006.

PHP GROUP. **PHP 8.5 released!** [*S. l.*], 20 nov. 2025. Disponível em: https://www.php.net/releases/8.5/pt_BR.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Migrating from PHP 8.3.x to PHP 8.4.x**: new features. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/migration84.new-features.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Visibility**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.visibility.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Static keyword**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.static.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Property hooks**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.property-hooks.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Magic methods**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.magic.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Constructors and destructors**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.decon.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Properties**. Manual do PHP. [*S. l.*], 2026g. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.properties.php. Acesso em: 6 dez. 2026.

PHP GROUP. **PHP 8.6 released!** [*S. l.*], 19 nov. 2026h. Disponível em: https://www.php.net/releases/8.6/pt_BR.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Object cloning**. Manual do PHP. [*S. l.*], 2026i. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.cloning.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Lazy objects**. Manual do PHP. [*S. l.*], 2026j. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.lazy-objects.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Nullsafe methods and properties**. Manual do PHP. [*S. l.*], 2026k. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.basic.php#language.oop5.basic.nullsafe. Acesso em: 6 dez. 2026.
