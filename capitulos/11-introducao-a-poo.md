# Capítulo 11: Introdução à POO: pensando em objetos

Neste capítulo, você vai:

- entender por que a programação orientada a objetos surgiu e que problemas ela resolve;
- diferenciar classe de objeto e criar as suas primeiras classes em PHP;
- conhecer os quatro pilares da orientação a objetos: abstração, encapsulamento, herança e polimorfismo;
- aprender a distribuir as responsabilidades entre as classes;
- ler e desenhar diagramas de classes da UML;
- modelar uma biblioteca, com livros, leitores e empréstimos, primeiro no diagrama e depois no código.

**Pré-requisitos:** Capítulos 1 a 6. Os capítulos sobre web e banco de dados (7 a 10) não são necessários aqui.

**Código do capítulo:** pasta `codigo/cap11` do repositório do livro.

## Como rodar os exemplos deste capítulo

Todos os exemplos deste capítulo rodam no terminal. Copie a pasta `cap11` para dentro de `ambiente-nginx` e rode, por exemplo:

```bash
docker compose exec php php cap11/exemplos/02-primeira-classe.php
```

Esta é a Parte 3 do livro, dedicada à programação orientada a objetos. Este capítulo apresenta as ideias, com o mínimo de sintaxe. Os próximos aprofundam cada recurso: classes e objetos em detalhe no Capítulo 12, herança, interfaces, traits e enums no Capítulo 13, exceções no Capítulo 14 e namespaces com Composer no Capítulo 15.

## 11.1 Por que objetos?

Até aqui, você escreveu código **procedural**: os dados ficam em variáveis e arrays, e as funções recebem esses dados, fazem alguma coisa com eles e devolvem um resultado. Esse estilo funciona muito bem para programas pequenos, e a agenda do Capítulo 10 é um bom exemplo.

À medida que o programa cresce, porém, surgem problemas. Veja uma biblioteca escrita nesse estilo:

```php
<?php

declare(strict_types=1);

// Uma biblioteca no estilo dos capítulos anteriores: arrays e funções.

$livro = ['titulo' => 'Dom Casmurro', 'autor' => 'Machado de Assis', 'disponivel' => true];
$leitor = ['nome' => 'Ana', 'emprestimos' => 0];

function emprestar(array &$livro, array &$leitor): void
{
    if (!$livro['disponivel']) {
        throw new RuntimeException("{$livro['titulo']} já está emprestado.");
    }

    $livro['disponivel'] = false;
    $leitor['emprestimos']++;
}

emprestar($livro, $leitor);
echo "{$leitor['nome']} pegou {$livro['titulo']}. Empréstimos: {$leitor['emprestimos']}\n";

// O problema: nada impede que outro trecho do código mexa nos dados direto,
// pulando a regra de emprestar()...
$livro['disponivel'] = true;          // "devolvido" sem passar pela devolução
$leitor['emprestimos'] = -5;          // um número que não faz sentido
$livro['disponivle'] = false;         // erro de digitação: cria outra chave, sem aviso

var_export($livro);
echo "\n";
var_export($leitor);
echo "\n";
```

Resultado:

```text
Ana pegou Dom Casmurro. Empréstimos: 1
array (
  'titulo' => 'Dom Casmurro',
  'autor' => 'Machado de Assis',
  'disponivel' => true,
  'disponivle' => false,
)
array (
  'nome' => 'Ana',
  'emprestimos' => -5,
)
```

A função `emprestar()` tem uma regra: não se empresta um livro que já está emprestado. Mas nada obriga o resto do programa a passar por ela. Qualquer linha pode mudar `$livro['disponivel']` direto, colocar um número negativo de empréstimos ou, por um erro de digitação, criar uma chave nova, sem nenhum aviso. Em um programa com centenas de arquivos, as regras ficam espalhadas, e descobrir quem alterou um dado vira uma investigação.

A **programação orientada a objetos** (POO) organiza o código de outro jeito: os dados e as funções que cuidam deles ficam juntos, em uma mesma unidade, o **objeto**. O resto do programa não mexe nos dados diretamente; ele pede ao objeto que faça algo, e o objeto garante as regras. A Figura 11.1 compara os dois estilos.

![Figura 11.1 – Procedural × orientado a objetos](../figuras/cap11/procedural-vs-objetos.png)

*Fonte: elaborada pelo autor (2026).*

A ideia não é nova. Ela nasceu na década de 1960, com a linguagem Simula, criada na Noruega para simular sistemas do mundo real, e ganhou o nome "orientação a objetos" com o Smalltalk, de Alan Kay, nos anos 1970 (KAY, 1993). O PHP ganhou suporte a objetos na versão 3 e um modelo completo, parecido com o atual, na versão 5, de 2004. Hoje, praticamente todo código PHP profissional, de bibliotecas a frameworks, é orientado a objetos.

> **Boa prática:** POO não substitui tudo o que você aprendeu. Dentro dos métodos, você continua usando variáveis, `if`, laços, arrays e funções. Um script curto, que roda uma vez, pode continuar procedural. A orientação a objetos compensa quando o programa tem regras que precisam ser protegidas e partes que vão crescer e mudar.

## 11.2 Classes e objetos

Uma **classe** é um molde: ela descreve que dados e que comportamentos um tipo de coisa tem. Um **objeto** é uma coisa concreta, feita a partir desse molde. A classe `Livro` diz que todo livro tem título, autor e situação; o objeto é o exemplar de *Dom Casmurro*, com os seus próprios valores. A Figura 11.2 ilustra essa relação.

![Figura 11.2 – Uma classe e dois objetos criados a partir dela](../figuras/cap11/classe-e-objetos.png)

*Fonte: elaborada pelo autor (2026).*

