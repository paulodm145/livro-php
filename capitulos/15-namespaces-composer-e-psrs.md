# Capítulo 15: Namespaces, Composer e PSRs

Neste capítulo, você vai:

- entender por que programas maiores precisam de **namespaces** e como usá-los com `namespace` e `use`;
- escrever um **autoloader** e ver como o PHP carrega cada classe só quando ela é usada;
- usar o **Composer** para instalar pacotes, gerar o autoload e controlar versões;
- entender o versionamento semântico e as restrições de versão, como `^3.14`;
- conhecer as **PSRs**, as recomendações que permitem que bibliotecas PHP conversem entre si, com destaque para a PSR-4 (autoload), o estilo de código PER, a PSR-3 (log) e a PSR-20 (relógio);
- ver técnicas avançadas: repositórios locais, scripts, autoload de funções e autoload otimizado;
- transformar os utilitários do Capítulo 6 em um **pacote Composer** e reorganizar o blog com namespaces, autoload e pacotes da comunidade.

**Pré-requisitos:** Capítulos 1 a 14. O projeto reaproveita as classes do blog criadas nos Capítulos 12, 13 e 14 e as funções do Capítulo 6.

**Código do capítulo:** pasta `codigo/cap15` do repositório do livro.

## Como rodar os exemplos deste capítulo

O Composer já está instalado no contêiner do PHP desde o Capítulo 2: o Dockerfile o copia da imagem oficial com `COPY --from=composer:2`. Confira:

```bash
docker compose exec php composer --version
```

Os três primeiros exemplos rodam como os dos capítulos anteriores. Os exemplos da pasta `04-composer` e o projeto usam pacotes, que precisam ser instalados uma vez com `composer install`:

```bash
docker compose exec php composer install --working-dir=cap15/exemplos/04-composer
docker compose exec php php cap15/exemplos/04-composer/04-primeiro-pacote.php
```

A opção `--working-dir` (ou `-d`) diz ao Composer em qual pasta está o projeto. Os exemplos foram testados no PHP 8.6 com o Composer 2.11.

## 15.1 O problema: nomes repetidos

Até aqui, cada projeto do livro era pequeno, e todo o código era nosso. Em um projeto real, o seu código convive com bibliotecas escritas por outras pessoas, e é questão de tempo até dois nomes se repetirem. O blog tem uma classe `Comentario`. E se uma biblioteca de loja virtual também tiver uma?

```php
<?php

declare(strict_types=1);

// Sem namespaces, duas classes com o mesmo nome não podem existir no mesmo programa
require_once __DIR__ . '/blog.php';
require_once __DIR__ . '/loja.php';

echo "Esta linha nunca roda.\n";
```

Resultado:

```text
PHP Fatal error:  Cannot redeclare class Comentario (previously declared in cap15/exemplos/01-conflito-de-nomes/blog.php:6) in cap15/exemplos/01-conflito-de-nomes/loja.php on line 6
Stack trace:
#0 cap15/exemplos/01-conflito-de-nomes/principal.php(7): require_once()
#1 {main}
```

O PHP não aceita duas classes com o mesmo nome no mesmo programa. Antes dos namespaces, que chegaram no PHP 5.3, a solução era usar prefixos longos, como `Zend_Db_Table_Abstract`. Os namespaces resolvem isso de um jeito melhor.

## 15.2 Namespaces

Um **namespace** é um "sobrenome" para classes, interfaces, enums, funções e constantes (PHP GROUP, 2026a). Assim como duas pessoas chamadas Ana se distinguem pelo sobrenome, `Blog\Dominio\Comentario` e `Loja\Comentario` são classes diferentes. A declaração `namespace` vem logo depois do `declare(strict_types=1)`, e tudo o que o arquivo declara passa a pertencer a ela:

```php
<?php

declare(strict_types=1);

namespace Blog\Dominio;

// Dentro do mesmo namespace, não é preciso "use": Comentario é Blog\Dominio\Comentario
final class Post
{
    /** @var list<Comentario> */
    public private(set) array $comentarios = [];

    public const int LIMITE_DE_COMENTARIOS = 100;

    public function __construct(
        public string $titulo,
    ) {
    }

    public function comentar(string $texto): Comentario
    {
        if (\count($this->comentarios) >= self::LIMITE_DE_COMENTARIOS) {
            // Classe do PHP dentro de um namespace: barra no início (ou "use LogicException")
            throw new \LogicException('Comentários encerrados.');
        }

        return $this->comentarios[] = new Comentario($texto);
    }
}
```

Funções e constantes também podem ter namespace:

```php
<?php

declare(strict_types=1);

namespace Blog;

// Funções e constantes também pertencem ao namespace
const VERSAO = '1.0';

function saudacao(string $nome): string
{
    return "Olá, $nome! Bem-vindo ao blog " . VERSAO . '.';
}

// Uma função com o mesmo nome de uma função do PHP: dentro de Blog, ela "ganha"
function strtoupper(string $texto): string
{
    return \strtoupper($texto) . '!!!';
}
```

O arquivo principal usa as duas classes `Comentario` sem conflito:

```php
<?php

declare(strict_types=1);

// Sem autoload ainda: incluímos os arquivos à mão (a Seção 15.2 resolve isso)
require_once __DIR__ . '/src/Blog/Dominio/Comentario.php';
require_once __DIR__ . '/src/Blog/Dominio/Post.php';
require_once __DIR__ . '/src/Blog/funcoes.php';
require_once __DIR__ . '/src/Loja/Comentario.php';

use Blog\Dominio\Post;
use Blog\Dominio\Comentario;                       // importa a classe
use Loja\Comentario as AvaliacaoDeProduto;         // importa com outro nome (apelido)
use function Blog\saudacao;                        // importa uma função
use const Blog\VERSAO;                             // importa uma constante

$post = new Post('Namespaces no PHP');
$comentario = $post->comentar('Agora entendi!');
$avaliacao = new AvaliacaoDeProduto('Livro de PHP', 5);

echo saudacao('Ana') . "\n";
echo 'Versão: ' . VERSAO . "\n\n";

// ::class devolve o nome completo, sem precisar criar objeto
echo Post::class . "\n";
echo $comentario::class . "\n";
echo $avaliacao::class . "\n";
echo AvaliacaoDeProduto::class . "\n\n";

var_dump($comentario instanceof Comentario, $avaliacao instanceof Comentario);

// O nome completo (com a barra inicial) funciona em qualquer lugar, sem "use"
$outro = new \Blog\Dominio\Comentario('Nome completo');
echo "\n" . get_debug_type($outro) . "\n";

// Este arquivo não declara namespace: strtoupper é a do PHP
echo strtoupper('global') . ' / ' . \Blog\strtoupper('do blog') . "\n";
```

Resultado:

```text
Olá, Ana! Bem-vindo ao blog 1.0.
Versão: 1.0

Blog\Dominio\Post
Blog\Dominio\Comentario
Loja\Comentario
Loja\Comentario

bool(true)
bool(false)

Blog\Dominio\Comentario
GLOBAL / DO BLOG!!!
```

As regras que o exemplo mostra:

