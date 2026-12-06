# Capítulo 7: PHP na web: formulários, sessões e upload

Neste capítulo, você vai:

- entender o que acontece entre o navegador e o servidor quando uma página é aberta;
- receber dados pela URL com `$_GET` e por formulários com `$_POST`;
- validar tudo o que chega do usuário e exibir dados sem abrir brechas de XSS;
- redirecionar depois de um envio, com o padrão Post/Redirect/Get;
- guardar informações entre uma página e outra com cookies e sessões;
- proteger formulários contra CSRF;
- receber arquivos enviados pelo usuário com segurança;
- construir o formulário de contato do blog, com validação e anexo.

**Pré-requisitos:** Capítulos 1 a 6. O ambiente do Capítulo 2 precisa estar no ar.

**Código do capítulo:** pasta `codigo/cap07` do repositório do livro.

## 7.1 Como a web funciona: requisição e resposta

Até aqui, quase todos os programas rodaram no terminal. Agora o PHP volta para o lugar onde ele nasceu: a web.

Toda vez que você abre uma página, acontece uma conversa em duas etapas, definida pelo protocolo **HTTP**:

1. O navegador envia uma **requisição** ao servidor. Ela diz qual endereço foi pedido, qual **método** foi usado e traz alguns **cabeçalhos** (informações extras, como o idioma preferido e os cookies). Às vezes traz também um **corpo**, com os dados de um formulário.
2. O servidor devolve uma **resposta**. Ela tem um **código de status**, cabeçalhos e, quase sempre, um corpo com o HTML da página.

Uma requisição simples se parece com isto:

```http
GET /contato?origem=menu HTTP/1.1
Host: localhost:8080
Accept-Language: pt-BR
```

E a resposta:

```http
HTTP/1.1 200 OK
Content-Type: text/html; charset=UTF-8

<!DOCTYPE html>
<html lang="pt-BR">...
```

Os métodos que você vai usar o tempo todo são dois:

| Método | Para que serve | Onde vão os dados |
|---|---|---|
| `GET` | Pedir uma página ou fazer uma busca. Não deve alterar nada no servidor. | Na URL, depois do `?` |
| `POST` | Enviar dados que criam ou alteram algo: um cadastro, um comentário, um upload. | No corpo da requisição |

E os códigos de status mais comuns são:

| Código | Significado |
|---|---|
| 200 | Deu certo. |
| 303 | Veja outro endereço (redirecionamento depois de um envio). |
| 403 | Proibido. |
| 404 | Página não encontrada. |
| 500 | Erro no servidor. |

Um detalhe é a chave de tudo o que vem neste capítulo: **o HTTP não tem memória**. Cada requisição chega ao servidor sozinha, sem nenhuma ligação com a anterior. O seu script PHP começa do zero a cada página aberta, e todas as variáveis desaparecem quando ele termina. Para lembrar quem é o visitante, se ele fez login ou o que ele colocou no carrinho, existem os **cookies** e as **sessões**, que você vai conhecer nas seções 7.7 e 7.8.

A Figura 7.1 mostra duas requisições seguidas ao mesmo formulário. Para o PHP, elas não têm nenhuma ligação.

![Figura 7.1 – Cada requisição é independente](../figuras/cap07/http-requisicao-resposta.png)

*Fonte: elaborada pelo autor (2026).*

## 7.2 Como rodar os exemplos deste capítulo

Copie a pasta `cap07` para dentro da pasta do ambiente (`ambiente-nginx`), como nos capítulos anteriores. Desta vez, os exemplos são páginas web, e não programas de terminal. Para abri-los no navegador, use o servidor embutido do PHP, que você conheceu no Capítulo 1, rodando dentro do contêiner:

```bash
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap07/exemplos
```

O comando cria um contêiner temporário a partir do serviço `php`, publica a porta 8000 e serve a pasta `cap07/exemplos`. Abra `http://localhost:8000/01-get.php` no navegador. Para parar o servidor, pressione `Ctrl+C`.

Usamos o servidor embutido aqui porque ele permite servir qualquer pasta, sem mexer na configuração do Nginx. O Nginx continua de pé na porta 8080, servindo a pasta `public` do ambiente. A partir da Parte 6, o blog vai rodar nele.

> **Cuidado:** o servidor embutido do PHP é feito para desenvolvimento. Ele atende uma requisição por vez e não tem as proteções de um servidor de verdade. Nunca use em produção.

## 7.3 Recebendo dados pela URL: `$_GET`

Os dados que aparecem na URL depois do `?` formam a **query string**. Cada par `nome=valor` é separado por `&`:

```
http://localhost:8000/01-get.php?nome=Ana&idade=30
```

O PHP lê a query string e entrega os valores no array `$_GET`:

```php
<?php

declare(strict_types=1);

// Acesse: http://localhost:8000/01-get.php?nome=Ana&idade=30
$nome = $_GET['nome'] ?? 'visitante';
$idade = $_GET['idade'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Parâmetros GET</title>
</head>
<body>
    <h1>Olá, <?= htmlspecialchars($nome) ?>!</h1>

    <?php if ($idade !== null): ?>
        <p>Você tem <?= htmlspecialchars($idade) ?> anos.</p>
    <?php endif; ?>

    <h2>Todos os parâmetros recebidos</h2>
    <pre><?= htmlspecialchars(print_r($_GET, true)) ?></pre>

    <form method="get">
        <input type="text" name="nome" placeholder="Seu nome">
        <button>Enviar</button>
    </form>
</body>
</html>
```

Algumas observações:

- `$_GET` é uma **superglobal**: um array que o PHP cria sozinho e que existe em qualquer lugar do código, inclusive dentro de funções.
- Os valores sempre chegam como **texto**. Mesmo `idade=30` chega como a string `'30'`. Se você precisar de um número, terá que validar e converter (seção 7.5).
- O parâmetro pode simplesmente não existir. Por isso usamos `??` para dar um valor padrão. Acessar `$_GET['nome']` diretamente, sem o parâmetro na URL, gera um aviso.
- Um formulário com `method="get"` coloca os campos na URL. Experimente digitar um nome e enviar: a URL muda para `?nome=...`.