Em PHP, a classe é declarada com a palavra `class` (PHP GROUP, 2026a):

```php
<?php

declare(strict_types=1);

// A classe é o molde: diz que dados (propriedades) e que ações (métodos)
// todo livro tem.
class Livro
{
    public string $titulo;
    public string $autor;
    public bool $disponivel = true;

    // O construtor roda quando o objeto é criado, com new
    public function __construct(string $titulo, string $autor)
    {
        $this->titulo = $titulo;
        $this->autor = $autor;
    }

    // $this é "este objeto": o livro em que o método foi chamado
    public function descricao(): string
    {
        $situacao = $this->disponivel ? 'disponível' : 'emprestado';

        return "{$this->titulo}, de {$this->autor} ({$situacao})";
    }
}

// Os objetos são feitos a partir do molde: cada um com os seus dados
$livro1 = new Livro('Dom Casmurro', 'Machado de Assis');
$livro2 = new Livro('Vidas Secas', 'Graciliano Ramos');

$livro2->disponivel = false;

echo $livro1->descricao() . "\n";
echo $livro2->descricao() . "\n";

var_dump($livro1);
var_dump($livro1 instanceof Livro);
```

Resultado:

```text
Dom Casmurro, de Machado de Assis (disponível)
Vidas Secas, de Graciliano Ramos (emprestado)
object(Livro)#1 (3) {
  ["titulo"]=>
  string(12) "Dom Casmurro"
  ["autor"]=>
  string(16) "Machado de Assis"
  ["disponivel"]=>
  bool(true)
}
bool(true)
```

Os elementos novos são:

- **Propriedades** são as variáveis de um objeto, declaradas dentro da classe com o tipo, como `public string $titulo`. Cada objeto tem os seus próprios valores.
- **Métodos** são as funções de um objeto, como `descricao()`. Eles são declarados como funções comuns, mas dentro da classe.
- **`$this`**, dentro de um método, é o objeto em que o método foi chamado. Em `$livro1->descricao()`, `$this` é o `$livro1`.
- **`new`** cria um objeto a partir da classe. O objeto criado também é chamado de **instância** da classe.
- O **construtor**, o método especial `__construct()`, roda automaticamente quando o objeto é criado. É nele que o objeto recebe os valores iniciais.
- A **seta** `->` acessa as propriedades e os métodos de um objeto.
- O operador **`instanceof`** pergunta se um objeto foi criado a partir de uma classe.

O nome da classe segue a convenção **PascalCase**, com cada palavra começando em maiúscula: `Livro`, `ItemDoAcervo`, `ContaBancaria`. Propriedades e métodos continuam em camelCase, como as variáveis e funções. No Capítulo 15, você vai ver que cada classe costuma ficar no seu próprio arquivo, com o mesmo nome da classe.

## 11.3 Objetos e variáveis

Há uma diferença importante entre objetos e arrays na hora de atribuir e de passar como parâmetro. Veja:

```php
<?php

declare(strict_types=1);

class Contador
{
    public int $valor = 0;

    public function somar(): void
    {
        $this->valor++;
    }
}

// Com arrays, atribuir faz uma cópia
$a = ['valor' => 0];
$b = $a;
$b['valor']++;
echo "Arrays:  a = {$a['valor']}, b = {$b['valor']}\n";

// Com objetos, atribuir faz as duas variáveis apontarem para o MESMO objeto
$c = new Contador();
$d = $c;
$d->somar();
echo "Objetos: c = {$c->valor}, d = {$d->valor}\n";

// O mesmo vale para parâmetros: a função recebe o mesmo objeto, sem &
function somarTres(Contador $contador): void
{
    $contador->somar();
    $contador->somar();
    $contador->somar();
}

somarTres($c);
echo "Depois de somarTres(): c = {$c->valor}\n";

// Para ter um objeto independente, use clone
$e = clone $c;
$e->somar();
echo "Clone:   c = {$c->valor}, e = {$e->valor}\n";
```

Resultado:

```text
Arrays:  a = 0, b = 1
Objetos: c = 1, d = 1
Depois de somarTres(): c = 4
Clone:   c = 4, e = 5
```

Quando você atribui um array a outra variável, o PHP faz uma cópia. Com objetos é diferente: a variável guarda uma espécie de endereço do objeto, e atribuir copia o endereço, e não o objeto. As duas variáveis passam a apontar para o mesmo objeto, como mostra a Figura 11.3. O mesmo acontece quando você passa um objeto para uma função: ela recebe o mesmo objeto e pode alterá-lo, sem precisar do `&` que o Capítulo 6 usou para arrays (PHP GROUP, 2026e).

![Figura 11.3 – Arrays são copiados; objetos são compartilhados](../figuras/cap11/variaveis-e-objetos.png)

*Fonte: elaborada pelo autor (2026).*

Para ter um objeto independente, com os mesmos valores, use `clone`. Na maior parte do tempo, porém, o compartilhamento é justamente o que você quer: o leitor que pegou um livro emprestado é o mesmo leitor em todas as partes do programa.

## 11.4 Abstração

Os próximos quatro conceitos são chamados de **pilares** da orientação a objetos. O primeiro é a **abstração**: representar no código só o que importa para o problema, deixando de fora o resto.

Um livro real tem peso, cor da capa, cheiro de papel, número de páginas, editora. Para o sistema de uma biblioteca, interessam o código do exemplar, o título, o autor e se ele está disponível. Para o sistema de uma livraria, interessam o preço e o estoque. Para uma transportadora, o peso. É o mesmo livro, com três abstrações diferentes, cada uma certa para o seu sistema.

Abstrair é escolher. Na prática, você faz essa escolha com perguntas como: "o que o sistema precisa saber sobre isto?" e "o que o sistema precisa fazer com isto?". As respostas viram propriedades e métodos. Tudo o que não aparece nas respostas fica de fora, por mais real que seja.

