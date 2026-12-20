# Capítulo 16: Testes automatizados com PHPUnit

Neste capítulo, você vai:

- entender por que vale a pena escrever código que testa o seu código, e o que são testes de unidade e de integração;
- instalar o **PHPUnit 13.5** com o Composer e configurá-lo com o arquivo `phpunit.xml`;
- escrever testes com **asserções**, ler as mensagens de falha e usar os **atributos** do PHPUnit, como `#[Test]` e `#[DataProvider]`;
- testar exceções, preparar o ambiente de cada teste com `setUp()` e `tearDown()` e alimentar um teste com vários casos de uma vez;
- trocar partes do sistema por **dublês de teste** (stubs, mocks e fakes) e controlar o tempo com um relógio PSR-20;
- praticar o **TDD**, o desenvolvimento guiado por testes;
- testar o código junto com o PostgreSQL sem sujar o banco e medir a **cobertura de código**;
- criar a bateria de testes do pacote de utilitários e do blog, com o comando `composer test`.

**Pré-requisitos:** Capítulos 1 a 15. O projeto continua o blog e o pacote `livro-php/utilitarios` do Capítulo 15.

**Código do capítulo:** pasta `codigo/cap16` do repositório do livro.

## Como rodar os exemplos deste capítulo

Os exemplos estão em `cap16/exemplos`, que é um projeto Composer com o PHPUnit nas dependências de desenvolvimento. Instale uma vez e rode os testes:

```bash
docker compose exec php composer install --working-dir=cap16/exemplos
docker compose exec -w /var/www/html/cap16/exemplos php vendor/bin/phpunit
```

A opção `-w` do `docker compose exec` escolhe a pasta em que o comando roda dentro do contêiner. Para não repetir esse começo a cada comando, você pode abrir um terminal dentro do contêiner e trabalhar de lá:

```bash
docker compose exec -w /var/www/html/cap16/exemplos php bash
vendor/bin/phpunit tests/01-primeiro-teste
```

Nos comandos do resto do capítulo, considere que você está dentro do contêiner, na pasta do exemplo ou do projeto. Tudo foi testado no PHP 8.6 com o PHPUnit 13.5.4 e o Composer 2.11.

## 16.1 Por que testar automaticamente

Até aqui, você conferiu cada programa do livro do mesmo jeito: rodando e olhando o resultado. Isso funciona enquanto o programa é pequeno. No blog do Capítulo 15, porém, já existem mais de trinta classes. Uma mudança no `Validador` pode quebrar o formulário de comentários; uma mudança no pacote de utilitários pode estragar o resumo dos posts. Conferir tudo à mão a cada alteração leva tempo, cansa, e um dia alguém esquece de conferir justamente o que quebrou.

Um **teste automatizado** é um pedaço de código que usa o seu código e confere se o resultado é o esperado. Ele roda em milissegundos, quantas vezes você quiser, e não se cansa. Com uma boa bateria de testes, você ganha:

- **segurança para mudar**: se um teste falhar depois de uma alteração, você descobre na hora, e não pelo usuário;
- **documentação que não envelhece**: o teste mostra, com exemplos que rodam, como a classe deve se comportar;
- **um design melhor**: código difícil de testar costuma ser código muito acoplado. Os testes empurram você para classes pequenas, que recebem o que precisam pelo construtor, como as do Capítulo 15.

Os testes costumam ser divididos em níveis, que formam a chamada **pirâmide de testes** (FOWLER, 2012), mostrada na Figura 16.1. Na base ficam os **testes de unidade**, que conferem uma classe ou função isolada; são rápidos, por isso podem ser muitos. No meio ficam os **testes de integração**, que conferem o código junto com o que está fora dele, como o banco de dados. No topo, os **testes de ponta a ponta** usam o sistema inteiro, como um usuário faria; são os mais lentos e frágeis, por isso devem ser poucos.

![Figura 16.1 – A pirâmide de testes](../figuras/cap16/piramide-de-testes.png)

*Fonte: elaborada pelo autor (2026).*

Neste capítulo, você vai escrever testes de unidade e de integração. Os testes de ponta a ponta, que abrem um navegador de verdade, ficam para quando o blog tiver telas completas.

## 16.2 Instalando o PHPUnit

O **PHPUnit**, criado por Sebastian Bergmann, é a ferramenta de testes mais usada no PHP. Ele é um pacote Composer como qualquer outro, mas com um detalhe: só é necessário durante o desenvolvimento. Por isso, ele vai para a seção `require-dev` do `composer.json`:

```bash
composer require --dev phpunit/phpunit
```

O `composer.json` dos exemplos ficou assim:

```json
{
    "name": "livro-php/exemplos-cap16",
    "description": "Exemplos do Capítulo 16: testes automatizados com PHPUnit",
    "type": "project",
    "license": "MIT",
    "require": {
        "php": ">=8.6",
        "ext-intl": "*",
        "ext-mbstring": "*",
        "ext-pdo_pgsql": "*",
        "psr/clock": "^1.0",
        "psr/log": "^3.0"
    },
    "require-dev": {
        "phpunit/phpunit": "^13.5"
    },
    "autoload": {
        "psr-4": {
            "Exemplos\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Exemplos\\Testes\\Dubles\\": "tests/Dubles/"
        }
    },
    "scripts": {
        "test": "phpunit"
    },
    "config": {
        "sort-packages": true
    }
}
```

A seção `autoload-dev` funciona como a `autoload` do Capítulo 15, mas só vale no desenvolvimento: ela carrega as classes auxiliares dos testes, que você vai conhecer na Seção 16.9. Quando o projeto for publicado em um servidor, o comando `composer install --no-dev` deixa de fora o PHPUnit e tudo o que está em `require-dev` e `autoload-dev` (o Capítulo 26 volta a esse assunto).

> **Novidade do PHPUnit 13:** a versão 13.5, de dezembro de 2026, exige o PHP 8.4.1 ou mais novo. Cada versão principal do PHPUnit acompanha as versões do PHP que ainda recebem suporte, por isso livros e tutoriais antigos podem mostrar recursos que já foram removidos, como as anotações `@test` e `@dataProvider` em comentários. Desde o PHPUnit 10, o jeito certo de dar essas informações é com **atributos**, os mesmos que você estudou no Capítulo 13 (BERGMANN, 2026a).

O PHPUnit lê as configurações do projeto no arquivo `phpunit.xml`, na raiz:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         cacheDirectory=".phpunit.cache"
         colors="true"
         failOnWarning="true"
         failOnDeprecation="true"
         failOnNotice="true">
    <testsuites>
        <testsuite name="exemplos">
            <directory>tests</directory>
        </testsuite>
    </testsuites>

    <groups>
        <exclude>
            <group>integracao</group>
        </exclude>
    </groups>

    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

As partes principais:

- `bootstrap="vendor/autoload.php"`: o arquivo carregado antes dos testes. É o autoload do Composer, que dá acesso às suas classes;
- `<testsuites>`: onde estão os testes. Aqui, tudo o que estiver na pasta `tests`;
- `failOnWarning`, `failOnDeprecation` e `failOnNotice`: transformam avisos do PHP em falhas. Um aviso esquecido hoje vira um erro amanhã;
- `<groups>`: deixa de fora, por padrão, os testes marcados como `integracao`, que precisam do banco (Seção 16.12);
- `<source>`: onde está o código da aplicação. O PHPUnit usa essa informação para medir a cobertura (Seção 16.13).

> **Boa prática:** use o nome `phpunit.xml.dist` para a configuração que vai para o Git. Se alguém precisar de um ajuste só na própria máquina, cria um `phpunit.xml`, que tem prioridade e fica no `.gitignore`. O projeto do capítulo segue essa convenção; os exemplos usam `phpunit.xml` direto, para simplificar.

## 16.3 O primeiro teste

Vamos testar uma classe pequena, que conta as palavras de um texto:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Texto;

/**
 * Conta as palavras de um texto, ignorando espaços repetidos e tags HTML.
 */
final class ContadorDePalavras
{
    public function contar(string $texto): int
    {
        $palavras = preg_split('/\s+/u', trim(strip_tags($texto)), flags: PREG_SPLIT_NO_EMPTY);

        return count($palavras);
    }
}
```

O teste é uma classe que estende `PHPUnit\Framework\TestCase`. Cada método público marcado com o atributo `#[Test]` é um caso de teste:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Texto\ContadorDePalavras;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ContadorDePalavras::class)]
final class ContadorDePalavrasTest extends TestCase
{
    #[Test]
    public function contaAsPalavrasDeUmaFraseSimples(): void
    {
        // Preparar
        $contador = new ContadorDePalavras();

        // Agir
        $total = $contador->contar('PHP é uma linguagem para a web');

        // Conferir
        $this->assertSame(7, $total);
    }

    #[Test]
    public function ignoraEspacosRepetidosEQuebrasDeLinha(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(3, $contador->contar("  um   dois\n\ntrês  "));
    }

    #[Test]
    public function textoVazioTemZeroPalavras(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(0, $contador->contar(''));
        $this->assertSame(0, $contador->contar("   \n  "));
    }

    public function testNaoContaAsTagsHtml(): void
    {
        $contador = new ContadorDePalavras();

        $this->assertSame(2, $contador->contar('<p>Olá, <strong>mundo</strong></p>'));
    }
}
```

Repare nos detalhes:

- o nome da classe termina em `Test`, e o arquivo tem o mesmo nome da classe. É assim que o PHPUnit encontra os testes dentro da pasta;
- o nome de cada método é uma frase que diz o que está sendo conferido. Quando um teste falhar, o nome já conta o que quebrou;
- o último método não tem `#[Test]`: em vez disso, o nome começa com `test`. As duas formas funcionam; o livro prefere o atributo, que deixa o nome livre para ser uma frase;
- `#[CoversClass]` diz qual classe o teste confere. Ele é usado na medição de cobertura e deixa claro o alvo do teste.

O primeiro teste segue a estrutura mais comum de um caso de teste, conhecida como **Preparar, Agir, Conferir** (em inglês, *Arrange, Act, Assert*), mostrada na Figura 16.2. Primeiro você monta o cenário, depois executa a ação que quer testar e, por fim, confere o resultado com uma **asserção**, como `assertSame()`.

![Figura 16.2 – As três partes de um caso de teste](../figuras/cap16/anatomia-do-teste.png)

*Fonte: elaborada pelo autor (2026).*

Para rodar, chame o PHPUnit, que o Composer instalou em `vendor/bin`. Sem argumentos, ele roda a suíte inteira do `phpunit.xml`; com uma pasta ou arquivo, só aquele trecho. A Figura 16.3 mostra o resultado.

![Figura 16.3 – O primeiro teste passando](../figuras/cap16/terminal-primeiro-teste.png)

*Fonte: elaborada pelo autor (2026).*

Cada ponto na linha de progresso é um teste que passou. No final, o PHPUnit informa quantos testes rodaram e quantas asserções foram conferidas: quatro testes e cinco asserções, porque o terceiro teste tem duas.

## 16.4 Quando um teste falha

Um teste que nunca falha não ajuda ninguém. Para ver como o PHPUnit avisa um problema, a pasta `falhas` tem dois testes errados de propósito: um espera seis palavras onde há sete, e outro compara duas listas diferentes. Ela fica fora da suíte do `phpunit.xml`, por isso precisa ser chamada pelo nome (Figura 16.4).

![Figura 16.4 – Como o PHPUnit mostra uma falha](../figuras/cap16/terminal-falha.png)

*Fonte: elaborada pelo autor (2026).*

Cada `F` na linha de progresso é uma falha. Para cada uma, o PHPUnit mostra o nome do teste, o que esperava e o que recebeu, e a linha do arquivo em que a asserção falhou. Na comparação de listas, ele mostra até as diferenças no formato *diff*, conhecido de quem usa o Git: a linha com `-` é a esperada, e a com `+` é a que chegou.

Além de `F`, você pode ver outras letras na linha de progresso:

| Letra | Significado |
|---|---|
| `.` | o teste passou |
| `F` | falha: uma asserção não foi satisfeita |
| `E` | erro: o teste lançou uma exceção que ninguém esperava |
| `S` | o teste foi pulado (*skipped*), por exemplo, porque falta o banco |
| `R` | teste arriscado (*risky*), por exemplo, um teste que não confere nada |
| `W`, `N`, `D` | o teste disparou um aviso, uma nota ou um aviso de recurso obsoleto do PHP |

> **Boa prática:** antes de confiar em um teste novo, veja-o falhar ao menos uma vez. Troque o valor esperado, rode, confira a mensagem e desfaça a troca. Um teste que passa mesmo com o código errado é pior do que nenhum teste, porque dá uma falsa sensação de segurança.

## 16.5 Asserções

As asserções são os métodos que conferem os resultados. Todas começam com `assert`, recebem primeiro o valor **esperado** e depois o **obtido**, e aceitam uma mensagem opcional no último parâmetro. O teste a seguir usa as mais comuns com as classes de uma pequena biblioteca, parecida com a do Capítulo 11:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Biblioteca;

use InvalidArgumentException;
use LogicException;

final class Leitor
{
    public const int LIMITE = 3;

    /** @var array<string, Livro> código => livro */
    private array $livros = [];

    public int $totalDeLivros {
        get => count($this->livros);
    }

    public function __construct(public readonly string $nome)
    {
        if (trim($nome) === '') {
            throw new InvalidArgumentException('O leitor precisa de um nome.');
        }
    }

    /**
     * @throws LimiteDeEmprestimos se o leitor já estiver com o limite de livros
     * @throws LivroIndisponivel se o livro estiver com outra pessoa
     */
    public function pegarEmprestado(Livro $livro): void
    {
        if ($this->totalDeLivros >= self::LIMITE) {
            throw new LimiteDeEmprestimos(self::LIMITE);
        }

        $livro->marcarComoEmprestado();
        $this->livros[$livro->codigo] = $livro;
    }