- o **nome completo** de uma classe inclui o namespace: `Blog\Dominio\Post`. Com uma barra no início (`\Blog\Dominio\Post`), ele funciona em qualquer lugar;
- `use` importa um nome para o arquivo, e daí em diante basta o nome curto. `use ... as` dá um apelido, que resolve o caso de duas classes com o mesmo nome curto;
- `use function` e `use const` importam funções e constantes;
- vários nomes do mesmo namespace podem ser importados de uma vez: `use Blog\Dominio\{Post, Comentario};`;
- `::class` devolve o nome completo de uma classe, sem criar objeto. Você já usou isso com `Rota::class` no Capítulo 13;
- **dentro de um namespace**, um nome curto de classe é procurado no namespace atual. Por isso, em `Post.php`, a exceção do PHP é escrita `\LogicException`; a outra opção é importá-la com `use LogicException;`, o estilo que o projeto deste capítulo segue;
- já para **funções e constantes**, se o PHP não achar o nome no namespace atual, ele usa a do PHP. Por isso `\count()` e `count()` funcionam igual em `Post.php`. A exceção é quando o namespace declara uma função com o mesmo nome, como o `strtoupper()` de `Blog`.

> **Boa prática:** use um arquivo por classe e um namespace que comece pelo nome do projeto ou da empresa, como `Blog\` ou `LivroPhp\`. As partes seguintes do namespace devem acompanhar as pastas, como mostra a próxima seção.

## 15.3 Autoload: carregando classes sob demanda

O `principal.php` da seção anterior ainda precisou de quatro `require_once`. Em um projeto com cem classes, seriam cem linhas, e qualquer arquivo esquecido vira um erro. O PHP oferece uma saída: a função `spl_autoload_register()` registra um **autoloader**, uma função que o PHP chama sempre que uma classe é usada e ainda não existe na memória (PHP GROUP, 2026b). O autoloader recebe o nome completo da classe e inclui o arquivo certo.

Para isso funcionar, é preciso uma regra que transforme o nome da classe em um caminho de arquivo. A regra usada por quase todo o ecossistema PHP é a **PSR-4** (PHP-FIG, 2013): um prefixo de namespace corresponde a uma pasta, e o resto do nome corresponde às subpastas e ao arquivo, como na Figura 15.1.

![Figura 15.1 – Como a PSR-4 transforma o nome de uma classe em um arquivo](../figuras/cap15/psr4-mapeamento.png)

*Fonte: elaborada pelo autor (2026).*

O exemplo implementa essa regra em poucas linhas, mostrando cada carregamento:

```php
<?php

declare(strict_types=1);

// Um autoloader PSR-4 em poucas linhas: o prefixo App\ corresponde à pasta src/.
// App\Validacao\Validador  →  src/Validacao/Validador.php
spl_autoload_register(function (string $classe): void {
    $prefixo = 'App\\';
    $pasta = __DIR__ . '/src/';

    if (!str_starts_with($classe, $prefixo)) {
        return; // não é nossa: outro autoloader pode cuidar dela
    }

    $relativo = substr($classe, strlen($prefixo));
    $arquivo = $pasta . str_replace('\\', '/', $relativo) . '.php';

    echo "  [autoload] $classe → " . substr($arquivo, strlen(__DIR__) + 1) . "\n";

    if (is_file($arquivo)) {
        require $arquivo;
    }
});

use App\Dominio\Post;
use App\Validacao\Validador;

echo "Antes de usar qualquer classe: nada foi carregado.\n";

$post = new Post('Autoload');          // só agora o PHP procura App\Dominio\Post
$validador = new Validador();          // ...e App\Validacao\Validador
var_dump($validador->tituloValido($post));

$outro = new Post('Ok');               // já carregada: o autoloader não é chamado de novo
var_dump($validador->tituloValido($outro));

var_dump(class_exists('App\Dominio\Comentario')); // tenta carregar e não acha: false, sem erro
```

Resultado:

```text
Antes de usar qualquer classe: nada foi carregado.
  [autoload] App\Dominio\Post → src/Dominio/Post.php
  [autoload] App\Validacao\Validador → src/Validacao/Validador.php
bool(true)
bool(false)
  [autoload] App\Dominio\Comentario → src/Dominio/Comentario.php
bool(false)
```

Repare que nenhuma classe é carregada antes de ser usada, e que cada uma é carregada uma única vez. A Figura 15.2 mostra a conversa entre o seu código, o PHP e o autoloader. Quando a classe não existe, o autoloader simplesmente não inclui nada, e o PHP segue: `class_exists()` devolve `false`, e um `new` dá o erro "Class not found".

![Figura 15.2 – O PHP pedindo uma classe ao autoloader](../figuras/cap15/autoload-sequencia.png)

*Fonte: elaborada pelo autor (2026).*

Você não precisa escrever autoloaders nos seus projetos: o Composer gera um, mais completo e mais rápido. Mas saber como ele funciona ajuda muito quando aparece um "Class not found". Quase sempre, a causa é uma das três: o namespace no arquivo não bate com a pasta, o nome do arquivo não bate com o da classe (inclusive maiúsculas e minúsculas, que importam no Linux), ou falta o `use`.

## 15.4 Composer: o gerenciador de pacotes do PHP

O **Composer** é o gerenciador de dependências do PHP (COMPOSER, 2026a). Ele faz três trabalhos:

1. **instala pacotes**: bibliotecas publicadas no Packagist, o repositório público de pacotes PHP;
2. **resolve versões**: cada pacote diz de quais outros depende e em quais versões. O Composer escolhe um conjunto de versões que satisfaz todo mundo;
3. **gera o autoload**: um único `require 'vendor/autoload.php'` carrega as classes dos pacotes e as do seu projeto.

### O `composer.json`

Todo projeto Composer tem um arquivo `composer.json` na raiz, que você pode criar com `composer init` (que faz perguntas) ou escrever à mão. Este é o dos exemplos do capítulo, depois de instalar quatro pacotes:

```json
{
    "name": "livro-php/exemplos-cap15",
    "description": "Exemplos do Capítulo 15: Composer e PSRs",
    "type": "project",
    "license": "MIT",
    "require": {
        "php": ">=8.4",
        "composer/semver": "^3.6",
        "monolog/monolog": "^3.14",
        "psr/clock": "^1.0",
        "psr/log": "^3.0"
    },
    "autoload": {
        "psr-4": {
            "Exemplos\\": "src/"
        }
    },
    "config": {
        "sort-packages": true
    }
}
```

- `name` identifica o projeto no formato `fornecedor/nome`;
- `require` lista as dependências e as versões aceitas. `"php": ">=8.4"` também é uma dependência: o Composer recusa instalar o projeto em uma versão mais antiga do PHP;
- `autoload` diz como carregar as classes do próprio projeto. Aqui, o prefixo `Exemplos\` corresponde à pasta `src/`, pela regra PSR-4.

Para acrescentar um pacote, use `composer require`, que baixa o pacote, escolhe a versão e atualiza o `composer.json`:

```bash
docker compose exec php composer require monolog/monolog -d cap15/exemplos/04-composer
```

### `composer.lock` e a pasta `vendor`

O `composer.json` diz o que o projeto **aceita**, como "qualquer Monolog 3.x a partir da 3.14". O `composer.lock` guarda o que foi **escolhido**: a versão exata de cada pacote, inclusive das dependências das dependências. O código baixado vai para a pasta `vendor/`, junto com o `vendor/autoload.php`. A Figura 15.3 mostra como os arquivos se relacionam.

![Figura 15.3 – composer.json, composer.lock e vendor](../figuras/cap15/composer-fluxo.png)

*Fonte: elaborada pelo autor (2026).*

Daí vem a diferença entre os dois comandos mais usados:

- `composer update` lê o `composer.json`, procura as versões mais novas permitidas e reescreve o `composer.lock`. Use quando **quiser** atualizar;
- `composer install` lê o `composer.lock` e instala exatamente aquelas versões. É o comando para quem acabou de clonar o projeto e para o servidor de produção.

> **Boa prática:** em um projeto (como o blog), coloque o `composer.json` e o `composer.lock` no Git e deixe a pasta `vendor/` de fora, com uma linha `/vendor/` no `.gitignore`. Assim, todos os computadores instalam as mesmas versões, e o repositório não carrega o código dos outros. Em uma biblioteca (como o pacote de utilitários), o `composer.lock` costuma ficar de fora, porque quem decide as versões finais é o projeto que a usa.

### O primeiro pacote

O Monolog é a biblioteca de log mais usada do PHP. Com o autoload do Composer, basta um `require` e os `use` das classes:

```php
<?php