> **Boa prática:** comece pequeno. É mais fácil acrescentar uma propriedade quando ela se mostra necessária do que manter dados que ninguém usa. Uma classe com 30 propriedades "porque um dia pode ser útil" é um sinal de abstração mal feita.

## 11.5 Encapsulamento

O segundo pilar resolve o problema da seção 11.1. **Encapsular** é esconder os dados de um objeto e deixar o acesso a eles só por meio dos seus métodos, que garantem as regras. A Figura 11.4 mostra a ideia.

![Figura 11.4 – O código de fora só chega aos dados pelos métodos públicos](../figuras/cap11/encapsulamento.png)

*Fonte: elaborada pelo autor (2026).*

Quem controla o que fica visível é a **visibilidade**, declarada antes de cada propriedade e método (PHP GROUP, 2026b):

| Visibilidade | Quem pode acessar |
|---|---|
| `public` | qualquer código |
| `protected` | a própria classe e as classes filhas (seção 11.6) |
| `private` | só a própria classe |

Veja a classe `Livro` reescrita com encapsulamento:

```php
<?php

declare(strict_types=1);

class Livro
{
    // readonly: só pode receber valor uma vez, no construtor (PHP 8.1)
    public readonly string $titulo;

    // private: só o código da própria classe enxerga e altera
    private bool $disponivel = true;

    public function __construct(string $titulo)
    {
        $this->titulo = $titulo;
    }

    public function estaDisponivel(): bool
    {
        return $this->disponivel;
    }

    // A única forma de mudar a situação é pelos métodos, que garantem as regras
    public function emprestar(): void
    {
        if (!$this->disponivel) {
            throw new LogicException("{$this->titulo} já está emprestado.");
        }

        $this->disponivel = false;
    }

    public function devolver(): void
    {
        if ($this->disponivel) {
            throw new LogicException("{$this->titulo} não estava emprestado.");
        }

        $this->disponivel = true;
    }
}

$livro = new Livro('Dom Casmurro');
$livro->emprestar();
echo 'Disponível? ' . ($livro->estaDisponivel() ? 'sim' : 'não') . "\n";

$tentativas = [
    'emprestar de novo' => fn () => $livro->emprestar(),
    'mudar a propriedade privada' => fn () => $livro->disponivel = true,
    'trocar o título' => fn () => $livro->titulo = 'Outro título',
];

foreach ($tentativas as $descricao => $tentativa) {
    try {
        $tentativa();
    } catch (Error | LogicException $erro) {
        echo "$descricao: " . $erro::class . ': ' . $erro->getMessage() . "\n";
    }
}

$livro->devolver();
echo 'Depois de devolver: ' . ($livro->estaDisponivel() ? 'disponível' : 'emprestado') . "\n";
```

Resultado:

```text
Disponível? não
emprestar de novo: LogicException: Dom Casmurro já está emprestado.
mudar a propriedade privada: Error: Cannot access private property Livro::$disponivel
trocar o título: Error: Cannot modify readonly property Livro::$titulo
Depois de devolver: disponível
```

Agora, a única forma de mudar a situação de um livro é chamar `emprestar()` ou `devolver()`, e os dois conferem a regra antes. A tentativa de alterar `$disponivel` de fora gera um `Error`, e o título, marcado como `readonly`, não pode ser trocado depois de criado. O programa inteiro pode confiar que um livro nunca estará em uma situação impossível.

> **Novidade do PHP 8.1:** propriedades `readonly` só podem receber valor uma vez, dentro da classe, normalmente no construtor. Depois disso, qualquer tentativa de alteração gera um erro. Elas são ideais para dados que identificam o objeto e não mudam, como o título de um livro (PHP GROUP, 2026c).

> **Boa prática:** em vez de criar um método `getX()` e um `setX()` para cada propriedade, costume vindo de outras linguagens, pense no que o objeto **faz**. Um `setDisponivel(false)` deixa a regra do lado de fora; um `emprestar()` a mantém dentro do objeto. Para leitura, propriedades `public readonly` resolvem a maioria dos casos. No Capítulo 12, você vai conhecer dois recursos do PHP 8.4 que completam essa abordagem: a visibilidade assimétrica e os property hooks.

## 11.6 Herança

O terceiro pilar é a **herança**: uma classe pode ser criada a partir de outra, herdando as suas propriedades e os seus métodos, e acrescentando ou mudando o que precisar (PHP GROUP, 2026d). A classe original é chamada de **classe-mãe** (ou superclasse) e a nova, de **classe filha** (ou subclasse).

Uma biblioteca empresta livros e revistas. Os dois têm título e prazo de devolução, mas a revista tem número de edição e um prazo menor. Com herança, o que é comum fica em uma classe `ItemDoAcervo`, e cada tipo de item ajusta só o que é diferente:

```php
<?php

declare(strict_types=1);

// Classes usadas pelos exemplos 05 e 06

// A classe-mãe reúne o que todo item do acervo tem em comum
class ItemDoAcervo
{
    public function __construct(
        public readonly string $titulo,
    ) {
    }

    public function prazoEmDias(): int
    {
        return 14;
    }

    public function descricao(): string
    {
        return "{$this->titulo} (prazo: {$this->prazoEmDias()} dias)";
    }
}

// Livro "é um" item do acervo: herda tudo e não muda nada
class Livro extends ItemDoAcervo
{
}

// Revista também é um item, mas com prazo menor: sobrescreve o método
class Revista extends ItemDoAcervo
{
    public function __construct(
        string $titulo,
        public readonly int $edicao,
    ) {
        parent::__construct($titulo); // aproveita o construtor da mãe
    }

    public function prazoEmDias(): int
    {
        return 7;
    }

    public function descricao(): string
    {
        return "{$this->titulo}, edição {$this->edicao} (prazo: {$this->prazoEmDias()} dias)";
    }
}
```

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/acervo.php';