    public function devolver(Livro $livro): void
    {
        if (!isset($this->livros[$livro->codigo])) {
            throw new LogicException("{$this->nome} não está com o livro \"{$livro->titulo}\".");
        }

        unset($this->livros[$livro->codigo]);
        $livro->marcarComoDevolvido();
    }

    /**
     * @return list<string>
     */
    public function titulos(): array
    {
        return array_values(array_map(fn (Livro $livro): string => $livro->titulo, $this->livros));
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Biblioteca\Livro;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Leitor::class)]
#[CoversClass(Livro::class)]
final class AssercoesTest extends TestCase
{
    #[Test]
    public function igualdadeEstritaComAssertSame(): void
    {
        $leitor = new Leitor('Ana');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));

        $this->assertSame(1, $leitor->totalDeLivros);   // valor E tipo: int 1
        $this->assertEquals('1', $leitor->totalDeLivros); // só o valor: passa, mas esconde o tipo errado
        $this->assertNotSame('1', $leitor->totalDeLivros);
    }

    #[Test]
    public function verdadeiroFalsoENulo(): void
    {
        $livro = new Livro('L2', 'O Cortiço', 'Aluísio Azevedo');

        $this->assertTrue($livro->disponivel);
        $livro->marcarComoEmprestado();
        $this->assertFalse($livro->disponivel);
        $this->assertNull(array_first([]));
    }

    #[Test]
    public function listasEArrays(): void
    {
        $leitor = new Leitor('Bruno');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));
        $leitor->pegarEmprestado(new Livro('L2', 'O Cortiço', 'Aluísio Azevedo'));

        $this->assertCount(2, $leitor->titulos());
        $this->assertContains('O Cortiço', $leitor->titulos());
        $this->assertNotContains('Iracema', $leitor->titulos());
        $this->assertSame(['Dom Casmurro', 'O Cortiço'], $leitor->titulos());
        $this->assertEqualsCanonicalizing(['O Cortiço', 'Dom Casmurro'], $leitor->titulos()); // ignora a ordem

        $registro = ['titulo' => 'Iracema', 'ano' => 1865];
        $this->assertArrayHasKey('ano', $registro);
        $this->assertIsList($leitor->titulos());
    }

    #[Test]
    public function textos(): void
    {
        $mensagem = 'Cada leitor pode ficar com no máximo 3 livros.';

        $this->assertStringStartsWith('Cada leitor', $mensagem);
        $this->assertStringContainsString('no máximo 3', $mensagem);
        $this->assertMatchesRegularExpression('/máximo \d+ livros/u', $mensagem);
        $this->assertJsonStringEqualsJsonString('{"a": 1, "b": 2}', '{"b":2,"a":1}');
    }

    #[Test]
    public function objetosETipos(): void
    {
        $um = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        $outro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');

        $this->assertInstanceOf(Livro::class, $um);
        $this->assertEquals($um, $outro); // mesmas propriedades com os mesmos valores
        $this->assertNotSame($um, $outro); // mas não são o mesmo objeto
        $this->assertIsString($um->titulo);
    }

    #[Test]
    public function numerosComCasasDecimais(): void
    {
        $this->assertNotSame(0.3, 0.1 + 0.2); // 0.30000000000000004
        $this->assertEqualsWithDelta(0.3, 0.1 + 0.2, 0.0001);
        $this->assertGreaterThan(2, 3);
        $this->assertLessThanOrEqual(3, Leitor::LIMITE);
    }
}
```

A tabela resume as asserções usadas no livro:

| Asserção | Confere que |
|---|---|
| `assertSame($a, $b)` | `$a === $b`: mesmo valor e mesmo tipo; para objetos, o mesmo objeto |
| `assertEquals($a, $b)` | `$a == $b`: mesmo valor, com conversões; para objetos, mesmas propriedades |
| `assertTrue`, `assertFalse`, `assertNull` | o valor é exatamente `true`, `false` ou `null` |
| `assertCount($n, $lista)` | a lista tem `$n` itens |
| `assertContains($item, $lista)` | o item está na lista (com `===`) |
| `assertArrayHasKey($chave, $array)` | a chave existe no array |
| `assertEqualsCanonicalizing` | duas listas têm os mesmos itens, em qualquer ordem |
| `assertStringContainsString`, `assertStringStartsWith` | o texto contém ou começa com um trecho |
| `assertMatchesRegularExpression` | o texto combina com uma expressão regular |
| `assertInstanceOf($classe, $objeto)` | o objeto é da classe (ou a implementa) |
| `assertEqualsWithDelta($a, $b, $delta)` | dois números com casas decimais estão próximos o bastante |
| `assertJsonStringEqualsJsonString` | dois textos JSON têm o mesmo conteúdo |
| `assertFileExists` | o arquivo existe |

> **Cuidado:** prefira `assertSame()` a `assertEquals()`. Como mostra o primeiro teste, `assertEquals('1', 1)` passa, porque usa a comparação frouxa `==`, e esconderia um método que devolve texto onde deveria devolver número. Deixe o `assertEquals()` para quando você quer de propósito comparar objetos pelas propriedades, e o `assertEqualsWithDelta()` para números com casas decimais, que nunca devem ser comparados com igualdade exata: no computador, `0.1 + 0.2` dá `0.30000000000000004`.

## 16.6 Muitos casos, um teste: provedores de dados

Testar o gerador de slugs com cinco títulos diferentes não exige cinco métodos quase iguais. Um **provedor de dados** (*data provider*) é um método estático que devolve uma lista de casos; o PHPUnit roda o teste uma vez para cada caso, passando os valores como argumentos:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Texto;

final class Slug
{
    /**
     * "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
     */
    public static function de(string $texto, int $limite = 80): string
    {
        $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $semAcentos), '-');

        return rtrim(substr($slug, 0, $limite), '-');
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Texto\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DataProviderClosure;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Slug::class)]
final class SlugTest extends TestCase
{
    /**
     * Cada item é um caso de teste: a chave é o nome que aparece no relatório.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function titulos(): iterable
    {
        yield 'texto simples' => ['PHP Moderno', 'php-moderno'];
        yield 'acentos e cedilha' => ['Ação e Função', 'acao-e-funcao'];
        yield 'pontuação' => ['Olá, Mundo do PHP!', 'ola-mundo-do-php'];
        yield 'espaços nas pontas' => ['  Docker  ', 'docker'];
        yield 'números' => ['PHP 8.6 chegou', 'php-8-6-chegou'];
    }

    #[Test]
    #[DataProvider('titulos')]
    #[TestDox('O título "$titulo" vira "$esperado"')]
    public function geraSlugsAPartirDeTitulos(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo));
    }

    #[Test]
    #[TestWith(['', ''])]
    #[TestWith(['!!!', ''])]
    #[TestWith(['---', ''], 'só separadores')]
    public function textosSemLetrasViramSlugVazio(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo));
    }

    #[Test]
    #[DataProviderClosure(static function (): iterable {
        yield 'corta no limite' => ['um titulo bem comprido', 9, 'um-titulo'];
        yield 'não termina com hífen' => ['um titulo bem comprido', 10, 'um-titulo'];
    })]
    public function respeitaOLimiteDeTamanho(string $titulo, int $limite, string $esperado): void
    {
        $this->assertSame($esperado, Slug::de($titulo, $limite));
    }
}
```

O teste mostra três jeitos de fornecer os casos:

- `#[DataProvider('titulos')]` aponta para um método estático da própria classe. Ele pode devolver um array ou, como aqui, usar `yield` para entregar um caso de cada vez. A chave de cada item vira o nome do caso no relatório;
- `#[TestWith([...])]` escreve o caso direto no atributo, um atributo por caso. É ótimo para poucos casos curtos;
- `#[DataProviderClosure(...)]` recebe a função que gera os casos dentro do próprio atributo.

> **Novidade do PHP 8.5:** funções anônimas (*closures*) estáticas podem ser usadas em expressões constantes, o que inclui os argumentos de atributos, os valores padrão de parâmetros e as constantes de classe. É isso que permite escrever `#[DataProviderClosure(static function (): iterable { ... })]`: os casos ficam ao lado do teste, sem um método separado. A função precisa ser `static` e não pode usar variáveis de fora com `use` (PHP GROUP, 2025).

O atributo `#[TestDox]` troca o nome técnico do teste por uma frase, e as variáveis `$titulo` e `$esperado` dentro dela são substituídas pelos argumentos de cada caso. A opção `--testdox` mostra o relatório nesse formato, que se lê como uma especificação:

```text
$ vendor/bin/phpunit --testdox tests/03-provedores-de-dados
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0
Configuration: /var/www/html/cap16/exemplos/phpunit.xml

..........                                                        10 / 10 (100%)

Time: 00:00.025, Memory: 22.00 MB

Slug (Exemplos\Testes\Slug)
 ✔ O título "PHP Moderno" vira "php-moderno"
 ✔ O título "Ação e Função" vira "acao-e-funcao"
 ✔ O título "Olá, Mundo do PHP!" vira "ola-mundo-do-php"
 ✔ O título "  Docker  " vira "docker"
 ✔ O título "PHP 8.6 chegou" vira "php-8-6-chegou"
 ✔ Textos sem letras viram slug vazio with data set #0
 ✔ Textos sem letras viram slug vazio with data set #1
 ✔ Textos sem letras viram slug vazio with data set "só separadores"
 ✔ Respeita o limite de tamanho with data set "corta no limite"
 ✔ Respeita o limite de tamanho with data set "não termina com hífen"

OK (10 tests, 10 assertions)
```

Os casos sem nome aparecem como `data set #0`, `#1`... Dê nomes aos casos sempre que puder: quando um deles falhar, `"acentos e cedilha"` diz muito mais do que `#1`.

## 16.7 Testando exceções

Um bom teste confere também os caminhos de erro. Na biblioteca de exemplo, um leitor não pode ficar com mais de três livros, e um livro emprestado não pode ser emprestado de novo. O teste das regras:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Biblioteca\LimiteDeEmprestimos;
use Exemplos\Biblioteca\Livro;
use Exemplos\Biblioteca\LivroIndisponivel;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Leitor::class)]
#[CoversClass(Livro::class)]
#[CoversClass(LimiteDeEmprestimos::class)]
#[CoversClass(LivroIndisponivel::class)]
final class LeitorTest extends TestCase
{
    #[Test]
    public function naoAceitaLeitorSemNome(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Leitor('   ');
    }

    #[Test]
    public function naoPassaDoLimiteDeLivros(): void
    {
        $leitor = new Leitor('Ana');
        $leitor->pegarEmprestado(new Livro('L1', 'Dom Casmurro', 'Machado de Assis'));
        $leitor->pegarEmprestado(new Livro('L2', 'O Cortiço', 'Aluísio Azevedo'));
        $leitor->pegarEmprestado(new Livro('L3', 'Iracema', 'José de Alencar'));

        // As expectativas vêm ANTES da linha que deve lançar a exceção
        $this->expectException(LimiteDeEmprestimos::class);
        $this->expectExceptionMessageIsOrContains('no máximo 3 livros');
        $this->expectExceptionCode(409);

        $leitor->pegarEmprestado(new Livro('L4', 'Senhora', 'José de Alencar'));
    }

    #[Test]
    public function naoEmprestaLivroQueEstaComOutraPessoa(): void
    {
        $livro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        new Leitor('Ana')->pegarEmprestado($livro);
        $bruno = new Leitor('Bruno');

        try {
            $bruno->pegarEmprestado($livro);
            $this->fail('Deveria ter lançado LivroIndisponivel.');
        } catch (LivroIndisponivel $erro) {
            // Com try/catch dá para conferir a exceção E o estado depois dela
            $this->assertSame($livro, $erro->livro);
            $this->assertSame(0, $bruno->totalDeLivros);
        }
    }

    #[Test]
    public function naoDevolveLivroQueNaoPegou(): void
    {
        $this->expectExceptionObject(new LogicException('Ana não está com o livro "Iracema".'));

        new Leitor('Ana')->devolver(new Livro('L3', 'Iracema', 'José de Alencar'));
    }

