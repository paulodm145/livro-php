# Capítulo 1: Primeiros passos com PHP

Neste capítulo, você vai:

- entender o que é o PHP e de onde ele veio;
- ver como um navegador e um servidor conversam na web, e onde o PHP entra nessa conversa;
- conhecer as principais novidades da série PHP 8;
- rodar o seu primeiro script, no terminal e no navegador;
- construir uma página pessoal que muda sozinha conforme o dia e a hora.

**Pré-requisitos:** nenhum conhecimento de programação. Você só precisa ter o Docker instalado. Se ainda não tem, siga o guia oficial do Docker Desktop para o seu sistema (DOCKER, 2026a). No Capítulo 2, você vai entender o Docker em detalhes. Por enquanto, basta copiar os comandos.

**Código do capítulo:** pasta `codigo/cap01` do repositório do livro.

## 1.1 O que é PHP

PHP é uma linguagem de programação criada para a web. O código PHP roda no **servidor**, e não no navegador: quando alguém abre uma página, o servidor executa o PHP, gera o HTML e envia apenas o resultado. Quem visita o site nunca vê o código PHP, só o HTML que ele produziu.

A história começa em 1994, quando o programador Rasmus Lerdorf escreveu um conjunto de pequenos programas em C para acompanhar as visitas ao seu currículo online. Ele chamou esse conjunto de *Personal Home Page Tools*, ou "PHP Tools" (PHP GROUP, 2026a). O projeto cresceu, ganhou colaboradores e, em 1998, o PHP 3 foi reescrito por Andi Gutmans e Zeev Suraski e se tornou a base da linguagem que conhecemos. O nome também mudou: hoje PHP significa *PHP: Hypertext Preprocessor*, um acrônimo recursivo, em que a própria sigla aparece dentro do nome.

Desde então, vieram versões importantes. O PHP 5, de 2004, trouxe um modelo de orientação a objetos completo. O PHP 7, de 2015, deixou a linguagem até duas vezes mais rápida que o PHP 5.6 (PHP GROUP, 2026a). A série PHP 8, iniciada em 2020, é o assunto deste livro.

Embora tenha nascido para a web, o PHP também roda no terminal, como qualquer outra linguagem. Você vai usar as duas formas neste livro: scripts de terminal para aprender os fundamentos e páginas web para os projetos.

> **Boa prática:** quando tiver dúvida sobre uma função, consulte o manual oficial em https://www.php.net/manual/pt_BR/ (PHP GROUP, 2026b). Ele está em português, tem exemplos em todas as páginas e é a referência mais confiável sobre a linguagem.

## 1.2 Como a web funciona

Para entender onde o PHP entra, você precisa conhecer a conversa entre o navegador e o servidor. Essa conversa segue um protocolo chamado **HTTP** e acontece sempre em duas etapas: uma **requisição** e uma **resposta** (MOZILLA, 2026).

1. Você digita um endereço no navegador, por exemplo `https://exemplo.com.br/contato`.
2. O navegador envia uma **requisição** HTTP ao servidor desse endereço. Ela diz o que o navegador quer: o método (`GET` para buscar uma página), o caminho (`/contato`) e alguns cabeçalhos com informações extras.
3. O servidor web, como o Nginx ou o Apache, recebe a requisição. Se o caminho aponta para um arquivo PHP, ele repassa o trabalho para o interpretador PHP.
4. O PHP executa o código. Nesse momento, ele pode consultar um banco de dados, ler arquivos e tomar decisões. No fim, produz um texto, quase sempre HTML.
5. O servidor envia esse texto de volta ao navegador como **resposta** HTTP, junto com um código de status (`200` para sucesso, `404` para página não encontrada).
6. O navegador lê o HTML e desenha a página na tela.

A Figura 1.1 mostra essa conversa do começo ao fim.

![Figura 1.1 – O caminho de uma requisição até a resposta](../figuras/cap01/web-requisicao-resposta.png)

*Fonte: elaborada pelo autor (2026).*

Uma requisição simplificada se parece com isto:

```http
GET /contato HTTP/1.1
Host: exemplo.com.br
Accept: text/html
```

E a resposta, com isto:

```http
HTTP/1.1 200 OK
Content-Type: text/html; charset=UTF-8

<!DOCTYPE html>
<html>
  <body><h1>Fale conosco</h1></body>
</html>
```

Repare em um ponto importante: o PHP roda **uma vez por requisição**. Cada vez que alguém abre ou atualiza a página, o ciclo inteiro acontece de novo, e o PHP pode gerar um HTML diferente a cada vez. É isso que torna uma página **dinâmica**. Uma página **estática**, em HTML puro, devolve sempre o mesmo conteúdo.

## 1.3 O que mudou no PHP 8

A série 8 transformou a forma de escrever PHP. A cada ano, sai uma versão nova, sempre no fim de novembro ou no começo de dezembro (PHP.WATCH, 2026a). A tabela abaixo mostra os destaques de cada uma. Não se preocupe se os nomes ainda não fizerem sentido: todos aparecem ao longo do livro, e o capítulo onde cada um é explicado está indicado.

| Versão | Lançamento | Destaques | Onde aparece no livro |
| --- | --- | --- | --- |
| 8.0 | nov. 2020 | Argumentos nomeados, expressão `match`, union types, promoção de propriedades no construtor, compilador JIT | Caps. 4, 6 e 12 |
| 8.1 | nov. 2021 | Enums, propriedades `readonly`, tipo de retorno `never`, Fibers | Caps. 12 a 14 |
| 8.2 | dez. 2022 | Classes `readonly`, tipos DNF, extensão `random` | Caps. 12 e 13 |
| 8.3 | nov. 2023 | Constantes de classe tipadas | Cap. 12 |
| 8.4 | nov. 2024 | Property hooks, visibilidade assimétrica, novas funções de array como `array_find` | Caps. 5 e 12 |
| 8.5 | nov. 2025 | Operador pipe (`\|>`), extensão URI | Cap. 6 |
| 8.6 | nov. 2026 | Função `clamp()`, enum `SortDirection`, mensagens de erro do `json_decode` com a posição do problema | Caps. 3, 5 e 8 |

Fontes: PHP.Watch (2026a; 2026b).

> **Novidade do PHP 8.x:** ao longo do livro, toda caixa como esta indica um recurso recente e a versão em que ele surgiu. Se você trabalhar em um servidor com uma versão mais antiga, saberá na hora o que pode e o que não pode usar.

## 1.4 Seu primeiro script no terminal

Chegou a hora de escrever código. Crie uma pasta chamada `cap01` em qualquer lugar do seu computador e, dentro dela, um arquivo chamado `ola.php` com o conteúdo abaixo:

```php
<?php

// Meu primeiro script em PHP
echo "Olá, mundo!\n";
echo "Estou rodando o PHP " . PHP_VERSION . "\n";
```

Agora abra o terminal **dentro da pasta `cap01`** e execute:

```bash
docker run --rm -v "$PWD":/app -w /app php:8.6-cli php ola.php
```

No Windows, use o PowerShell e troque `"$PWD"` por `"${PWD}"`. Na primeira vez, o Docker baixa a imagem do PHP, o que pode levar alguns minutos. Depois disso, o comando roda na hora. O resultado será como o da Figura 1.2.

![Figura 1.2 – O primeiro script rodando no terminal](../figuras/cap01/terminal-ola.png)

*Fonte: elaborada pelo autor (2026).*

O número da versão pode terminar diferente, de acordo com a atualização mais recente da imagem.

Esse comando pede ao Docker para criar um contêiner com a imagem oficial do PHP 8.6 (`php:8.6-cli`) (DOCKER, 2026b), deixar a sua pasta visível dentro dele (`-v "$PWD":/app`), executar `php ola.php` e apagar o contêiner ao terminar (`--rm`). No Capítulo 2, você vai entender cada parte com calma.

Agora veja o que cada linha do script faz:

- `<?php` abre um bloco de código PHP. Tudo o que vem depois dessa marca é tratado como código.
- `// Meu primeiro script em PHP` é um **comentário**. O PHP ignora tudo o que vem depois de `//` na mesma linha. Comentários servem para explicar o código para quem vai lê-lo.
- `echo` envia um texto para a saída, que aqui é o terminal.
- `"Olá, mundo!\n"` é um texto entre aspas, chamado de **string**. O `\n` representa uma quebra de linha.
- `PHP_VERSION` é uma **constante** que o próprio PHP oferece, com a versão em uso.
- O ponto (`.`) junta duas strings em uma só. Essa operação se chama **concatenação**.
- O ponto e vírgula (`;`) termina cada instrução. Esquecer o ponto e vírgula é o erro mais comum de quem está começando.

> **Boa prática:** em arquivos que contêm só PHP, não feche o bloco com `?>` no fim. Se sobrar um espaço ou uma linha em branco depois do `?>`, ele vai parar na saída e pode causar erros difíceis de encontrar. O guia de estilo da comunidade, a PSR-12, recomenda omitir essa marca (PHP FRAMEWORK INTEROP GROUP, 2026).

## 1.5 PHP no navegador

Agora vamos ver o PHP fazendo o trabalho para o qual foi criado: gerar páginas web. Na mesma pasta, crie o arquivo `index.php`:

```php
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meu primeiro PHP na web</title>
</head>
<body>
    <h1>Olá, navegador!</h1>
    <p>Esta página foi gerada pelo PHP <?= PHP_VERSION ?>.</p>
    <p>Agora são <?= date('H:i:s') ?> no servidor.</p>
</body>
</html>
```

Esse arquivo é quase todo HTML. O PHP aparece só em dois pontos, dentro das marcas `<?= ... ?>`. Essa forma curta significa "execute isto e escreva o resultado aqui". Ela equivale a `<?php echo ...; ?>`.

O PHP tem um servidor web embutido, ótimo para estudar. Para iniciá-lo dentro do Docker, execute:

```bash
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app php:8.6-cli php -S 0.0.0.0:8000
```

Abra o navegador em `http://localhost:8000`. Você verá a página com a versão do PHP e a hora do servidor. Atualize a página algumas vezes e observe os segundos mudando: a cada atualização, o navegador faz uma nova requisição, e o PHP gera um HTML novo.

Agora clique com o botão direito na página e escolha **Exibir código-fonte**. Não há nenhum `<?=` ali, só HTML puro com a hora já preenchida. Isso confirma o que vimos na seção 1.2: o PHP roda no servidor, e o navegador recebe apenas o resultado.

Para parar o servidor, volte ao terminal e pressione `Ctrl+C`.

> **Cuidado:** o servidor embutido do PHP serve apenas para desenvolvimento. Em produção, use um servidor web de verdade, como o Nginx ou o Apache. É o que você vai configurar no Capítulo 2.

> **Cuidado:** a hora exibida pode estar algumas horas adiantada ou atrasada. O contêiner usa o fuso horário UTC por padrão. No projeto prático, você vai aprender a escolher o fuso horário de Brasília.

## 1.6 Projeto prático: página pessoal dinâmica

Agora você vai construir uma página de apresentação pessoal que muda sozinha. Ela vai:

- cumprimentar o visitante com "Bom dia", "Boa tarde" ou "Boa noite", conforme a hora;
- mostrar a data de hoje por extenso, em português;
- calcular há quantos anos você estuda programação;
- listar o que você está aprendendo.

Este projeto usa alguns recursos que só serão explicados com calma nos próximos capítulos, como variáveis, condições, listas e repetições. Não tem problema: leia os comentários, digite o código e veja o resultado. Quando você chegar aos Capítulos 3, 4 e 5, vai reconhecer cada parte.

Crie uma pasta `projeto` dentro de `cap01` e, nela, o arquivo `index.php`. Vamos montá-lo em quatro partes.

### Parte 1: os seus dados