Repare também na sintaxe dos arquivos que misturam PHP e HTML. O trecho entre `<?php` e `?>` no topo prepara as variáveis. Depois vem o HTML, com pequenos trechos de PHP: `<?= ... ?>` é um atalho para `<?php echo ... ?>`, e `if (...):` com `endif;` é uma forma alternativa do `if` que fica mais legível no meio do HTML. O mesmo vale para `foreach:` e `endforeach;`.

O `htmlspecialchars()` que aparece em todo lugar não está ali por enfeite. A seção 7.5 explica por que ele é obrigatório.

## 7.4 Enviando formulários: `$_POST`

Quando o formulário usa `method="post"`, os dados vão no corpo da requisição e chegam no array `$_POST`. Para saber se a página foi aberta normalmente ou se o formulário foi enviado, consulte o método da requisição em `$_SERVER['REQUEST_METHOD']`.

O exemplo a seguir é uma calculadora de IMC:

```php
<?php

declare(strict_types=1);

$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peso = (float) str_replace(',', '.', $_POST['peso'] ?? '0');
    $altura = (float) str_replace(',', '.', $_POST['altura'] ?? '0');

    if ($peso > 0 && $altura > 0) {
        $resultado = $peso / $altura ** 2;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Calculadora de IMC</title>
</head>
<body>
    <h1>Calculadora de IMC</h1>

    <form method="post">
        <label>Peso (kg): <input type="text" name="peso" value="<?= htmlspecialchars($_POST['peso'] ?? '') ?>"></label>
        <label>Altura (m): <input type="text" name="altura" value="<?= htmlspecialchars($_POST['altura'] ?? '') ?>"></label>
        <button>Calcular</button>
    </form>

    <?php if ($resultado !== null): ?>
        <p>Seu IMC é <strong><?= number_format($resultado, 1, ',', '.') ?></strong>.</p>
    <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
        <p>Informe peso e altura válidos.</p>
    <?php endif; ?>
</body>
</html>
```

O mesmo arquivo faz dois papéis: na primeira visita (`GET`), mostra o formulário vazio; no envio (`POST`), calcula e mostra o resultado. Os campos são preenchidos de novo com os valores enviados (`value="..."`), para que o usuário não precise digitar tudo outra vez.

Como o formulário não tem o atributo `action`, ele é enviado para o próprio endereço da página. O nome de cada campo (`name="peso"`) vira a chave no array `$_POST`.

A superglobal `$_SERVER` traz outras informações úteis sobre a requisição:

| Chave | Exemplo de valor |
|---|---|
| `REQUEST_METHOD` | `POST` |
| `REQUEST_URI` | `/contato?origem=menu` |
| `QUERY_STRING` | `origem=menu` |
| `HTTP_USER_AGENT` | A identificação do navegador |
| `REMOTE_ADDR` | O endereço IP do visitante |

> **Boa prática:** use `GET` para tudo o que só lê informações (páginas, buscas, filtros) e `POST` para tudo o que altera algo (cadastros, exclusões, envio de mensagens). Uma URL com `GET` pode ser salva nos favoritos, compartilhada e aberta de novo por robôs de busca. Imagine um link `excluir.php?id=10` sendo visitado por um robô.

> **Novidade do PHP 8.4:** o PHP só preenche `$_POST` e `$_FILES` em requisições `POST`. Interfaces de programação (APIs) costumam usar também os métodos `PUT` e `PATCH`. A partir do PHP 8.4, a função `request_parse_body()` lê o corpo dessas requisições e devolve os dados no mesmo formato de `$_POST` e `$_FILES`.

## 7.5 Nunca confie na entrada do usuário

Esta é a regra mais importante da programação web: **tudo o que vem do navegador pode ter sido alterado**. Parâmetros da URL, campos de formulário, cookies, cabeçalhos e arquivos enviados podem conter qualquer coisa, inclusive dados preparados para atacar o seu site. Isso vale mesmo para campos que parecem "travados", como um `<select>` ou um campo `hidden`: qualquer pessoa pode montar uma requisição à mão com os valores que quiser.

A defesa tem duas partes: **validar na entrada** e **escapar na saída**.

### Validando a entrada

Validar é conferir se o dado tem o formato esperado antes de usá-lo. A função `filter_var()` resolve os casos mais comuns:

```php
<?php

declare(strict_types=1);

var_dump(filter_var('ana@exemplo.com', FILTER_VALIDATE_EMAIL)); // string(15) "ana@exemplo.com"
var_dump(filter_var('ana@', FILTER_VALIDATE_EMAIL));            // bool(false)

var_dump(filter_var('42', FILTER_VALIDATE_INT));                // int(42)
var_dump(filter_var('4.2', FILTER_VALIDATE_INT));               // bool(false)

// Inteiro dentro de um intervalo
var_dump(filter_var('150', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 120],
]));                                                            // bool(false)

var_dump(filter_var('https://paulorb.dev', FILTER_VALIDATE_URL)); // string(19) "https://paulorb.dev"
var_dump(filter_var('on', FILTER_VALIDATE_BOOL));               // bool(true)
var_dump(filter_var('sim', FILTER_VALIDATE_BOOL));              // bool(false): só entende 1, true, on e yes
```

Quando o dado é válido, `filter_var()` devolve o valor (já convertido, no caso de números e booleanos). Quando não é, devolve `false`.

Para valores que precisam estar em uma lista, como as opções de um `<select>`, confira se o valor recebido está entre os permitidos com `in_array($valor, $permitidos, true)` ou `array_key_exists()`. Para textos, confira o tamanho com `mb_strlen()`, que conta caracteres, e não bytes.

> **Boa prática:** a validação no navegador (atributos como `required` e `type="email"`) melhora a experiência do usuário, porque mostra o erro sem enviar nada. Mas ela não protege nada, porque pode ser desligada em segundos. A validação que vale é a do servidor.

### Escapando a saída: XSS

Considere esta página de busca:

```php
<?php

declare(strict_types=1);

// Acesse: http://localhost:8000/03-xss.php?busca=<script>alert('invadido')</script>
$busca = $_GET['busca'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>XSS</title>
</head>
<body>
    <!-- ERRADO: o texto vai direto para o HTML -->
    <p>Você buscou por: <?= $busca ?></p>

    <!-- CERTO: os caracteres especiais viram texto -->
    <p>Você buscou por: <?= htmlspecialchars($busca) ?></p>
</body>
</html>
```