    #[Test]
    public function devolverLiberaOLivro(): void
    {
        $leitor = new Leitor('Ana');
        $livro = new Livro('L1', 'Dom Casmurro', 'Machado de Assis');
        $leitor->pegarEmprestado($livro);

        $leitor->devolver($livro);

        $this->assertTrue($livro->disponivel);
        $this->assertSame([], $leitor->titulos());
    }
}
```

As ferramentas usadas:

- `expectException(Classe::class)` avisa que o teste deve terminar com aquela exceção (ou uma filha dela). Se nada for lançado, o teste falha;
- `expectExceptionMessageIsOrContains()` confere a mensagem, inteira ou um trecho dela, e `expectExceptionCode()` confere o código;
- `expectExceptionObject()` confere classe, mensagem e código de uma vez, a partir de um objeto de exemplo;
- quando você precisa conferir algo **depois** da exceção, como no terceiro teste, use `try`/`catch` com `$this->fail()` logo depois da linha que deveria lançar a exceção.

> **Cuidado:** as expectativas precisam vir **antes** da linha que lança a exceção. Tudo o que estiver depois dela nunca roda, porque a exceção interrompe o método. Escreva só a ação esperada depois do `expectException()`; se a preparação estiver depois dele e lançar a mesma exceção por engano, o teste passa sem testar nada.

> **Novidade do PHPUnit 13:** o conhecido `expectExceptionMessage()` foi marcado como obsoleto no PHPUnit 13.2, porque o nome escondia um detalhe: ele aceita tanto a mensagem inteira quanto um trecho. O substituto, `expectExceptionMessageIsOrContains()`, diz isso no nome. O método antigo ainda funciona, mas código novo deve usar o novo nome (BERGMANN, 2026b).

## 16.8 Preparando o terreno: `setUp()` e `tearDown()`

Muitos testes da mesma classe precisam do mesmo cenário. Em vez de repetir a preparação, coloque-a no método `setUp()`, que o PHPUnit chama **antes de cada teste**. O `tearDown()` roda **depois de cada teste**, mesmo quando ele falha, e serve para desfazer o que o teste criou. Esse cenário preparado se chama **fixture**.

A classe a seguir guarda as mensagens do formulário de contato em JSON, como no Capítulo 8:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Mensagens;

use DateTimeImmutable;
use RuntimeException;

/**
 * As mensagens do formulário de contato guardadas em um arquivo JSON (Capítulo 8).
 */
final class CaixaDeMensagens
{
    public function __construct(private readonly string $arquivo)
    {
    }

    public function guardar(string $nome, string $texto, DateTimeImmutable $quando): void
    {
        $mensagens = $this->todas();
        $mensagens[] = ['nome' => $nome, 'texto' => $texto, 'recebida_em' => $quando->format(DATE_ATOM)];

        if (file_put_contents($this->arquivo, json_encode($mensagens, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new RuntimeException("Não foi possível gravar em {$this->arquivo}.");
        }
    }

    /**
     * @return list<array{nome: string, texto: string, recebida_em: string}>
     */
    public function todas(): array
    {
        if (!is_file($this->arquivo)) {
            return [];
        }

        return json_decode(file_get_contents($this->arquivo), true, flags: JSON_THROW_ON_ERROR);
    }

    public function total(): int
    {
        return count($this->todas());
    }
}
```

Cada teste recebe uma pasta temporária nova e vazia, que é apagada no final:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DateTimeImmutable;
use Exemplos\Mensagens\CaixaDeMensagens;
use JsonException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(CaixaDeMensagens::class)]
final class CaixaDeMensagensTest extends TestCase
{
    private string $pasta;
    private string $arquivo;
    private CaixaDeMensagens $caixa;

    // Roda ANTES de cada teste: cada um ganha uma pasta nova e vazia
    protected function setUp(): void
    {
        $this->pasta = sys_get_temp_dir() . '/caixa-' . bin2hex(random_bytes(4));
        mkdir($this->pasta);
        $this->arquivo = $this->pasta . '/mensagens.json';
        $this->caixa = new CaixaDeMensagens($this->arquivo);
    }

    // Roda DEPOIS de cada teste, mesmo que ele falhe: limpa o que o teste criou
    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->pasta . '/*'));
        rmdir($this->pasta);
    }

    #[Test]
    public function comecaVaziaQuandoOArquivoNaoExiste(): void
    {
        $this->assertSame([], $this->caixa->todas());
        $this->assertFileDoesNotExist($this->arquivo);
    }

    #[Test]
    public function guardaAsMensagensNaOrdemEmQueChegam(): void
    {
        $this->caixa->guardar('Ana', 'Adorei o post!', new DateTimeImmutable('2026-12-20 10:00'));
        $this->caixa->guardar('Bruno', 'Quando sai o próximo?', new DateTimeImmutable('2026-12-20 11:30'));

        $this->assertSame(2, $this->caixa->total());
        $this->assertSame('Bruno', $this->caixa->todas()[1]['nome']);
        $this->assertFileExists($this->arquivo);
    }

    #[Test]
    public function gravaAcentosSemEscapar(): void
    {
        $this->caixa->guardar('Joana', 'Parabéns pela explicação', new DateTimeImmutable('2026-12-20 10:00'));

        $this->assertStringContainsString('Parabéns pela explicação', file_get_contents($this->arquivo));
    }

    #[Test]
    public function avisaQuandoOArquivoEstaCorrompido(): void
    {
        file_put_contents($this->arquivo, '[{"nome": "Ana",');

        $this->expectException(JsonException::class);

        $this->caixa->todas();
    }
}
```

A Figura 16.5 mostra a ordem das chamadas. Um detalhe importante: o PHPUnit cria **um objeto novo da classe de teste para cada método de teste**. As propriedades, como `$this->caixa`, nunca passam de um teste para outro.

![Figura 16.5 – O ciclo de vida de cada caso de teste](../figuras/cap16/ciclo-de-vida.png)

*Fonte: elaborada pelo autor (2026).*

Os testes precisam ser **independentes**: cada um deve passar sozinho e em qualquer ordem. Um teste que depende do arquivo deixado pelo teste anterior funciona hoje e quebra no dia em que alguém rodar só ele. O projeto do capítulo usa a opção `executionOrder="random"`, que embaralha a ordem a cada execução justamente para revelar esse tipo de dependência.

> **Boa prática:** além de `setUp()` e `tearDown()`, existem `setUpBeforeClass()` e `tearDownAfterClass()`, métodos estáticos que rodam uma vez só para a classe inteira. Use-os apenas para preparações caras que os testes não modificam, como ler um arquivo grande de exemplo. Para quase todo o resto, `setUp()` é a escolha segura.

## 16.9 Dublês de teste: stubs, mocks e fakes

Um teste de unidade confere uma classe isolada. Mas as classes trabalham em equipe: o conversor de preços depende de um serviço de cotações, que na vida real consultaria uma API na internet. Testar o conversor com a API de verdade deixaria o teste lento, dependente da rede e com resultados diferentes a cada dia.

A solução é trocar a dependência por um **dublê de teste** (*test double*), um objeto que se passa pelo verdadeiro, como o dublê de um ator nas cenas perigosas. O termo vem do livro de Meszaros (2007), que descreve vários tipos. Os três mais usados estão na Figura 16.6 e nos exemplos a seguir.

![Figura 16.6 – Stub, mock e fake](../figuras/cap16/dubles.png)

*Fonte: elaborada pelo autor (2026).*

Só é possível trocar uma dependência que chega de fora, pelo construtor, e que é descrita por uma interface. É a injeção de dependências que você usou desde o Capítulo 13:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Precos;

/**
 * De onde vêm as cotações. A implementação de verdade consultaria uma API na internet.
 */
interface Cotacoes
{
    /**
     * Quantos reais vale 1 unidade da moeda (por exemplo, 'USD' => 5.12).
     *
     * @throws CotacaoIndisponivel
     */
    public function emReais(string $moeda): float;
}
```

```php
<?php

declare(strict_types=1);

namespace Exemplos\Precos;

use DomainException;

final readonly class ConversorDePrecos
{
    public function __construct(private Cotacoes $cotacoes)
    {
    }

    /**
     * Converte um preço em centavos de real para centavos de outra moeda.
     * Devolve null quando a cotação não está disponível: a tela mostra só o preço em reais.
     */
    public function converter(int $centavosEmReais, string $moeda): ?int
    {
        try {
            $cotacao = $this->cotacoes->emReais($moeda);
        } catch (CotacaoIndisponivel) {
            return null;
        }

        if ($cotacao <= 0) {
            throw new DomainException("Cotação inválida para $moeda: $cotacao.");
        }

        return (int) round($centavosEmReais / $cotacao);
    }
}
```

### Stub: respostas prontas

Um **stub** só devolve respostas combinadas. Ele é criado com `createStub()`, e cada método recebe sua resposta com `method()` seguido de `willReturn()`, `willReturnMap()` ou `willThrowException()`:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DomainException;
use Exemplos\Precos\ConversorDePrecos;
use Exemplos\Precos\CotacaoIndisponivel;
use Exemplos\Precos\Cotacoes;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ConversorDePrecos::class)]
final class ConversorDePrecosTest extends TestCase
{
    #[Test]
    public function converteUsandoACotacaoDoDia(): void
    {
        // Stub: um objeto de mentira que só devolve respostas prontas
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willReturn(5.0);

        $conversor = new ConversorDePrecos($cotacoes);

        $this->assertSame(1000, $conversor->converter(5000, 'USD')); // R$ 50,00 = US$ 10,00
    }

    #[Test]
    public function cadaMoedaTemSuaCotacao(): void
    {
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willReturnMap([
            ['USD', 5.0],
            ['EUR', 6.25],
        ]);

        $conversor = new ConversorDePrecos($cotacoes);

        $this->assertSame(1000, $conversor->converter(5000, 'USD'));
        $this->assertSame(800, $conversor->converter(5000, 'EUR'));
    }

    #[Test]
    public function devolveNuloQuandoACotacaoNaoEstaDisponivel(): void
    {
        $cotacoes = $this->createStub(Cotacoes::class);
        $cotacoes->method('emReais')->willThrowException(new CotacaoIndisponivel('API fora do ar'));

        $this->assertNull(new ConversorDePrecos($cotacoes)->converter(5000, 'USD'));
    }

    #[Test]
    public function recusaCotacaoZerada(): void
    {
        $cotacoes = $this->createConfiguredStub(Cotacoes::class, ['emReais' => 0.0]);

        $this->expectException(DomainException::class);

        new ConversorDePrecos($cotacoes)->converter(5000, 'USD');
    }
}
```

Com o stub, o teste controla cenários difíceis de reproduzir com o serviço real, como a API fora do ar ou uma cotação zerada por um defeito do fornecedor. O `createConfiguredStub()` do último teste é um atalho para stubs simples: um array com o nome do método e o valor devolvido.

### Mock: conferindo a conversa

Às vezes, o resultado que importa não é um valor devolvido, mas uma chamada feita para outro objeto. Ao cadastrar um leitor, o sistema deve enviar um e-mail de boas-vindas:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Leitores;

use Exemplos\Biblioteca\Leitor;
use InvalidArgumentException;

final readonly class CadastroDeLeitores
{
    public function __construct(private Notificador $notificador)
    {
    }

    public function cadastrar(string $nome, string $email): Leitor
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("E-mail inválido: $email");
        }

        $leitor = new Leitor($nome);

        $this->notificador->enviar(
            $email,
            "Boas-vindas à biblioteca, $nome!",
            sprintf('Você já pode pegar até %d livros emprestados.', Leitor::LIMITE),
        );

        return $leitor;
    }
}
```

Um **mock** responde como um stub e também confere **como** foi usado. Ele é criado com `createMock()`, e as expectativas são declaradas com `expects()`:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Biblioteca\Leitor;
use Exemplos\Leitores\CadastroDeLeitores;
use Exemplos\Leitores\Notificador;
use Exemplos\Testes\Dubles\NotificadorEmMemoria;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CadastroDeLeitores::class)]
#[UsesClass(Leitor::class)]
final class CadastroDeLeitoresTest extends TestCase
{
    #[Test]
    public function enviaBoasVindasAoNovoLeitor(): void
    {
        // Mock: além de responder, ele confere COMO foi chamado
        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->once())
            ->method('enviar')
            ->with(
                'ana@exemplo.com',
                $this->stringContains('Boas-vindas'),
                $this->stringContains('até 3 livros'),
            );

        $leitor = new CadastroDeLeitores($notificador)->cadastrar('Ana', 'ana@exemplo.com');

        $this->assertSame('Ana', $leitor->nome);
    }

    #[Test]
    public function naoEnviaNadaQuandoOEmailEInvalido(): void
    {
        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->never())->method('enviar');

        $this->expectException(InvalidArgumentException::class);

        new CadastroDeLeitores($notificador)->cadastrar('Ana', 'ana-sem-arroba');
    }

    #[Test]
    public function oMesmoTesteComUmDubleEscritoAMao(): void
    {
        $notificador = new NotificadorEmMemoria();

        new CadastroDeLeitores($notificador)->cadastrar('Bruno', 'bruno@exemplo.com');

        $this->assertCount(1, $notificador->enviadas);
        $this->assertSame('bruno@exemplo.com', $notificador->enviadas[0]['para']);
        $this->assertSame('Boas-vindas à biblioteca, Bruno!', $notificador->enviadas[0]['assunto']);
    }
}
```

As expectativas mais usadas são `$this->once()` (exatamente uma vez), `$this->never()` (nunca), `$this->exactly(n)` e `$this->atLeastOnce()`. O `with()` confere os argumentos, que podem ser valores exatos ou **restrições** (*constraints*), como `$this->stringContains()`, `$this->greaterThan()` ou `$this->callback()`, que você verá no projeto. Se o método não for chamado, for chamado duas vezes ou receber outros argumentos, o teste falha no final.

### Fake: uma versão simples de verdade

O terceiro teste da classe usa outro tipo de dublê, escrito à mão:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use Exemplos\Leitores\Notificador;

/**
 * Um dublê escrito à mão (um "fake"): guarda as mensagens em vez de enviá-las.
 */
final class NotificadorEmMemoria implements Notificador
{
    /** @var list<array{para: string, assunto: string, texto: string}> */
    public private(set) array $enviadas = [];

    #[\Override]
    public function enviar(string $para, string $assunto, string $texto): void
    {
        $this->enviadas[] = ['para' => $para, 'assunto' => $assunto, 'texto' => $texto];
    }
}
```

Um **fake** é uma implementação de verdade, mas simplificada: este guarda as mensagens em uma lista em vez de enviá-las. Ele não precisa de nenhum recurso do PHPUnit e é fácil de ler. Fakes valem a pena para dependências usadas em muitos testes, como o logger e o relógio da próxima seção.

> **Cuidado:** use mock só quando a chamada for o resultado que você quer conferir. Se o teste só precisa de uma resposta, use stub. O PHPUnit 13 ajuda a lembrar: ele emite uma nota quando um mock é criado sem nenhuma expectativa, sugerindo trocá-lo por um stub, e marcou como obsoleto o uso de `with()` sem `expects()` (BERGMANN, 2026b). Testes cheios de mocks quebram a cada mudança interna, mesmo quando o comportamento visível continua certo. Fowler (2007) discute essa escolha em detalhes.