```php
<?php

// Fuso horário usado em todas as datas desta página
date_default_timezone_set('America/Sao_Paulo');

// 1. Dados pessoais: troque pelos seus
$nome = 'Maria Silva';
$profissao = 'Estudante de programação';
$cidade = 'Vitória - ES';
$anoQueComecei = 2025;
$interesses = ['PHP', 'Banco de dados', 'Docker'];
```

Cada linha que começa com `$` cria uma **variável**, um nome que guarda um valor para ser usado depois. `$nome` guarda um texto, `$anoQueComecei` guarda um número e `$interesses` guarda uma lista de textos, chamada de **array**. A primeira linha ajusta o fuso horário para o de Brasília, para que a hora fique certa.

### Parte 2: a saudação

```php
// 2. Saudação de acordo com a hora atual
$hora = (int) date('G');

if ($hora < 12) {
    $saudacao = 'Bom dia';
} elseif ($hora < 18) {
    $saudacao = 'Boa tarde';
} else {
    $saudacao = 'Boa noite';
}
```

A função `date('G')` devolve a hora atual, de 0 a 23, e o `(int)` garante que ela seja tratada como número. Em seguida, o `if` toma uma decisão: se a hora for menor que 12, a saudação é "Bom dia"; se não, mas for menor que 18, é "Boa tarde"; nos demais casos, é "Boa noite".

### Parte 3: a data por extenso

```php
// 3. Data por extenso em português
$diasDaSemana = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$meses = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

$diaDaSemana = $diasDaSemana[(int) date('w')];
$mes = $meses[(int) date('n')];
$dataPorExtenso = $diaDaSemana . ', ' . date('j') . ' de ' . $mes . ' de ' . date('Y');

// 4. Há quanto tempo estou estudando
$anosEstudando = (int) date('Y') - $anoQueComecei;
?>
```

A função `date()` devolve os nomes de dias e meses em inglês. Para escrevê-los em português, criamos duas listas. `date('w')` devolve o número do dia da semana (0 para domingo, 6 para sábado), e usamos esse número para buscar o nome certo na lista. Os meses funcionam igual, mas começam em 1, por isso o `1 =>` no início da lista. Por fim, juntamos tudo com o ponto, como no `ola.php`.

A marca `?>` no fim fecha o bloco PHP, porque a partir daqui vem o HTML.

### Parte 4: o HTML

```php
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $nome ?></title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 3rem auto; padding: 0 1rem; line-height: 1.6; color: #222; }
        .data { color: #666; font-size: .9rem; }
        h1 { margin-bottom: 0; }
        .profissao { margin-top: 0; color: #4f5b93; font-weight: bold; }
    </style>
</head>
<body>
    <p class="data">Hoje é <?= $dataPorExtenso ?>.</p>

    <h1><?= $saudacao ?>! Eu sou <?= $nome ?>.</h1>
    <p class="profissao"><?= $profissao ?></p>

    <p>Moro em <?= $cidade ?> e comecei a estudar programação em <?= $anoQueComecei ?>.</p>

    <?php if ($anosEstudando === 0): ?>
        <p>Este é o meu primeiro ano estudando programação.</p>
    <?php else: ?>
        <p>Estudo programação há <?= $anosEstudando ?> <?= $anosEstudando === 1 ? 'ano' : 'anos' ?>.</p>
    <?php endif; ?>

    <h2>O que estou aprendendo</h2>
    <ul>
        <?php foreach ($interesses as $interesse): ?>
            <li><?= $interesse ?></li>
        <?php endforeach; ?>
    </ul>

    <footer>
        <p class="data">Página gerada pelo PHP <?= PHP_VERSION ?> às <?= date('H:i') ?>.</p>
    </footer>
</body>
</html>
```

No HTML, o PHP aparece em três formas:

- `<?= $nome ?>` escreve o valor de uma variável na página.
- `<?php if (...): ?> ... <?php else: ?> ... <?php endif; ?>` mostra um trecho de HTML ou outro, conforme uma condição. Essa forma, com dois-pontos e `endif`, é a mais legível quando o PHP está misturado ao HTML.
- `<?php foreach (...): ?> ... <?php endforeach; ?>` repete um trecho de HTML para cada item da lista. Aqui, ele cria um `<li>` para cada interesse.