Abra o endereço do comentário. Na primeira linha, o navegador não mostra o texto `<script>...`: ele **executa** o script, porque o PHP colocou o que veio da URL direto no HTML. Na segunda, o texto aparece como foi digitado.

Esse ataque se chama **XSS** (*cross-site scripting*). Um `alert()` parece inofensivo, mas o mesmo truque pode roubar cookies de sessão, alterar a página ou enviar dados para outro site. Basta o atacante mandar o link para a vítima. Se o texto for gravado no banco, como um comentário de blog, o script roda para todos os visitantes.

A função `htmlspecialchars()` converte os caracteres que têm significado no HTML em **entidades**, que o navegador exibe como texto:

| Caractere | Vira |
|---|---|
| `&` | `&amp;` |
| `<` | `&lt;` |
| `>` | `&gt;` |
| `"` | `&quot;` |
| `'` | `&#039;` |

A regra é simples: **todo dado que não foi escrito por você deve passar por `htmlspecialchars()` antes de ir para o HTML**. Como você vai escrever isso centenas de vezes, vale criar uma função curta. Ela é a primeira função do arquivo `src/web.php` do projeto deste capítulo:

```php
/**
 * Escapa um texto para exibir com segurança dentro do HTML.
 */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

Uso: `<p><?= e($comentario) ?></p>`.

> **Novidade do PHP 8.1:** até o PHP 8.0, `htmlspecialchars()` não convertia o apóstrofo (`'`) por padrão, o que deixava brechas em atributos HTML escritos com aspas simples. Desde o PHP 8.1, o padrão passou a ser `ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401`, que converte os dois tipos de aspas e troca bytes inválidos por um caractere de substituição. A função `e()` deixa esses valores explícitos, o que não custa nada e deixa claro para quem lê o código.

> **Cuidado:** `htmlspecialchars()` protege texto colocado no meio do HTML e dentro de atributos entre aspas. Ela **não** basta para dados colocados dentro de `<script>`, de `style` ou de URLs (como `href="javascript:..."`). O Capítulo 19, dedicado à segurança, trata desses casos.

## 7.6 Redirecionando depois do envio: Post/Redirect/Get

Abra a calculadora de IMC, envie o formulário e aperte F5. O navegador pergunta se você quer reenviar os dados. Na calculadora, não há problema. Em um formulário de contato, o usuário mandaria a mesma mensagem duas vezes. Em uma loja, pagaria duas vezes.

A solução é o padrão **Post/Redirect/Get** (PRG):

1. O formulário é enviado com `POST`.
2. O PHP processa os dados e, se der tudo certo, responde com um **redirecionamento** em vez de uma página.
3. O navegador segue o redirecionamento com um novo `GET`. Atualizar a página agora repete só o `GET`, que é inofensivo.

A Figura 7.2 mostra o fluxo completo, já com a mensagem flash da seção 7.9.

![Figura 7.2 – O padrão Post/Redirect/Get](../figuras/cap07/post-redirect-get.png)

*Fonte: elaborada pelo autor (2026).*

O redirecionamento é feito com a função `header()`, que envia um cabeçalho HTTP:

```php
header('Location: /obrigado.php', response_code: 303);
exit;
```

O código 303 (*See Other*) diz ao navegador para buscar o novo endereço com `GET`. O `exit` encerra o script, porque nada mais deve ser processado ou enviado depois do redirecionamento.

No projeto, essa dupla virou uma função:

```php
/**
 * Redireciona o navegador e encerra o script.
 */
function redirecionar(string $url): never
{
    header('Location: ' . $url, response_code: 303);
    exit;
}
```

O tipo de retorno `never`, que você conheceu no Capítulo 6, diz que a função nunca devolve o controle para quem a chamou. O argumento nomeado `response_code:` (PHP 8.0) evita ter que passar o segundo parâmetro de `header()`, que não nos interessa.

> **Cuidado:** cabeçalhos precisam ser enviados **antes** de qualquer conteúdo. Se o seu script já tiver mandado HTML, um `echo` ou até um espaço em branco antes do `<?php`, o PHP avisa: *Cannot modify header information - headers already sent*. Por isso, todo o processamento fica no topo do arquivo, antes do HTML. Pelo mesmo motivo, arquivos que só têm código PHP não devem ter o `?>` de fechamento no final: um espaço ou uma linha em branco depois dele vira conteúdo enviado.

## 7.7 Cookies

Um **cookie** é um pequeno texto que o servidor pede para o navegador guardar. Depois disso, o navegador o envia de volta em todas as requisições ao mesmo site, até ele expirar. É assim que um site lembra uma preferência sua de uma visita para outra.

No PHP, você cria um cookie com `setcookie()` e lê os cookies recebidos no array `$_COOKIE`:

```php
<?php

declare(strict_types=1);

// Guarda o tema escolhido por 30 dias
if (isset($_GET['tema']) && in_array($_GET['tema'], ['claro', 'escuro'], true)) {
    setcookie('tema', $_GET['tema'], [
        'expires' => time() + 60 * 60 * 24 * 30,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    header('Location: 05-cookies.php');
    exit;
}

// O cookie vem do navegador e pode ter sido alterado: só aceite valores conhecidos
$tema = in_array($_COOKIE['tema'] ?? null, ['claro', 'escuro'], true) ? $_COOKIE['tema'] : 'claro';
$fundo = $tema === 'escuro' ? '#222' : '#fff';
$texto = $tema === 'escuro' ? '#eee' : '#222';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cookies</title>
    <style>body { background: <?= $fundo ?>; color: <?= $texto ?>; font-family: sans-serif; }</style>
</head>
<body>
    <p>Tema atual: <strong><?= $tema ?></strong></p>
    <p><a href="?tema=claro">Claro</a> | <a href="?tema=escuro">Escuro</a></p>
</body>
</html>
```

As opções do terceiro parâmetro controlam o comportamento do cookie:

| Opção | O que faz |
|---|---|
| `expires` | Momento em que o cookie expira, em segundos desde 1970 (`time()` + duração). Sem ela, o cookie some quando o navegador fecha. |
| `path` | Em quais caminhos do site o cookie é enviado. `/` vale para o site todo. |
| `secure` | Só envia o cookie por HTTPS. Ligue em produção. |
| `httponly` | Impede que JavaScript leia o cookie, o que limita o estrago de um XSS. |
| `samesite` | Controla o envio em requisições vindas de outros sites. `Lax` é um bom padrão e ajuda contra CSRF. |

Dois detalhes confundem quem está começando:

- `setcookie()` envia um cabeçalho, então tem as mesmas regras de `header()`: precisa vir antes de qualquer saída.
- O cookie criado só aparece em `$_COOKIE` na **próxima** requisição, porque `$_COOKIE` contém o que o navegador enviou, e o navegador ainda não tinha o cookie. É mais um bom motivo para redirecionar depois de gravar.

Para apagar um cookie, grave-o de novo com uma data de expiração no passado, como `time() - 3600`.

> **Cuidado:** o usuário pode ver e alterar os cookies no próprio navegador. Por isso, o exemplo confere o valor recebido contra a lista de temas permitidos antes de usá-lo. Nunca guarde em cookies informações sensíveis ou que decidam permissões, como `admin=1`. Para isso existem as sessões.

## 7.8 Sessões

Uma **sessão** guarda dados no **servidor**, e não no navegador. O navegador recebe só um cookie com um identificador aleatório e longo (o *ID de sessão*). A cada requisição, o PHP usa esse identificador para encontrar os dados daquele visitante e os coloca no array `$_SESSION` (Figura 7.3).

![Figura 7.3 – O cookie de sessão e os dados guardados no servidor](../figuras/cap07/sessao.png)

*Fonte: elaborada pelo autor (2026).*

| | Cookie | Sessão |
|---|---|---|
| Onde ficam os dados | No navegador | No servidor |
| O usuário pode alterar? | Sim | Não (só o identificador) |
| Quanto tempo duram | Até a data de expiração | Em geral, até o navegador fechar ou a sessão expirar por inatividade |
| Usos típicos | Preferências, "lembrar de mim" | Login, carrinho de compras, mensagens entre páginas |

Para usar sessões, chame `session_start()` no início do script, antes de qualquer saída. Depois disso, `$_SESSION` funciona como um array comum, que o PHP salva sozinho ao final de cada requisição:

```php
<?php

declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

// Conta quantas vezes este visitante abriu a página
$_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;

if (isset($_GET['zerar'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: 04-sessao.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Sessões</title>
</head>
<body>
    <p>Você abriu esta página <?= $_SESSION['visitas'] ?> vez(es).</p>
    <p>Identificador da sessão: <code><?= htmlspecialchars(session_id()) ?></code></p>
    <p><a href="04-sessao.php">Recarregar</a> | <a href="04-sessao.php?zerar=1">Zerar</a></p>
</body>
</html>
```

Abra a página em uma janela normal e em uma janela anônima: cada uma tem o seu contador, porque cada uma recebeu um identificador diferente.

As opções passadas para `session_start()` deixam o cookie de sessão mais seguro:

- `cookie_httponly`: o JavaScript da página não consegue ler o identificador.
- `cookie_samesite`: o cookie não é enviado em formulários vindos de outros sites.
- `use_strict_mode`: o PHP recusa identificadores que ele mesmo não criou. Sem isso, um atacante poderia "plantar" um identificador conhecido no navegador da vítima e esperar ela fazer login.

Em produção, com HTTPS, acrescente `'cookie_secure' => true`.

Duas operações completam o uso de sessões:

- **Encerrar a sessão (logout):** esvazie o array com `$_SESSION = []` e chame `session_destroy()`, que apaga os dados no servidor.
- **Trocar o identificador no login:** chame `session_regenerate_id(true)` logo depois de confirmar a senha. Assim, o identificador que existia antes do login, e que pode ter vazado, deixa de valer. O Exercício 2 mostra isso na prática.

No projeto, a abertura da sessão ficou em uma função, para que todas as páginas usem as mesmas opções:

```php
/**
 * Inicia a sessão com opções seguras.
 */
function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
```

## 7.9 Mensagens flash

Quando o PHP redireciona depois de um envio (seção 7.6), a página de destino não sabe o que aconteceu. Como mostrar "Mensagem enviada com sucesso!" depois do redirecionamento?

A resposta é a **mensagem flash**: uma mensagem guardada na sessão que é exibida uma única vez e apagada em seguida.

```php
/**
 * Guarda uma mensagem para ser exibida na próxima página (e só nela).
 */
function definirFlash(string $tipo, string $mensagem): void
{
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/**
 * Lê e apaga a mensagem guardada por definirFlash().
 */
function lerFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}
```

O fluxo fica assim: o script que processa o formulário chama `definirFlash('sucesso', '...')` e redireciona. A página de destino chama `lerFlash()` e, se houver mensagem, a exibe. Como `lerFlash()` apaga a mensagem, ela não aparece de novo se o usuário atualizar a página.

## 7.10 Protegendo formulários contra CSRF

Imagine que o seu blog tem um formulário para excluir posts, e você está logado como administrador. Você visita outro site, que tem escondido nele um formulário apontando para o seu blog e um JavaScript que o envia sozinho. O navegador envia a requisição junto com o seu cookie de sessão, e o seu blog acha que foi você quem pediu a exclusão. A Figura 7.4 mostra o ataque e a defesa que você vai ver a seguir.

![Figura 7.4 – Um ataque CSRF, com e sem token](../figuras/cap07/csrf.png)

*Fonte: elaborada pelo autor (2026).*

Esse ataque se chama **CSRF** (*cross-site request forgery*, ou falsificação de requisição entre sites). A opção `samesite` dos cookies já atrapalha bastante o atacante, mas a defesa clássica, recomendada pela OWASP, é o **token CSRF**:

1. O servidor gera um valor aleatório e o guarda na sessão do usuário.
2. Todo formulário inclui esse valor em um campo escondido.
3. Ao receber o envio, o servidor confere se o valor enviado é igual ao da sessão.

O site do atacante não consegue ler o token (ele está na sessão e nas páginas do seu site, às quais o atacante não tem acesso), então não consegue montar um formulário válido.