## 16.10 Controlando o tempo e o log

No Capítulo 15, o blog passou a pedir a hora a um relógio PSR-20 e a registrar eventos em um logger PSR-3, em vez de chamar `new DateTimeImmutable()` e escrever em arquivos diretamente. Aquela decisão foi tomada pensando neste capítulo: com interfaces, os dois podem ser trocados por fakes nos testes.

Uma caixa de loja que aplica cupons de desconto depende das duas coisas:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Tempo;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Aplica cupons de desconto. Depende de um relógio (PSR-20) e de um logger (PSR-3):
 * no teste, os dois são trocados por versões que nós controlamos.
 */
final class CaixaDaLoja
{
    /** @var array<string, Cupom> */
    private array $cupons = [];

    public function __construct(
        private readonly ClockInterface $relogio,
        private readonly LoggerInterface $log,
    ) {
    }

    public function cadastrar(Cupom $cupom): void
    {
        $this->cupons[strtoupper($cupom->codigo)] = $cupom;
    }

    /**
     * Devolve o total com desconto, em centavos. Cupom desconhecido ou vencido não muda o total.
     */
    public function aplicar(string $codigo, int $totalEmCentavos): int
    {
        $cupom = $this->cupons[strtoupper($codigo)] ?? null;

        if ($cupom === null) {
            $this->log->notice('Cupom desconhecido: {codigo}', ['codigo' => $codigo]);

            return $totalEmCentavos;
        }

        if ($this->relogio->now() > $cupom->validoAte) {
            $this->log->warning('Cupom vencido: {codigo}', ['codigo' => $cupom->codigo]);

            return $totalEmCentavos;
        }

        $this->log->info('Cupom aplicado: {codigo}', ['codigo' => $cupom->codigo]);

        return (int) round($totalEmCentavos * (100 - $cupom->porcentagem) / 100);
    }
}
```

Os fakes ficam na pasta `tests/Dubles`, carregados pelo `autoload-dev`:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Um relógio parado: o teste decide que horas são.
 */
final class RelogioFixo implements ClockInterface
{
    private DateTimeImmutable $agora;

    public function __construct(string $agora)
    {
        $this->agora = new DateTimeImmutable($agora);
    }

    #[\Override]
    public function now(): DateTimeImmutable
    {
        return $this->agora;
    }

    public function avancar(string $intervalo): void
    {
        $this->agora = $this->agora->modify($intervalo);
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes\Dubles;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Um logger PSR-3 que guarda as mensagens em uma lista, para o teste conferir.
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<string> cada item no formato "nivel: mensagem" */
    public private(set) array $registros = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // Troca {chave} pelo valor do contexto, como o PsrLogMessageProcessor do Monolog
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->registros[] = $level . ': ' . strtr((string) $message, $substituicoes);
    }
}
```

Com eles, o teste decide que horas são e confere o que foi registrado:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use DateTimeImmutable;
use Exemplos\Tempo\CaixaDaLoja;
use Exemplos\Tempo\Cupom;
use Exemplos\Testes\Dubles\LoggerEmMemoria;
use Exemplos\Testes\Dubles\RelogioFixo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

#[CoversClass(CaixaDaLoja::class)]
#[UsesClass(Cupom::class)]
final class CaixaDaLojaTest extends TestCase
{
    private RelogioFixo $relogio;
    private LoggerEmMemoria $log;
    private CaixaDaLoja $caixa;

    protected function setUp(): void
    {
        $this->relogio = new RelogioFixo('2026-12-24 18:00');
        $this->log = new LoggerEmMemoria();
        $this->caixa = new CaixaDaLoja($this->relogio, $this->log);
        $this->caixa->cadastrar(new Cupom('NATAL10', 10, new DateTimeImmutable('2026-12-25 23:59:59')));
    }

    #[Test]
    public function aplicaODescontoDentroDaValidade(): void
    {
        $this->assertSame(9000, $this->caixa->aplicar('natal10', 10000));
        $this->assertSame(['info: Cupom aplicado: NATAL10'], $this->log->registros);
    }

    #[Test]
    public function recusaOCupomDepoisQueEleVence(): void
    {
        $this->relogio->avancar('+2 days'); // 26/12, sem esperar dois dias de verdade

        $this->assertSame(10000, $this->caixa->aplicar('NATAL10', 10000));
        $this->assertSame(['warning: Cupom vencido: NATAL10'], $this->log->registros);
    }

    #[Test]
    public function aindaValeNoUltimoSegundo(): void
    {
        $this->relogio = new RelogioFixo('2026-12-25 23:59:59');
        $caixa = new CaixaDaLoja($this->relogio, new NullLogger()); // aqui o log não importa
        $caixa->cadastrar(new Cupom('NATAL10', 10, new DateTimeImmutable('2026-12-25 23:59:59')));

        $this->assertSame(9000, $caixa->aplicar('NATAL10', 10000));
    }

    #[Test]
    public function registraCupomDesconhecido(): void
    {
        $this->caixa->aplicar('PASCOA', 10000);

        $this->assertSame(['notice: Cupom desconhecido: PASCOA'], $this->log->registros);
    }
}
```

O segundo teste avança o relógio dois dias em microssegundos. Sem o relógio trocável, testar o vencimento do cupom exigiria esperar o Natal passar ou mexer no relógio do computador. O terceiro teste mostra a `NullLogger`, que vem com o pacote `psr/log` e descarta tudo: útil quando o log não interessa ao teste.

> **Boa prática:** procure no seu código chamadas a `new DateTimeImmutable()`, `time()`, `date()`, `rand()` e `random_int()` dentro das regras de negócio. Cada uma é um resultado que muda a cada execução e torna os testes imprevisíveis. Receba essas fontes pelo construtor (um `ClockInterface`, um `Random\Randomizer`) e troque-as nos testes.

## 16.11 TDD: o teste antes do código

Até aqui, os testes vieram depois do código. O **desenvolvimento guiado por testes** (*test-driven development*, TDD), popularizado por Kent Beck (2003), inverte a ordem: você escreve primeiro um teste pequeno para um comportamento que ainda não existe, vê o teste falhar, e só então escreve o código. O trabalho avança em ciclos curtos de três passos, mostrados na Figura 16.7.

![Figura 16.7 – O ciclo do TDD: vermelho, verde, refatorar](../figuras/cap16/ciclo-tdd.png)

*Fonte: elaborada pelo autor (2026).*

Vamos aplicar o ciclo a um problema que o blog vai ter em breve: a **paginação** da lista de posts. Com 95 posts e 10 por página, quantas páginas existem? Qual página mostrar se o endereço pedir a página 99? Que números aparecem na barra de navegação?

**Ciclo 1, vermelho.** O primeiro teste descreve o comportamento mais simples, e a classe nem existe ainda:

```php
#[Test]
public function calculaOTotalDePaginas(): void
{
    $this->assertSame(3, new Paginacao(totalDeItens: 25, porPagina: 10)->totalDePaginas);
}
```

O PHPUnit responde com um erro: `Class "Exemplos\Paginas\Paginacao" not found`. É o vermelho esperado.

**Ciclo 1, verde.** O mínimo de código para o teste passar:

```php
final readonly class Paginacao
{
    public int $totalDePaginas;

    public function __construct(public int $totalDeItens, public int $porPagina = 10)
    {
        $this->totalDePaginas = (int) ceil($totalDeItens / $porPagina);
    }
}
```

**Ciclo 2.** Um teste novo com casos de borda: uma lista vazia deve ter uma página (e não zero, senão a tela "Página 1 de 0" ficaria estranha). O teste falha, e a correção é trocar a conta por `max(1, (int) ceil(...))`. Depois vieram os ciclos do deslocamento usado no `OFFSET` do SQL, da página pedida fora do intervalo e dos valores impossíveis, cada um com seu teste.

**Ciclo final.** O comportamento mais difícil, a barra de links com saltos ("1 … 8 9 10 11 12 … 20"), foi guiado por uma tabela de exemplos em um provedor de dados. A versão final da classe:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Paginas;

use InvalidArgumentException;

/**
 * Calcula as páginas de uma listagem (a lista de posts do blog, por exemplo).
 * Escrita com TDD: cada comportamento nasceu de um teste que falhava.
 */
final readonly class Paginacao
{
    public int $totalDePaginas;
    public int $paginaAtual;
    public int $deslocamento;

    public function __construct(
        public int $totalDeItens,
        public int $porPagina = 10,
        int $paginaPedida = 1,
    ) {
        if ($totalDeItens < 0 || $porPagina < 1) {
            throw new InvalidArgumentException('Total de itens não pode ser negativo e cada página precisa de ao menos 1 item.');
        }

        $this->totalDePaginas = max(1, (int) ceil($totalDeItens / $porPagina));
        $this->paginaAtual = min(max(1, $paginaPedida), $this->totalDePaginas);
        $this->deslocamento = ($this->paginaAtual - 1) * $porPagina;
    }

    public function temAnterior(): bool
    {
        return $this->paginaAtual > 1;
    }

    public function temProxima(): bool
    {
        return $this->paginaAtual < $this->totalDePaginas;
    }

    /**
     * Os números a mostrar na tela; null marca um salto ("…").
     * Exemplo com 20 páginas, na 10: [1, null, 8, 9, 10, 11, 12, null, 20].
     *
     * @return list<int|null>
     */
    public function links(int $vizinhas = 2): array
    {
        $visiveis = array_unique([
            1,
            ...range(max(1, $this->paginaAtual - $vizinhas), min($this->totalDePaginas, $this->paginaAtual + $vizinhas)),
            $this->totalDePaginas,
        ]);
        sort($visiveis);

        $links = [];
        $anterior = 0;
        foreach ($visiveis as $pagina) {
            $salto = $pagina - $anterior;
            if ($salto === 2) {
                $links[] = $pagina - 1; // um salto de uma página só: melhor mostrar o número
            } elseif ($salto > 2) {
                $links[] = null;
            }
            $links[] = $pagina;
            $anterior = $pagina;
        }

        return $links;
    }
}
```

E os testes que a guiaram, na ordem em que foram escritos:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Paginas\Paginacao;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Paginacao::class)]
final class PaginacaoTest extends TestCase
{
    // Passo 1 do TDD: o primeiro teste, escrito antes da classe existir
    #[Test]
    public function calculaOTotalDePaginas(): void
    {
        $this->assertSame(3, new Paginacao(totalDeItens: 25, porPagina: 10)->totalDePaginas);
    }

    // Passo 2: casos de borda que apareceram depois
    #[Test]
    #[TestWith([0, 1], 'lista vazia ainda tem uma página')]
    #[TestWith([10, 1], 'divisão exata')]
    #[TestWith([11, 2], 'um item a mais abre outra página')]
    public function totalDePaginasNasBordas(int $itens, int $esperado): void
    {
        $this->assertSame($esperado, new Paginacao($itens, 10)->totalDePaginas);
    }

    #[Test]
    public function calculaODeslocamentoParaOSql(): void
    {
        // LIMIT 10 OFFSET 20 traz os itens da página 3
        $this->assertSame(20, new Paginacao(95, 10, paginaPedida: 3)->deslocamento);
    }

    #[Test]
    #[TestWith([0, 1])]
    #[TestWith([-5, 1])]
    #[TestWith([99, 10])]
    public function corrigePaginaForaDoIntervalo(int $pedida, int $esperada): void
    {
        $this->assertSame($esperada, new Paginacao(95, 10, $pedida)->paginaAtual);
    }

    #[Test]
    public function sabeSeHaPaginaAnteriorEProxima(): void
    {
        $primeira = new Paginacao(30, 10, 1);
        $ultima = new Paginacao(30, 10, 3);

        $this->assertFalse($primeira->temAnterior());
        $this->assertTrue($primeira->temProxima());
        $this->assertTrue($ultima->temAnterior());
        $this->assertFalse($ultima->temProxima());
    }

    #[Test]
    public function recusaValoresImpossiveis(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Paginacao(10, porPagina: 0);
    }

    /**
     * @return iterable<string, array{int, int, list<int|null>}>
     */
    public static function links(): iterable
    {
        yield 'poucas páginas: todas aparecem' => [5, 3, [1, 2, 3, 4, 5]];
        yield 'no meio: saltos dos dois lados' => [20, 10, [1, null, 8, 9, 10, 11, 12, null, 20]];
        yield 'no começo: salto só no fim' => [20, 1, [1, 2, 3, null, 20]];
        yield 'no fim: salto só no começo' => [20, 20, [1, null, 18, 19, 20]];
        yield 'salto de uma página vira número' => [20, 5, [1, 2, 3, 4, 5, 6, 7, null, 20]];
    }