declare(strict_types=1);

// Antes: composer install (dentro de cap15/exemplos/04-composer)
// Uso: docker compose exec php php cap15/exemplos/04-composer/04-primeiro-pacote.php

require __DIR__ . '/vendor/autoload.php'; // carrega o Monolog e tudo o que ele precisa

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;

// Um "canal" de log chamado blog, que escreve na saída do terminal
$saida = new StreamHandler('php://stdout', Level::Debug);
$saida->setFormatter(new LineFormatter("%channel%.%level_name%: %message% %context%\n", ignoreEmptyContextAndExtra: true));

$log = new Logger('blog', [$saida], [new PsrLogMessageProcessor(removeUsedContextFields: true)]);

$log->debug('Detalhe para quem está programando');
$log->info('Post {titulo} publicado', ['titulo' => 'Namespaces no PHP']);
$log->warning('Login falhou para {email}', ['email' => 'ana@exemplo.com', 'tentativas' => 3]);
$log->error('Banco fora do ar', ['exception' => new RuntimeException('Connection refused')]);

// Só registra do nível "warning" para cima: o que é comum em produção
$producao = new Logger('blog', [new StreamHandler('php://stdout', Level::Warning)]);
$producao->info('Isto não aparece');
$producao->warning('Isto aparece');
```

Resultado:

```text
blog.DEBUG: Detalhe para quem está programando 
blog.INFO: Post Namespaces no PHP publicado 
blog.WARNING: Login falhou para ana@exemplo.com {"tentativas":3}
blog.ERROR: Banco fora do ar {"exception":"[object] (RuntimeException(code: 0): Connection refused at cap15/exemplos/04-composer/04-primeiro-pacote.php:25)"}
[2026-12-20T19:30:08.078046+00:00] blog.WARNING: Isto aparece [] []
```

O log tem **níveis**, do menos ao mais grave: `debug`, `info`, `notice`, `warning`, `error`, `critical`, `alert` e `emergency`. Cada destino (*handler*) define um nível mínimo: em produção, é comum registrar só de `warning` para cima. Os marcadores entre chaves, como `{titulo}`, são trocados pelos valores do contexto, e a chave `exception` recebe uma exceção inteira, que vai para o log com tipo, mensagem, arquivo e linha.

### Versões e restrições

Quase todos os pacotes seguem o **versionamento semântico** (PRESTON-WERNER, 2013): o número `MAJOR.MINOR.PATCH` diz o tipo de mudança, e as restrições de versão do `composer.json` usam isso para aceitar atualizações seguras (COMPOSER, 2026b). A Figura 15.4 resume as regras.

![Figura 15.4 – Versionamento semântico e as restrições de versão mais comuns](../figuras/cap15/semver.png)

*Fonte: elaborada pelo autor (2026).*

O próprio Composer usa o pacote `composer/semver` para comparar versões. O exemplo o usa para montar uma tabela de quais versões cada restrição aceita:

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Composer\Semver\Semver;

// O próprio Composer usa este pacote para decidir quais versões servem.
$versoes = ['2.9.0', '3.0.0', '3.4.1', '3.14.0', '3.14.2', '3.15.0', '4.0.0'];
$restricoes = ['^3.14', '~3.14.0', '>=3.0 <4.0', '3.14.*', '^3.0 || ^4.0', '*'];

echo mb_str_pad('', 13);
foreach ($versoes as $versao) {
    echo mb_str_pad($versao, 13);
}
echo "\n";

foreach ($restricoes as $restricao) {
    echo mb_str_pad($restricao, 13);
    foreach ($versoes as $versao) {
        echo mb_str_pad(Semver::satisfies($versao, $restricao) ? 'sim' : '-', 13);
    }
    echo "\n";
}

// Qual a maior versão que atende a cada restrição?
echo "\n";
foreach ($restricoes as $restricao) {
    $servem = Semver::satisfiedBy($versoes, $restricao);
    echo mb_str_pad($restricao, 13) . '→ ' . (Semver::rsort($servem)[0] ?? 'nenhuma') . "\n";
}
```

Resultado:

```text
             2.9.0        3.0.0        3.4.1        3.14.0       3.14.2       3.15.0       4.0.0        
^3.14        -            -            -            sim          sim          sim          -            
~3.14.0      -            -            -            sim          sim          -            -            
>=3.0 <4.0   -            sim          sim          sim          sim          sim          -            
3.14.*       -            -            -            sim          sim          -            -            
^3.0 || ^4.0 -            sim          sim          sim          sim          sim          sim          
*            sim          sim          sim          sim          sim          sim          sim          

^3.14        → 3.15.0
~3.14.0      → 3.14.2
>=3.0 <4.0   → 3.15.0
3.14.*       → 3.14.2
^3.0 || ^4.0 → 4.0.0
*            → 4.0.0
```

O `^` (circunflexo) é o padrão do `composer require` e o mais indicado: aceita qualquer versão até a próxima MAJOR, que é onde o pacote pode quebrar o seu código. O `~` (til) é mais conservador: na forma `~3.14.0`, aceita só correções da 3.14.

### Os comandos do dia a dia

| Comando | O que faz |
|---|---|
| `composer init` | cria o `composer.json` com perguntas |
| `composer require pacote` | acrescenta um pacote ao projeto |
| `composer require --dev pacote` | acrescenta um pacote só de desenvolvimento, como o PHPUnit do Capítulo 16 |
| `composer remove pacote` | remove um pacote |
| `composer install` | instala as versões do `composer.lock` |
| `composer update` | atualiza para as versões mais novas permitidas |
| `composer outdated` | lista os pacotes com versão mais nova disponível |
| `composer audit` | confere se algum pacote instalado tem falha de segurança conhecida |
| `composer show --tree` | mostra a árvore de dependências |
| `composer why pacote` | explica por que um pacote está instalado |
| `composer dump-autoload` | gera de novo o autoload, sem baixar nada |
| `composer validate` | confere se o `composer.json` está correto |
| `composer self-update` | atualiza o próprio Composer |

> **Cuidado:** o Composer executa código: os *scripts* do `composer.json` e os *plugins* dos pacotes. Instale pacotes só de fontes em que você confia, rode `composer audit` com frequência e mantenha o próprio Composer atualizado. Em dezembro de 2026, por exemplo, a versão 2.11.4 corrigiu uma falha que permitia executar comandos de um projeto não confiável mesmo com as opções `--no-plugins` e `--no-scripts` (COMPOSER, 2026c). Na imagem Docker do livro, basta reconstruir o contêiner (`docker compose build --pull`) para receber a versão mais nova.