```php
/**
 * Devolve o token CSRF da sessão, criando um na primeira vez.
 */
function tokenCsrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));

    return $_SESSION['csrf'];
}

/**
 * Confere se o token enviado pelo formulário é o mesmo da sessão.
 */
function csrfValido(?string $tokenEnviado): bool
{
    return is_string($tokenEnviado)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $tokenEnviado);
}
```

Alguns detalhes importantes:

- `random_bytes(32)` gera 32 bytes aleatórios próprios para segurança, e `bin2hex()` os transforma em 64 caracteres hexadecimais. Nunca use `rand()` ou `uniqid()` para isso: os valores deles podem ser adivinhados.
- O operador `??=` só atribui se a chave ainda não existir. Assim, o token é criado uma vez e reaproveitado em todas as páginas da sessão.
- `hash_equals()` compara dois textos sempre no mesmo tempo, não importa em que posição eles diferem. Uma comparação com `===` para na primeira diferença, e um atacante paciente poderia medir esse tempo para descobrir o token caractere por caractere.

No formulário, o token vai em um campo escondido:

```php
<input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">
```

E no processamento, ele é conferido antes de qualquer outra coisa:

```php
if (!csrfValido($_POST['_csrf'] ?? null)) {
    http_response_code(403);
    exit('Sessão expirada. Volte, recarregue a página e tente de novo.');
}
```

## 7.11 Upload de arquivos

Receber arquivos é uma das tarefas mais delicadas de um site, porque você está deixando estranhos gravarem coisas no seu servidor. Vamos por partes.

### O formulário

Um formulário com upload precisa de duas coisas: `method="post"` e o atributo `enctype="multipart/form-data"`. Sem o `enctype`, o navegador envia só o nome do arquivo, e não o conteúdo.

```html
<form method="post" enctype="multipart/form-data">
    <input type="file" name="foto">
    <button>Enviar</button>
</form>
```

### O array `$_FILES`

Os arquivos recebidos chegam no array `$_FILES`, e não em `$_POST`. Para cada campo, há um array com estas informações:

| Chave | Conteúdo |
|---|---|
| `name` | O nome original do arquivo no computador do usuário. |
| `full_path` | O caminho relativo enviado pelo navegador, útil no upload de pastas. |
| `type` | O tipo informado pelo navegador (não confie nele). |
| `tmp_name` | Onde o PHP guardou o arquivo temporariamente no servidor. |
| `error` | O código de erro do upload. `UPLOAD_ERR_OK` (0) significa sucesso. |
| `size` | O tamanho em bytes. |

> **Novidade do PHP 8.1:** a chave `full_path` foi adicionada no PHP 8.1, para permitir o envio de pastas inteiras com o atributo `webkitdirectory` do HTML.

O arquivo temporário é apagado ao final da requisição. Se você quiser mantê-lo, precisa movê-lo para uma pasta definitiva com `move_uploaded_file()`.

O exemplo `06-upload.php` recebe um arquivo e mostra o que o PHP sabe sobre ele:

```php
<?php

declare(strict_types=1);

$mensagem = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $arquivo = $_FILES['foto'] ?? null;

    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        $mensagem = 'Escolha um arquivo.';
    } elseif ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $mensagem = 'Erro no envio (código ' . $arquivo['error'] . ').';
    } else {
        // Confere o tipo real pelo conteúdo, e não pelo nome
        $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
        $mensagem = sprintf(
            'Recebido: %s, %s, %d bytes.',
            $arquivo['name'],
            $tipo,
            $arquivo['size'],
        );
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Upload</title>
</head>
<body>
    <form method="post" enctype="multipart/form-data">
        <input type="file" name="foto">
        <button>Enviar</button>
    </form>

    <?php if ($mensagem !== null): ?>
        <p><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <pre><?= htmlspecialchars(print_r($_FILES, true)) ?></pre>
</body>
</html>
```

Faça uma experiência: renomeie um PDF para `foto.jpg` e envie. O nome diz `.jpg`, e o campo `type` provavelmente também diz `image/jpeg`, porque o navegador deduz o tipo pela extensão. Mas a mensagem mostra `application/pdf`, o tipo verdadeiro, descoberto pelo conteúdo do arquivo.

### Os códigos de erro

| Constante | Valor | Significado |
|---|---|---|
| `UPLOAD_ERR_OK` | 0 | Sucesso. |
| `UPLOAD_ERR_INI_SIZE` | 1 | Maior que `upload_max_filesize`, do `php.ini`. |
| `UPLOAD_ERR_FORM_SIZE` | 2 | Maior que o campo `MAX_FILE_SIZE` do formulário. |
| `UPLOAD_ERR_PARTIAL` | 3 | O envio foi interrompido no meio. |
| `UPLOAD_ERR_NO_FILE` | 4 | Nenhum arquivo foi escolhido. |
| `UPLOAD_ERR_NO_TMP_DIR` | 6 | Falta a pasta temporária no servidor. |
| `UPLOAD_ERR_CANT_WRITE` | 7 | O servidor não conseguiu gravar o arquivo. |
| `UPLOAD_ERR_EXTENSION` | 8 | Uma extensão do PHP interrompeu o envio. |

### Os limites do `php.ini`

Três diretivas controlam o tamanho dos uploads. No ambiente do Capítulo 2, o arquivo `docker/php/php.ini` já define as duas primeiras:

- `upload_max_filesize = 10M`: tamanho máximo de cada arquivo.
- `post_max_size = 12M`: tamanho máximo de toda a requisição, somando arquivos e campos. Precisa ser maior que `upload_max_filesize`.
- `max_file_uploads`: quantos arquivos podem ser enviados de uma vez (o padrão é 20).

> **Cuidado:** quando a requisição inteira passa de `post_max_size`, o PHP descarta tudo: `$_POST` e `$_FILES` chegam **vazios**, sem nenhum código de erro. No projeto deste capítulo, isso faz a verificação do token CSRF falhar, porque o token também se perdeu. Se um formulário com upload "esquecer" todos os campos, desconfie desse limite.

### As regras de um upload seguro