    // Passo 3: o comportamento mais difícil, guiado por uma tabela de exemplos
    #[Test]
    #[DataProvider('links')]
    public function montaOsLinksComSaltos(int $paginas, int $atual, array $esperado): void
    {
        $paginacao = new Paginacao($paginas * 10, 10, $atual);

        $this->assertSame($esperado, $paginacao->links());
    }
}
```

O último caso do provedor apareceu durante o desenvolvimento: com a página 5 de 20, a primeira versão mostrava "1 … 3 4 5", escondendo só a página 2 atrás das reticências. Um salto que esconde uma página só não economiza espaço nenhum; o teste registrou a decisão de mostrar o número, e o código foi ajustado.

> **Boa prática:** no passo verde, resista à vontade de escrever a solução completa. Escreva só o que o teste pede, mesmo que pareça bobo, e deixe o próximo teste forçar a generalização. Assim, cada linha do código existe por causa de um teste, e a cobertura (Seção 16.13) fica alta sem esforço. TDD não é obrigatório para todo código, mas é uma ótima ferramenta para regras com muitos casos, como esta.

## 16.12 Testes de integração com o banco

Os testes de unidade trocam o banco por dublês. Mas alguém precisa conferir se o SQL está certo e se o código e as tabelas concordam. Esse é o papel dos **testes de integração**, que conversam com um PostgreSQL de verdade.

O desafio é não bagunçar o banco: cada teste deve começar com os dados de sempre e não deixar rastros. A técnica mais simples é rodar cada teste **dentro de uma transação** (Capítulo 10) e desfazê-la no `tearDown()`. A classe testada grava as mensagens de contato na tabela do Capítulo 10:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Mensagens;

use PDO;

/**
 * As mensagens de contato na tabela mensagens do PostgreSQL (Capítulo 10, exercício 5).
 */
final readonly class MensagensNoBanco
{
    public function __construct(private PDO $pdo)
    {
    }

    public function guardar(string $nome, string $email, string $assunto, string $mensagem): int
    {
        $sql = 'INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (:nome, :email, :assunto, :mensagem) RETURNING id';
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute(['nome' => $nome, 'email' => $email, 'assunto' => $assunto, 'mensagem' => $mensagem]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * @return array<string, int> assunto => quantidade, do mais frequente para o menos
     */
    public function contarPorAssunto(): array
    {
        $sql = 'SELECT assunto, count(*) AS total FROM mensagens GROUP BY assunto ORDER BY total DESC, assunto';

        return array_map(intval(...), $this->pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR));
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Exemplos\Testes;

use Exemplos\Mensagens\MensagensNoBanco;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Teste de integração: conversa com um PostgreSQL de verdade.
 * Não roda por padrão (veja o phpunit.xml); use: vendor/bin/phpunit --group integracao
 */
#[CoversClass(MensagensNoBanco::class)]
#[Group('integracao')]
final class MensagensNoBancoTest extends TestCase
{
    private ?PDO $pdo = null;
    private MensagensNoBanco $mensagens;

    protected function setUp(): void
    {
        if (getenv('DB_HOST') === false) {
            $this->markTestSkipped('Sem banco configurado: defina DB_HOST e as variáveis POSTGRES_*.');
        }

        $this->pdo = new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT') ?: '5432', getenv('POSTGRES_DB')),
            getenv('POSTGRES_USER'),
            getenv('POSTGRES_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );

        // Tudo o que o teste fizer acontece dentro desta transação...
        $this->pdo->beginTransaction();

        // ...inclusive criar uma tabela temporária que esconde a tabela real com o mesmo nome
        $this->pdo->exec(<<<'SQL'
            CREATE TEMPORARY TABLE mensagens (
                id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                nome        varchar(100) NOT NULL,
                email       varchar(150) NOT NULL,
                assunto     varchar(20)  NOT NULL,
                mensagem    text         NOT NULL,
                anexo       varchar(255),
                recebida_em timestamptz  NOT NULL DEFAULT now()
            )
            SQL);

        $this->mensagens = new MensagensNoBanco($this->pdo);
    }

    protected function tearDown(): void
    {
        // ...e é desfeito aqui: o banco volta a ser exatamente o que era.
        // O ?-> evita erro quando o teste foi pulado e não há conexão.
        $this->pdo?->rollBack();
    }

    #[Test]
    public function guardaEDevolveOIdGerado(): void
    {
        $primeiro = $this->mensagens->guardar('Ana', 'ana@exemplo.com', 'duvida', 'Como instalo o PHP 8.6?');
        $segundo = $this->mensagens->guardar('Bruno', 'bruno@exemplo.com', 'elogio', 'Ótimo capítulo!');

        $this->assertSame(1, $primeiro);
        $this->assertSame(2, $segundo);
    }

    #[Test]
    public function contaAsMensagensPorAssunto(): void
    {
        $this->mensagens->guardar('Ana', 'ana@exemplo.com', 'duvida', 'Pergunta 1');
        $this->mensagens->guardar('Bruno', 'bruno@exemplo.com', 'elogio', 'Parabéns');
        $this->mensagens->guardar('Carla', 'carla@exemplo.com', 'duvida', 'Pergunta 2');

        $this->assertSame(['duvida' => 2, 'elogio' => 1], $this->mensagens->contarPorAssunto());
    }

    #[Test]
    public function oBancoRecusaCamposObrigatoriosVazios(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23502'); // not_null_violation

        $this->pdo->exec("INSERT INTO mensagens (nome, email, assunto) VALUES ('Ana', 'ana@exemplo.com', 'duvida')");
    }
}
```

A Figura 16.8 mostra a conversa com o banco. O teste cria uma **tabela temporária** com o mesmo nome da tabela real. No PostgreSQL, uma tabela temporária só existe na conexão que a criou e, enquanto existe, esconde a tabela de mesmo nome. Assim, o teste trabalha com uma tabela vazia e previsível (os ids começam em 1), e o `ROLLBACK` do final desfaz tudo, inclusive a criação da tabela.

![Figura 16.8 – Um teste de integração dentro de uma transação](../figuras/cap16/integracao-transacao.png)

*Fonte: elaborada pelo autor (2026).*

Como esses testes precisam do banco, eles ganharam o atributo `#[Group('integracao')]`, e o `phpunit.xml` exclui esse grupo da execução normal. Para rodá-los, peça o grupo:

```text
$ vendor/bin/phpunit --group integracao
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0
Configuration: /var/www/html/cap16/exemplos/phpunit.xml

...                                                                 3 / 3 (100%)

Time: 00:00.062, Memory: 22.00 MB

OK (3 tests, 5 assertions)
```

Se as variáveis de ambiente do banco não estiverem definidas, o `setUp()` chama `markTestSkipped()`, e os testes aparecem como pulados (`S`), em vez de falharem com um erro de conexão.

> **Cuidado:** o PHPUnit tem o atributo `#[RequiresEnvironmentVariable('DB_HOST')]`, que pula o teste quando a variável não existe. Ele parece perfeito aqui, mas consulta o array `$_ENV`, que fica **vazio** quando a diretiva `variables_order` do `php.ini` não inclui a letra `E`. É o caso do `php.ini-development` usado no ambiente do livro desde o Capítulo 2. Por isso, o exemplo confere com `getenv()`, que sempre funciona.

## 16.13 Cobertura de código

Como saber se os testes deixaram partes do código sem conferir? A **cobertura de código** mede quais linhas foram executadas durante os testes. O PHPUnit gera esse relatório, mas precisa de uma extensão do PHP que registre as linhas executadas: o **PCOV**, leve e feito só para isso, ou o **Xdebug**, que também é um depurador (BERGMANN, 2026c).

A imagem do PHP do ambiente do livro não traz nenhuma das duas. Para instalar o PCOV, acrescente estas linhas ao `docker/php/Dockerfile` do Capítulo 2, antes da linha do Composer:

```dockerfile
# PCOV: mede a cobertura de código dos testes (Capítulo 16)
RUN pecl install pcov && docker-php-ext-enable pcov
```

[REVISAR: conferir a construção da imagem php:8.6-fpm com o PCOV no ambiente do autor.]

Depois, reconstrua o contêiner com `docker compose build php` e `docker compose up -d`, e confira com `docker compose exec php php -m | grep pcov`.

Com o PCOV instalado, a opção `--coverage-text` mostra o resumo no terminal, e `--coverage-html` gera um site com os detalhes. O projeto deste capítulo tem um script para isso, `composer test:cobertura`. Este é o resultado no blog:

```text
$ composer test:cobertura
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0 with PCOV 1.0.12
Configuration: /var/www/html/cap16/projeto/blog/phpunit.xml.dist

........................................                          40 / 40 (100%)

Time: 00:00.562, Memory: 28.00 MB

OK (40 tests, 76 assertions)

Code Coverage Report:
  2026-12-20 17:36:06

 Summary:
  Classes:   28.12% (9/32)
  Methods:   35.00% (28/80)
  Lines:     42.10% (112/266)

Blog\Dominio\Post
  Methods:  57.14% ( 4/ 7)   Lines:  80.76% ( 21/ 26)
Blog\Dominio\PostStatus
  Methods:  33.33% ( 1/ 3)   Lines:  27.27% (  3/ 11)
Blog\Formularios\NovoComentario
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  8/  8)
Blog\Notificacoes\NotificadorComLog
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  6/  6)
Blog\Notificacoes\NotificadorMultiplo
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  5/  5)
Blog\Servicos\AvisoDeComentario
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% ( 11/ 11)
Blog\Servicos\PublicacaoDePosts
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  3/  3)
Blog\Validacao\DadosInvalidos
  Methods:  60.00% ( 3/ 5)   Lines:  71.42% (  5/  7)
Blog\Validacao\Regras\Email
  Methods: 100.00% ( 1/ 1)   Lines: 100.00% (  3/  3)
Blog\Validacao\Regras\Obrigatorio
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  2/  2)
Blog\Validacao\Regras\Padrao
  Methods:  50.00% ( 1/ 2)   Lines:  33.33% (  1/  3)
Blog\Validacao\Regras\TamanhoMaximo
  Methods: 100.00% ( 2/ 2)   Lines: 100.00% (  6/  6)
Blog\Validacao\Regras\TamanhoMinimo
  Methods:  50.00% ( 1/ 2)   Lines:  60.00% (  3/  5)
Blog\Validacao\Regras\Url
  Methods: 100.00% ( 1/ 1)   Lines: 100.00% (  3/  3)
Blog\Validacao\Regras\ValorDeEnum
  Methods:  50.00% ( 1/ 2)   Lines:  66.66% (  4/  6)
Blog\Validacao\Validador
  Methods:  50.00% ( 1/ 2)   Lines:  90.32% ( 28/ 31)
```

O resumo diz que 42% das linhas do blog rodaram durante os testes. O relatório HTML, na pasta `storage/cobertura`, mostra o mesmo por pasta (Figura 16.9) e, em cada arquivo, pinta as linhas executadas de azul e as esquecidas de vermelho (Figura 16.10).

![Figura 16.9 – O resumo do relatório de cobertura do blog](../figuras/cap16/cobertura-resumo.png)

*Fonte: elaborada pelo autor (2026).*

![Figura 16.10 – As linhas que os testes não executaram aparecem em vermelho](../figuras/cap16/cobertura-post.png)

*Fonte: elaborada pelo autor (2026).*

O relatório da classe `Post` revela três lacunas: ninguém testou voltar para rascunho um post que já é rascunho, tentar uma transição de status proibida, nem atribuir o id duas vezes. A coluna **CRAP** combina a complexidade de cada método com a falta de cobertura: quanto maior o número, mais arriscado é mexer naquele método sem testes.

> **Cuidado:** cobertura alta não é sinônimo de testes bons. Um teste sem nenhuma asserção que apenas chama todos os métodos daria 100% de cobertura e não conferiria nada. Use o relatório como um **mapa** das partes esquecidas, e não como uma meta a ser batida a qualquer custo. Um número razoável para começar é cobrir bem as regras de negócio (as pastas `Dominio`, `Validacao` e `Servicos`) e deixar a infraestrutura para os testes de integração.

Repare também que o resumo do blog não lista as classes de `Infra` nem a maior parte de `Notificacoes`: elas ainda não têm testes. Alguns construtores, como os das regras de validação, aparecem como não cobertos mesmo sendo usados, porque são chamados dentro dos provedores de dados, que rodam antes de a medição começar.

## 16.14 Projeto prático: os testes do blog e do pacote de utilitários

Chegou a hora de dar ao projeto do Capítulo 15 uma bateria de testes. O projeto deste capítulo é uma cópia do anterior, nas pastas `projeto/utilitarios` e `projeto/blog`, com as pastas `tests` novas e os ajustes que os próprios testes pediram.

### Os testes do pacote `livro-php/utilitarios`

Um pacote reutilizável é o primeiro candidato a testes: ele será usado em vários projetos, e um defeito nele se espalha por todos. O `composer.json` ganhou o PHPUnit, o autoload dos testes e dois scripts:

```json
{
    "name": "livro-php/utilitarios",
    "description": "Funções de texto e formatação do livro PHP Moderno do Zero: slugs, resumos, tempo de leitura, datas e moeda em português.",
    "type": "library",
    "license": "MIT",
    "keywords": [
        "slug",
        "texto",
        "formatação",
        "pt-BR"
    ],
    "require": {
        "php": ">=8.4",
        "ext-intl": "*",
        "ext-mbstring": "*"
    },
    "require-dev": {
        "phpunit/phpunit": "^13.5"
    },
    "autoload": {
        "psr-4": {
            "LivroPhp\\Utilitarios\\": "src/"
        },
        "files": [
            "src/funcoes.php"
        ]
    },
    "autoload-dev": {
        "psr-4": {
            "LivroPhp\\Utilitarios\\Testes\\": "tests/"
        }
    },
    "scripts": {
        "test": "phpunit",
        "test:cobertura": [
            "@putenv XDEBUG_MODE=coverage",
            "phpunit --coverage-text --coverage-html cobertura"
        ]
    },
    "scripts-descriptions": {
        "test": "Roda os testes automatizados",
        "test:cobertura": "Roda os testes e mostra a cobertura de código (precisa de PCOV ou Xdebug)"
    },
    "config": {
        "sort-packages": true
    }
}
```