## 15.5 As PSRs: regras comuns para o ecossistema PHP

Se cada biblioteca de log tivesse métodos diferentes, trocar o Monolog por outra exigiria mudar todo o código que registra mensagens. Para evitar isso, um grupo de projetos PHP criou, em 2009, o **PHP-FIG** (*PHP Framework Interop Group*), que publica as **PSRs** (*PHP Standard Recommendations*): interfaces e regras que as bibliotecas podem seguir para conversar entre si (PHP-FIG, 2026a). As mais importantes para este livro:

| PSR | Assunto | Onde aparece no livro |
|---|---|---|
| PSR-1 | regras básicas de código (nomes de classes, métodos, constantes) | em todo o código |
| PSR-3 | interface de log (`LoggerInterface`) | este capítulo |
| PSR-4 | autoload: namespace ↔ pasta | este capítulo |
| PSR-7, 15 e 17 | mensagens, *middlewares* e fábricas HTTP | mais adiante, nas Partes 5 e 6 |
| PSR-11 | contêiner de dependências | mais adiante, na Parte 6 |
| PSR-12 | estilo de código, substituída pela PER Coding Style | este capítulo e o Capítulo 20 |
| PSR-14 | eventos | mais adiante, na Parte 4 |
| PSR-18 | cliente HTTP | mais adiante, na Parte 5 |
| PSR-20 | relógio (`ClockInterface`) | este capítulo |

### Estilo de código: PSR-1 e PER Coding Style

Código escrito por várias pessoas fica mais fácil de ler quando todos seguem o mesmo estilo. A PSR-1 define o básico: classes em `PascalCase`, métodos em `camelCase`, constantes em `MAIUSCULAS_COM_SUBLINHADO` e um arquivo que declara classes não deve, ao mesmo tempo, produzir saída. Os detalhes de formatação, como chaves, espaços e quebras de linha, estavam na PSR-12, que foi substituída pela **PER Coding Style**, hoje na versão 3.1 (PHP-FIG, 2026b). A PER acompanha a linguagem: ela já cobre property hooks, visibilidade assimétrica, o operador `|>` e os atributos. Alguns pontos que você já viu no código do livro:

- `declare(strict_types=1);` na primeira linha depois de `<?php`, depois `namespace`, depois os `use`;
- quatro espaços de recuo, nunca tabulação;
- a chave que abre uma classe ou um método fica na linha de baixo; a de um `if` ou de um `foreach`, na mesma linha;
- atributos de classes, métodos e propriedades em uma linha própria, logo antes da declaração;
- vírgula depois do último item quando uma lista de argumentos ou de parâmetros ocupa várias linhas.

Ninguém precisa decorar tudo: o Capítulo 20 apresenta ferramentas que conferem e corrigem o estilo automaticamente.

### PSR-3: log por interface

O pacote `psr/log` contém só interfaces e algumas classes de apoio, nenhuma implementação de verdade. O Monolog implementa a `LoggerInterface` dele, e você também pode implementar:

```php
<?php

declare(strict_types=1);

namespace Exemplos\Log;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Um logger PSR-3 mínimo, que só guarda as mensagens. Útil em testes.
 * AbstractLogger (do pacote psr/log) cria debug(), info(), error()... a partir de log().
 */
final class LoggerEmMemoria extends AbstractLogger
{
    /** @var list<string> */
    public private(set) array $linhas = [];

    #[\Override]
    public function log($level, string|Stringable $message, array $context = []): void
    {
        // Troca os marcadores {chave} pelos valores do contexto, como pede a PSR-3
        $substituicoes = [];
        foreach ($context as $chave => $valor) {
            if (is_scalar($valor) || $valor instanceof Stringable) {
                $substituicoes['{' . $chave . '}'] = (string) $valor;
            }
        }

        $this->linhas[] = strtoupper((string) $level) . ': ' . strtr((string) $message, $substituicoes);
    }
}
```

Uma função que depende só da interface funciona com qualquer implementação:

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Exemplos\Log\LoggerEmMemoria;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Esta função depende só da INTERFACE da PSR-3. Ela não sabe (nem precisa saber)
 * qual biblioteca de log está do outro lado.
 */
function importarPosts(array $titulos, LoggerInterface $log): int
{
    $importados = 0;
    foreach ($titulos as $titulo) {
        if (trim($titulo) === '') {
            $log->warning('Linha sem título ignorada');
            continue;
        }

        $importados++;
        $log->info('Importado: {titulo}', ['titulo' => $titulo]);
    }

    return $importados;
}

$titulos = ['Namespaces', '', 'Composer'];

echo "1. Com o Monolog:\n";
$monolog = new Logger('importacao', [new StreamHandler('php://stdout')], [new PsrLogMessageProcessor()]);
importarPosts($titulos, $monolog);

echo "\n2. Com o nosso logger em memória:\n";
$memoria = new LoggerEmMemoria();
importarPosts($titulos, $memoria);
echo '   ' . implode("\n   ", $memoria->linhas) . "\n";

echo "\n3. Com o NullLogger (do pacote psr/log), que descarta tudo:\n";
echo '   importados: ' . importarPosts($titulos, new NullLogger()) . "\n";
```

Resultado:

```text
1. Com o Monolog:
[2026-12-20T19:30:08.645629+00:00] importacao.INFO: Importado: Namespaces {"titulo":"Namespaces"} []
[2026-12-20T19:30:08.646548+00:00] importacao.WARNING: Linha sem título ignorada [] []
[2026-12-20T19:30:08.646571+00:00] importacao.INFO: Importado: Composer {"titulo":"Composer"} []

2. Com o nosso logger em memória:
   INFO: Importado: Namespaces
   WARNING: Linha sem título ignorada
   INFO: Importado: Composer

3. Com o NullLogger (do pacote psr/log), que descarta tudo:
   importados: 2
```

É a mesma ideia das interfaces do Capítulo 13, aplicada a todo o ecossistema: a função `importarPosts()` não sabe quem está do outro lado (Figura 15.5). Em produção, ela recebe o Monolog; nos testes do Capítulo 16, um logger em memória, para conferir o que foi registrado; e onde o log não interessa, o `NullLogger`, que descarta tudo. A PSR-3 também define as regras do contexto: os marcadores `{chave}` e a chave `exception` para exceções (PHP-FIG, 2012).

![Figura 15.5 – Três implementações da mesma interface de log](../figuras/cap15/psr3-implementacoes.png)

*Fonte: elaborada pelo autor (2026).*

### PSR-20: o relógio

Desde o Capítulo 11, as classes do livro recebem a data atual por parâmetro, em vez de chamar `new DateTimeImmutable()` por dentro. Assim, o resultado não depende do dia em que o código roda. A PSR-20 transforma essa prática em uma interface com um único método, `now()` (PHP-FIG, 2022):

```php
<?php

declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Exemplos\Relogio\RelogioFixo;
use Psr\Clock\ClockInterface;

/**
 * Um cupom de desconto com validade. Em vez de perguntar a hora com
 * "new DateTimeImmutable()", a classe recebe um relógio (PSR-20).
 */