$livro = new Livro('Vidas Secas');
$revista = new Revista('Ciência Hoje', 412);

echo $livro->descricao() . "\n";
echo $revista->descricao() . "\n";

var_dump($revista instanceof Revista, $revista instanceof ItemDoAcervo, $revista instanceof Livro);
```

Resultado:

```text
Vidas Secas (prazo: 14 dias)
Ciência Hoje, edição 412 (prazo: 7 dias)
bool(true)
bool(true)
bool(false)
```

Alguns pontos sobre esse código:

- `extends` declara a herança. `Livro` não acrescenta nada, mas já tem `titulo`, `prazoEmDias()` e `descricao()`.
- `Revista` **sobrescreve** `prazoEmDias()` e `descricao()`: declara métodos com o mesmo nome, que passam a valer para as revistas.
- `parent::__construct()` chama o construtor da classe-mãe, para não repetir o que ele já faz.
- Os construtores usam uma forma curta, a **promoção de propriedades**: um parâmetro do construtor com visibilidade, como `public readonly string $titulo`, declara a propriedade e já guarda o valor nela. É o mesmo que declarar a propriedade e escrever `$this->titulo = $titulo;`. O Capítulo 12 detalha esse recurso, disponível desde o PHP 8.0.
- Uma revista é uma `Revista` e também um `ItemDoAcervo`, mas não um `Livro`, como o `instanceof` confirma.

A Figura 11.5 mostra a hierarquia no formato da UML, que você vai conhecer na seção 11.9. O triângulo vazio na ponta da linha aponta para a classe-mãe.

![Figura 11.5 – A hierarquia dos itens do acervo](../figuras/cap11/heranca.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** herança cria uma ligação forte entre as classes: uma mudança na classe-mãe afeta todas as filhas. Use herança só quando a frase "a filha **é um** tipo da mãe" for verdadeira e fizer sentido para o sistema. "Revista é um item do acervo" passa no teste. "Leitor é uma biblioteca" não passa, mesmo que as duas classes tenham um nome e um endereço. Quando o teste falha, a solução costuma ser a **composição**: um objeto que guarda outro em uma propriedade, como o empréstimo, que guarda o livro e o leitor. O Capítulo 13 compara as duas abordagens.

## 11.7 Polimorfismo

O quarto pilar tem um nome difícil para uma ideia simples. **Polimorfismo**, "muitas formas" em grego, é a capacidade de objetos diferentes responderem à mesma mensagem, cada um do seu jeito. O código que envia a mensagem não precisa saber com que tipo de objeto está falando.

No exemplo a seguir, a função `dataDeDevolucao()` recebe um `ItemDoAcervo` qualquer e pergunta o prazo a ele. Livro, revista e DVD respondem de formas diferentes:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/acervo.php';

// Um "DVD" chega ao acervo: mais uma forma de item, com a sua regra
class Dvd extends ItemDoAcervo
{
    public function prazoEmDias(): int
    {
        return 3;
    }
}

/**
 * Calcula a data de devolução de QUALQUER item do acervo.
 * A função não sabe (nem precisa saber) se é livro, revista ou DVD:
 * cada objeto responde do seu jeito à mesma pergunta.
 */
function dataDeDevolucao(ItemDoAcervo $item, DateTimeImmutable $retirada): string
{
    return $retirada->modify("+{$item->prazoEmDias()} days")->format('d/m/Y');
}

$retirada = new DateTimeImmutable('2026-12-07');

$itens = [
    new Livro('Vidas Secas'),
    new Revista('Ciência Hoje', 412),
    new Dvd('Central do Brasil'),
];

foreach ($itens as $item) {
    echo str_pad($item::class, 8) . $item->titulo . ' → devolver até ' . dataDeDevolucao($item, $retirada) . "\n";
}
```

Resultado:

```text
Livro   Vidas Secas → devolver até 21/12/2026
Revista Ciência Hoje → devolver até 14/12/2026
Dvd     Central do Brasil → devolver até 10/12/2026
```

Repare no que **não** está no código: nenhum `if ($item instanceof Revista)`, nenhum `match` com o tipo do item. A classe `Dvd` foi criada depois da função, e a função continuou funcionando sem mudar uma linha. Essa é a grande vantagem do polimorfismo: novos tipos entram no sistema sem que o código que os usa precise ser alterado.

> **Boa prática:** quando você se pegar escrevendo um `if` ou um `match` que pergunta o tipo de um objeto para decidir o que fazer, pergunte-se se a decisão não deveria ser um método do próprio objeto, sobrescrito em cada classe. Em geral, deveria.

Neste capítulo, o polimorfismo vem da herança. No Capítulo 13, você vai ver as **interfaces**, uma forma mais flexível de obter o mesmo efeito, em que classes sem nenhum parentesco prometem ter os mesmos métodos.

## 11.8 Responsabilidades: quem faz o quê

Saber escrever uma classe é a parte fácil. A parte difícil, e mais importante, é decidir **quais** classes criar e **o que** cada uma faz. Na POO, cada classe tem **responsabilidades**: coisas que ela sabe e coisas que ela faz. Três ideias ajudam a distribuí-las:

1. **Cada classe cuida de uma coisa.** Uma classe `Livro` que também envia e-mails e gera relatórios em PDF está fazendo coisas demais. Quando uma classe faz uma coisa só, dizemos que ela tem alta **coesão**. No Capítulo 17, essa ideia vai aparecer como o primeiro princípio SOLID.
2. **Quem tem os dados faz o trabalho.** Se o cálculo da multa depende da data de retirada, do prazo e da data de devolução, e esses dados estão no empréstimo, então é o empréstimo que calcula a multa. Esse princípio é conhecido como **especialista na informação** (LARMAN, 2007).
3. **Peça, não pergunte.** Em vez de perguntar ao objeto pelos seus dados e decidir do lado de fora, peça a ele que faça o trabalho (FOWLER, 2013). Compare:

```php
// Perguntando: a regra fica fora do objeto, e cada lugar que empresta
// um livro precisa repetir (e lembrar de) a verificação
if ($livro->disponivel) {
    $livro->disponivel = false;
}

// Pedindo: a regra mora dentro do objeto, em um lugar só
$livro->emprestar();
```

Uma técnica simples para descobrir as classes e as responsabilidades é ler a descrição do problema e grifar os **substantivos**, que viram candidatos a classes e propriedades, e os **verbos**, que viram candidatos a métodos. Você vai usá-la no projeto do capítulo.

## 11.9 Diagramas de classes da UML

Antes de escrever o código de um sistema com várias classes, vale desenhá-lo. A **UML** (*Unified Modeling Language*) é uma linguagem gráfica padronizada para isso, mantida pelo OMG, um consórcio de empresas de tecnologia (OBJECT MANAGEMENT GROUP, 2017). Ela tem vários tipos de diagrama; o mais usado no dia a dia é o **diagrama de classes** (BOOCH; RUMBAUGH; JACOBSON, 2006).

Cada classe é um retângulo dividido em três partes: o nome, os atributos (as propriedades) e as operações (os métodos). Antes de cada item, um símbolo indica a visibilidade, como mostra a Figura 11.6.

![Figura 11.6 – A anatomia de uma classe na UML](../figuras/cap11/uml-anatomia.png)

*Fonte: elaborada pelo autor (2026).*

As linhas entre as classes representam as relações entre elas. As mais comuns estão na Figura 11.7.

![Figura 11.7 – As relações mais comuns no diagrama de classes](../figuras/cap11/uml-relacoes.png)

*Fonte: elaborada pelo autor (2026).*

- A **associação** diz que um objeto conhece outro: um cliente faz pedidos. Uma seta na ponta indica quem conhece quem.
- A **composição**, com o losango cheio, é uma associação mais forte: a parte não existe sem o todo. Se o pedido for excluído, os itens vão junto.
- A **agregação**, com o losango vazio, também indica todo e parte, mas as partes existem por conta própria: se a biblioteca fechar, os livros continuam existindo.
- A **herança**, com o triângulo vazio, aponta da filha para a mãe.
- A **multiplicidade**, nas pontas das linhas, diz quantos objetos participam: `1` (exatamente um), `0..1` (nenhum ou um), `0..*` ou `*` (qualquer quantidade), `1..*` (pelo menos um).

Não é preciso decorar a UML inteira, nem desenhar cada detalhe. Use o diagrama como ferramenta de pensamento: para descobrir as classes, discutir uma ideia com a equipe ou explicar um sistema. Fowler (2005) chama esse uso de "UML como rascunho", e é o que faremos no livro.

> **Boa prática:** os diagramas do livro são desenhados com o Mermaid, que gera a figura a partir de um texto simples, que fica no Git junto com o código. As fontes estão na pasta `figuras/fontes` do repositório. Ferramentas visuais, como o draw.io, também são boas escolhas.

## 11.10 Projeto prático: modelando uma biblioteca

O projeto do capítulo junta tudo: vamos partir de uma descrição em português, desenhar o diagrama de classes e só então escrever o código.

### O problema

> A biblioteca tem um acervo de livros. Cada livro tem um código, um título e um autor. Um leitor, identificado pelo nome e pelo e-mail, pode pegar até três livros emprestados ao mesmo tempo. Um livro emprestado não pode ser emprestado de novo até ser devolvido. Cada empréstimo tem prazo de 14 dias a partir da retirada; depois disso, o leitor paga multa de R$ 1,00 por dia de atraso. A biblioteca precisa saber quais empréstimos estão atrasados.

### Encontrando as classes

Grifando os substantivos, aparecem: biblioteca, acervo, livro, código, título, autor, leitor, nome, e-mail, empréstimo, prazo, retirada, multa, dia de atraso. Alguns são coisas com vida própria e comportamento: **biblioteca**, **livro**, **leitor** e **empréstimo**. Esses viram classes. Os outros descrevem as classes e viram propriedades: código, título e autor são do livro; nome e e-mail, do leitor; retirada e prazo, do empréstimo.

Grifando os verbos, aparecem: pegar emprestado, devolver, pagar multa, saber os atrasados. Agora, a pergunta da seção 11.8: quem tem os dados para cada tarefa?

- Saber se um livro está disponível é tarefa do **livro**.
- Saber se pode pegar mais um livro (o limite de três) é tarefa do **leitor**, que conhece os seus empréstimos abertos.
- Calcular o prazo, os dias de atraso e a multa é tarefa do **empréstimo**, que tem as datas.
- Coordenar um empréstimo, conferindo o livro e o leitor antes de criar o registro, e listar os atrasados é tarefa da **biblioteca**, que conhece o acervo e todos os empréstimos.

Repare que "empréstimo" virou uma classe, e não um simples `bool` dentro do livro. É no empréstimo que ficam as datas, e é por isso que ele sabe calcular a multa.

### O diagrama

A Figura 11.8 mostra o resultado da modelagem. Para não poluir o desenho, os parâmetros aparecem só com o nome.

![Figura 11.8 – O diagrama de classes da biblioteca](../figuras/cap11/diagrama-biblioteca.png)

*Fonte: elaborada pelo autor (2026).*