A configuração é mais rigorosa que a dos exemplos:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         cacheDirectory=".phpunit.cache"
         colors="true"
         requireCoverageMetadata="true"
         beStrictAboutCoverageMetadata="true"
         failOnRisky="true"
         failOnWarning="true"
         failOnDeprecation="true"
         failOnNotice="true">
    <testsuites>
        <testsuite name="utilitarios">
            <directory>tests</directory>
        </testsuite>
    </testsuites>

    <source>
        <include>
            <directory>src</directory>
        </include>
    </source>
</phpunit>
```

O atributo `requireCoverageMetadata` obriga cada classe de teste a dizer o que testa (com `#[CoversClass]`, `#[CoversFunction]` ou `#[CoversNothing]`), e `beStrictAboutCoverageMetadata` avisa quando um teste executa código de uma classe que ele não declarou, nem como alvo nem com `#[UsesClass]`. Com isso, a cobertura mostra o que foi conferido de propósito, e não o que rodou por acaso.

Os testes da classe `Texto` usam provedores de dados para os slugs e `#[TestWith]` para os resumos e o tempo de leitura:

```php
<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios\Testes;

use LivroPhp\Utilitarios\Texto;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Texto::class)]
final class TextoTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function slugs(): iterable
    {
        yield 'minúsculas e hífens' => ['PHP Moderno do Zero', 'php-moderno-do-zero'];
        yield 'acentos e cedilha' => ['Exceções no PHP', 'excecoes-no-php'];
        yield 'pontuação some' => ['Olá, Mundo do PHP!', 'ola-mundo-do-php'];
        yield 'símbolos viram um hífen só' => ['Docker & Composer: guia', 'docker-composer-guia'];
        yield 'nada nas pontas' => ['  ...PHP 8.6...  ', 'php-8-6'];
        yield 'letras de outros alfabetos' => ['Straße für Ελλάδα', 'strasse-fur-ellada'];
        yield 'vazio continua vazio' => ['', ''];
    }

    #[Test]
    #[DataProvider('slugs')]
    public function geraSlugs(string $titulo, string $esperado): void
    {
        $this->assertSame($esperado, Texto::slug($titulo));
    }

    #[Test]
    public function aceitaOutroSeparador(): void
    {
        $this->assertSame('php_moderno', Texto::slug('PHP Moderno', '_'));
    }

    #[Test]
    public function textoCurtoNaoEResumido(): void
    {
        $this->assertSame('Um texto curto.', Texto::resumir('Um texto curto.', 50));
    }

    #[Test]
    public function resumoNaoCortaPalavrasNoMeio(): void
    {
        $texto = 'O Composer instala pacotes e gera o autoload do projeto.';

        $this->assertSame('O Composer instala...', Texto::resumir($texto, 20));
    }

    #[Test]
    #[TestWith(['Testes, testes e mais testes', 'Testes...'], 'vírgula no corte')]
    #[TestWith(['Testes! Muitos testes', 'Testes...'], 'exclamação no corte')]
    public function resumoTiraAPontuacaoAntesDasReticencias(string $texto, string $esperado): void
    {
        $this->assertSame($esperado, Texto::resumir($texto, 10));
    }

    #[Test]
    public function resumoIgnoraTagsEEspacosRepetidos(): void
    {
        $this->assertSame('Olá mundo', Texto::resumir("<p>Olá   <b>mundo</b></p>\n", 50));
    }

    #[Test]
    public function resumoNaoGrudaParagrafos(): void
    {
        $this->assertSame('Primeiro. Segundo.', Texto::resumir('<p>Primeiro.</p><p>Segundo.</p>', 50));
    }

    #[Test]
    public function resumoNaoSeparaTagsDeTrecho(): void
    {
        $this->assertSame('Olá, mundo!', Texto::resumir('Olá, <strong>mundo</strong>!', 50));
    }

    #[Test]
    public function resumoAceitaOutroSufixo(): void
    {
        $this->assertSame('O Composer…', Texto::resumir('O Composer instala pacotes', 12, '…'));
    }

    #[Test]
    #[TestWith([0, 1], 'texto vazio conta como 1 minuto')]
    #[TestWith([200, 1])]
    #[TestWith([201, 2])]
    #[TestWith([1000, 5])]
    public function tempoDeLeituraArredondaParaCima(int $palavras, int $minutos): void
    {
        $texto = trim(str_repeat('palavra ', $palavras));

        $this->assertSame($minutos, Texto::tempoDeLeitura($texto));
    }

    #[Test]
    public function tempoDeLeituraContaPalavrasSeparadasSoPorTags(): void
    {
        $texto = str_repeat('<p>palavra</p>', 300); // 300 palavras, sem espaços entre os parágrafos

        $this->assertSame(2, Texto::tempoDeLeitura($texto));
    }
}
```

### O bug que os testes encontraram

Na primeira execução, dois testes falharam:

```text
$ composer test
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0
Configuration: /var/www/html/cap16/projeto/utilitarios/phpunit.xml.dist

....................F.....F                                       27 / 27 (100%)

Time: 00:00.036, Memory: 22.00 MB

There were 2 failures:

1) LivroPhp\Utilitarios\Testes\TextoTest::resumoNaoGrudaParagrafos
Failed asserting that two strings are identical.
--- Expected
+++ Actual
@@ @@
-'Primeiro. Segundo.'
+'Primeiro.Segundo.'

/var/www/html/cap16/projeto/utilitarios/tests/TextoTest.php:75

2) LivroPhp\Utilitarios\Testes\TextoTest::tempoDeLeituraContaPalavrasSeparadasSoPorTags
Failed asserting that 1 is identical to 2.

/var/www/html/cap16/projeto/utilitarios/tests/TextoTest.php:107

FAILURES!
Tests: 27, Assertions: 32, Failures: 2.
```

O resumo de `<p>Primeiro.</p><p>Segundo.</p>` saiu `Primeiro.Segundo.`, com as palavras grudadas. O motivo: `strip_tags()` remove as tags sem colocar nada no lugar, e dois parágrafos seguidos viram uma palavra só. O mesmo defeito fazia o tempo de leitura contar errado. Ele existia desde o Capítulo 6 e passou despercebido porque os exemplos do livro sempre tinham espaços ou quebras de linha entre os parágrafos. O conteúdo de um editor de textos de verdade, porém, costuma vir assim, sem espaço nenhum.

A primeira correção foi colocar um espaço antes de toda tag. Os testes passaram, mas, ao pensar em outros casos, surgiu um novo teste: `Olá, <strong>mundo</strong>!` viraria `Olá, mundo !`, com um espaço antes da exclamação. O teste `resumoNaoSeparaTagsDeTrecho` registrou o comportamento certo, e a correção final só separa as tags de bloco:

```php
    /**
     * Tira as tags HTML e junta os espaços repetidos em um só.
     * Tags de bloco (parágrafo, título, item de lista...) ganham um espaço antes:
     * assim "<p>Um</p><p>Dois</p>" vira "Um Dois", e não "UmDois".
     * Tags de trecho (<strong>, <a>...) não: "<b>PHP</b>!" continua "PHP!".
     * (Bug encontrado pelos testes do Capítulo 16 e corrigido na versão 1.0.1.)
     */
    private static function textoPuro(string $html): string
    {
        $comEspacos = preg_replace('#<(/?(?:p|div|br|hr|li|ul|ol|h[1-6]|blockquote|pre|tr|td|th|section|article)\b)#i', ' <$1', $html);

        return trim(preg_replace('/\s+/u', ' ', strip_tags($comEspacos)));
    }
```

Esse é o ciclo que os testes trazem para o dia a dia: o defeito vira um teste que falha, a correção faz o teste passar, e o teste fica no projeto para o defeito nunca mais voltar. Como a correção não muda a forma de usar o pacote, a nova versão é a **1.0.1**, um *patch* do versionamento semântico (Capítulo 15):

```markdown
# Changelog

## 1.0.1 - 2026-12-20

### Corrigido

- `Texto::resumir()` e `Texto::tempoDeLeitura()` juntavam as palavras de parágrafos seguidos (`<p>Um</p><p>Dois</p>` virava `UmDois`). Encontrado pelos testes automatizados.

### Adicionado

- Testes automatizados com PHPUnit (`composer test`).

## 1.0.0 - 2026-12-20

- Primeira versão como pacote Composer.
- Classes `Texto` (slug, resumo, tempo de leitura) e `Formatador` (datas e moeda, com idioma e moeda configuráveis).
- Funções do Capítulo 6 (`gerarSlug()`, `resumirTexto()`, `tempoDeLeitura()`, `formatarData()`, `formatarMoeda()`) no namespace `LivroPhp\Utilitarios`.
```

O `composer.json` do blog passou a declarar a versão 1.0.1 no repositório `path`.

### Um espaço que não é espaço

Os testes do `Formatador` guardaram outra surpresa:

```php
<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios\Testes;

use DateTimeImmutable;
use DateTimeZone;
use LivroPhp\Utilitarios\Formatador;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(Formatador::class)]
final class FormatadorTest extends TestCase
{
    #[Test]
    public function formataDatasPorExtensoEmPortugues(): void
    {
        $data = new DateTimeImmutable('2026-12-05 10:00', new DateTimeZone('America/Sao_Paulo'));

        $this->assertSame('5 de dezembro de 2026', new Formatador()->data($data));
    }

    #[Test]
    public function usaOFusoHorarioDaPropriaData(): void
    {
        // 01h de 1º de janeiro em UTC ainda é 31 de dezembro em São Paulo
        $utc = new DateTimeImmutable('2027-01-01 01:00', new DateTimeZone('UTC'));
        $saoPaulo = $utc->setTimezone(new DateTimeZone('America/Sao_Paulo'));

        $this->assertSame('01/01/2027', new Formatador()->data($utc, 'dd/MM/y'));
        $this->assertSame('31/12/2026', new Formatador()->data($saoPaulo, 'dd/MM/y'));
    }

    #[Test]
    public function formataReais(): void
    {
        // O ICU separa "R$" do número com um espaço que não quebra linha (U+00A0), não com um espaço comum
        $this->assertSame("R$\u{A0}1.234,50", new Formatador()->moeda(1234.5));
    }

    #[Test]
    #[TestWith(['en_US', 'USD', '$1,234.50'])]
    #[TestWith(['pt_BR', 'USD', "US$\u{A0}1.234,50"])]
    #[TestWith(['de_DE', 'EUR', "1.234,50\u{A0}€"])]
    public function aceitaOutrosIdiomasEMoedas(string $idioma, string $moeda, string $esperado): void
    {
        $this->assertSame($esperado, new Formatador($idioma, $moeda)->moeda(1234.5));
    }
}
```

> **Cuidado:** o teste `assertSame('R$ 1.234,50', ...)`, digitado com um espaço comum, falha com a mensagem confusa `Failed asserting that two strings are identical`, e o *diff* mostra dois textos que parecem iguais. A biblioteca ICU, usada pela extensão `intl`, separa o símbolo da moeda do número com um **espaço que não quebra linha** (U+00A0), para que `R$` e o valor nunca fiquem em linhas diferentes. No PHP, esse caractere é escrito como `"\u{A0}"` dentro de aspas duplas. Quando dois textos "iguais" não passam no `assertSame()`, desconfie de caracteres invisíveis e compare com `bin2hex()`.

Com o PCOV instalado, `composer test:cobertura` mostra 100% das linhas do pacote cobertas pelos 28 testes.

### Os testes do blog

No blog, a configuração separa duas suítes, `unidade` e `integracao`, e liga a ordem aleatória:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         cacheDirectory=".phpunit.cache"
         colors="true"
         executionOrder="random"
         requireCoverageMetadata="true"
         beStrictAboutCoverageMetadata="true"
         beStrictAboutOutputDuringTests="true"
         failOnRisky="true"
         failOnWarning="true"
         failOnDeprecation="true"
         failOnNotice="true">
    <testsuites>
        <testsuite name="unidade">
            <directory>tests/Unidade</directory>
        </testsuite>
        <testsuite name="integracao">
            <directory>tests/Integracao</directory>
        </testsuite>
    </testsuites>

    <source>
        <include>
            <directory>src</directory>
        </include>
        <exclude>
            <directory>src/Web</directory>
        </exclude>
    </source>

    <php>
        <ini name="date.timezone" value="America/Sao_Paulo"/>
    </php>