final readonly class Cupom
{
    public function __construct(
        public string $codigo,
        public DateTimeImmutable $validoAte,
        private ClockInterface $relogio,
    ) {
    }

    public function estaValido(): bool
    {
        return $this->relogio->now() <= $this->validoAte;
    }

    public function diasRestantes(): int
    {
        return $this->estaValido() ? $this->relogio->now()->diff($this->validoAte)->days : 0;
    }
}

$fimDoAno = new DateTimeImmutable('2026-12-31 23:59:59');

// Com relógios fixos, o resultado não depende do dia em que o exemplo roda
foreach (['2026-12-20 10:00', '2026-12-31 23:00', '2027-01-02 08:00'] as $momento) {
    $cupom = new Cupom('NATAL26', $fimDoAno, new RelogioFixo(new DateTimeImmutable($momento)));
    printf("Em %s: %s, %d dia(s) restante(s)\n", $momento, $cupom->estaValido() ? 'válido' : 'vencido', $cupom->diasRestantes());
}

// O relógio de verdade é só mais uma implementação da mesma interface
$relogioDoSistema = new class implements ClockInterface {
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
};
var_dump($relogioDoSistema->now() instanceof DateTimeImmutable);
```

Resultado:

```text
Em 2026-12-20 10:00: válido, 11 dia(s) restante(s)
Em 2026-12-31 23:00: válido, 0 dia(s) restante(s)
Em 2027-01-02 08:00: vencido, 0 dia(s) restante(s)
bool(true)
```

O cupom pergunta a hora ao relógio que recebeu. Com um relógio fixo, dá para conferir o comportamento no último minuto do ano ou depois do vencimento, sem esperar o calendário. O próprio Monolog aceita um relógio PSR-20, como o projeto vai mostrar.

## 15.6 Composer na prática: recursos avançados

Os recursos desta seção aparecem no projeto e em quase todo projeto PHP profissional.

### Repositórios locais (`path`)

Nem todo pacote precisa estar no Packagist. Um repositório do tipo `path` aponta para uma pasta do seu computador (COMPOSER, 2026d). É assim que o blog usa o pacote de utilitários, que ainda não foi publicado:

```json
"repositories": [
    {
        "type": "path",
        "url": "../utilitarios",
        "options": {
            "versions": {
                "livro-php/utilitarios": "1.0.0"
            }
        }
    }
]
```

O Composer cria em `vendor/livro-php/utilitarios` um atalho (*symlink*) para a pasta do pacote. Uma mudança no pacote aparece no blog na hora, sem reinstalar. A opção `versions` informa a versão do pacote, que normalmente viria de uma *tag* do Git.

### Autoload de funções (`files`)

O autoload só funciona para classes, interfaces, traits e enums: o PHP não chama o autoloader para funções. Arquivos com funções, como as funções web do Capítulo 7, entram na lista `autoload.files`, e o Composer os inclui em toda execução:

```json
"autoload": {
    "psr-4": { "Blog\\": "src/" },
    "files": ["src/Web/funcoes.php"]
}
```

Use `files` com moderação, porque esses arquivos são carregados mesmo quando não são usados. Por isso, o pacote de utilitários oferece as mesmas operações como métodos estáticos de classes, que o autoload carrega sob demanda.

### Scripts

A seção `scripts` dá nomes a comandos do projeto. Com ela, `composer demo` substitui `php bin/demo.php`, e `composer servidor` sobe o servidor embutido. Os scripts rodam com a pasta `vendor/bin` no caminho, o que será útil para as ferramentas dos Capítulos 16 e 20, como `composer test`. Os do blog aparecem na Figura 15.8, na Seção 15.7.

### Autoload otimizado

Seguindo a regra PSR-4, o autoloader precisa conferir se o arquivo existe antes de incluí-lo. Em produção, vale trocar essa busca por um **mapa de classes**, uma lista pronta de "classe → arquivo" (COMPOSER, 2026e):

| Comando ou opção | O que faz | Quando usar |
|---|---|---|
| `composer dump-autoload` | autoload PSR-4 comum | desenvolvimento |
| `composer dump-autoload -o` (ou `"optimize-autoloader": true`) | gera o mapa de todas as classes; o PSR-4 continua valendo para classes novas | produção |
| `composer dump-autoload -a` (`--classmap-authoritative`) | só o mapa vale: classe fora dele não existe | produção, com o máximo de velocidade |
| `composer install --no-dev -o` | instala sem os pacotes de desenvolvimento, com o mapa | o comando de deploy do Capítulo 26 |

O Exercício 5 usa esse mapa de um jeito criativo: para descobrir os comandos de um console, sem nenhuma lista escrita à mão.

### Requisitos de plataforma

Além de pacotes, o `require` aceita a versão do PHP (`"php": ">=8.6"`) e extensões (`"ext-intl": "*"`). Se o servidor não tiver o que o projeto exige, o Composer recusa a instalação com uma mensagem clara, e o `vendor/autoload.php` confere de novo a cada execução. É bem melhor do que descobrir em produção que falta uma extensão.

## 15.7 Projeto prático: o pacote de utilitários e o blog com Composer

No Capítulo 6, você escreveu a biblioteca de utilitários do blog: `gerarSlug()`, `resumirTexto()`, `tempoDeLeitura()`, `formatarData()` e `formatarMoeda()`. Desde então, ela foi copiada de projeto em projeto. Este projeto acaba com as cópias: os utilitários viram um **pacote Composer**, e o blog passa a ter namespaces, autoload e dependências declaradas. O código fica em `codigo/cap15/projeto`, com duas pastas: `utilitarios` e `blog`.

### O pacote `livro-php/utilitarios`

O `composer.json` de uma biblioteca descreve o pacote para quem vai usá-lo:

```json
{
    "name": "livro-php/utilitarios",
    "description": "Funções de texto e formatação do livro PHP Moderno do Zero: slugs, resumos, tempo de leitura, datas e moeda em português.",
    "type": "library",
    "license": "MIT",
    "keywords": ["slug", "texto", "formatação", "pt-BR"],
    "require": {
        "php": ">=8.4",
        "ext-intl": "*",
        "ext-mbstring": "*"
    },
    "autoload": {
        "psr-4": {
            "LivroPhp\\Utilitarios\\": "src/"
        },
        "files": [
            "src/funcoes.php"
        ]
    }
}
```

- `type: library` indica um pacote para ser usado por outros projetos;
- os requisitos `ext-intl` e `ext-mbstring` avisam que as extensões são necessárias, pelo motivo da seção anterior;
- `autoload` combina `psr-4`, para as classes, e `files`, para as funções.

As funções do Capítulo 6 viraram métodos estáticos da classe `Texto`, no namespace `LivroPhp\Utilitarios`:

```php
<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

/**
 * Funções de texto do Capítulo 6, agora como métodos estáticos de uma classe.
 * Uma classe pode ser carregada pelo autoload; funções soltas, não.
 */
final class Texto
{
    /**
     * Transforma um texto em um "slug", o trecho de URL amigável.
     * Exemplo: "Olá, Mundo do PHP!" vira "ola-mundo-do-php".
     */
    public static function slug(string $texto, string $separador = '-'): string
    {
        $semAcentos = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $texto);
        $slug = preg_replace('/[^a-z0-9]+/', $separador, $semAcentos);

