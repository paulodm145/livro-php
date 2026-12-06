# Capítulo 10: PHP e PostgreSQL com PDO

Neste capítulo, você vai:

- conectar o PHP ao PostgreSQL com a extensão PDO;
- consultar dados e escolher o formato em que eles chegam ao PHP;
- entender o ataque de SQL injection e se proteger dele com prepared statements;
- inserir, alterar e excluir dados a partir do PHP;
- agrupar comandos em transações, para que sejam gravados todos juntos ou nenhum;
- tratar os erros do banco sem mostrar detalhes técnicos ao usuário;
- versionar o banco de dados com migrations escritas em SQL;
- construir uma agenda de contatos completa: listar, buscar, paginar, cadastrar, editar e excluir.

**Pré-requisitos:** Capítulos 1 a 9. O ambiente do Capítulo 2 precisa estar no ar, e o banco do blog do Capítulo 9 precisa estar criado.

**Código do capítulo:** pasta `codigo/cap10` do repositório do livro.

## Como rodar os exemplos deste capítulo

Copie a pasta `cap10` para dentro de `ambiente-nginx`, como nos capítulos anteriores. Os exemplos da pasta `exemplos` usam o banco do blog que você criou no Capítulo 9. Se você apagou o volume do banco depois disso, crie as tabelas e os dados de novo:

```bash
docker compose exec -T db psql -U livro -d livro < cap09/projeto/01-esquema.sql
docker compose exec -T db psql -U livro -d livro < cap09/projeto/02-dados.sql
```

Depois, rode cada exemplo no contêiner do PHP:

```bash
docker compose exec php php cap10/exemplos/01-conectar.php
```

O projeto prático é um site. Para abri-lo, use o servidor embutido do PHP, como no Capítulo 7:

```bash
docker compose run --rm -p 8000:8000 php php -S 0.0.0.0:8000 -t cap10/projeto/public
```

e acesse `http://localhost:8000`. Antes, crie as tabelas do projeto com o script de migrations da seção 10.8.

## 10.1 O que é o PDO

No Capítulo 9, você conversou com o PostgreSQL pelo `psql` e pelo pgAdmin. Agora quem vai conversar com o banco é o seu código PHP. Para isso, o PHP oferece a extensão **PDO** (*PHP Data Objects*): uma interface única para acessar bancos de dados (PHP GROUP, 2026a).

A palavra-chave é "única". O PDO define os mesmos métodos para qualquer banco: `prepare()`, `execute()`, `fetch()`. Quem sabe falar com cada banco é um **driver**, uma extensão separada. O `pdo_pgsql` fala com o PostgreSQL, o `pdo_mysql` com o MySQL e o `pdo_sqlite` com o SQLite, como mostra a Figura 10.1.

![Figura 10.1 – O PDO e os drivers de cada banco](../figuras/cap10/pdo-camadas.png)

*Fonte: elaborada pelo autor (2026).*

Na prática, isso significa que o que você aprender aqui serve para qualquer banco. Mudar de banco ainda exige revisar o SQL, porque cada banco tem as suas extensões, mas o código PHP em volta continua o mesmo.

O ambiente do Capítulo 2 já tem tudo o que é preciso: o `Dockerfile` do serviço `php` instalou a extensão `pdo_pgsql`. Confira com:

```bash
docker compose exec php php -m | grep -i pdo
```

A saída deve listar `PDO` e `pdo_pgsql`.

## 10.2 Conectando ao banco

Para conectar, você cria um objeto da classe `PDO` com três informações: o **DSN**, o usuário e a senha. O DSN (*Data Source Name*) é um texto que começa com o nome do driver, seguido de dois-pontos e das opções de conexão separadas por ponto e vírgula (PHP GROUP, 2026f):

```text
pgsql:host=db;port=5432;dbname=livro
```

O `host` é `db` porque, dentro da rede do Docker Compose, cada serviço é encontrado pelo nome. Do seu computador, fora dos contêineres, o mesmo banco estaria em `localhost`. O exemplo a seguir conecta, testa uma senha errada e mostra outras duas formas de conectar, que veremos em seguida:

```php
<?php

declare(strict_types=1);

// O DSN diz qual driver usar e onde está o banco
$dsn = 'pgsql:host=db;port=5432;dbname=livro';

try {
    $pdo = new PDO($dsn, 'livro', 'livro123');
    echo "Conectado!\n";
    echo $pdo->query('SELECT version()')->fetchColumn() . "\n";
} catch (PDOException $erro) {
    echo 'Falha na conexão: ' . $erro->getMessage() . "\n";
}

// Senha errada: a conexão lança uma PDOException
try {
    new PDO($dsn, 'livro', 'senha-errada');
} catch (PDOException $erro) {
    echo "\nCom a senha errada:\n" . $erro->getMessage() . "\n";
}

// Na prática, os dados vêm do ambiente, e não do código (veja conexao.php)
require_once __DIR__ . '/conexao.php';

$pdo = conectar();
echo "\nConectado ao banco '" . getenv('POSTGRES_DB') . "' pelo .env\n";

// PDO::connect() devolve uma classe específica do driver (PHP 8.4)
$pg = PDO::connect($dsn, 'livro', 'livro123');
echo 'Classe da conexão: ' . $pg::class . "\n";
```

Resultado:

```text
Conectado!
PostgreSQL 19.0 on x86_64-pc-linux-musl, compiled by gcc (Alpine 15.2.0) 15.2.0, 64-bit

Com a senha errada:
SQLSTATE[08006] [7] connection to server at "db" (172.18.0.2), port 5432 failed: FATAL:  password authentication failed for user "livro"

Conectado ao banco 'livro' pelo .env
Classe da conexão: Pdo\Pgsql
```

Uma conexão que falha lança uma `PDOException`. A mensagem traz o motivo, e é útil para você, mas também revela o endereço do servidor e o nome do usuário. Por isso ela nunca deve aparecer para o visitante do site, assunto da seção 10.7.

### Configuração fora do código

O primeiro exemplo tem um problema: a senha está escrita no código. Quem tiver acesso ao repositório terá acesso ao banco, e a senha do seu computador não é a mesma do servidor. A solução, que vem do Capítulo 2, são as **variáveis de ambiente**. O `compose.yaml` passa o conteúdo do `.env` para o contêiner `php` (a linha `env_file: .env`), e o PHP lê cada variável com `getenv()`.

O arquivo `conexao.php` junta tudo em uma função, que os outros exemplos vão usar:

```php
<?php

declare(strict_types=1);

/**
 * Abre uma conexão com o PostgreSQL usando as variáveis de ambiente do .env.
 */
function conectar(): PDO
{
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        getenv('DB_HOST') ?: 'db',
        getenv('DB_PORT') ?: '5432',
        getenv('POSTGRES_DB'),
    );

    return new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
```

As três opções do quarto parâmetro configuram o comportamento da conexão:

- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: todo erro do banco vira uma exceção. É o padrão desde o PHP 8.0; deixar escrito apenas torna a intenção clara.
- `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: cada linha lida do banco chega como um array associativo, com o nome da coluna na chave. O padrão, `FETCH_BOTH`, repete cada valor duas vezes, com o nome e com o número da coluna.
- `PDO::ATTR_EMULATE_PREPARES => false`: os prepared statements, que você verá na seção 10.4, são feitos pelo próprio PostgreSQL, e não imitados pelo PHP. No `pdo_pgsql` esse já é o padrão.

> **Novidade do PHP 8.0:** antes, o modo de erro padrão do PDO era silencioso: um comando com erro só devolvia `false`, e era comum o programa seguir em frente sem perceber. Desde o PHP 8.0, o padrão é lançar exceções (PHP GROUP, 2026b).

> **Novidade do PHP 8.4:** o método estático `PDO::connect()` conecta e devolve um objeto de uma classe específica do driver, como `Pdo\Pgsql`, que herda de `PDO` e acrescenta métodos próprios do PostgreSQL. Criar a conexão com `new PDO(...)` continua funcionando e é o que usaremos no livro (PHP GROUP, 2026c).

> **Cuidado:** o arquivo `.env` tem senhas e nunca vai para o Git. O repositório do livro traz apenas o `.env.example`, com os nomes das variáveis. Cada pessoa copia o exemplo para `.env` e preenche os próprios valores.

## 10.3 Consultando dados

O método `query()` executa um comando SQL e devolve um objeto `PDOStatement`, de onde você lê as linhas. Ele serve para comandos **sem nenhum dado vindo de fora**, como os do exemplo abaixo:

```php
<?php

declare(strict_types=1);

// Usa o banco do blog criado no Capítulo 9
require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// query() executa um SQL sem parâmetros e devolve um PDOStatement
$consulta = $pdo->query("SELECT id, titulo, status FROM posts ORDER BY id");

// fetch() lê uma linha por vez; devolve false quando acabam as linhas
while (($post = $consulta->fetch()) !== false) {
    echo '#' . $post['id'] . ' ' . mb_str_pad($post['titulo'], 34) . $post['status'] . "\n";
}

// fetchAll() lê todas as linhas de uma vez, em um array
$categorias = $pdo->query('SELECT nome, slug FROM categorias ORDER BY nome')->fetchAll();
echo "\nCategorias: " . implode(', ', array_column($categorias, 'nome')) . "\n";

// fetchColumn() lê só o primeiro valor da primeira linha
$total = $pdo->query("SELECT count(*) FROM posts WHERE status = 'publicado'")->fetchColumn();
echo "Posts publicados: $total\n";