</phpunit>
```

Os scripts do `composer.json` dão nomes fáceis para cada uso:

```json
"test": "phpunit --testsuite unidade",
"test:integracao": "phpunit --testsuite integracao",
"test:cobertura": [
    "@putenv XDEBUG_MODE=coverage",
    "phpunit --testsuite unidade --coverage-text --coverage-html storage/cobertura"
]
```

O `@putenv XDEBUG_MODE=coverage` só faz diferença para quem usa o Xdebug em vez do PCOV: ele liga o modo de cobertura do Xdebug apenas durante esse comando. A Figura 16.11 resume o que cada classe de teste confere.

![Figura 16.11 – As classes de teste do blog](../figuras/cap16/testes-do-blog.png)

*Fonte: elaborada pelo autor (2026).*

Os testes do `Post` conferem as regras do Capítulo 12, como o slug que acompanha o título só enquanto o post é rascunho:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Dominio;

use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ValueError;

#[CoversClass(Post::class)]
#[CoversClass(PostStatus::class)]
final class PostTest extends TestCase
{
    private function novoPost(string $titulo = 'Testes com PHPUnit'): Post
    {
        return new Post($titulo, 'Um texto qualquer sobre testes automatizados.', autorId: 1);
    }

    #[Test]
    #[TestDox('Um post novo nasce como rascunho e com o slug gerado do título')]
    public function nasceComoRascunho(): void
    {
        $post = $this->novoPost();

        $this->assertSame(PostStatus::Rascunho, $post->status);
        $this->assertSame('testes-com-phpunit', $post->slug);
        $this->assertNull($post->publicadoEm);
        $this->assertFalse($post->estaPublicado);
    }

    #[Test]
    #[TestDox('Recusa título inválido')]
    #[TestWith([''], 'vazio')]
    #[TestWith(['    '], 'só espaços')]
    #[TestWith(['muito longo'], 'mais de 200 caracteres')]
    public function recusaTituloInvalido(string $titulo): void
    {
        $titulo = $titulo === 'muito longo' ? str_repeat('a', 201) : $titulo;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('de 1 a 200 caracteres');

        $this->novoPost($titulo);
    }

    #[Test]
    #[TestDox('Publicar grava a data e publicar de novo não muda a data original')]
    public function publicarGuardaAPrimeiraData(): void
    {
        $post = $this->novoPost();
        $primeira = new DateTimeImmutable('2026-12-20 09:00');

        $post->publicar($primeira);
        $post->publicar(new DateTimeImmutable('2026-12-21 10:00'));

        $this->assertTrue($post->estaPublicado);
        $this->assertSame($primeira, $post->publicadoEm);
    }

    #[Test]
    #[TestDox('Enquanto é rascunho, editar o título muda o slug')]
    public function editarRascunhoMudaOSlug(): void
    {
        $post = $this->novoPost();

        $post->editar('Testes de unidade', 'Outro conteúdo.');

        $this->assertSame('testes-de-unidade', $post->slug);
    }

    #[Test]
    #[TestDox('Depois de publicado, o slug não muda, para não quebrar links')]
    public function editarPublicadoMantemOSlug(): void
    {
        $post = $this->novoPost();
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $post->editar('Testes de unidade', 'Outro conteúdo.');

        $this->assertSame('Testes de unidade', $post->titulo);
        $this->assertSame('testes-com-phpunit', $post->slug);
    }

    #[Test]
    #[TestDox('Voltar para rascunho apaga a data de publicação')]
    public function voltarParaRascunho(): void
    {
        $post = $this->novoPost();
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $post->voltarParaRascunho();

        $this->assertSame(PostStatus::Rascunho, $post->status);
        $this->assertNull($post->publicadoEm);
    }

    #[Test]
    #[TestDox('Resumo e tempo de leitura são calculados a partir do conteúdo')]
    public function propriedadesVirtuais(): void
    {
        $post = new Post('Longo', str_repeat('palavra ', 450), autorId: 1);

        $this->assertSame(3, $post->minutosDeLeitura);
        $this->assertLessThanOrEqual(123, mb_strlen($post->resumo)); // 120 + "..."
        $this->assertStringEndsWith('...', $post->resumo);
    }

    #[Test]
    #[TestDox('Reconstitui um post a partir de uma linha do banco')]
    public function reconstituir(): void
    {
        $post = Post::reconstituir([
            'id' => 7, 'titulo' => 'Do banco', 'conteudo' => 'Texto.', 'autor_id' => 1,
            'slug' => 'do-banco', 'status' => 'publicado', 'publicado_em' => '2026-12-01 08:00:00-03',
        ]);

        $this->assertSame(7, $post->id);
        $this->assertTrue($post->estaPublicado);
        $this->assertSame('2026-12-01', $post->publicadoEm->format('Y-m-d'));
    }

    #[Test]
    #[TestDox('Um status desconhecido no banco gera ValueError')]
    public function statusDesconhecido(): void
    {
        $this->expectException(ValueError::class);

        Post::reconstituir([
            'id' => 7, 'titulo' => 'Do banco', 'conteudo' => 'Texto.', 'autor_id' => 1,
            'slug' => 'do-banco', 'status' => 'arquivado', 'publicado_em' => null,
        ]);
    }
}
```

Com `--testdox`, os nomes dados pelo atributo `#[TestDox]` viram uma especificação legível da classe (Figura 16.12):

![Figura 16.12 – Os testes do Post como especificação](../figuras/cap16/terminal-testdox.png)

*Fonte: elaborada pelo autor (2026).*

O validador do Capítulo 14 ganhou dois arquivos de teste. Um deles confere a mensagem de cada regra com um provedor de quinze casos; o outro confere o validador inteiro, inclusive com uma classe anônima cheia de atributos, o que prova que ele funciona com qualquer objeto:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Validacao;

use Blog\Formularios\NovoComentario;
use Blog\Validacao\DadosInvalidos;
use Blog\Validacao\Regras\Email;
use Blog\Validacao\Regras\Obrigatorio;
use Blog\Validacao\Regras\TamanhoMaximo;
use Blog\Validacao\Regras\TamanhoMinimo;
use Blog\Validacao\Regras\Url;
use Blog\Validacao\Rotulo;
use Blog\Validacao\Validador;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Validador::class)]
#[CoversClass(DadosInvalidos::class)]
#[UsesClass(NovoComentario::class)]
#[UsesClass(Obrigatorio::class)]
#[UsesClass(Email::class)]
#[UsesClass(TamanhoMaximo::class)]
#[UsesClass(TamanhoMinimo::class)]
#[UsesClass(Url::class)]
#[UsesClass(Rotulo::class)]
final class ValidadorTest extends TestCase
{
    private Validador $validador;

    protected function setUp(): void
    {
        $this->validador = new Validador();
    }

    private function comentario(array $alteracoes = []): NovoComentario
    {
        return new NovoComentario(...[
            'autor' => 'Ana',
            'email' => 'ana@exemplo.com',
            'site' => '',
            'texto' => 'Ótimo capítulo!',
            ...$alteracoes,
        ]);
    }

    #[Test]
    #[TestDox('Um comentário correto passa sem erros')]
    public function comentarioValido(): void
    {
        $this->validador->validar($this->comentario());

        $this->addToAssertionCount(1); // chegar aqui sem exceção já é o resultado esperado
    }

    #[Test]
    #[TestDox('Campo opcional vazio não é validado pelas outras regras')]
    public function campoOpcionalVazio(): void
    {
        $this->validador->validar($this->comentario(['site' => '']));

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[TestDox('Junta os erros de todos os campos, com o rótulo de cada um')]
    public function juntaTodosOsErros(): void
    {
        try {
            $this->validador->validar($this->comentario(['autor' => '', 'email' => 'ana', 'texto' => 'Oi']));
            $this->fail('Deveria ter lançado DadosInvalidos.');
        } catch (DadosInvalidos $erros) {
            $this->assertSame(['autor', 'email', 'texto'], array_keys($erros->erros));
            $this->assertSame('Preencha o campo Nome.', $erros->primeiroErro('autor'));
            $this->assertSame('E-mail precisa ser um e-mail válido.', $erros->primeiroErro('email'));
            $this->assertStringContainsString('Comentário', $erros->primeiroErro('texto'));
            $this->assertCount(3, $erros);
            $this->assertFalse($erros->temErro('site'));
        }
    }

    #[Test]
    #[TestDox('Um campo pode ter mais de um erro')]
    public function maisDeUmErroNoMesmoCampo(): void
    {
        $email = str_repeat('a', 200) . '@@exemplo';

        try {
            $this->validador->validar($this->comentario(['email' => $email]));
            $this->fail('Deveria ter lançado DadosInvalidos.');
        } catch (DadosInvalidos $erros) {
            $this->assertCount(2, $erros->erros['email']);
        }
    }

    #[Test]
    #[TestDox('Funciona com qualquer classe, até uma classe anônima')]
    public function classeAnonima(): void
    {
        $dados = new class ('') {
            public function __construct(
                #[Rotulo('Apelido')]
                #[Obrigatorio]
                public string $apelido,
            ) {
            }
        };

        $this->expectException(DadosInvalidos::class);
        $this->expectExceptionMessageIsOrContains('apelido');

        $this->validador->validar($dados);
    }
}
```

Nos testes que só conferem que nenhuma exceção foi lançada, `addToAssertionCount(1)` conta a passagem como uma asserção. Sem ele, o PHPUnit marcaria o teste como arriscado, por não conferir nada.

Para os serviços, o `LoggerEmMemoria` do blog guarda também o contexto de cada registro e oferece o método `mensagens()`:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Dubles;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Logger PSR-3 que guarda cada registro em uma lista, para os testes conferirem.
 * Promessa do Capítulo 15: com PSR-3, trocar o Monolog por ele não muda nada no código do blog.
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<array{nivel: string, mensagem: string, contexto: array<string, mixed>}> */
    public private(set) array $registros = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->registros[] = [
            'nivel' => (string) $level,
            'mensagem' => strtr((string) $message, $substituicoes),
            'contexto' => $context,
        ];
    }

    /**
     * @return list<string> só as mensagens, no formato "nivel: texto"
     */
    public function mensagens(): array
    {
        return array_map(fn (array $r): string => "{$r['nivel']}: {$r['mensagem']}", $this->registros);
    }
}
```

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Servicos;

use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use Blog\Infra\RelogioFixo;
use Blog\Servicos\PublicacaoDePosts;
use Blog\Testes\Dubles\LoggerEmMemoria;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PublicacaoDePosts::class)]
#[UsesClass(Post::class)]
#[UsesClass(PostStatus::class)]
#[UsesClass(RelogioFixo::class)]
final class PublicacaoDePostsTest extends TestCase
{
    #[Test]
    #[TestDox('Publica com a hora do relógio e registra no log')]
    public function publicaComAHoraDoRelogio(): void
    {
        $relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00'));
        $log = new LoggerEmMemoria();
        $post = new Post('Testes com PHPUnit', 'Conteúdo.', autorId: 1);

        new PublicacaoDePosts($relogio, $log)->publicar($post);

        $this->assertEquals(new DateTimeImmutable('2026-12-20 09:00'), $post->publicadoEm);
        $this->assertSame(['info: Post publicado: Testes com PHPUnit'], $log->mensagens());
    }

    #[Test]
    #[TestDox('Dois posts publicados com intervalo ficam com horas diferentes')]
    public function relogioAvancando(): void
    {
        $relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00'));
        $publicacao = new PublicacaoDePosts($relogio, new LoggerEmMemoria());
        $primeiro = new Post('Primeiro', 'Conteúdo.', autorId: 1);
        $segundo = new Post('Segundo', 'Conteúdo.', autorId: 1);

        $publicacao->publicar($primeiro);
        $relogio->avancar('+90 minutes');
        $publicacao->publicar($segundo);

        $this->assertSame('09:00', $primeiro->publicadoEm->format('H:i'));
        $this->assertSame('10:30', $segundo->publicadoEm->format('H:i'));
    }
}
```

O teste do aviso de comentários usa um mock com a restrição `callback()`. A função recebe a `Notificacao` que o serviço montou e confere cada campo com asserções comuns; se alguma falhar, a mensagem diz exatamente qual campo veio errado:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Servicos;

use Blog\Dominio\Comentario;
use Blog\Dominio\Post;
use Blog\Dominio\PostStatus;
use Blog\Dominio\Usuario;
use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use Blog\Servicos\AvisoDeComentario;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AvisoDeComentario::class)]
#[UsesClass(Comentario::class)]
#[UsesClass(Notificacao::class)]
#[UsesClass(Post::class)]
#[UsesClass(PostStatus::class)]
#[UsesClass(Usuario::class)]
final class AvisoDeComentarioTest extends TestCase
{
    private Usuario $autor;
    private Comentario $comentario;

    protected function setUp(): void
    {
        $this->autor = Usuario::cadastrar('Paulo', 'paulo@exemplo.com', 'uma senha bem comprida');
        $this->comentario = new Comentario(
            postId: 1,
            autor: 'Ana',
            texto: 'Adorei o capítulo sobre testes!',
            recebidoEm: new DateTimeImmutable('2026-12-20 14:32'),
        );
    }

    #[Test]
    #[TestDox('Avisa o autor de um post publicado, com o link para os comentários')]
    public function avisaOAutor(): void
    {
        $post = new Post('Testes com PHPUnit', 'Conteúdo.', autorId: 1);
        $post->publicar(new DateTimeImmutable('2026-12-20 09:00'));

        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->once())
            ->method('enviar')
            ->with($this->callback(function (Notificacao $notificacao): bool {
                // O callback confere a notificação por dentro; cada assert explica o que falhou
                $this->assertSame('paulo@exemplo.com', $notificacao->destinatario);
                $this->assertSame('Novo comentário em "Testes com PHPUnit"', $notificacao->assunto);
                $this->assertSame('Ana escreveu: Adorei o capítulo sobre testes!', $notificacao->mensagem);
                $this->assertSame('https://blog.exemplo/testes-com-phpunit#comentarios', $notificacao->link);

                return true;
            }));

        $aviso = new AvisoDeComentario($notificador, 'https://blog.exemplo');

        $this->assertTrue($aviso->avisar($post, $this->autor, $this->comentario));
    }

    #[Test]
    #[TestDox('Não avisa nada quando o post ainda é rascunho')]
    public function rascunhoNaoAvisa(): void
    {
        $rascunho = new Post('Ainda não saiu', 'Conteúdo.', autorId: 1);

        $notificador = $this->createMock(Notificador::class);
        $notificador->expects($this->never())->method('enviar');

        $aviso = new AvisoDeComentario($notificador, 'https://blog.exemplo');

        $this->assertFalse($aviso->avisar($rascunho, $this->autor, $this->comentario));
    }
}
```

O composite e o decorador de notificações do Capítulo 13 são testados com um fake que sempre falha e com mocks que conferem a entrega:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Unidade\Notificacoes;