1. **Confira o código de erro** antes de qualquer outra coisa.
2. **Confira o tamanho** no servidor. O campo `MAX_FILE_SIZE` do formulário só serve para avisar o usuário mais cedo; ele pode ser alterado.
3. **Descubra o tipo pelo conteúdo**, com a classe `finfo`, e aceite só uma lista fechada de tipos. Nunca confie na extensão do nome nem no campo `type`.
4. **Nunca use o nome original para gravar.** Ele pode conter caminhos como `../../index.php` ou caracteres estranhos. Gere um nome aleatório e escolha a extensão a partir do tipo verificado.
5. **Grave fora da pasta pública.** Se um arquivo malicioso conseguir passar e estiver em `public/`, alguém pode abri-lo pelo navegador, e um `.php` seria executado. Fora de `public/`, ele só é entregue quando o seu código decidir.
6. **Use `move_uploaded_file()`**, que só aceita arquivos que realmente vieram de um upload.

A Figura 7.5 resume essas verificações na ordem em que acontecem.

![Figura 7.5 – As verificações de um upload seguro](../figuras/cap07/upload-seguro.png)

*Fonte: elaborada pelo autor (2026).*

O projeto a seguir aplica todas essas regras. No Capítulo 21, os arquivos vão para o Amazon S3, em vez do disco do servidor.

## 7.12 Projeto prático: formulário de contato

Todo blog tem uma página "Fale conosco". Vamos construir a do nosso, com tudo o que este capítulo mostrou:

- campos de nome, e-mail, assunto e mensagem, todos validados no servidor;
- mensagens de erro ao lado de cada campo, sem perder o que o usuário digitou;
- anexo opcional (PDF, JPG ou PNG, até 2 MB);
- proteção contra XSS e CSRF;
- Post/Redirect/Get com mensagem flash de sucesso.

A estrutura do projeto é esta:

```
cap07/projeto/
├── public/
│   └── index.php          a página do formulário
├── src/
│   ├── web.php            funções de web: e(), sessão, CSRF, flash, redirecionar
│   └── contato.php        regras do formulário de contato
└── storage/
    └── uploads/           anexos recebidos (fora da pasta pública)
```

Só a pasta `public` fica acessível pelo navegador. O código das regras e os arquivos enviados ficam fora dela. É a mesma organização que o blog vai usar.

Para rodar:

```bash
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap07/projeto/public
```

E abra `http://localhost:8000`. Você verá o formulário da Figura 7.6.

![Figura 7.6 – O formulário de contato](../figuras/cap07/tela-contato-vazio.png)

*Fonte: elaborada pelo autor (2026).*

### As funções de web

O arquivo `src/web.php` reúne as funções que você viu ao longo do capítulo: `e()` (seção 7.5), `redirecionar()` (7.6), `iniciarSessao()` (7.8), `definirFlash()` e `lerFlash()` (7.9), `tokenCsrf()` e `csrfValido()` (7.10). Elas não têm nada de específico do formulário de contato e serão reaproveitadas em outros formulários, como mostram os exercícios.

### As regras do contato

O arquivo `src/contato.php` começa com as constantes que definem as regras:

```php
<?php

declare(strict_types=1);

const ASSUNTOS = [
    'duvida' => 'Dúvida',
    'orcamento' => 'Orçamento',
    'sugestao' => 'Sugestão',
];

const TIPOS_DE_ANEXO = [
    'application/pdf' => 'pdf',
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
];

const TAMANHO_MAXIMO_ANEXO = 2 * 1024 * 1024; // 2 MB
```

`ASSUNTOS` serve para duas coisas: montar as opções do `<select>` e validar o valor recebido. `TIPOS_DE_ANEXO` liga cada tipo aceito à extensão que o arquivo vai receber ao ser gravado.

Em seguida, duas funções tratam os dados de texto. A primeira lê e limpa os dados recebidos, garantindo que todas as chaves existam e sejam strings, mesmo que o atacante envie um formulário incompleto. A segunda devolve um array de erros, indexado pelo nome do campo:

```php
/**
 * Limpa os dados recebidos do formulário.
 *
 * @return array{nome: string, email: string, assunto: string, mensagem: string}
 */
function lerDadosDoContato(array $entrada): array
{
    return [
        'nome' => trim((string) ($entrada['nome'] ?? '')),
        'email' => trim((string) ($entrada['email'] ?? '')),
        'assunto' => (string) ($entrada['assunto'] ?? ''),
        'mensagem' => trim((string) ($entrada['mensagem'] ?? '')),
    ];
}

/**
 * Valida os dados do contato.
 *
 * @return array<string, string> mensagens de erro, indexadas pelo nome do campo
 */
function validarContato(array $dados): array
{
    $erros = [];

    if (mb_strlen($dados['nome']) < 3) {
        $erros['nome'] = 'Informe o seu nome, com pelo menos 3 letras.';
    }

    if (filter_var($dados['email'], FILTER_VALIDATE_EMAIL) === false) {
        $erros['email'] = 'Informe um e-mail válido.';
    }

    if (!array_key_exists($dados['assunto'], ASSUNTOS)) {
        $erros['assunto'] = 'Escolha um assunto da lista.';
    }

    $tamanho = mb_strlen($dados['mensagem']);

    if ($tamanho < 10 || $tamanho > 2000) {
        $erros['mensagem'] = 'A mensagem deve ter entre 10 e 2.000 caracteres.';
    }

    return $erros;
}
```

Um array de erros vazio significa que está tudo certo. Essa forma de validar, com uma função que recebe dados e devolve erros, sem mexer em HTML nem em superglobais, é fácil de testar. No Capítulo 16 você vai escrever testes automatizados para ela.

A última função cuida do anexo, seguindo as regras da seção 7.11:

```php
/**
 * Valida e salva o anexo enviado, se houver.
 *
 * @return array{arquivo: ?string, erro: ?string}
 */
function salvarAnexo(?array $arquivo, string $pastaDestino): array
{
    if ($arquivo === null || $arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return ['arquivo' => null, 'erro' => null];
    }

    if ($arquivo['error'] === UPLOAD_ERR_INI_SIZE || $arquivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ter no máximo 2 MB.'];
    }

    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        return ['arquivo' => null, 'erro' => 'Não foi possível receber o anexo. Tente de novo.'];
    }

    if ($arquivo['size'] > TAMANHO_MAXIMO_ANEXO) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ter no máximo 2 MB.'];
    }

    // O tipo é descoberto pelo conteúdo do arquivo, e não pelo nome
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $extensao = TIPOS_DE_ANEXO[$tipo] ?? null;

    if ($extensao === null) {
        return ['arquivo' => null, 'erro' => 'O anexo deve ser PDF, JPG ou PNG.'];
    }

    // Nome aleatório: o nome original nunca é usado para gravar
    $nomeSalvo = bin2hex(random_bytes(16)) . '.' . $extensao;

    if (!move_uploaded_file($arquivo['tmp_name'], $pastaDestino . '/' . $nomeSalvo)) {
        return ['arquivo' => null, 'erro' => 'Não foi possível salvar o anexo.'];
    }

    return ['arquivo' => $nomeSalvo, 'erro' => null];
}
```