        return trim($slug, $separador);
    }

    /**
     * Corta um texto em um limite de caracteres sem quebrar palavras no meio.
     */
    public static function resumir(string $texto, int $limite = 160, string $sufixo = '...'): string
    {
        $limpo = trim(preg_replace('/\s+/', ' ', strip_tags($texto)));

        if (mb_strlen($limpo) <= $limite) {
            return $limpo;
        }

        $cortado = mb_substr($limpo, 0, $limite);
        $ultimoEspaco = mb_strrpos($cortado, ' ');

        if ($ultimoEspaco !== false) {
            $cortado = mb_substr($cortado, 0, $ultimoEspaco);
        }

        return rtrim($cortado, ' .,;:!?-') . $sufixo;
    }

    /**
     * Estima o tempo de leitura de um texto, em minutos (no mínimo 1).
     */
    public static function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
    {
        $palavras = preg_split('/\s+/', trim(strip_tags($texto)), flags: PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($palavras) / $palavrasPorMinuto));
    }
}
```

A formatação virou uma classe `readonly` com o idioma e a moeda configuráveis. Antes, `pt_BR` e `BRL` estavam fixos no código:

```php
<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

use DateTimeInterface;
use IntlDateFormatter;
use NumberFormatter;

/**
 * Formata datas e valores para um idioma e uma moeda.
 * Diferente do Capítulo 6, o idioma e a moeda agora são configuráveis.
 */