// FETCH_KEY_PAIR monta um array chave => valor com as duas colunas
$tags = $pdo->query('SELECT id, nome FROM tags ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
print_r($tags);

// Os tipos do PostgreSQL chegam como tipos do PHP
$linha = $pdo->query('SELECT id, aprovado, criado_em FROM comentarios LIMIT 1')->fetch();
var_dump($linha);
```

Resultado:

```text
#1 Novidades do PHP 8.6              publicado
#2 Docker para quem está começando   publicado
#3 Por que escolhi o PostgreSQL      publicado
#4 Arrays em PHP: guia prático       publicado
#5 Índices no PostgreSQL             rascunho

Categorias: Banco de dados, Docker, PHP
Posts publicados: 4
Array
(
    [1] => php
    [2] => php 8.6
    [3] => docker
    [4] => postgresql
    [5] => sql
    [6] => iniciantes
)
array(3) {
  ["id"]=>
  int(1)
  ["aprovado"]=>
  bool(true)
  ["criado_em"]=>
  string(22) "2026-11-20 15:00:00+00"
}
```

Há várias formas de ler o resultado:

| Método | Devolve | Quando usar |
|---|---|---|
| `fetch()` | a próxima linha, ou `false` quando acabam | percorrer muitas linhas sem guardar todas na memória |
| `fetchAll()` | um array com todas as linhas | listas pequenas e médias, como uma página de resultados |
| `fetchColumn()` | o valor da primeira coluna da próxima linha | um único valor: um `count(*)`, um `id` |
| `fetchAll(PDO::FETCH_COLUMN)` | uma lista com os valores de uma coluna | uma lista simples, como nomes |
| `fetchAll(PDO::FETCH_KEY_PAIR)` | um array `chave => valor` com as duas colunas | opções de um `<select>`, dicionários |

Repare no fim da saída: o `id` chegou como `int` e o `aprovado` como `bool`. O `pdo_pgsql` converte os tipos inteiros e booleanos do PostgreSQL para os tipos do PHP. Já `numeric` e as datas chegam como texto. Isso é intencional: `numeric` pode ter mais dígitos do que um `float` do PHP guarda sem erro, e as datas você converte com `DateTimeImmutable`, como no Capítulo 8.

Um `PDOStatement` também pode ser percorrido diretamente com `foreach`, como faremos no próximo exemplo.

## 10.4 SQL injection e prepared statements

Até aqui, os comandos não tinham nenhum dado vindo do usuário. Mas a página de um post precisa buscar o post pelo `slug` que veio na URL, e a busca do site precisa usar o texto digitado pelo visitante. A tentação é montar o SQL juntando textos:

```php
$sql = "SELECT * FROM posts WHERE slug = '$slug'"; // nunca faça isso
```

Isso abre a porta para o ataque mais conhecido da web: a **injeção de SQL** (*SQL injection*). Ele está entre os riscos mais graves listados pela OWASP, a organização de referência em segurança de aplicações web (OWASP FOUNDATION, 2021). Veja o que acontece quando o visitante, em vez de um slug, digita um pedaço de SQL:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Imagine que $slug veio da URL: /post.php?slug=...
// Um visitante mal-intencionado digitou isto:
$slug = "x' OR '1'='1";

// ERRADO: o texto do usuário vira parte do comando SQL
$sql = "SELECT titulo, status FROM posts WHERE status = 'publicado' AND slug = '$slug'";
echo "SQL montado:\n$sql\n\n";

echo "Resultado (vazou o rascunho!):\n";
foreach ($pdo->query($sql) as $post) {
    echo "  {$post['titulo']} ({$post['status']})\n";
}

// CERTO: o comando e os dados viajam separados
$consulta = $pdo->prepare("SELECT titulo, status FROM posts WHERE status = 'publicado' AND slug = :slug");
$consulta->execute(['slug' => $slug]);

echo "\nCom prepared statement:\n";
var_dump($consulta->fetchAll());

// E com um slug de verdade, funciona normalmente
$consulta->execute(['slug' => 'novidades-do-php-86']);
echo $consulta->fetch()['titulo'] . "\n";
```

Resultado:

```text
SQL montado:
SELECT titulo, status FROM posts WHERE status = 'publicado' AND slug = 'x' OR '1'='1'

Resultado (vazou o rascunho!):
  Novidades do PHP 8.6 (publicado)
  Docker para quem está começando (publicado)
  Por que escolhi o PostgreSQL (publicado)
  Arrays em PHP: guia prático (publicado)
  Índices no PostgreSQL (rascunho)

Com prepared statement:
array(0) {
}
Novidades do PHP 8.6
```

A aspa digitada pelo visitante fechou o texto do slug, e o resto virou parte do comando. Como `'1'='1'` é sempre verdadeiro, a consulta devolveu todos os posts, inclusive o rascunho que não deveria aparecer. Com o mesmo truque, um atacante pode ler a tabela de usuários, alterar dados ou apagar tabelas. A Figura 10.2 compara as duas formas de enviar o comando.

![Figura 10.2 – Concatenar o valor no SQL × usar prepared statement](../figuras/cap10/sql-injection.png)

*Fonte: elaborada pelo autor (2026).*

### Como os prepared statements funcionam

A solução é o **prepared statement** (comando preparado). Em vez de montar um texto com os valores dentro, você envia o comando com **marcadores** no lugar dos valores e, separadamente, os valores. O banco analisa o comando antes de conhecer os valores, então nada do que vier neles pode mudar o comando (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026a). A Figura 10.3 mostra a conversa entre o PHP e o PostgreSQL.

![Figura 10.3 – Um prepared statement: o comando primeiro, os valores depois](../figuras/cap10/prepared-statement.png)

*Fonte: elaborada pelo autor (2026).*

No PDO, isso é feito em dois passos: `prepare()` envia o comando e `execute()` envia os valores (PHP GROUP, 2026d). O exemplo a seguir mostra os usos mais comuns:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Marcadores com nome (:nome) e os valores em um array
$consulta = $pdo->prepare(
    'SELECT titulo FROM posts WHERE autor_id = :autor AND status = :status ORDER BY publicado_em'
);
$consulta->execute(['autor' => 1, 'status' => 'publicado']);
echo implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// O mesmo comando preparado pode ser executado várias vezes
$consulta->execute(['autor' => 2, 'status' => 'publicado']);
echo implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Marcadores de posição (?), na ordem dos valores
$consulta = $pdo->prepare('SELECT nome FROM tags WHERE slug = ? OR slug = ?');
$consulta->execute(['php', 'docker']);
echo implode(', ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// bindValue() informa o tipo, útil para LIMIT e OFFSET
$porPagina = 2;
$pagina = 2;
$consulta = $pdo->prepare(
    "SELECT titulo FROM posts WHERE status = 'publicado' ORDER BY publicado_em DESC LIMIT :limite OFFSET :pular"
);
$consulta->bindValue('limite', $porPagina, PDO::PARAM_INT);
$consulta->bindValue('pular', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
$consulta->execute();
echo "Página $pagina: " . implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Busca com LIKE: o % vai no valor, nunca no SQL montado à mão
$busca = 'php';
$consulta = $pdo->prepare("SELECT titulo FROM posts WHERE titulo ILIKE :busca AND status = 'publicado'");
$consulta->execute(['busca' => '%' . $busca . '%']);
echo 'Busca: ' . implode(' | ', $consulta->fetchAll(PDO::FETCH_COLUMN)) . "\n";

// Uma lista de valores (IN): um marcador para cada item
$ids = [1, 3, 4];
$marcadores = implode(', ', array_fill(0, count($ids), '?'));
$consulta = $pdo->prepare("SELECT id, titulo FROM posts WHERE id IN ($marcadores) ORDER BY id");
$consulta->execute($ids);
echo "IN ($marcadores): " . implode(' | ', $consulta->fetchAll(PDO::FETCH_KEY_PAIR)) . "\n";

// Mais simples no PostgreSQL: um único parâmetro do tipo array
$consulta = $pdo->prepare('SELECT count(*) FROM posts WHERE id = ANY(:ids::bigint[])');
$consulta->execute(['ids' => '{' . implode(',', $ids) . '}']);
echo 'ANY: ' . $consulta->fetchColumn() . " posts\n";
```

Resultado:

```text
Novidades do PHP 8.6 | Docker para quem está começando
Por que escolhi o PostgreSQL | Arrays em PHP: guia prático
php, docker
Página 2: Docker para quem está começando | Novidades do PHP 8.6
Busca: Novidades do PHP 8.6 | Arrays em PHP: guia prático
IN (?, ?, ?): Novidades do PHP 8.6 | Por que escolhi o PostgreSQL | Arrays em PHP: guia prático
ANY: 3 posts
```

Alguns detalhes desse exemplo:

- **Marcadores com nome** (`:autor`) deixam claro qual valor vai em cada lugar; na hora de executar, as chaves do array não levam os dois-pontos. **Marcadores de posição** (`?`) recebem os valores na ordem. Não misture os dois tipos no mesmo comando.
- Um comando preparado pode ser executado **várias vezes** com valores diferentes, e o banco reaproveita a análise já feita.
- `bindValue()` associa um valor a um marcador antes do `execute()`, e permite informar o tipo. Use `PDO::PARAM_INT` para números inteiros, como os do `LIMIT` e do `OFFSET`.
- Nas buscas com `LIKE` e `ILIKE`, os `%` vão **dentro do valor**, e não no SQL.
- Para uma lista de valores no `IN`, gere um `?` para cada item. No PostgreSQL, há uma alternativa mais simples: enviar a lista como um único array e comparar com `= ANY(...)`.

> **Cuidado:** os marcadores substituem apenas **valores**. Nomes de tabelas e de colunas, e palavras como `ASC` e `DESC`, não podem ser marcadores. Quando essas partes dependem do usuário, por exemplo para ordenar uma tabela pela coluna clicada, compare o que veio com uma lista de opções permitidas e use só valores dessa lista, nunca o texto recebido.

> **Boa prática:** use prepared statements para **todo** comando que leve um valor vindo de fora: da URL, de formulários, de cookies, de arquivos e até do próprio banco. A regra é simples de seguir e elimina a injeção de SQL (OWASP FOUNDATION, 2026). O `query()` fica só para comandos fixos, escritos inteiros no código.

## 10.5 Inserindo, alterando e excluindo

`INSERT`, `UPDATE` e `DELETE` também são feitos com `prepare()` e `execute()`. Duas ferramentas completam o trabalho: a cláusula `RETURNING` do PostgreSQL, que você conheceu no Capítulo 9 e devolve dados da linha gravada, e o método `rowCount()`, que diz quantas linhas o comando afetou.

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// INSERT com RETURNING: o id gerado volta no mesmo comando
$inserir = $pdo->prepare(
    'INSERT INTO categorias (nome, slug) VALUES (:nome, :slug) RETURNING id'
);
$inserir->execute(['nome' => 'Segurança', 'slug' => 'seguranca']);
$id = $inserir->fetchColumn();
echo "Categoria criada com id $id\n";

// UPDATE: rowCount() diz quantas linhas foram afetadas
$alterar = $pdo->prepare('UPDATE categorias SET nome = :nome WHERE id = :id');
$alterar->execute(['nome' => 'Segurança web', 'id' => $id]);
echo 'Linhas alteradas: ' . $alterar->rowCount() . "\n";

$alterar->execute(['nome' => 'Não existe', 'id' => 9999]);
echo 'Linhas alteradas (id inexistente): ' . $alterar->rowCount() . "\n";

// DELETE
$excluir = $pdo->prepare('DELETE FROM categorias WHERE id = :id');
$excluir->execute(['id' => $id]);
echo 'Linhas excluídas: ' . $excluir->rowCount() . "\n";
```

Resultado:

```text
Categoria criada com id 4
Linhas alteradas: 1
Linhas alteradas (id inexistente): 0
Linhas excluídas: 1
```

O `rowCount()` igual a zero é a forma de saber que o `UPDATE` ou o `DELETE` não encontrou a linha. Ele não é um erro para o banco: o comando rodou, só não havia o que alterar. Quem decide se isso é um problema é o seu código, como veremos no projeto.

> **Boa prática:** o PDO também tem o método `lastInsertId()`, que devolve o último `id` gerado. No PostgreSQL, prefira o `RETURNING`: ele devolve o `id` no mesmo comando e pode trazer outras colunas preenchidas pelo banco, como a data de criação.

## 10.6 Transações

No Capítulo 9, você viu que uma **transação** agrupa comandos: ou todos são gravados, com `COMMIT`, ou nenhum, com `ROLLBACK`. No PDO, os métodos são `beginTransaction()`, `commit()` e `rollBack()` (PHP GROUP, 2026e).

Um exemplo do blog: cadastrar um post com as suas tags exige vários comandos. Um `INSERT` em `posts`, e, para cada tag, buscar ou criar a tag e ligar a tag ao post em `post_tag`. Se um desses comandos falhar no meio, o post não pode ficar no banco pela metade, sem as tags. A Figura 10.4 mostra o caminho.

![Figura 10.4 – Uma transação: tudo é gravado ou nada é](../figuras/cap10/transacao.png)

*Fonte: elaborada pelo autor (2026).*

O padrão em PHP é abrir a transação, executar os comandos dentro de um `try` e, no `catch`, desfazer tudo e relançar a exceção para quem chamou a função saber do problema:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

/**
 * Cria um post com as suas tags. Ou tudo é gravado, ou nada é.
 *
 * @param list<string> $tags
 */
function criarPostComTags(PDO $pdo, string $titulo, string $slug, array $tags): int
{
    $pdo->beginTransaction();

    try {
        $post = $pdo->prepare(
            "INSERT INTO posts (autor_id, titulo, slug, conteudo)
             VALUES (1, :titulo, :slug, 'Em breve...')
             RETURNING id"
        );
        $post->execute(['titulo' => $titulo, 'slug' => $slug]);
        $postId = (int) $post->fetchColumn();

        // Busca a tag ou cria uma nova (ON CONFLICT DO SELECT, PostgreSQL 19)
        $tag = $pdo->prepare(
            'INSERT INTO tags (nome, slug) VALUES (:nome, :slug)
             ON CONFLICT (slug) DO SELECT
             RETURNING id'
        );
        $ligar = $pdo->prepare('INSERT INTO post_tag (post_id, tag_id) VALUES (:post, :tag)');

        foreach ($tags as $nome) {
            $tag->execute(['nome' => $nome, 'slug' => $nome]);
            $ligar->execute(['post' => $postId, 'tag' => $tag->fetchColumn()]);
        }

        $pdo->commit();

        return $postId;
    } catch (Throwable $erro) {
        $pdo->rollBack();

        throw $erro;
    }
}

$id = criarPostComTags($pdo, 'Transações com PDO', 'transacoes-com-pdo', ['php', 'postgresql', 'pdo']);
echo "Post $id criado com 3 tags.\n";

// Agora um post com uma tag repetida: a ligação duplicada falha no meio
try {
    criarPostComTags($pdo, 'Post com problema', 'post-com-problema', ['php', 'php']);
} catch (PDOException $erro) {
    echo 'Falhou: ' . $erro->getMessage() . "\n";
}

$existe = $pdo->query("SELECT count(*) FROM posts WHERE slug = 'post-com-problema'")->fetchColumn();
echo "O post com problema ficou no banco? " . ($existe ? 'sim' : 'não, o rollBack desfez tudo') . "\n";

// Limpeza, para os exemplos poderem rodar de novo
$pdo->exec("DELETE FROM posts WHERE slug = 'transacoes-com-pdo'");
$pdo->exec("DELETE FROM tags WHERE slug = 'pdo'");
```

Resultado:

```text
Post 6 criado com 3 tags.
Falhou: SQLSTATE[23505]: Unique violation: 7 ERROR:  duplicate key value violates unique constraint "post_tag_pkey"
DETAIL:  Key (post_id, tag_id)=(7, 1) already exists.
O post com problema ficou no banco? não, o rollBack desfez tudo
```

No segundo post, a tag `php` aparece duas vezes. A segunda ligação viola a chave primária de `post_tag`, e o `rollBack()` desfaz também o `INSERT` do post, que já tinha dado certo. O banco volta ao estado de antes, como se nada tivesse acontecido.

> **Novidade do PostgreSQL 19:** o `INSERT ... ON CONFLICT DO SELECT` usado no exemplo, que você conheceu no Capítulo 9, resolve em um só comando o "busque a tag; se não existir, crie". Em versões anteriores, eram precisos dois comandos ou um `DO UPDATE` artificial só para o `RETURNING` funcionar (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026b).

> **Cuidado:** o `catch` captura `Throwable`, e não só `PDOException`, porque qualquer erro no meio da transação, mesmo um erro do PHP, deve desfazê-la. E sempre relance a exceção depois do `rollBack()`: engolir o erro faria quem chamou a função achar que tudo deu certo.

## 10.7 Tratando erros do banco

Com o modo de exceções ligado, todo erro do banco vira uma `PDOException`. O método `getCode()` dela devolve o **SQLSTATE**: um código de cinco caracteres, definido pelo padrão SQL, que identifica o tipo de erro em qualquer banco (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026c). Os mais úteis no dia a dia são os da classe 23, de violação de regras:

| SQLSTATE | Nome no PostgreSQL | Quando acontece |
|---|---|---|
| `23505` | `unique_violation` | valor repetido em coluna `UNIQUE` ou chave primária |
| `23503` | `foreign_key_violation` | chave estrangeira apontando para um registro que não existe |
| `23001` | `restrict_violation` | exclusão bloqueada por um `ON DELETE RESTRICT` |
| `23514` | `check_violation` | valor que não respeita um `CHECK` |
| `23502` | `not_null_violation` | `NULL` em coluna `NOT NULL` |
| `42P01` | `undefined_table` | tabela que não existe (em geral, um erro no código) |

Com o código, dá para transformar o erro técnico em uma mensagem que o usuário entende, e guardar os detalhes para você em um arquivo de log:

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

$pdo = conectar();

// Os detalhes técnicos vão para um arquivo de log, longe da tela
$arquivoDeLog = sys_get_temp_dir() . '/erros-do-banco.log';
ini_set('error_log', $arquivoDeLog);
file_put_contents($arquivoDeLog, ''); // começa com o log vazio a cada execução

/**
 * Traduz os erros mais comuns do banco em mensagens para o usuário.
 */
function mensagemDeErro(PDOException $erro): string
{
    // O código SQLSTATE identifica o tipo de erro, em qualquer banco
    return match ($erro->getCode()) {
        '23505' => 'Já existe um registro com esse valor.',
        '23503', '23001' => 'O registro relacionado não existe ou ainda está em uso.',
        '23514' => 'Algum valor não respeita as regras do cadastro.',
        '23502' => 'Um campo obrigatório ficou em branco.',
        default => 'Não foi possível concluir a operação. Tente de novo mais tarde.',
    };
}

$testes = [
    'slug repetido' => "INSERT INTO categorias (nome, slug) VALUES ('PHP de novo', 'php')",
    'autor inexistente' => "INSERT INTO posts (autor_id, titulo, slug, conteudo) VALUES (999, 'T', 't', 'C')",
    'status inválido' => "UPDATE posts SET status = 'arquivado' WHERE id = 1",
    'excluir usuário com posts' => 'DELETE FROM usuarios WHERE id = 1',
    'tabela que não existe' => 'SELECT * FROM artigos',
];

foreach ($testes as $descricao => $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $erro) {
        echo mb_str_pad($descricao, 27) . "SQLSTATE {$erro->getCode()} → " . mensagemDeErro($erro) . "\n";

        // A mensagem técnica vai para o log, nunca para a tela do usuário
        error_log('[banco] ' . $erro->getMessage());
    }
}

echo "\nDetalhes técnicos gravados em $arquivoDeLog:\n";
echo file_get_contents($arquivoDeLog);
```

Resultado:

```text
slug repetido              SQLSTATE 23505 → Já existe um registro com esse valor.
autor inexistente          SQLSTATE 23503 → O registro relacionado não existe ou ainda está em uso.
status inválido            SQLSTATE 23514 → Algum valor não respeita as regras do cadastro.
excluir usuário com posts  SQLSTATE 23001 → O registro relacionado não existe ou ainda está em uso.
tabela que não existe      SQLSTATE 42P01 → Não foi possível concluir a operação. Tente de novo mais tarde.

Detalhes técnicos gravados em /tmp/erros-do-banco.log:
[06-Dec-2026 11:38:09 UTC] [banco] SQLSTATE[23505]: Unique violation: 7 ERROR:  duplicate key value violates unique constraint "categorias_slug_key"
DETAIL:  Key (slug)=(php) already exists.
[06-Dec-2026 11:38:09 UTC] [banco] SQLSTATE[23503]: Foreign key violation: 7 ERROR:  insert or update on table "posts" violates foreign key constraint "posts_autor_id_fkey"
DETAIL:  Key (autor_id)=(999) is not present in table "usuarios".
[06-Dec-2026 11:38:09 UTC] [banco] SQLSTATE[23514]: Check violation: 7 ERROR:  new row for relation "posts" violates check constraint "posts_status_check"
DETAIL:  Failing row contains (1, 1, 1, Novidades do PHP 8.6, novidades-do-php-86, Aplicação parcial, clamp() e outras novidades., Conteúdo do post..., arquivado, 2026-11-20 12:00:00+00, 2026-12-06 11:38:07.020727+00, 2026-12-06 11:38:07.020727+00).
[06-Dec-2026 11:38:09 UTC] [banco] SQLSTATE[23001]: Restrict violation: 7 ERROR:  update or delete on table "usuarios" violates RESTRICT setting of foreign key constraint "posts_autor_id_fkey" on table "posts"
DETAIL:  Key (id)=(1) is referenced from table "posts".
[06-Dec-2026 11:38:09 UTC] [banco] SQLSTATE[42P01]: Undefined table: 7 ERROR:  relation "artigos" does not exist
LINE 1: SELECT * FROM artigos
                      ^
```

A divisão é a mesma do Capítulo 7: o usuário vê uma mensagem clara, e o desenvolvedor encontra os detalhes no log. Em produção, o PHP grava o log no arquivo definido pela diretiva `error_log` do `php.ini`; no exemplo, mudamos o arquivo com `ini_set()` só para mostrar o conteúdo no fim.

> **Boa prática:** só capture os erros que você sabe tratar. Um e-mail repetido no cadastro é um erro esperado, que vira uma mensagem no formulário. Uma tabela que não existe é um defeito no código: deixe a exceção seguir, para que o PHP registre o erro no log e devolva uma página de erro 500. Esconder esse tipo de erro só torna o defeito mais difícil de encontrar.

## 10.8 Migrations: versionando o banco de dados

O seu código está no Git, e cada mudança fica registrada. E o banco de dados? Quando você acrescenta uma coluna no seu computador, como garantir que a mesma coluna seja criada no computador de outra pessoa da equipe e no servidor?

A resposta são as **migrations** (migrações): arquivos com os comandos SQL de cada mudança no banco, numerados na ordem em que devem rodar e guardados no Git junto com o código. Um pequeno programa registra, em uma tabela do próprio banco, quais migrações já foram executadas, e roda só as que faltam.

No projeto deste capítulo, as migrações ficam na pasta `migracoes`:

```text
cap10/projeto/
├── bin/
│   └── migrar.php
├── migracoes/
│   ├── 001-criar-contatos.sql
│   ├── 002-adicionar-favorito.sql
│   └── 003-contatos-de-exemplo.sql
├── public/
│   ├── estilo.css
│   ├── excluir.php
│   ├── form.php
│   └── index.php
└── src/
    ├── conexao.php
    ├── contatos.php
    └── web.php
```

A primeira migração cria a tabela, a segunda acrescenta uma coluna, como aconteceria meses depois em um projeto real, e a terceira cadastra alguns contatos de exemplo:

```sql
-- 001: cria a tabela da agenda de contatos
CREATE TABLE contatos (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome          varchar(100) NOT NULL,
    email         varchar(150) NOT NULL UNIQUE,
    telefone      varchar(20),
    empresa       varchar(100),
    observacoes   text,
    criado_em     timestamptz NOT NULL DEFAULT now(),
    atualizado_em timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX contatos_nome_idx ON contatos (lower(nome));
```

```sql
-- 002: marca os contatos favoritos, que aparecem primeiro na lista
ALTER TABLE contatos ADD COLUMN favorito boolean NOT NULL DEFAULT false;
```

O índice em `lower(nome)` é um **índice de expressão**: ele guarda os nomes já em minúsculas e acelera a ordenação alfabética que a agenda usa, sem diferenciar maiúsculas.

O programa que aplica as migrações tem pouco mais de 50 linhas:

```php
<?php

declare(strict_types=1);

// Aplica, em ordem, os arquivos de migracoes/ que ainda não rodaram.
// Uso: docker compose exec php php cap10/projeto/bin/migrar.php

require_once __DIR__ . '/../src/conexao.php';

$pdo = conectar();

// 1. A tabela que guarda quais migrações já foram executadas
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS migracoes (
        nome         varchar(200) PRIMARY KEY,
        executada_em timestamptz NOT NULL DEFAULT now()
    )'
);

// 2. O que já rodou e o que existe na pasta
$executadas = $pdo->query('SELECT nome FROM migracoes')->fetchAll(PDO::FETCH_COLUMN);
$arquivos = glob(__DIR__ . '/../migracoes/*.sql');
sort($arquivos); // 001, 002, 003...

$pendentes = array_filter(
    $arquivos,
    fn (string $arquivo): bool => !in_array(basename($arquivo), $executadas, true),
);

if ($pendentes === []) {
    echo "Nada a fazer: o banco já está atualizado.\n";
    exit(0);
}

// 3. Cada migração roda na sua própria transação
$registrar = $pdo->prepare('INSERT INTO migracoes (nome) VALUES (:nome)');

foreach ($pendentes as $arquivo) {
    $nome = basename($arquivo);
    $pdo->beginTransaction();

    try {
        $pdo->exec(file_get_contents($arquivo));
        $registrar->execute(['nome' => $nome]);
        $pdo->commit();
        echo "✔ $nome\n";
    } catch (PDOException $erro) {
        $pdo->rollBack();
        fwrite(STDERR, "✘ $nome\n  {$erro->getMessage()}\n");
        exit(1);
    }
}

echo count($pendentes) . " migração(ões) aplicada(s).\n";
```

Ele segue três passos. Primeiro, cria a tabela `migracoes`, se ela ainda não existir. Depois, compara os arquivos da pasta com os nomes já registrados na tabela. Por fim, executa cada arquivo pendente, em ordem, dentro de uma transação, e registra o nome do arquivo na mesma transação. Se a migração falhar, nada dela fica no banco, nem o registro, e o programa para com uma mensagem de erro.

Isso só é possível porque o PostgreSQL permite `CREATE TABLE` e `ALTER TABLE` dentro de transações, o que nem todos os bancos fazem (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026d). O `exec()` do PDO, usado para rodar o arquivo, aceita vários comandos separados por ponto e vírgula quando eles não têm parâmetros.

Rode o programa duas vezes e confira a tabela de controle. O resultado está na Figura 10.5.

```bash
docker compose exec php php cap10/projeto/bin/migrar.php
```

![Figura 10.5 – Aplicando as migrações e conferindo a tabela de controle](../figuras/cap10/terminal-migrar.png)

*Fonte: elaborada pelo autor (2026).*

Na segunda vez, não há nada a fazer. Quando alguém da equipe criar `004-...sql` e enviar ao Git, basta que cada pessoa rode o programa de novo: só a migração nova será aplicada.

> **Cuidado:** depois que uma migração foi aplicada em outro computador ou no servidor, **não edite o arquivo**. O programa não vai rodá-lo de novo, e os bancos ficarão diferentes. Para corrigir algo, crie uma migração nova.

As ferramentas profissionais de migrations, como o Phinx e o Doctrine Migrations, seguem a mesma ideia, com recursos extras, como desfazer a última migração. A versão caseira mostra que não há mágica nenhuma por trás delas.

## 10.9 Projeto prático: agenda de contatos

O projeto do capítulo é uma agenda de contatos com as quatro operações básicas sobre os dados, conhecidas pela sigla **CRUD**: criar (*create*), ler (*read*), atualizar (*update*) e excluir (*delete*). A agenda também tem busca, paginação e contatos favoritos. Ela reaproveita as funções do Capítulo 7 (`e()`, sessão, CSRF, mensagens flash e redirecionamento), copiadas para `src/web.php`.

A Figura 10.6 mostra como as páginas se ligam. Todas as operações que mudam dados terminam com um redirecionamento 303 de volta para a lista, o padrão Post/Redirect/Get do Capítulo 7.

![Figura 10.6 – As páginas da agenda de contatos](../figuras/cap10/agenda-paginas.png)

*Fonte: elaborada pelo autor (2026).*

### As funções de acesso ao banco

Todo o SQL da agenda fica em um único arquivo, `src/contatos.php`. As páginas não escrevem SQL: elas chamam funções como `listarContatos()` e `criarContato()`. Cada função recebe a conexão `$pdo` como parâmetro, em vez de criá-la por conta própria. Assim, a mesma conexão é usada em toda a página, e fica fácil trocar o banco nos testes.

```php
<?php

declare(strict_types=1);

const CONTATOS_POR_PAGINA = 5;

/**
 * Lista uma página de contatos, com busca opcional por nome, e-mail ou empresa.
 * Os favoritos vêm primeiro; depois, ordem alfabética.
 */
function listarContatos(PDO $pdo, string $busca = '', int $pagina = 1): array
{
    $consulta = $pdo->prepare(
        'SELECT id, nome, email, telefone, empresa, favorito
           FROM contatos
          WHERE :busca = \'\' OR nome ILIKE :padrao OR email ILIKE :padrao OR empresa ILIKE :padrao
          ORDER BY favorito DESC, lower(nome)
          LIMIT :limite OFFSET :pular'
    );
    $consulta->bindValue('busca', $busca);
    $consulta->bindValue('padrao', '%' . $busca . '%');
    $consulta->bindValue('limite', CONTATOS_POR_PAGINA, PDO::PARAM_INT);
    $consulta->bindValue('pular', ($pagina - 1) * CONTATOS_POR_PAGINA, PDO::PARAM_INT);
    $consulta->execute();

    return $consulta->fetchAll();
}

/**
 * Conta os contatos que atendem à busca (para a paginação).
 */
function contarContatos(PDO $pdo, string $busca = ''): int
{
    $consulta = $pdo->prepare(
        'SELECT count(*) FROM contatos
          WHERE :busca = \'\' OR nome ILIKE :padrao OR email ILIKE :padrao OR empresa ILIKE :padrao'
    );
    $consulta->execute(['busca' => $busca, 'padrao' => '%' . $busca . '%']);

    return $consulta->fetchColumn();
}

/**
 * Busca um contato pelo id. Devolve null se ele não existir.
 */
function buscarContato(PDO $pdo, int $id): ?array
{
    $consulta = $pdo->prepare('SELECT * FROM contatos WHERE id = :id');
    $consulta->execute(['id' => $id]);

    return $consulta->fetch() ?: null;
}

/**
 * Lê e limpa os campos do formulário.
 */
function lerDadosDoContato(array $entrada): array
{
    $texto = fn (string $campo): string => trim((string) ($entrada[$campo] ?? ''));

    return [
        'nome' => $texto('nome'),
        'email' => mb_strtolower($texto('email')),
        'telefone' => $texto('telefone'),
        'empresa' => $texto('empresa'),
        'observacoes' => $texto('observacoes'),
        'favorito' => isset($entrada['favorito']),
    ];
}

/**
 * Valida os dados e devolve os erros por campo (vazio = tudo certo).
 */
function validarContato(array $dados): array
{
    $erros = [];

    if ($dados['nome'] === '') {
        $erros['nome'] = 'Informe o nome.';
    } elseif (mb_strlen($dados['nome']) > 100) {
        $erros['nome'] = 'Use no máximo 100 caracteres.';
    }

    if (filter_var($dados['email'], FILTER_VALIDATE_EMAIL) === false) {
        $erros['email'] = 'Informe um e-mail válido.';
    }

    if ($dados['telefone'] !== '' && !preg_match('/^[0-9 ()+-]{8,20}$/', $dados['telefone'])) {
        $erros['telefone'] = 'Use só números, espaços, parênteses, + e -.';
    }

    return $erros;
}

/**
 * Prepara os dados para o banco: campos opcionais vazios viram NULL.
 */
function paraOBanco(array $dados): array
{
    $vazioViraNull = fn (string $valor): ?string => $valor === '' ? null : $valor;

    return [
        'nome' => $dados['nome'],
        'email' => $dados['email'],
        'telefone' => $vazioViraNull($dados['telefone']),
        'empresa' => $vazioViraNull($dados['empresa']),
        'observacoes' => $vazioViraNull($dados['observacoes']),
        'favorito' => $dados['favorito'] ? 'true' : 'false',
    ];
}

/**
 * Grava um contato novo e devolve o id gerado pelo banco.
 */
function criarContato(PDO $pdo, array $dados): int
{
    $consulta = $pdo->prepare(
        'INSERT INTO contatos (nome, email, telefone, empresa, observacoes, favorito)
         VALUES (:nome, :email, :telefone, :empresa, :observacoes, :favorito)
         RETURNING id'
    );
    $consulta->execute(paraOBanco($dados));

    return $consulta->fetchColumn();
}

/**
 * Atualiza um contato. Devolve false se o id não existir.
 */
function atualizarContato(PDO $pdo, int $id, array $dados): bool
{
    $consulta = $pdo->prepare(
        'UPDATE contatos
            SET nome = :nome, email = :email, telefone = :telefone, empresa = :empresa,
                observacoes = :observacoes, favorito = :favorito, atualizado_em = now()
          WHERE id = :id'
    );
    $consulta->execute([...paraOBanco($dados), 'id' => $id]);

    return $consulta->rowCount() === 1;
}

/**
 * Exclui um contato. Devolve false se o id não existir.
 */
function excluirContato(PDO $pdo, int $id): bool
{
    $consulta = $pdo->prepare('DELETE FROM contatos WHERE id = :id');
    $consulta->execute(['id' => $id]);

    return $consulta->rowCount() === 1;
}

/**
 * Diz se o erro do banco é de e-mail repetido (violação de UNIQUE).
 */
function emailRepetido(PDOException $erro): bool
{
    return $erro->getCode() === '23505';
}
```

Alguns pontos merecem atenção:

- A busca usa o truque `:busca = '' OR ...`: quando o campo de busca está vazio, a primeira condição é verdadeira, e todos os contatos aparecem. Assim, o mesmo comando serve para as duas situações, sem montar SQL diferente para cada caso. O marcador `:padrao` aparece três vezes, e o PDO usa o mesmo valor em todas.
- `buscarContato()` usa `?: null` para transformar o `false` do `fetch()`, que indica "nenhuma linha", em `null`, um valor mais natural para "não encontrado".
- `paraOBanco()` converte campos opcionais vazios em `NULL`. Um telefone não informado é "desconhecido", e não um texto vazio, como você viu no Capítulo 9. O booleano vai como o texto `'true'` ou `'false'`, que o PostgreSQL entende.
- `atualizarContato()` junta os dados e o `id` com o operador de espalhamento (`...`), do Capítulo 5.
- A validação fica no PHP, para dar mensagens claras ao usuário, e as regras críticas também ficam no banco, como o `UNIQUE` do e-mail. Duas pessoas podem cadastrar o mesmo e-mail no mesmo instante, e só o banco garante que apenas um dos cadastros vai passar.

### A lista, com busca e paginação

A página `index.php` lê a busca e a página da URL, calcula o total de páginas e mostra a tabela. A Figura 10.7 mostra a agenda logo depois de um cadastro, com a mensagem flash no topo e os favoritos, marcados com estrela, no início da lista.

![Figura 10.7 – A lista de contatos depois de um cadastro](../figuras/cap10/tela-agenda-lista.png)

*Fonte: elaborada pelo autor (2026).*

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();
$pdo = conectar();

// Busca e página vêm da URL: index.php?busca=ana&pagina=2
$busca = trim($_GET['busca'] ?? '');
$total = contarContatos($pdo, $busca);
$totalDePaginas = max(1, (int) ceil($total / CONTATOS_POR_PAGINA));
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['default' => 1]]);
$pagina = min(max(1, $pagina), $totalDePaginas);

$contatos = listarContatos($pdo, $busca, $pagina);
$flash = lerFlash();

// Monta o link de uma página mantendo a busca
$linkDaPagina = fn (int $numero): string => '?' . http_build_query(['busca' => $busca, 'pagina' => $numero]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agenda de contatos</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <h1>Agenda de contatos <a class="botao" href="form.php">+ Novo contato</a></h1>

    <?php if ($flash !== null): ?>
        <p class="flash <?= e($flash['tipo']) ?>"><?= e($flash['mensagem']) ?></p>
    <?php endif; ?>

    <form class="busca" method="get">
        <input type="search" name="busca" value="<?= e($busca) ?>" placeholder="Buscar por nome, e-mail ou empresa">
        <button class="botao secundario">Buscar</button>
    </form>

    <?php if ($contatos === []): ?>
        <p class="vazio">Nenhum contato encontrado.</p>
    <?php else: ?>
        <table>
            <tr><th>Nome</th><th>E-mail</th><th>Telefone</th><th>Empresa</th><th></th></tr>
            <?php foreach ($contatos as $contato): ?>
                <tr>
                    <td><?= $contato['favorito'] ? '<span class="estrela">★</span> ' : '' ?><?= e($contato['nome']) ?></td>
                    <td><?= e($contato['email']) ?></td>
                    <td><?= e($contato['telefone']) ?></td>
                    <td><?= e($contato['empresa']) ?></td>
                    <td class="acoes">
                        <a href="form.php?id=<?= $contato['id'] ?>">Editar</a>
                        <form method="post" action="excluir.php">
                            <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">
                            <input type="hidden" name="id" value="<?= $contato['id'] ?>">
                            <button class="botao perigo" onclick="return confirm('Excluir este contato?')">Excluir</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <nav class="paginacao">
            <span><?= $total ?> contato(s) · página</span>
            <?php for ($numero = 1; $numero <= $totalDePaginas; $numero++): ?>
                <?php if ($numero === $pagina): ?>
                    <span class="atual"><?= $numero ?></span>
                <?php else: ?>
                    <a href="<?= e($linkDaPagina($numero)) ?>"><?= $numero ?></a>
                <?php endif; ?>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</body>
</html>
```

A paginação combina duas consultas: `contarContatos()` diz quantos contatos atendem à busca, e `listarContatos()` traz só os da página atual, com `LIMIT` e `OFFSET`. O número da página que vem da URL é validado e mantido entre 1 e o total de páginas, para que um `?pagina=999` mostre a última página, e não uma lista vazia. A função `http_build_query()` monta os links das páginas mantendo o texto da busca, como mostra a Figura 10.8.

![Figura 10.8 – A segunda página de uma busca](../figuras/cap10/tela-agenda-busca.png)

*Fonte: elaborada pelo autor (2026).*

O botão **Excluir** fica dentro de um pequeno formulário com o método `POST` e o token CSRF. Um link comum, com `GET`, seria perigoso: navegadores e robôs de busca às vezes visitam links sozinhos, para adiantar o carregamento, e excluiriam contatos sem ninguém clicar.

### O formulário: cadastrar e editar

A mesma página, `form.php`, cadastra e edita. Sem `id` na URL, ela mostra o formulário vazio e, ao receber o `POST`, chama `criarContato()`. Com `?id=7`, ela carrega o contato 7, preenche o formulário e chama `atualizarContato()`.

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();
$pdo = conectar();

// Com ?id=7 o formulário edita; sem id, cadastra um contato novo
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
$contato = $id !== null ? buscarContato($pdo, $id) : null;

if ($id !== null && $contato === null) {
    http_response_code(404);
    exit('Contato não encontrado.');
}

$dados = $contato ?? lerDadosDoContato([]);
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Formulário expirado. Volte e tente de novo.');
    }

    $dados = lerDadosDoContato($_POST);
    $erros = validarContato($dados);

    if ($erros === []) {
        try {
            if ($id === null) {
                $id = criarContato($pdo, $dados);
                definirFlash('sucesso', "Contato \"{$dados['nome']}\" cadastrado.");
            } else {
                atualizarContato($pdo, $id, $dados);
                definirFlash('sucesso', "Contato \"{$dados['nome']}\" atualizado.");
            }

            redirecionar('index.php');
        } catch (PDOException $erro) {
            if (!emailRepetido($erro)) {
                throw $erro; // erro inesperado: deixa o PHP registrar no log
            }

            $erros['email'] = 'Já existe um contato com este e-mail.';
        }
    }
}

$titulo = $contato === null ? 'Novo contato' : 'Editar contato';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>
    <h1><?= e($titulo) ?></h1>

    <form class="contato" method="post">
        <input type="hidden" name="csrf" value="<?= e(tokenCsrf()) ?>">

        <label for="nome">Nome</label>
        <input id="nome" name="nome" value="<?= e($dados['nome']) ?>" required maxlength="100">
        <?php if (isset($erros['nome'])): ?><span class="erro"><?= e($erros['nome']) ?></span><?php endif; ?>

        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" value="<?= e($dados['email']) ?>" required>
        <?php if (isset($erros['email'])): ?><span class="erro"><?= e($erros['email']) ?></span><?php endif; ?>

        <label for="telefone">Telefone</label>
        <input id="telefone" name="telefone" value="<?= e($dados['telefone']) ?>" placeholder="(11) 91234-5678">
        <?php if (isset($erros['telefone'])): ?><span class="erro"><?= e($erros['telefone']) ?></span><?php endif; ?>

        <label for="empresa">Empresa</label>
        <input id="empresa" name="empresa" value="<?= e($dados['empresa']) ?>">

        <label for="observacoes">Observações</label>
        <textarea id="observacoes" name="observacoes" rows="3"><?= e($dados['observacoes']) ?></textarea>

        <label><input type="checkbox" name="favorito" <?= $dados['favorito'] ? 'checked' : '' ?>> Favorito</label>

        <p>
            <button class="botao">Salvar</button>
            <a class="botao secundario" href="index.php">Cancelar</a>
        </p>
    </form>
</body>
</html>
```

O tratamento do e-mail repetido segue a regra da seção 10.7: o `catch` trata só o erro esperado, o `23505`, e transforma o erro em uma mensagem ao lado do campo, como mostra a Figura 10.9. Qualquer outro erro é relançado com `throw`.

![Figura 10.9 – O formulário avisando que o e-mail já está cadastrado](../figuras/cap10/tela-agenda-formulario.png)

*Fonte: elaborada pelo autor (2026).*

### Excluindo

A página `excluir.php` não mostra nada: ela confere o método e o token, exclui e volta para a lista com uma mensagem.

```php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/conexao.php';
require_once __DIR__ . '/../src/web.php';
require_once __DIR__ . '/../src/contatos.php';

iniciarSessao();

// Excluir muda dados: só aceita POST, e com o token CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Use o botão Excluir da agenda.');
}

if (!csrfValido($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Formulário expirado. Volte e tente de novo.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

if ($id !== false && excluirContato(conectar(), $id)) {
    definirFlash('sucesso', 'Contato excluído.');
} else {
    definirFlash('erro', 'Esse contato não existe mais.');
}

redirecionar('index.php');
```

Se o contato já não existe, porque foi excluído em outra aba, o `rowCount()` é zero, e a mensagem avisa isso, em vez de fingir que a exclusão deu certo.

### Testando o projeto

1. Rode as migrações com `docker compose exec php php cap10/projeto/bin/migrar.php`.
2. Suba o servidor com o comando do início do capítulo e acesse `http://localhost:8000`.
3. Cadastre um contato, edite e exclua. Confira as mensagens depois de cada operação.
4. Tente cadastrar um contato com o e-mail `ana@exemplo.com`, que já existe. Tente também deixar o nome em branco e digitar letras no telefone.
5. Busque por `consultoria` e navegue pelas páginas. Depois, tente buscar por `' OR 1=1 --`: o texto é tratado como um texto qualquer, e nenhum contato aparece.
6. Abra o `psql` e confira os dados com `SELECT * FROM contatos ORDER BY id;`. Repare que `atualizado_em` muda quando você edita um contato.

## Resumo

- O PDO é a interface do PHP para bancos de dados; o driver `pdo_pgsql` fala com o PostgreSQL.
- A conexão usa um DSN, um usuário e uma senha, lidos de variáveis de ambiente, nunca escritos no código.
- Configure a conexão com `ERRMODE_EXCEPTION`, `FETCH_ASSOC` e `EMULATE_PREPARES` desligado.
- `fetch()`, `fetchAll()` e `fetchColumn()` leem os resultados; `FETCH_COLUMN` e `FETCH_KEY_PAIR` mudam o formato.
- Concatenar dados de fora no SQL permite a injeção de SQL. Prepared statements, com `prepare()` e `execute()`, separam o comando dos valores e eliminam esse risco.
- Marcadores substituem só valores. Nomes de colunas e direções de ordenação vêm de uma lista de opções permitidas.
- `RETURNING` devolve o `id` gerado; `rowCount()` diz quantas linhas foram afetadas.
- `beginTransaction()`, `commit()` e `rollBack()` agrupam comandos que precisam dar certo juntos.
- O SQLSTATE de uma `PDOException` identifica o tipo de erro. Trate os erros esperados com mensagens claras e deixe os inesperados irem para o log.
- Migrations versionam o banco: arquivos SQL numerados, uma tabela de controle e um programa que aplica as pendentes, cada uma em uma transação.

## Exercícios

1. Crie a página `ver.php?id=...`, que mostra todos os dados de um contato, inclusive as observações e as datas de cadastro e de atualização no fuso de São Paulo, no formato `06/12/2026 às 08:32`. Na lista, transforme o nome de cada contato em um link para essa página. Responda com 404 quando o contato não existir.
2. Crie a página `favoritar.php`, que marca ou desmarca um contato como favorito com um único clique na estrela da lista. Use um formulário com `POST` e CSRF, e resolva tudo com um único `UPDATE`. Dica: `SET favorito = NOT favorito`, com `RETURNING`.
3. Escreva a migração `004-adicionar-aniversario.sql`, que acrescenta a coluna `aniversario` (do tipo `date`) aos contatos, e aplique-a com o `migrar.php`. Depois, escreva um programa de terminal que liste os aniversariantes de um mês informado como argumento (o mês atual, se nenhum for informado), ordenados pelo dia.
4. Escreva um programa de terminal que importe contatos de um arquivo CSV, com as colunas `nome;email;telefone;empresa`. A importação deve rodar em uma única transação, ignorar os e-mails que já existem (dica: `ON CONFLICT (email) DO NOTHING`) e mostrar, no fim, quantos contatos foram inseridos e quantos foram ignorados.
5. Desafio: no Capítulo 8, as mensagens do formulário de contato ficaram em um arquivo JSON. Leve-as para o PostgreSQL: escreva a migração que cria a tabela `mensagens` e reescreva `lerMensagens()` e `salvarMensagem()` com PDO, devolvendo arrays no mesmo formato de antes, para que as páginas de listagem e de exportação continuem funcionando. Por que o `flock()` deixa de ser necessário?

As respostas estão na pasta `codigo/cap10/respostas` do repositório.

## Referências

OWASP FOUNDATION. **OWASP Top 10:2021**: A03:2021 – Injection. [*S. l.*], 2021. Disponível em: https://owasp.org/Top10/A03_2021-Injection/. Acesso em: 6 dez. 2026.

OWASP FOUNDATION. **SQL Injection Prevention Cheat Sheet**. [*S. l.*], 2026. Disponível em: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html. Acesso em: 6 dez. 2026.

PHP GROUP. **PHP Data Objects**. Manual do PHP. [*S. l.*], 2026a. Disponível em: https://www.php.net/manual/pt_BR/book.pdo.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Errors and error handling**. Manual do PHP. [*S. l.*], 2026b. Disponível em: https://www.php.net/manual/pt_BR/pdo.error-handling.php. Acesso em: 6 dez. 2026.

PHP GROUP. **PDO::connect**. Manual do PHP. [*S. l.*], 2026c. Disponível em: https://www.php.net/manual/pt_BR/pdo.connect.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Prepared statements and stored procedures**. Manual do PHP. [*S. l.*], 2026d. Disponível em: https://www.php.net/manual/pt_BR/pdo.prepared-statements.php. Acesso em: 6 dez. 2026.

PHP GROUP. **Transactions and auto-commit**. Manual do PHP. [*S. l.*], 2026e. Disponível em: https://www.php.net/manual/pt_BR/pdo.transactions.php. Acesso em: 6 dez. 2026.

PHP GROUP. **PDO_PGSQL DSN**. Manual do PHP. [*S. l.*], 2026f. Disponível em: https://www.php.net/manual/pt_BR/ref.pdo-pgsql.connection.php. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: PREPARE. [*S. l.*], 2026a. Disponível em: https://www.postgresql.org/docs/19/sql-prepare.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 released!** [*S. l.*], 19 nov. 2026b. Disponível em: https://www.postgresql.org/about/news/postgresql-19-released-3449/. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: PostgreSQL error codes. [*S. l.*], 2026c. Disponível em: https://www.postgresql.org/docs/19/errcodes-appendix.html. Acesso em: 6 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **PostgreSQL 19 documentation**: transactions. [*S. l.*], 2026d. Disponível em: https://www.postgresql.org/docs/19/tutorial-transactions.html. Acesso em: 6 dez. 2026.