use Blog\Notificacoes\Notificacao;
use Blog\Notificacoes\Notificador;
use Blog\Notificacoes\NotificadorComLog;
use Blog\Notificacoes\NotificadorMultiplo;
use Blog\Testes\Dubles\LoggerEmMemoria;
use Blog\Testes\Dubles\NotificadorQueFalha;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NotificadorMultiplo::class)]
#[CoversClass(NotificadorComLog::class)]
#[UsesClass(Notificacao::class)]
final class NotificadorMultiploTest extends TestCase
{
    private function notificacao(): Notificacao
    {
        return new Notificacao(
            destinatario: 'paulo@exemplo.com',
            assunto: 'Novo comentário',
            mensagem: 'Ana escreveu: Oi',
            link: 'https://blog.exemplo/post#comentarios',
            criadaEm: new DateTimeImmutable('2026-12-20 14:32'),
        );
    }

    #[Test]
    #[TestDox('Entrega para todos os canais, mesmo quando um deles falha')]
    public function umCanalQueFalhaNaoAtrapalhaOsOutros(): void
    {
        $notificacao = $this->notificacao();

        $depoisDaFalha = $this->createMock(Notificador::class);
        $depoisDaFalha->expects($this->once())->method('enviar')->with($notificacao);

        $multiplo = new NotificadorMultiplo(new NotificadorQueFalha(), $depoisDaFalha);
        $multiplo->enviar($notificacao);

        $this->assertSame([NotificadorQueFalha::class . ': servidor fora do ar'], $multiplo->falhas);
    }

    #[Test]
    #[TestDox('O decorador com log registra cada envio e repassa a notificação')]
    public function decoradorComLog(): void
    {
        $notificacao = $this->notificacao();
        $log = new LoggerEmMemoria();

        $canal = $this->createMock(Notificador::class);
        $canal->expects($this->once())->method('enviar')->with($notificacao);

        new NotificadorComLog($canal, $log)->enviar($notificacao);

        $this->assertSame(['info: Notificação enviada para paulo@exemplo.com: Novo comentário'], $log->mensagens());
    }
}
```

Os 40 testes de unidade rodam em menos de um segundo:

```text
$ composer test
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0
Configuration: /var/www/html/cap16/projeto/blog/phpunit.xml.dist
Random Seed:   1797799322

........................................                          40 / 40 (100%)

Time: 00:00.519, Memory: 22.00 MB

OK (40 tests, 76 assertions)
```

> **Cuidado:** dois tropeços apareceram ao escrever esses testes. Primeiro, o provedor de dados do teste de integração se chamava `status()`, e o PHPUnit parou com `Cannot override final method PHPUnit\Framework\TestCase::status()`: a classe `TestCase` já tem métodos com nomes comuns, e o seu teste herda todos. Use nomes mais específicos, como `statusDoEnum()`. Segundo, listar em `#[UsesClass]` uma classe que está em `vendor`, como `LivroPhp\Utilitarios\Texto`, gera o aviso `is not a valid target for code coverage`: só as classes da pasta `<source>` do `phpunit.xml` podem ser alvos.

### O teste de integração do blog

O último teste confere se o banco do Capítulo 9 e o código PHP concordam: cada caso do enum `PostStatus` deve ser aceito pela restrição `CHECK` da coluna `status`, o slug precisa ser único, e um post publicado precisa de data:

```php
<?php

declare(strict_types=1);

namespace Blog\Testes\Integracao;

use Blog\Dominio\PostStatus;
use Blog\Infra\Conexao;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Confere se o banco do Capítulo 9 e o código PHP concordam entre si.
 * Precisa do PostgreSQL do docker compose: composer test:integracao
 */
#[CoversClass(Conexao::class)]
final class EsquemaDoBlogTest extends TestCase
{
    private ?PDO $pdo = null;
    private int $autorId;

    protected function setUp(): void
    {
        try {
            $this->pdo = Conexao::abrir();
        } catch (RuntimeException $erro) { // PDOException também é uma RuntimeException
            $this->markTestSkipped('PostgreSQL indisponível: ' . $erro->getMessage());
        }

        $this->pdo->beginTransaction();

        $this->autorId = (int) $this->pdo->query(
            "INSERT INTO usuarios (nome, email, senha_hash) VALUES ('Teste', 'teste@exemplo.com', 'x') RETURNING id",
        )->fetchColumn();
    }

    protected function tearDown(): void
    {
        $this->pdo?->rollBack(); // nada do que o teste gravou fica no banco
    }

    private function inserirPost(string $slug, string $status = 'rascunho', ?string $publicadoEm = null): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT INTO posts (autor_id, titulo, slug, conteudo, status, publicado_em) VALUES (?, ?, ?, ?, ?, ?)',
        );
        $consulta->execute([$this->autorId, 'Título', $slug, 'Conteúdo', $status, $publicadoEm]);
    }

    /**
     * @return iterable<string, array{PostStatus}>
     */
    public static function statusDoEnum(): iterable
    {
        foreach (PostStatus::cases() as $status) {
            yield $status->name => [$status];
        }
    }

    #[Test]
    #[DataProvider('statusDoEnum')]
    #[TestDox('O banco aceita o status $status do enum PostStatus')]
    public function oBancoAceitaCadaStatusDoEnum(PostStatus $status): void
    {
        $this->inserirPost('post-' . $status->value, $status->value, '2026-12-20 09:00:00-03');

        $gravado = $this->pdo->query("SELECT status FROM posts WHERE slug = 'post-{$status->value}'")->fetchColumn();

        $this->assertSame($status, PostStatus::from($gravado));
    }

    #[Test]
    #[TestDox('O banco recusa dois posts com o mesmo slug')]
    public function slugUnico(): void
    {
        $this->inserirPost('mesmo-slug');

        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23505'); // unique_violation

        $this->inserirPost('mesmo-slug');
    }

    #[Test]
    #[TestDox('O banco recusa post publicado sem data de publicação')]
    public function publicadoPrecisaDeData(): void
    {
        $this->expectException(PDOException::class);
        $this->expectExceptionCode('23514'); // check_violation

        $this->inserirPost('sem-data', 'publicado', null);
    }
}
```

Os códigos esperados nas exceções são os *SQLSTATE* do PostgreSQL: `23505` para valor repetido em uma coluna única e `23514` para uma restrição `CHECK` não atendida (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026). Repare também no provedor que gera um caso para cada `PostStatus::cases()`. Se alguém criar um status novo no enum e esquecer de atualizar o banco, este teste falha.

Na primeira vez em que rodou sem o arquivo `.env`, esse teste revelou outro problema. A classe `Conexao` passava o resultado de `getenv()` direto para o `new PDO()`, e uma variável ausente virava `false`. Com `strict_types`, o resultado era um erro pouco útil: `PDO::__construct(): Argument #2 ($username) must be of type ?string, false given`. A `Conexao` agora confere cada variável e explica o que fazer:

```php
<?php

declare(strict_types=1);

namespace Blog\Infra;

use PDO;
use RuntimeException;

final class Conexao
{
    /**
     * Abre uma conexão com o PostgreSQL usando as variáveis de ambiente do .env (Capítulo 10).
     *
     * @throws RuntimeException se faltar alguma variável (PDOException, que também é
     *                          uma RuntimeException, se o banco recusar a conexão)
     */
    public static function abrir(): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST') ?: 'db',
            getenv('DB_PORT') ?: '5432',
            self::variavel('POSTGRES_DB'),
        );

        return new PDO($dsn, self::variavel('POSTGRES_USER'), self::variavel('POSTGRES_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /**
     * Antes do Capítulo 16, uma variável ausente virava um TypeError confuso no new PDO().
     * O teste de integração mostrou o problema; agora a mensagem diz o que fazer.
     */
    private static function variavel(string $nome): string
    {
        $valor = getenv($nome);

        if ($valor === false || $valor === '') {
            throw new RuntimeException("A variável de ambiente $nome não está definida. Confira o arquivo .env.");
        }

        return $valor;
    }
}
```

Como a `PDOException` também é uma `RuntimeException`, o `setUp()` do teste pega as duas situações (variável ausente e banco fora do ar) com um único `catch` e pula os testes com uma mensagem clara. Com o banco no ar:

```text
$ composer test:integracao -- --testdox
PHPUnit 13.5.4 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.6.0
Configuration: /var/www/html/cap16/projeto/blog/phpunit.xml.dist
Random Seed:   1797799324

....                                                                4 / 4 (100%)

Time: 00:00.071, Memory: 22.00 MB

Esquema Do Blog (Blog\Testes\Integracao\EsquemaDoBlog)
 ✔ O banco aceita o status rascunho do enum PostStatus
 ✔ O banco aceita o status publicado do enum PostStatus
 ✔ O banco recusa dois posts com o mesmo slug
 ✔ O banco recusa post publicado sem data de publicação

OK (4 tests, 6 assertions)
```

O `--` separa as opções do Composer das opções repassadas ao PHPUnit. E, depois dos testes, o banco continua exatamente como estava, graças ao `ROLLBACK`.

> **Boa prática:** rode `composer test` antes de cada commit. Ele leva menos de um segundo e pega a maioria dos problemas. Os testes de integração, mais lentos, podem rodar antes de enviar o código ao GitHub. No Capítulo 20, os testes vão ganhar a companhia das ferramentas de análise e de estilo de código.

## Resumo

- Testes automatizados conferem o código em milissegundos, quantas vezes for preciso, e dão segurança para mudar. A pirâmide de testes recomenda muitos testes de unidade, menos testes de integração e poucos de ponta a ponta.
- O PHPUnit 13.5 é instalado em `require-dev` e configurado no `phpunit.xml`. Cada classe de teste estende `TestCase`, e cada caso é um método com `#[Test]`, organizado em Preparar, Agir e Conferir.
- Prefira `assertSame()` a `assertEquals()`. Veja cada teste novo falhar antes de confiar nele.
- Provedores de dados (`#[DataProvider]`, `#[TestWith]` e `#[DataProviderClosure]`, que usa as closures em expressões constantes do PHP 8.5) rodam o mesmo teste com muitos casos.
- `expectException()` e `expectExceptionMessageIsOrContains()` conferem exceções; `setUp()` e `tearDown()` preparam e limpam o cenário de cada teste, que deve ser independente dos outros.
- Dublês de teste isolam a classe testada: stubs dão respostas prontas, mocks conferem chamadas e fakes são versões simples de verdade, como o `RelogioFixo` e o `LoggerEmMemoria`.
- No TDD, o teste vem antes do código, em ciclos de vermelho, verde e refatorar.
- Testes de integração conversam com o banco dentro de uma transação desfeita no `tearDown()`.
- A cobertura de código, medida com PCOV ou Xdebug, é um mapa das partes sem testes, e não uma meta.
- O pacote de utilitários ganhou 28 testes, que encontraram um defeito antigo (corrigido na versão 1.0.1); o blog ganhou 40 testes de unidade e 4 de integração, rodados com `composer test` e `composer test:integracao`.

## Exercícios

1. Escreva os testes da entidade `Usuario` do blog: cadastro como autor com o e-mail em minúsculas, conferência de senha, dados inválidos (com `#[TestWith]`), troca de senha, promoção a administrador, id atribuído só uma vez e a garantia de que `print_r()` não mostra o hash da senha.
2. Teste todas as transições do enum `PostStatus`. Escreva a tabela de transições permitidas como uma constante e gere os casos do provedor a partir de `PostStatus::cases()`, para que um caso novo no enum crie testes novos automaticamente.
3. O que o `NotificadorComLog` deve fazer quando o canal original falha? Escreva um teste com um stub que lança `FalhaAoNotificar` e confira que a exceção chega a quem chamou e que nada é registrado como enviado.
4. Com TDD, crie a classe `LimitadorDeComentarios`, que permite no máximo três comentários por e-mail a cada dez minutos e informa quantos segundos faltam para liberar. Use o `RelogioFixo` para "esperar" sem esperar, e anote os ciclos de vermelho, verde e refatorar.
5. Escreva um teste de integração para as chaves estrangeiras do Capítulo 9: apagar um post deve apagar os comentários dele (`ON DELETE CASCADE`), e apagar um usuário que tem posts deve ser recusado (`ON DELETE RESTRICT`). Que código de erro o PostgreSQL devolve no segundo caso?

As respostas estão na pasta `codigo/cap16/respostas` do repositório.

## Referências

BECK, K. **Test-driven development**: by example. Boston: Addison-Wesley, 2003.

BERGMANN, S. **PHPUnit manual**: version 13.5. [*S. l.*], 2026a. Disponível em: https://docs.phpunit.de/en/13.5/. Acesso em: 20 dez. 2026.

BERGMANN, S. **Changes in PHPUnit 13.5**. [*S. l.*]: GitHub, 2026b. Disponível em: https://github.com/sebastianbergmann/phpunit/blob/13.5/ChangeLog-13.5.md. Acesso em: 20 dez. 2026.

BERGMANN, S. **Code coverage**. PHPUnit manual: version 13.5. [*S. l.*], 2026c. Disponível em: https://docs.phpunit.de/en/13.5/code-coverage.html. Acesso em: 20 dez. 2026.

FOWLER, M. **Mocks aren't stubs**. [*S. l.*], 2 jan. 2007. Disponível em: https://martinfowler.com/articles/mocksArentStubs.html. Acesso em: 20 dez. 2026.

FOWLER, M. **TestPyramid**. [*S. l.*], 1 maio 2012. Disponível em: https://martinfowler.com/bliki/TestPyramid.html. Acesso em: 20 dez. 2026.

MESZAROS, G. **xUnit test patterns**: refactoring test code. Upper Saddle River: Addison-Wesley, 2007.

PHP GROUP. **PHP 8.5 released!** [*S. l.*], 20 nov. 2025. Disponível em: https://www.php.net/releases/8.5/pt_BR.php. Acesso em: 20 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL error codes**. PostgreSQL documentation. [*S. l.*], 2026. Disponível em: https://www.postgresql.org/docs/current/errcodes-appendix.html. Acesso em: 20 dez. 2026.