A função devolve um array com duas chaves: o nome do arquivo salvo ou a mensagem de erro. Se nenhum arquivo foi escolhido, ela devolve as duas como `null`, já que o anexo é opcional. A anotação `@return array{arquivo: ?string, erro: ?string}` documenta esse formato. No Capítulo 12, você vai trocar arrays como este por objetos com propriedades tipadas.

### A página

O arquivo `public/index.php` junta tudo. A parte de cima processa o envio:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contato.php';

const PASTA_UPLOADS = __DIR__ . '/../storage/uploads';

iniciarSessao();

$dados = lerDadosDoContato([]);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        exit('Sessão expirada. Volte, recarregue a página e tente de novo.');
    }

    $dados = lerDadosDoContato($_POST);
    $erros = validarContato($dados);

    if ($erros === []) {
        $anexo = salvarAnexo($_FILES['anexo'] ?? null, PASTA_UPLOADS);

        if ($anexo['erro'] !== null) {
            $erros['anexo'] = $anexo['erro'];
        }
    }

    if ($erros === []) {
        // Aqui a mensagem seria salva ou enviada por e-mail (Capítulo 8)
        $complemento = isset($anexo['arquivo']) ? ' O anexo foi recebido.' : '';
        definirFlash('sucesso', "Obrigado, {$dados['nome']}! Sua mensagem foi enviada.$complemento");
        redirecionar('/');
    }
}

$flash = lerFlash();
?>
```

Acompanhe o fluxo:

1. Na primeira visita (`GET`), `$dados` começa com todos os campos vazios (`lerDadosDoContato([])`) e não há erros. O script pula o `if` e mostra o formulário.
2. No envio (`POST`), o token CSRF é conferido primeiro. Se falhar, a página para ali, com o código 403.
3. Os dados são lidos e validados. O anexo só é processado se os campos de texto estiverem corretos, para não gravar arquivos de envios que serão recusados.
4. Se não houver erros, a mensagem flash é definida e o navegador é redirecionado. Se houver, o script segue para o HTML, que mostra o formulário com os erros e com os valores digitados.

Repare que o nome do usuário vai para a mensagem flash sem escape. Isso está certo: o escape acontece na **saída**, quando a mensagem é colocada no HTML com `e()`. Escapar na entrada e na saída geraria textos como `&amp;amp;`.

A parte de baixo é o HTML. Este é o trecho de um dos campos (o arquivo completo está no repositório):

```php
<form method="post" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="_csrf" value="<?= e(tokenCsrf()) ?>">

    <label for="nome">Nome</label>
    <input type="text" id="nome" name="nome" value="<?= e($dados['nome']) ?>"
           class="<?= isset($erros['nome']) ? 'campo-com-erro' : '' ?>">
    <?php if (isset($erros['nome'])): ?><p class="erro"><?= e($erros['nome']) ?></p><?php endif; ?>
```

E este é o `<select>` de assuntos, montado a partir da constante `ASSUNTOS`, com a opção escolhida marcada:

```php
<select id="assunto" name="assunto" class="<?= isset($erros['assunto']) ? 'campo-com-erro' : '' ?>">
    <option value="">Escolha...</option>
    <?php foreach (ASSUNTOS as $valor => $rotulo): ?>
        <option value="<?= e($valor) ?>" <?= $dados['assunto'] === $valor ? 'selected' : '' ?>><?= e($rotulo) ?></option>
    <?php endforeach; ?>