A biblioteca **agrega** os livros (eles existem por conta própria e podem até mudar de biblioteca) e **compõe** os empréstimos (um empréstimo só existe dentro da biblioteca que o registrou). Cada empréstimo está associado a exatamente um livro e um leitor.

### O código

Cada classe fica no seu próprio arquivo, na pasta `src`. Comece pelo livro, a classe mais simples:

```php
<?php

declare(strict_types=1);

class Livro
{
    private bool $disponivel = true;

    public function __construct(
        public readonly string $codigo, // o número de tombo, que identifica o exemplar
        public readonly string $titulo,
        public readonly string $autor,
    ) {
    }

    public function estaDisponivel(): bool
    {
        return $this->disponivel;
    }

    public function marcarComoEmprestado(): void
    {
        if (!$this->disponivel) {
            throw new LogicException("\"{$this->titulo}\" já está emprestado.");
        }

        $this->disponivel = false;
    }

    public function marcarComoDevolvido(): void
    {
        $this->disponivel = true;
    }
}
```

O leitor guarda os empréstimos abertos e conhece o limite. O limite é uma **constante de classe**, declarada com `const` e acessada com `self::` dentro da classe ou `Leitor::LIMITE_DE_EMPRESTIMOS` de fora:

```php
<?php

declare(strict_types=1);

class Leitor
{
    public const LIMITE_DE_EMPRESTIMOS = 3;

    /** @var list<Emprestimo> */
    private array $emprestimosAbertos = [];

    public function __construct(
        public readonly string $nome,
        public readonly string $email,
    ) {
    }

    public function podePegarEmprestado(): bool
    {
        return count($this->emprestimosAbertos) < self::LIMITE_DE_EMPRESTIMOS;
    }

    public function quantidadeDeEmprestimos(): int
    {
        return count($this->emprestimosAbertos);
    }

    public function registrarEmprestimo(Emprestimo $emprestimo): void
    {
        if (!$this->podePegarEmprestado()) {
            throw new LogicException(
                "{$this->nome} já tem " . self::LIMITE_DE_EMPRESTIMOS . ' livros emprestados.'
            );
        }

        $this->emprestimosAbertos[] = $emprestimo;
    }

    public function registrarDevolucao(Emprestimo $emprestimo): void
    {
        // Mantém só os empréstimos que não são este (=== compara se é o mesmo objeto)
        $this->emprestimosAbertos = array_values(array_filter(
            $this->emprestimosAbertos,
            fn (Emprestimo $aberto): bool => $aberto !== $emprestimo,
        ));
    }
}
```

Em `registrarDevolucao()`, o operador `!==` compara objetos pela identidade: `$aberto !== $emprestimo` é verdadeiro quando os dois não são o mesmo objeto, ainda que tenham os mesmos valores.

O empréstimo calcula o próprio prazo no construtor e sabe responder sobre atrasos e multas. Repare que os métodos recebem a data de "hoje" como parâmetro, em vez de consultar o relógio. Assim, o comportamento não depende do dia em que o programa roda, e fica fácil testar, como no Capítulo 16, um atraso de 20 dias sem esperar 20 dias.

```php
<?php

declare(strict_types=1);

class Emprestimo
{
    public const PRAZO_EM_DIAS = 14;
    public const MULTA_POR_DIA_EM_CENTAVOS = 100;

    public readonly DateTimeImmutable $prazo;
    private ?DateTimeImmutable $devolvidoEm = null;

    public function __construct(
        public readonly Livro $livro,
        public readonly Leitor $leitor,
        public readonly DateTimeImmutable $retirada,
    ) {
        $this->prazo = $retirada->modify('+' . self::PRAZO_EM_DIAS . ' days');
    }

    public function estaAberto(): bool
    {
        return $this->devolvidoEm === null;
    }

    /**
     * Dias de atraso em uma data (a da devolução, se já houve).
     */
    public function diasDeAtraso(DateTimeImmutable $hoje): int
    {
        $referencia = $this->devolvidoEm ?? $hoje;

        if ($referencia <= $this->prazo) {
            return 0;
        }

        return $this->prazo->diff($referencia)->days;
    }

    public function multaEmCentavos(DateTimeImmutable $hoje): int
    {
        return $this->diasDeAtraso($hoje) * self::MULTA_POR_DIA_EM_CENTAVOS;
    }

    public function registrarDevolucao(DateTimeImmutable $data): void
    {
        if (!$this->estaAberto()) {
            throw new LogicException('Este empréstimo já foi encerrado.');
        }

        if ($data < $this->retirada) {
            throw new InvalidArgumentException('A devolução não pode ser antes da retirada.');
        }

        $this->devolvidoEm = $data;
    }
}
```

Por fim, a biblioteca coordena tudo:

```php
<?php

declare(strict_types=1);

class Biblioteca
{
    /** @var array<string, Livro> livros indexados pelo código */
    private array $acervo = [];

    /** @var list<Emprestimo> */
    private array $emprestimos = [];

    public function cadastrar(Livro $livro): void
    {
        $this->acervo[$livro->codigo] = $livro;
    }

    public function buscarLivro(string $codigo): Livro
    {
        return $this->acervo[$codigo]
            ?? throw new InvalidArgumentException("Nenhum livro com o código $codigo.");
    }

    /**
     * Coordena o empréstimo: confere as regras do livro e do leitor
     * e só então cria o registro.
     */
    public function emprestar(string $codigo, Leitor $leitor, DateTimeImmutable $data): Emprestimo
    {
        $livro = $this->buscarLivro($codigo);

        if (!$livro->estaDisponivel()) {
            throw new LogicException("\"{$livro->titulo}\" já está emprestado.");
        }

        if (!$leitor->podePegarEmprestado()) {
            throw new LogicException("{$leitor->nome} atingiu o limite de empréstimos.");
        }

        $emprestimo = new Emprestimo($livro, $leitor, $data);
        $livro->marcarComoEmprestado();
        $leitor->registrarEmprestimo($emprestimo);
        $this->emprestimos[] = $emprestimo;

        return $emprestimo;
    }

    /**
     * Registra a devolução e devolve a multa, em centavos.
     */
    public function devolver(Emprestimo $emprestimo, DateTimeImmutable $data): int
    {
        $emprestimo->registrarDevolucao($data);
        $emprestimo->livro->marcarComoDevolvido();
        $emprestimo->leitor->registrarDevolucao($emprestimo);

        return $emprestimo->multaEmCentavos($data);
    }

    /**
     * @return list<Emprestimo> os empréstimos abertos e vencidos em uma data
     */
    public function atrasados(DateTimeImmutable $hoje): array
    {
        return array_values(array_filter(
            $this->emprestimos,
            fn (Emprestimo $e): bool => $e->estaAberto() && $e->diasDeAtraso($hoje) > 0,
        ));
    }

    public function livrosDisponiveis(): int
    {
        return count(array_filter($this->acervo, fn (Livro $livro): bool => $livro->estaDisponivel()));
    }

    public function totalDeLivros(): int
    {
        return count($this->acervo);
    }
}
```

O método `emprestar()` confere todas as regras **antes** de alterar qualquer objeto. Se ele marcasse o livro como emprestado e só depois descobrisse que o leitor atingiu o limite, o livro ficaria preso, indisponível, sem nenhum empréstimo. É a mesma ideia das transações do Capítulo 10, aplicada aos objetos. A Figura 11.9 mostra a conversa entre os objetos durante um empréstimo.

![Figura 11.9 – Os objetos colaborando em um empréstimo](../figuras/cap11/emprestar-sequencia.png)

*Fonte: elaborada pelo autor (2026).*

Um diagrama como esse, em que o tempo corre de cima para baixo, é um **diagrama de sequência**, outro tipo de diagrama da UML. Ele mostra bem como a responsabilidade fica distribuída: a biblioteca não sabe calcular prazos nem conhece o limite do leitor; ela pergunta a quem sabe.

### Rodando o projeto

O arquivo `biblioteca.php` conta uma semana da biblioteca, com empréstimos, uma tentativa recusada, atrasos e devoluções:

```php
<?php

declare(strict_types=1);

// Uma semana na biblioteca, contada pelo código.
// Uso: docker compose exec php php cap11/projeto/biblioteca.php

require_once __DIR__ . '/src/Livro.php';
require_once __DIR__ . '/src/Leitor.php';
require_once __DIR__ . '/src/Emprestimo.php';
require_once __DIR__ . '/src/Biblioteca.php';

$reais = fn (int $centavos): string => 'R$ ' . number_format($centavos / 100, 2, ',', '.');
$dia = fn (string $data): DateTimeImmutable => new DateTimeImmutable($data);

$biblioteca = new Biblioteca();
$biblioteca->cadastrar(new Livro('L001', 'Dom Casmurro', 'Machado de Assis'));
$biblioteca->cadastrar(new Livro('L002', 'Vidas Secas', 'Graciliano Ramos'));
$biblioteca->cadastrar(new Livro('L003', 'A Hora da Estrela', 'Clarice Lispector'));
$biblioteca->cadastrar(new Livro('L004', 'O Cortiço', 'Aluísio Azevedo'));

$ana = new Leitor('Ana', 'ana@exemplo.com');
$bruno = new Leitor('Bruno', 'bruno@exemplo.com');

echo "Acervo: {$biblioteca->totalDeLivros()} livros\n\n";

// 1. Empréstimos
$e1 = $biblioteca->emprestar('L001', $ana, $dia('2026-11-02'));
$e2 = $biblioteca->emprestar('L002', $ana, $dia('2026-11-20'));
$e3 = $biblioteca->emprestar('L003', $bruno, $dia('2026-11-25'));

foreach ([$e1, $e2, $e3] as $e) {
    echo "{$e->leitor->nome} pegou \"{$e->livro->titulo}\" em {$e->retirada->format('d/m')}, "
        . "prazo até {$e->prazo->format('d/m')}\n";
}

echo "Disponíveis agora: {$biblioteca->livrosDisponiveis()}\n";

// 2. As regras protegem o sistema
echo "\nBruno tenta pegar \"Dom Casmurro\":\n";
try {
    $biblioteca->emprestar('L001', $bruno, $dia('2026-11-26'));
} catch (LogicException $erro) {
    echo "  Recusado: {$erro->getMessage()}\n";
}

// 3. Atrasos em 6 de dezembro
$hoje = $dia('2026-12-06');
echo "\nAtrasados em {$hoje->format('d/m/Y')}:\n";

foreach ($biblioteca->atrasados($hoje) as $e) {
    echo "  \"{$e->livro->titulo}\" com {$e->leitor->nome}: {$e->diasDeAtraso($hoje)} dia(s), "
        . "multa até agora de {$reais($e->multaEmCentavos($hoje))}\n";
}

// 4. Devoluções
$multa = $biblioteca->devolver($e1, $hoje);
echo "\nAna devolveu \"Dom Casmurro\". Multa: {$reais($multa)}\n";

$multa = $biblioteca->devolver($e3, $hoje);
echo "Bruno devolveu \"A Hora da Estrela\". Multa: {$reais($multa)}\n";

echo "Ana ainda tem {$ana->quantidadeDeEmprestimos()} empréstimo(s); disponíveis: {$biblioteca->livrosDisponiveis()}\n";

// 5. Agora o livro está livre para o Bruno
$e4 = $biblioteca->emprestar('L001', $bruno, $hoje);
echo "Bruno pegou \"{$e4->livro->titulo}\", prazo até {$e4->prazo->format('d/m')}\n";
```