final readonly class Formatador
{
    public function __construct(
        public string $idioma = 'pt_BR',
        public string $moeda = 'BRL',
    ) {
    }

    /**
     * O padrão segue a notação da biblioteca ICU: "d 'de' MMMM 'de' y" gera "5 de dezembro de 2026".
     */
    public function data(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
    {
        $formatador = new IntlDateFormatter(
            $this->idioma,
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            $data->getTimezone(),
            pattern: $padrao,
        );

        return $formatador->format($data);
    }

    public function moeda(float $valor): string
    {
        return new NumberFormatter($this->idioma, NumberFormatter::CURRENCY)->formatCurrency($valor, $this->moeda);
    }
}
```

Para quem já usava as funções, elas continuam existindo como atalhos, agora no namespace do pacote:

```php
<?php

declare(strict_types=1);

namespace LivroPhp\Utilitarios;

use DateTimeInterface;

// Atalhos com os mesmos nomes do Capítulo 6, para quem já usava as funções.
// Funções não são carregadas pelo autoload PSR-4: por isso, o composer.json
// lista este arquivo em "autoload.files", e ele é incluído em toda execução.

function gerarSlug(string $texto, string $separador = '-'): string
{
    return Texto::slug($texto, $separador);
}

function resumirTexto(string $texto, int $limite = 160, string $sufixo = '...'): string
{
    return Texto::resumir($texto, $limite, $sufixo);
}

function tempoDeLeitura(string $texto, int $palavrasPorMinuto = 200): int
{
    return Texto::tempoDeLeitura($texto, $palavrasPorMinuto);
}

function formatarData(DateTimeInterface $data, string $padrao = "d 'de' MMMM 'de' y"): string
{
    return new Formatador()->data($data, $padrao);
}

function formatarMoeda(float $valor): string
{
    return new Formatador()->moeda($valor);
}
```

Um pacote também precisa de um `README.md`, que explica a instalação e o uso, de um `CHANGELOG.md`, com o que mudou em cada versão, e de uma licença. Os três estão na pasta do pacote. Para publicá-lo no Packagist, bastaria colocá-lo em um repositório público no GitHub, criar uma tag `v1.0.0` e cadastrar o endereço em packagist.org.

### O blog com namespaces

As classes dos Capítulos 12 a 14 foram reorganizadas em pastas por assunto, cada uma com o seu namespace, como mostra a Figura 15.6:

- `Blog\Dominio`: as entidades e o enum `PostStatus`;
- `Blog\Validacao` e `Blog\Formularios`: o validador do Capítulo 14;
- `Blog\Notificacoes`: o sistema de notificações do Capítulo 13;
- `Blog\Servicos`: as regras que coordenam as entidades;
- `Blog\Infra`: o que conversa com o mundo de fora, como banco, log, relógio e tratamento de erros;
- `Blog\Web`: as funções web do Capítulo 7.

![Figura 15.6 – As pastas do blog: cada uma corresponde a um namespace](../figuras/cap15/terminal-arvore.png)

*Fonte: elaborada pelo autor (2026).*

O `composer.json` do blog junta tudo:

```json
{
    "name": "livro-php/blog",
    "description": "O blog do livro PHP Moderno do Zero",
    "type": "project",
    "license": "MIT",
    "require": {
        "php": ">=8.6",
        "ext-pdo_pgsql": "*",
        "livro-php/utilitarios": "^1.0",
        "monolog/monolog": "^3.14",
        "psr/clock": "^1.0",
        "psr/log": "^3.0"
    },
    "repositories": [
        {
            "type": "path",
            "url": "../utilitarios",
            "options": {
                "versions": {
                    "livro-php/utilitarios": "1.0.0"
                }
            }
        }
    ],
    "autoload": {
        "psr-4": {
            "Blog\\": "src/"
        },
        "files": [
            "src/Web/funcoes.php"
        ]
    },
    "scripts": {
        "demo": "php bin/demo.php",
        "servidor": [
            "Composer\\Config::disableProcessTimeout",
            "php -S 0.0.0.0:8000 -t public"
        ],
        "verificar": "find src bin public -name '*.php' -print0 | xargs -0 -n1 php -l"
    },
    "scripts-descriptions": {
        "demo": "Mostra o blog funcionando no terminal",
        "servidor": "Sobe o servidor embutido do PHP na porta 8000",
        "verificar": "Confere a sintaxe de todos os arquivos PHP"
    },
    "config": {
        "sort-packages": true,
        "optimize-autoloader": true
    }
}
```

Repare em três escolhas:

- o blog declara `psr/log` e `psr/clock`, mesmo que o Monolog já traga o `psr/log`. A regra é **declarar tudo o que o seu código usa diretamente**: se um dia o Monolog sair, o `psr/log` continua;
- `"php": ">=8.6"` garante que o blog não seja instalado em um PHP mais antigo do que o do livro;
- em `config`, `sort-packages` mantém o `require` em ordem alfabética, e `optimize-autoloader` gera o mapa de classes em todo `install` e `update`.

A Figura 15.7 mostra as dependências do blog.

![Figura 15.7 – As dependências do blog](../figuras/cap15/dependencias-do-blog.png)

*Fonte: elaborada pelo autor (2026).*

Para instalar e conferir:

```bash
docker compose exec php composer install -d cap15/projeto/blog
docker compose exec php composer show --tree -d cap15/projeto/blog
```

O resultado aparece na Figura 15.8, junto com a lista de scripts.

![Figura 15.8 – A árvore de dependências e os scripts do blog](../figuras/cap15/terminal-composer.png)

*Fonte: elaborada pelo autor (2026).*

Nas classes, a mudança é pequena: uma linha `namespace` e os `use` das classes de outros namespaces, inclusive das classes do PHP, como `DateTimeImmutable`. O começo do `Post` ficou assim:

```php
<?php

declare(strict_types=1);

namespace Blog\Dominio;

use DateTimeImmutable;
use InvalidArgumentException;
use LivroPhp\Utilitarios\Texto;
use LogicException;

final class Post
{
```

E as chamadas `gerarSlug()`, `resumirTexto()` e `tempoDeLeitura()` viraram `Texto::slug()`, `Texto::resumir()` e `Texto::tempoDeLeitura()`. Nenhum `require_once` sobrou: o arquivo `carregar.php` dos capítulos anteriores deixou de existir.

### Log e relógio com as PSRs

O blog ganhou uma pasta `Infra` com as implementações. A `FabricaDeLog` é o único lugar que conhece o Monolog; ela devolve um `LoggerInterface`, e é só isso que o resto do blog enxerga:

```php
<?php

declare(strict_types=1);

namespace Blog\Infra;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\PsrLogMessageProcessor;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * O único lugar do blog que sabe que o log é feito com o Monolog.
 * O resto do código recebe um LoggerInterface (PSR-3).
 */
final class FabricaDeLog
{
    /**
     * O relógio (PSR-20) é opcional: com ele, a hora do log segue o relógio do blog.
     */
    public static function criar(string $arquivo, bool $desenvolvimento, ?ClockInterface $relogio = null): LoggerInterface
    {
        $destino = new StreamHandler($arquivo, $desenvolvimento ? Level::Debug : Level::Info);
        $destino->setFormatter(new LineFormatter("[%datetime%] %level_name%: %message% %context%\n", 'Y-m-d H:i:s', ignoreEmptyContextAndExtra: true));

        // O processador troca {marcadores} pelos valores do contexto e tira do contexto o que já foi usado
        return new Logger('blog', [$destino], [new PsrLogMessageProcessor(removeUsedContextFields: true)], $relogio?->now()->getTimezone(), $relogio);
    }
}
```

O relógio do sistema implementa a PSR-20 no fuso do blog. Um segundo relógio, o `RelogioFixo`, deixa a demonstração (e, no Capítulo 16, os testes) previsível:

```php
<?php

declare(strict_types=1);

namespace Blog\Infra;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;

/**
 * O relógio de verdade, no fuso do blog. Implementa a PSR-20.
 */
final readonly class RelogioDoSistema implements ClockInterface
{
    public function __construct(
        private DateTimeZone $fuso = new DateTimeZone('America/Sao_Paulo'),
    ) {
    }

    #[\Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', $this->fuso);
    }
}
```

O decorator de log do Capítulo 13 trocou o trait por um `LoggerInterface`, recebido no construtor:

```php
<?php

declare(strict_types=1);

namespace Blog\Notificacoes;

use Psr\Log\LoggerInterface;

/**
 * Decorator: envolve outro Notificador e registra cada envio.
 * No Capítulo 13, o registro vinha de um trait; agora ele depende da interface
 * LoggerInterface (PSR-3), e qualquer biblioteca de log compatível serve.
 */
final readonly class NotificadorComLog implements Notificador
{
    public function __construct(
        private Notificador $original,
        private LoggerInterface $log,
    ) {
    }

    #[\Override]
    public function enviar(Notificacao $notificacao): void
    {
        $this->original->enviar($notificacao);

        // Marcadores {assim} são trocados pelos valores do contexto (regra da PSR-3)
        $this->log->info('Notificação enviada para {destinatario}: {assunto}', [
            'destinatario' => $notificacao->destinatario,
            'assunto' => $notificacao->assunto,
        ]);
    }
}
```

E um serviço novo publica posts com a hora do relógio:

```php
<?php

declare(strict_types=1);

namespace Blog\Servicos;

use Blog\Dominio\Post;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Publica posts. A hora vem de um relógio (PSR-20) e não de "new DateTimeImmutable()":
 * assim, a demonstração e os testes do Capítulo 16 controlam o tempo.
 */
final readonly class PublicacaoDePosts
{
    public function __construct(
        private ClockInterface $relogio,
        private LoggerInterface $log,
    ) {
    }

    public function publicar(Post $post): void
    {
        $post->publicar($this->relogio->now());
        $this->log->info('Post publicado: {titulo}', ['titulo' => $post->titulo]);
    }
}
```

O tratamento de erros do Capítulo 14 virou a classe `Blog\Infra\TratadorDeErros`, que registra as exceções com `$log->error()`, passando a exceção na chave `exception` do contexto, como recomenda a PSR-3. O arquivo está em `src/Infra/TratadorDeErros.php`, e a página `public/comentar.php` mostra como usá-lo junto com o autoload.

### Tudo junto

O `bin/demo.php` usa as peças dos três capítulos anteriores, agora com um único `require`:

```php
<?php

declare(strict_types=1);

// O blog do Capítulo 15: mesmas classes dos Capítulos 12 a 14, agora com
// namespaces, autoload do Composer, log PSR-3 (Monolog) e relógio PSR-20.
// Uso: docker compose exec php composer --working-dir=cap15/projeto/blog demo

require __DIR__ . '/../vendor/autoload.php'; // o único require do projeto

use Blog\Dominio\Comentario;
use Blog\Dominio\Post;
use Blog\Dominio\Usuario;
use Blog\Formularios\NovoPost;
use Blog\Infra\FabricaDeLog;
use Blog\Infra\RelogioFixo;
use Blog\Notificacoes\NotificadorComLog;
use Blog\Notificacoes\NotificadorNoPainel;
use Blog\Notificacoes\NotificadorPorEmail;
use Blog\Notificacoes\RegistroDeCanais;
use Blog\Servicos\AvisoDeComentario;
use Blog\Servicos\PublicacaoDePosts;
use Blog\Validacao\DadosInvalidos;
use Blog\Validacao\Validador;
use LivroPhp\Utilitarios\Formatador;

// 1. Infraestrutura: log em arquivo e um relógio parado, para a saída ser sempre a mesma
$arquivoDeLog = __DIR__ . '/../storage/logs/demo.log';
@unlink($arquivoDeLog);
$relogio = new RelogioFixo(new DateTimeImmutable('2026-12-20 09:00', new DateTimeZone('America/Sao_Paulo')));
$log = FabricaDeLog::criar($arquivoDeLog, desenvolvimento: true, relogio: $relogio);

// 2. Validação de um post vindo de um formulário (Capítulo 14)
$validador = new Validador();
$dados = NovoPost::aPartirDe([
    'titulo' => 'Namespaces e Composer',
    'slug' => 'namespaces-e-composer',
    'conteudo' => str_repeat('O Composer instala pacotes e gera o autoload do projeto. ', 3),
]);

try {
    $validador->validar($dados);
    echo "Formulário válido.\n";
} catch (DadosInvalidos $erro) {
    exit("Formulário inválido: {$erro->getMessage()}\n");
}

// 3. Entidades e serviço de publicação (Capítulos 12 e 13)
$autora = Usuario::cadastrar('Maria Silva', 'maria@exemplo.com', 'segredo123');
$autora->atribuirId(1);
$post = new Post($dados->titulo, $dados->conteudo, $autora->id, $dados->slug);
$post->atribuirId(10);

new PublicacaoDePosts($relogio, $log)->publicar($post);
$formatador = new Formatador();
echo "Publicado: \"{$post->titulo}\" em {$formatador->data($post->publicadoEm)}, "
    . "{$post->minutosDeLeitura} min de leitura → /{$post->slug}\n";

// 4. Notificações descobertas pelos atributos (Capítulo 13)
$registro = new RegistroDeCanais(
    [NotificadorPorEmail::class, NotificadorNoPainel::class],
    ['email.remetente' => 'avisos@blog.exemplo', 'email.senha_smtp' => 'senha-de-exemplo'],
);
$painel = new NotificadorNoPainel();
$aviso = new AvisoDeComentario(new NotificadorComLog($painel, $log), 'https://blog.exemplo');

$relogio->avancar('+5 hours 32 minutes');
$aviso->avisar($post, $autora, new Comentario($post->id, 'Carlos', 'Agora o autoload faz sentido!', $relogio->now()));
echo 'Canais disponíveis: ' . implode(', ', array_keys($registro->disponiveis())) . "\n";
echo 'Avisos no painel: ' . count($painel) . "\n";

// 5. As classes vieram de onde? O autoload do Composer carregou cada uma na primeira vez que foi usada
echo "\nClasses carregadas pelo autoload:\n";
$doProjeto = array_filter(get_declared_classes(), fn (string $c): bool => str_starts_with($c, 'Blog\\') || str_starts_with($c, 'LivroPhp\\'));
foreach ($doProjeto as $classe) {
    echo "  $classe\n";
}

echo "\nLog (storage/logs/demo.log):\n" . file_get_contents($arquivoDeLog);
```

A Figura 15.9 mostra o resultado, rodado com o script `composer demo`. A lista de classes carregadas mostra o autoload trabalhando: cada classe foi carregada na primeira vez que o código precisou dela, inclusive as do pacote de utilitários. O atributo `Canal`, por exemplo, só foi carregado quando o registro de canais chamou `newInstance()`. E as horas do log seguem o relógio fixo, porque o relógio foi entregue ao Monolog.

![Figura 15.9 – O blog com Composer, PSR-3 e PSR-20](../figuras/cap15/terminal-demo.png)

*Fonte: elaborada pelo autor (2026).*

> **Boa prática:** o projeto já tem a cara do blog final. As entidades não sabem que o log existe, os serviços recebem o que precisam pelo construtor, e só a pasta `Infra` conhece bibliotecas específicas. A Parte 4 do livro vai aproveitar essa organização para testar (Capítulo 16), refatorar (Capítulo 17) e aplicar padrões de projeto (Capítulo 18).

## Resumo

- **Namespaces** dão um "sobrenome" a classes, funções e constantes e evitam conflitos de nomes. `use` importa nomes, `as` cria apelidos e `::class` devolve o nome completo.
- Dentro de um namespace, classes do PHP precisam de `\` ou de `use`; funções e constantes do PHP são encontradas automaticamente.
- Um **autoloader** carrega cada classe só quando ela é usada. A **PSR-4** define a regra: um prefixo de namespace corresponde a uma pasta.
- O **Composer** instala pacotes, resolve versões e gera o autoload. O `composer.json` diz o que o projeto aceita; o `composer.lock`, o que foi instalado. Use `install` para reproduzir e `update` para atualizar, e deixe `vendor/` fora do Git.
- O **versionamento semântico** (`MAJOR.MINOR.PATCH`) e a restrição `^` permitem receber correções e novidades sem receber mudanças que quebram o código.
- As **PSRs** do PHP-FIG padronizam interfaces e regras: PSR-4 para o autoload, PER Coding Style 3.1 para o estilo, PSR-3 para o log e PSR-20 para o relógio. Depender das interfaces permite trocar de biblioteca sem mudar o código.
- Repositórios `path`, `autoload.files`, scripts e o autoload otimizado completam o uso profissional do Composer.
- Os utilitários viraram o pacote `livro-php/utilitarios`, e o blog ganhou namespaces, autoload, log com Monolog e um relógio PSR-20.

## Exercícios

1. Reorganize o projeto da biblioteca do Capítulo 11 com o namespace `Biblioteca` e o autoload do Composer. Crie o `composer.json`, gere o autoload com `composer dump-autoload` e troque os `require_once` por um único `require` do `vendor/autoload.php`.
2. Escreva um autoloader PSR-4 que aceite vários prefixos, cada um com uma ou mais pastas, e que confira primeiro os prefixos mais longos, como faz o Composer.
3. Acrescente ao pacote de utilitários o método `Texto::iniciais()`, que devolve as iniciais de um nome, como "MS" para "Maria da Silva". Qual deve ser o número da nova versão do pacote? Escreva a entrada do `CHANGELOG.md`.
4. Crie um logger PSR-3 que grave cada registro como uma linha JSON, com a data vinda de um relógio PSR-20, e que lance a `Psr\Log\InvalidArgumentException` para níveis desconhecidos, como pede a PSR-3.
5. Desafio: crie um pequeno console em que cada comando é uma classe marcada com um atributo `#[Comando(nome, descricao)]`. O console deve descobrir os comandos sozinho, percorrendo o mapa de classes que o Composer gera com `optimize-autoloader` (`$carregador->getClassMap()`, onde `$carregador` é o valor devolvido pelo `require` do `vendor/autoload.php`).

As respostas estão na pasta `codigo/cap15/respostas` do repositório.

## Referências

COMPOSER. **Basic usage**. Composer documentation. [*S. l.*], 2026a. Disponível em: https://getcomposer.org/doc/01-basic-usage.md. Acesso em: 20 dez. 2026.

COMPOSER. **Versions and constraints**. Composer documentation. [*S. l.*], 2026b. Disponível em: https://getcomposer.org/doc/articles/versions.md. Acesso em: 20 dez. 2026.

COMPOSER. **Code execution via script commands in untrusted project despite --no-plugins and --no-scripts**: GHSA-9hpw-685q-356f. [*S. l.*]: GitHub, 9 dez. 2026c. Disponível em: https://github.com/composer/composer/security/advisories/GHSA-9hpw-685q-356f. Acesso em: 20 dez. 2026.

COMPOSER. **Repositories**: path. Composer documentation. [*S. l.*], 2026d. Disponível em: https://getcomposer.org/doc/05-repositories.md#path. Acesso em: 20 dez. 2026.

COMPOSER. **Autoloader optimization**. Composer documentation. [*S. l.*], 2026e. Disponível em: https://getcomposer.org/doc/articles/autoloader-optimization.md. Acesso em: 20 dez. 2026.

PHP GROUP. **Namespaces**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.namespaces.php. Acesso em: 20 dez. 2026.

PHP GROUP. **spl_autoload_register**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/function.spl-autoload-register.php. Acesso em: 20 dez. 2026.

PHP-FIG. **PSR-3**: logger interface. [*S. l.*], 2012. Disponível em: https://www.php-fig.org/psr/psr-3/. Acesso em: 20 dez. 2026.

PHP-FIG. **PSR-4**: autoloader. [*S. l.*], 2013. Disponível em: https://www.php-fig.org/psr/psr-4/. Acesso em: 20 dez. 2026.

PHP-FIG. **PSR-20**: clock. [*S. l.*], 2022. Disponível em: https://www.php-fig.org/psr/psr-20/. Acesso em: 20 dez. 2026.

PHP-FIG. **PHP Standards Recommendations**. [*S. l.*], 2026a. Disponível em: https://www.php-fig.org/psr/. Acesso em: 20 dez. 2026.

PHP-FIG. **PER Coding Style 3.1**. [*S. l.*], 2026b. Disponível em: https://www.php-fig.org/per/coding-style/. Acesso em: 20 dez. 2026.

PRESTON-WERNER, T. **Versionamento semântico 2.0.0**. [*S. l.*], 2013. Disponível em: https://semver.org/lang/pt-BR/. Acesso em: 20 dez. 2026.