</select>
```

O campo de anexo vem acompanhado do campo escondido `MAX_FILE_SIZE`, que precisa aparecer **antes** do `<input type="file">`:

```php
<input type="hidden" name="MAX_FILE_SIZE" value="<?= TAMANHO_MAXIMO_ANEXO ?>">
<input type="file" id="anexo" name="anexo" accept=".pdf,.jpg,.jpeg,.png">
```

O atributo `novalidate` do formulário desliga a validação do navegador. Ele está ali só para você conseguir testar a validação do servidor enviando dados errados. Em um site de verdade, você pode removê-lo e deixar as duas validações funcionando juntas.

### Testando o formulário

Faça estes testes no navegador:

1. Envie o formulário vazio. Todos os campos obrigatórios devem mostrar um erro.
2. Preencha só o nome com "Al" e um e-mail inválido. Os erros aparecem, e o que você digitou continua nos campos.
3. Digite `<script>alert(1)</script>` no nome e envie com algum erro em outro campo. O texto aparece no campo, mas o script não é executado.
4. Envie tudo certo, com um PDF. A página é redirecionada e mostra a mensagem de sucesso. Confira o arquivo em `storage/uploads`, com um nome aleatório. Agora aperte F5: a mensagem some, e nada é reenviado.
5. Renomeie um arquivo de texto para `.jpg` e envie como anexo. O erro "O anexo deve ser PDF, JPG ou PNG" aparece.
6. Abra as ferramentas de desenvolvedor do navegador (F12), apague o valor do campo `_csrf` e envie. A página responde com o erro 403.

As Figuras 7.7 e 7.8 mostram o resultado dos testes 2 e 4.

![Figura 7.7 – O formulário com erros de validação](../figuras/cap07/tela-contato-erros.png)

*Fonte: elaborada pelo autor (2026).*

![Figura 7.8 – A mensagem flash depois do envio](../figuras/cap07/tela-contato-sucesso.png)

*Fonte: elaborada pelo autor (2026).*

> **Cuidado:** neste capítulo, o servidor embutido roda como o usuário `root` do contêiner, que pode gravar em qualquer pasta. Quando o blog rodar no PHP-FPM, atrás do Nginx, o PHP roda como o usuário `www-data`, e a pasta de uploads precisa ter permissão de escrita para ele. A Parte 6 cuida disso.

Por enquanto, a mensagem não é guardada em lugar nenhum: ela se perde depois do redirecionamento. No Capítulo 8, você vai gravar as mensagens recebidas em um arquivo JSON e exportá-las para CSV. No Capítulo 10, elas vão para o PostgreSQL.

## Resumo

- A web funciona com requisições e respostas HTTP. Cada requisição é independente: o script começa do zero a cada página.
- `$_GET` traz os dados da URL, `$_POST` os dados de formulários enviados com `POST`, e `$_SERVER['REQUEST_METHOD']` diz qual método foi usado.
- Use `GET` para ler e `POST` para alterar.
- Todo dado vindo do usuário pode ter sido alterado. Valide na entrada (`filter_var()`, listas de valores permitidos, tamanhos com `mb_strlen()`) e escape na saída com `htmlspecialchars()`, ou com a função `e()`.
- Depois de processar um `POST`, redirecione com o código 303 (Post/Redirect/Get). `header()` e `setcookie()` precisam vir antes de qualquer saída.
- Cookies ficam no navegador e podem ser alterados pelo usuário. Sessões ficam no servidor, e o navegador guarda só o identificador.
- Inicie sessões com `cookie_httponly`, `cookie_samesite` e `use_strict_mode`, e troque o identificador no login com `session_regenerate_id(true)`.
- Mensagens flash ficam na sessão e são exibidas uma única vez.
- Tokens CSRF, gerados com `random_bytes()` e comparados com `hash_equals()`, impedem que outros sites enviem formulários em nome do usuário.
- Em uploads, confira o erro e o tamanho, descubra o tipo com `finfo`, gere um nome aleatório e grave fora da pasta pública com `move_uploaded_file()`.

## Exercícios

1. Crie uma página de inscrição na newsletter do blog, com um único campo de e-mail. Valide o e-mail, mantenha o valor digitado quando houver erro, proteja o formulário com token CSRF e, em caso de sucesso, redirecione mostrando a mensagem flash "Pronto! Enviaremos as novidades para (e-mail)". Reaproveite as funções de `projeto/src/web.php`.
2. Crie uma página de login com um único usuário guardado em uma constante: o e-mail `ana@exemplo.com` e o hash da senha `segredo123`, gerado com `password_hash()`. Confira a senha com `password_verify()`, troque o identificador da sessão no login e mostre "Bem-vindo, (e-mail)!" com um botão "Sair" que encerra a sessão. Dica: em caso de erro, mostre a mesma mensagem para e-mail e senha errados.
3. Crie uma página que mostre "Esta é a sua primeira visita" ou "Sua última visita foi em 05/12/2026 às 14:30", guardando o momento da visita em um cookie que dure um ano. Lembre-se de que o cookie pode ter sido alterado: aceite só um número inteiro.
4. Escreva a função `validarIdade(mixed $valor): ?int`, que usa `filter_var()` para aceitar só inteiros de 0 a 130 e devolve `null` para qualquer outro valor. Teste com `'30'`, `' 42 '`, `'131'`, `'-1'`, `'25.5'`, `'abc'` e `''`.
5. Desafio: crie uma página que aceite até 3 anexos de uma vez, usando `<input type="file" name="anexos[]" multiple>`. Use `print_r($_FILES)` para descobrir como o PHP organiza vários arquivos de um mesmo campo, escreva uma função que transforme essa estrutura em uma lista de arquivos no formato de um upload simples e reaproveite `salvarAnexo()` para cada um.

As respostas estão na pasta `codigo/cap07/respostas` do repositório. Para rodá-las, sirva a pasta `cap07` inteira: `docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap07` e abra, por exemplo, `http://localhost:8000/respostas/01-newsletter.php`. A resposta do Exercício 4 roda no terminal: `docker compose exec php php cap07/respostas/04-idade.php`.

## Referências

MOZILLA. **Overview of HTTP**. MDN Web Docs. [*S. l.*], 2026a. Disponível em: https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Overview. Acesso em: 5 dez. 2026.

MOZILLA. **303 See Other**. MDN Web Docs. [*S. l.*], 2026b. Disponível em: https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/303. Acesso em: 5 dez. 2026.

MOZILLA. **Using HTTP cookies**. MDN Web Docs. [*S. l.*], 2026c. Disponível em: https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/Cookies. Acesso em: 5 dez. 2026.

OWASP FOUNDATION. **Cross Site Scripting Prevention Cheat Sheet**. OWASP Cheat Sheet Series. [*S. l.*], 2026a. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html. Acesso em: 5 dez. 2026.

OWASP FOUNDATION. **Cross-Site Request Forgery Prevention Cheat Sheet**. OWASP Cheat Sheet Series. [*S. l.*], 2026b. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html. Acesso em: 5 dez. 2026.

OWASP FOUNDATION. **File Upload Cheat Sheet**. OWASP Cheat Sheet Series. [*S. l.*], 2026c. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/File_Upload_Cheat_Sheet.html. Acesso em: 5 dez. 2026.

OWASP FOUNDATION. **Session Management Cheat Sheet**. OWASP Cheat Sheet Series. [*S. l.*], 2026d. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html. Acesso em: 5 dez. 2026.

PHP GROUP. **Variáveis de fontes externas**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/language.variables.external.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Filtros de validação**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/filter.filters.validate.php. Acesso em: 5 dez. 2026.

PHP GROUP. **htmlspecialchars**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/function.htmlspecialchars.php. Acesso em: 5 dez. 2026.

PHP GROUP. **setcookie**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/function.setcookie.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Sessões**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/book.session.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Gerenciamento de sessões seguro**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/features.session.security.management.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Upload de arquivos**. Manual do PHP. [*S. l.*], 2026g. Disponível em: https://www.php.net/manual/pt_BR/features.file-upload.php. Acesso em: 5 dez. 2026.

PHP GROUP. **request_parse_body**. Manual do PHP. [*S. l.*], 2026h. Disponível em: https://www.php.net/manual/pt_BR/function.request-parse-body.php. Acesso em: 5 dez. 2026.