Como ainda não temos o carregamento automático de classes, que vem com o Composer no Capítulo 15, cada arquivo de classe é incluído com `require_once`. Rode com:

```bash
docker compose exec php php cap11/projeto/biblioteca.php
```

O resultado está na Figura 11.10.

![Figura 11.10 – A biblioteca em funcionamento](../figuras/cap11/terminal-biblioteca.png)

*Fonte: elaborada pelo autor (2026).*

Compare com o exemplo procedural da seção 11.1. As mesmas regras estão lá, mas agora cada uma mora em um lugar só, e nenhuma parte do programa consegue contorná-las. Para mudar o prazo de empréstimo, você altera uma constante; para mudar o limite de livros, outra.

### Testando o projeto

1. Rode o projeto e confira as datas e as multas da saída.
2. Tente emprestar um quarto livro à Ana antes das devoluções e veja a mensagem de recusa. Para isso, cadastre mais dois livros.
3. Tente devolver o mesmo empréstimo duas vezes e veja a exceção.
4. Tente alterar `$livro->titulo` ou `$emprestimo->prazo` depois de criados e leia as mensagens de erro do PHP.

## Resumo

- A programação orientada a objetos junta dados e comportamento em objetos, que protegem as próprias regras.
- Uma classe é o molde; um objeto é uma instância criada com `new`. Propriedades guardam os dados, métodos definem o comportamento, e `$this` é o próprio objeto.
- Atribuir um objeto a outra variável, ou passá-lo a uma função, compartilha o mesmo objeto. Para uma cópia, use `clone`.
- **Abstração:** representar só o que importa para o problema.
- **Encapsulamento:** esconder os dados com `private` e permitir mudanças só pelos métodos. Use `readonly` (PHP 8.1) para dados que não mudam e prefira métodos que expressam ações a pares de *getters* e *setters*.
- **Herança:** uma classe filha (`extends`) herda e pode sobrescrever o que a mãe tem. Use só quando a filha "é um" tipo da mãe.
- **Polimorfismo:** objetos diferentes respondem à mesma mensagem do seu jeito, e o código que os usa não precisa saber o tipo de cada um.
- Distribua as responsabilidades: cada classe cuida de uma coisa, quem tem os dados faz o trabalho, e é melhor pedir do que perguntar.
- O diagrama de classes da UML mostra as classes, os seus membros e as relações: associação, agregação, composição e herança, com multiplicidade.

## Exercícios

1. Crie uma classe `ContaBancaria` com titular e saldo em centavos. O saldo só pode mudar pelos métodos `depositar()` e `sacar()`. Depósitos e saques precisam ser maiores que zero, e o saque não pode deixar o saldo abaixo de um limite de cheque especial, informado no construtor (zero, se não for informado). Acrescente um método `extrato()` que devolva a lista das operações e o saldo final.
2. A biblioteca passou a emprestar revistas, com prazo de 7 dias. Crie a classe `Revista`, com o número da edição, e altere o projeto para que o prazo do empréstimo dependa do item emprestado. Dica: o prazo deixa de ser uma constante do empréstimo e passa a ser uma pergunta ao livro. A classe `Biblioteca` precisa mudar?
3. Desenhe, à mão ou com o Mermaid, o diagrama de classes de um carrinho de compras: produtos com nome e preço, itens do carrinho com quantidade, o carrinho, que soma o total, e cupons de desconto. Indique as multiplicidades e escolha entre associação, agregação e composição em cada relação.
4. Altere o projeto para que a multa fique pendente no leitor depois da devolução. Um leitor com multa pendente não pode pegar novos livros até pagá-la, com um método `pagarMulta()`.
5. Desafio: escreva uma função `relatorioDeCobranca(Biblioteca $biblioteca, DateTimeImmutable $hoje)` que devolva, para cada leitor com empréstimos atrasados, os títulos atrasados e a soma das multas até a data, do leitor que deve mais para o que deve menos. Use só os métodos públicos da biblioteca.

As respostas estão na pasta `codigo/cap11/respostas` do repositório. A resposta do Exercício 3 está em `03-carrinho.mmd`, com a figura gerada em `03-carrinho.png`.

## Referências

BOOCH, G.; RUMBAUGH, J.; JACOBSON, I. **UML**: guia do usuário. 2. ed. Rio de Janeiro: Elsevier, 2006.

FOWLER, M. **UML essencial**: um breve guia para a linguagem-padrão de modelagem de objetos. 3. ed. Porto Alegre: Bookman, 2005.

FOWLER, M. **Tell don't ask**. [*S. l.*], 2013. Disponível em: https://martinfowler.com/bliki/TellDontAsk.html. Acesso em: 6 dez. 2026.

KAY, A. C. The early history of Smalltalk. **ACM SIGPLAN Notices**, New York, v. 28, n. 3, p. 69-95, mar. 1993.

LARMAN, C. **Utilizando UML e padrões**: uma introdução à análise e ao projeto orientados a objetos e ao desenvolvimento iterativo. 3. ed. Porto Alegre: Bookman, 2007.

OBJECT MANAGEMENT GROUP. **Unified Modeling Language**: version 2.5.1. [*S. l.*], 2017. Disponível em: https://www.omg.org/spec/UML/2.5.1. Acesso em: 6 dez. 2026.

PHP GROUP. **Classes and objects**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Visibility**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.visibility.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Properties**: readonly properties. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.properties.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Object inheritance**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.inheritance.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Objects and references**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/language.oop5.references.php. Acesso em: 6 dez. 2026.