O trecho `$anosEstudando === 1 ? 'ano' : 'anos'` é uma forma curta de `if`: se o número for 1, escreve "ano"; se não, escreve "anos".

### Rodando o projeto

No terminal, entre na pasta `projeto` e inicie o servidor:

```bash
docker run --rm -p 8000:8000 -v "$PWD":/app -w /app php:8.6-cli php -S 0.0.0.0:8000
```

Abra `http://localhost:8000`. Você verá uma página como a da Figura 1.3.

![Figura 1.3 – A página pessoal gerada pelo PHP](../figuras/cap01/tela-pagina-pessoal.png)

*Fonte: elaborada pelo autor (2026).*

Troque os dados da Parte 1 pelos seus, salve o arquivo e atualize o navegador. Não é preciso reiniciar o servidor: o PHP lê o arquivo de novo a cada requisição.

> **Cuidado:** nesta página, todos os textos exibidos foram escritos por você, no próprio código. Quando os dados vierem do visitante, por exemplo de um formulário, escrevê-los direto com `<?= ?>` abre uma falha de segurança chamada XSS. No Capítulo 7, você vai aprender a evitá-la com a função `htmlspecialchars()`.

## Resumo

- O PHP é uma linguagem que roda no servidor. Ele gera o HTML, e o navegador recebe apenas o resultado.
- A web funciona com requisições e respostas HTTP. O PHP roda uma vez a cada requisição, por isso pode gerar uma página diferente a cada visita.
- A série PHP 8 trouxe recursos como `match`, enums, `readonly`, property hooks e o operador pipe. A versão usada neste livro é a 8.6.
- Todo código PHP começa com `<?php`, e cada instrução termina com `;`.
- `echo` e `<?= ?>` escrevem valores na saída.
- Com o Docker, você roda o PHP 8.6 sem instalar nada além do próprio Docker.

## Exercícios

1. Altere o `ola.php` para exibir também o seu nome e a sua cidade, cada um em uma linha.
2. Na página do projeto, troque a cor do nome da profissão e acrescente mais dois itens à lista de interesses.
3. Acrescente à página uma frase que mostre o nome do mês atual, por exemplo: "Estamos em dezembro".
4. Mude a saudação para que, entre meia-noite e 5h59, a página mostre "Boa madrugada".
5. Desafio: use `date('z')`, que devolve o dia do ano começando em 0, para mostrar uma frase como "Hoje é o 339º dia do ano". Dica: some 1 ao valor.

As respostas estão na pasta `codigo/cap01/respostas` do repositório.

## Referências

DOCKER. **Docker Desktop**. [*S. l.*], 2026a. Disponível em: https://docs.docker.com/desktop/. Acesso em: 5 dez. 2026.

DOCKER. **php: Docker Official Image**. [*S. l.*], 2026b. Disponível em: https://hub.docker.com/_/php. Acesso em: 5 dez. 2026.

MOZILLA. **Uma visão geral do HTTP**. MDN Web Docs. [*S. l.*], 2026. Disponível em: https://developer.mozilla.org/pt-BR/docs/Web/HTTP/Guides/Overview. Acesso em: 5 dez. 2026.

PHP FRAMEWORK INTEROP GROUP. **PSR-12**: Extended Coding Style. [*S. l.*], 2026. Disponível em: https://www.php-fig.org/psr/psr-12/. Acesso em: 5 dez. 2026.

PHP GROUP. **História do PHP**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/history.php.php. Acesso em: 5 dez. 2026.

PHP GROUP. **Manual do PHP**. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP Versions**. [*S. l.*], 2026a. Disponível em: https://php.watch/versions. Acesso em: 5 dez. 2026.

PHP.WATCH. **PHP 8.6**. [*S. l.*], 2026b. Disponível em: https://php.watch/versions/8.6. Acesso em: 5 dez. 2026.
