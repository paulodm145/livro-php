# Capítulo 2: Ambiente de desenvolvimento com Docker

Neste capítulo, você vai:

- entender o que são imagens, contêineres, volumes e redes no Docker;
- instalar e testar o Docker no seu sistema;
- montar, arquivo por arquivo, o ambiente que acompanha todo o livro: PHP 8.6 com PHP-FPM, Nginx e PostgreSQL 19;
- montar uma segunda versão do ambiente com o servidor web Apache;
- aprender os comandos do dia a dia e resolver os problemas mais comuns.

**Pré-requisitos:** Capítulo 1.

**Código do capítulo:** pasta `codigo/cap02` do repositório do livro, com as subpastas `ambiente-nginx` e `ambiente-apache`.

## 2.1 Por que usar Docker

Todo programador já ouviu, ou já disse, a frase "na minha máquina funciona". Ela aparece quando um projeto roda no computador de uma pessoa e falha no de outra, porque a versão do PHP é diferente, falta uma extensão ou o banco de dados está configurado de outro jeito.

O Docker resolve esse problema empacotando o ambiente inteiro (sistema, linguagem, extensões e configurações) em unidades que rodam do mesmo jeito em qualquer computador com Docker instalado (DOCKER, 2026a). Para este livro, isso traz três vantagens:

- **Você não instala PHP, Nginx nem PostgreSQL na sua máquina.** Tudo roda dentro do Docker, e o seu sistema continua limpo.
- **Todos os leitores usam exatamente as mesmas versões.** Se um exemplo funciona no meu ambiente, funciona no seu.
- **O mesmo ambiente pode ir para produção.** No Capítulo 26, você vai publicar o blog usando a mesma base montada aqui.

## 2.2 Os conceitos principais

Antes de digitar comandos, vale conhecer cinco termos que aparecem o tempo todo.

| Termo | O que é | Uma comparação |
| --- | --- | --- |
| **Imagem** | Um pacote somente leitura com tudo o que um programa precisa para rodar: sistema base, programas e configurações. | A receita de um bolo. |
| **Contêiner** | Uma imagem em execução. Você pode criar vários contêineres a partir da mesma imagem. | O bolo pronto, feito a partir da receita. |
| **Dockerfile** | Um arquivo de texto com os passos para construir uma imagem nova a partir de outra. | Uma receita adaptada: "use a receita básica e acrescente chocolate". |
| **Volume** | Um espaço de armazenamento que fica fora do contêiner e sobrevive quando ele é apagado. | Um pote que guarda o bolo mesmo depois de você lavar a forma. |
| **Docker Compose** | Uma ferramenta que descreve vários contêineres em um único arquivo e sobe todos com um comando. | O cardápio de uma festa, com todos os pratos e a ordem de preparo. |

As imagens oficiais ficam no **Docker Hub**, um repositório público. O PHP, o Nginx e o PostgreSQL publicam lá as suas imagens oficiais, mantidas pela equipe do Docker em conjunto com os projetos (DOCKER, 2026b; 2026c; 2026d).

Um detalhe importante: um contêiner é **descartável**. Se você apagá-lo, tudo o que foi gravado dentro dele se perde. Por isso, o código do projeto e os dados do banco ficam em **volumes**, fora do contêiner.

## 2.3 Instalando o Docker

A forma de instalar depende do seu sistema (DOCKER, 2026e):

- **Windows:** instale o Docker Desktop. Durante a instalação, mantenha marcada a opção que usa o WSL 2 (Subsistema do Windows para Linux). O Docker Desktop mostra um aviso se o WSL 2 ainda não estiver ativado.
- **macOS:** instale o Docker Desktop, escolhendo a versão para o seu processador (Apple Silicon ou Intel).
- **Linux:** instale o Docker Engine pelo repositório oficial da sua distribuição, seguindo o guia do site do Docker. Depois, adicione o seu usuário ao grupo `docker` para não precisar de `sudo` em todo comando.

Com o Docker instalado e aberto, rode no terminal:

```bash
docker --version
docker compose version
docker run --rm hello-world
```

Os dois primeiros comandos mostram as versões instaladas. O terceiro baixa uma imagem de teste, cria um contêiner, exibe uma mensagem de boas-vindas e apaga o contêiner. Se a mensagem `Hello from Docker!` aparecer, está tudo certo.

> **Cuidado:** no Windows, guarde os projetos do livro **dentro do sistema de arquivos do WSL** (por exemplo, em `\\wsl$\Ubuntu\home\seu-usuario\livro-php`), e não em `C:\Users\...`. Arquivos no disco do Windows ficam bem mais lentos quando acessados pelos contêineres (DOCKER, 2026f).

## 2.4 Como o ambiente funciona

O ambiente do livro tem três contêineres, cada um com uma função:

1. **Nginx** é o servidor web. Ele recebe as requisições do navegador na porta 8080 do seu computador. Se o pedido for um arquivo comum, como uma imagem ou um CSS, ele mesmo entrega. Se for um arquivo PHP, ele repassa o pedido para o contêiner do PHP.
2. **PHP-FPM** executa o código PHP. FPM significa *FastCGI Process Manager*: um gerenciador que mantém processos PHP prontos para atender pedidos vindos do servidor web pelo protocolo FastCGI (PHP GROUP, 2026). Ele escuta na porta 9000, visível apenas para os outros contêineres.
3. **PostgreSQL** é o banco de dados. Ele escuta na porta 5432 e guarda os dados em um volume.

A Figura 2.1 mostra o caminho de uma requisição e onde cada peça fica.

![Figura 2.1 – Os contêineres do ambiente e como eles se comunicam](../figuras/cap02/arquitetura-nginx.png)

*Fonte: elaborada pelo autor (2026).*

Você pode estar se perguntando por que não usar um único contêiner. Separar as funções é uma boa prática do Docker: cada contêiner faz uma coisa só, pode ser atualizado sem afetar os outros e pode ser trocado. Na seção 2.8, você vai trocar o Nginx e o PHP-FPM por um único contêiner com Apache, sem mexer no banco.

Os contêineres se encontram pelo **nome do serviço**. Dentro da rede que o Docker Compose cria, o contêiner do Nginx chega ao PHP pelo endereço `php:9000`, e o PHP chega ao banco pelo endereço `db:5432`. Você não precisa saber nenhum endereço IP.

## 2.5 Montando o ambiente passo a passo

Crie uma pasta chamada `ambiente-nginx`. No fim desta seção, ela terá esta estrutura:

```text
ambiente-nginx/
├── compose.yaml            # descreve os três contêineres
├── .env                    # usuário e senha do banco (não vai para o Git)
├── .env.example            # modelo do .env, sem senhas reais
├── .gitignore
├── docker/
│   ├── nginx/
│   │   └── default.conf    # configuração do Nginx
│   └── php/
│       ├── Dockerfile      # imagem do PHP com as extensões do livro
│       └── php.ini         # configurações do PHP
└── public/
    └── index.php           # página que testa o ambiente
```

A pasta `public` é a única que o servidor web enxerga. Tudo o que fica fora dela, como configurações, senhas e código interno, não pode ser acessado pelo navegador. Você vai seguir essa regra em todos os projetos do livro.

### O Dockerfile do PHP

A imagem oficial `php:8.6-fpm` já traz o PHP 8.6 com o PHP-FPM, mas não traz a extensão para conversar com o PostgreSQL. Por isso, criamos uma imagem nossa a partir dela. Crie o arquivo `docker/php/Dockerfile`:

```dockerfile
FROM php:8.6-fpm

# Bibliotecas do sistema necessárias para as extensões do PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev libonig-dev libicu-dev unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensões do PHP: PostgreSQL via PDO, ZIP (usado pelo Composer),
# mbstring (textos com acentos) e intl (datas e números no formato brasileiro)
RUN docker-php-ext-install pdo_pgsql zip mbstring intl

# Configurações de desenvolvimento
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/livro.ini"

# Composer, copiado da imagem oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
```

Cada instrução cria uma camada da imagem:

- `FROM` define a imagem de partida.
- O primeiro `RUN` instala bibliotecas do sistema que as extensões do PHP precisam: `libpq-dev` (cliente do PostgreSQL), `libzip-dev` (arquivos ZIP), `libonig-dev` (expressões regulares com acentos, usada pela mbstring) e `libicu-dev` (regras de idioma, usada pela intl). O `rm -rf` no fim apaga a lista de pacotes baixada, deixando a imagem menor.
- O segundo `RUN` usa o `docker-php-ext-install`, um utilitário da imagem oficial que compila e ativa extensões do PHP (DOCKER, 2026b). A `pdo_pgsql` permite conectar ao PostgreSQL, e você vai usá-la a partir do Capítulo 10. A `mbstring` trata corretamente textos com acentos, assunto do Capítulo 3. A `intl` formata datas, números e moedas no padrão brasileiro, e aparece no Capítulo 8. A imagem oficial não traz essas extensões, por isso precisamos instalá-las.
- As linhas seguintes ativam o `php.ini` de desenvolvimento, que mostra todos os erros na tela, e acrescentam as nossas configurações.
- O `COPY --from=composer:2` copia o Composer, o gerenciador de pacotes do PHP, da imagem oficial dele. Você vai usá-lo no Capítulo 15.
- `WORKDIR` define a pasta onde os comandos rodam dentro do contêiner.

### As configurações do PHP

Crie `docker/php/php.ini`:

```ini
date.timezone = America/Sao_Paulo
memory_limit = 256M
upload_max_filesize = 10M
post_max_size = 12M
display_errors = On
error_reporting = E_ALL
```

A primeira linha resolve o problema de horário que você viu no Capítulo 1: agora todo código roda com o fuso horário de Brasília. As linhas de upload permitem enviar arquivos de até 10 MB, o que será útil no Capítulo 7. As duas últimas mostram todos os erros e avisos, o que você quer durante o desenvolvimento.

> **Cuidado:** `display_errors = On` serve apenas para desenvolvimento. Em produção, mostrar erros na tela revela detalhes internos do sistema a qualquer visitante. No Capítulo 26, você vai preparar uma configuração de produção.

### A configuração do Nginx

Crie `docker/nginx/default.conf`:

```nginx
server {
    listen 80;
    server_name localhost;

    root /var/www/html/public;
    index index.php index.html;

    # Tenta servir o arquivo pedido; se não existir, entrega para o index.php
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Arquivos .php são enviados ao PHP-FPM, no serviço "php", porta 9000
    location ~ \.php$ {
        try_files $uri =404;
        fastcgi_pass php:9000;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    # Bloqueia arquivos ocultos, como .env e .git
    location ~ /\. {
        deny all;
    }
}
```

Os pontos principais são estes:

- `root` aponta para a pasta `public`, a única visível pelo navegador.
- O bloco `location /` tenta entregar o arquivo pedido. Se ele não existir, entrega o pedido para o `index.php`. Essa regra vai permitir URLs amigáveis no blog, como `/posts/meu-primeiro-post`, no Capítulo 23.
- O bloco `location ~ \.php$` repassa os arquivos PHP para o PHP-FPM, no endereço `php:9000` (NGINX, 2026).
- O último bloco recusa qualquer caminho que comece com ponto, protegendo arquivos como `.env`.

### As variáveis de ambiente

Crie o arquivo `.env`:

```bash
# Credenciais do banco usadas pelo PostgreSQL e pelo PHP.
# Este arquivo é só para desenvolvimento: nunca envie senhas reais para o Git.
POSTGRES_DB=livro
POSTGRES_USER=livro
POSTGRES_PASSWORD=livro123
DB_HOST=db
DB_PORT=5432
```

A imagem do PostgreSQL lê as variáveis `POSTGRES_DB`, `POSTGRES_USER` e `POSTGRES_PASSWORD` na primeira vez que sobe e cria o banco e o usuário com esses valores (DOCKER, 2026d). O PHP vai ler as mesmas variáveis para se conectar.

Crie também um `.env.example` com o mesmo conteúdo, mas com uma senha de exemplo, e um `.gitignore` com as linhas `.env` e `vendor/`. Assim, o modelo vai para o repositório, e a senha real não. Você vai aprofundar esse cuidado no Capítulo 19, sobre segurança.

### O arquivo do Docker Compose

Agora o arquivo que junta tudo. Crie `compose.yaml` na raiz da pasta:

```yaml
services:
  nginx:
    image: nginx:1.30-alpine
    ports:
      - "8080:80"
    volumes:
      - ./:/var/www/html
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - php

  php:
    build: ./docker/php
    volumes:
      - ./:/var/www/html
    env_file: .env
    depends_on:
      db:
        condition: service_healthy

  db:
    image: postgres:19-alpine
    ports:
      - "5432:5432"
    env_file: .env
    volumes:
      - dados-postgres:/var/lib/postgresql
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U $${POSTGRES_USER} -d $${POSTGRES_DB}"]
      interval: 5s
      timeout: 3s
      retries: 10

volumes:
  dados-postgres:
```

O arquivo descreve três **serviços** (DOCKER, 2026g):

- **nginx** usa a imagem oficial do Nginx na versão 1.30, em sua variante `alpine`, baseada em uma distribuição Linux bem pequena. A linha `"8080:80"` liga a porta 8080 do seu computador à porta 80 do contêiner. Os volumes montam a pasta do projeto e o nosso `default.conf` dentro do contêiner. O `:ro` significa somente leitura.
- **php** é construído (`build`) a partir do nosso Dockerfile. Ele monta a mesma pasta do projeto, no mesmo caminho, para que o Nginx e o PHP enxerguem os mesmos arquivos. O `env_file` entrega as variáveis do `.env` ao PHP. O `depends_on` com `service_healthy` faz o PHP esperar até o banco estar pronto.
- **db** usa a imagem oficial do PostgreSQL 19. Os dados ficam no volume nomeado `dados-postgres`, que sobrevive mesmo quando o contêiner é apagado. O `healthcheck` roda o comando `pg_isready` a cada 5 segundos para saber se o banco já aceita conexões. Os `$$` são necessários para o Compose não tentar substituir a variável antes da hora.

Repare que a pasta do projeto é montada como volume. Isso significa que, quando você edita um arquivo no seu editor, o contêiner enxerga a mudança na hora, sem reconstruir nada.

> **Novidade do PostgreSQL 18:** a partir da versão 18, a imagem oficial guarda os dados em uma subpasta com o número da versão, dentro de `/var/lib/postgresql`. Por isso, o volume é montado em `/var/lib/postgresql`, e não em `/var/lib/postgresql/data`, como em tutoriais antigos. Isso facilita futuras atualizações de versão (DOCKER, 2026d).

> **Boa prática:** fixe a versão das imagens, como `nginx:1.30-alpine` e `postgres:19-alpine`, em vez de usar `latest`. Com `latest`, uma atualização automática pode mudar o seu ambiente sem aviso e quebrar o projeto.

O livro usa o PostgreSQL 19, lançado em 19 de novembro de 2026 (POSTGRESQL GLOBAL DEVELOPMENT GROUP, 2026). Os exemplos usam recursos comuns de SQL e devem funcionar também nas versões 17 e 18.

### A página de teste

Por fim, crie `public/index.php`. Ela verifica cada peça do ambiente e mostra o resultado em uma tabela:

```php
<?php

declare(strict_types=1);

$verificacoes = [];

// 1. Versão do PHP
$verificacoes['PHP'] = 'Versão ' . PHP_VERSION;

// 2. Extensão do PostgreSQL
$verificacoes['Extensão pdo_pgsql'] = extension_loaded('pdo_pgsql') ? 'Instalada' : 'Não encontrada';

// 3. Conexão com o banco
try {
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT'), getenv('POSTGRES_DB'));
    $pdo = new PDO($dsn, getenv('POSTGRES_USER'), getenv('POSTGRES_PASSWORD'));
    $versaoBanco = $pdo->query('SHOW server_version')->fetchColumn();
    $verificacoes['PostgreSQL'] = 'Conectado, versão ' . $versaoBanco;
} catch (PDOException $e) {
    $verificacoes['PostgreSQL'] = 'Erro ao conectar: ' . $e->getMessage();
}

// 4. Fuso horário
$verificacoes['Fuso horário'] = date_default_timezone_get() . ' (agora: ' . date('d/m/Y H:i') . ')';

// 5. Servidor web
$verificacoes['Servidor web'] = $_SERVER['SERVER_SOFTWARE'] ?? 'Desconhecido';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Ambiente do livro</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 3rem auto; padding: 0 1rem; }
        table { border-collapse: collapse; width: 100%; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; }
    </style>
</head>
<body>
    <h1>O ambiente está funcionando</h1>
    <table>
        <?php foreach ($verificacoes as $item => $resultado): ?>
            <tr>
                <th><?= htmlspecialchars($item) ?></th>
                <td><?= htmlspecialchars($resultado) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
```

Não se preocupe em entender cada linha agora. A conexão com o banco usando `PDO`, o `try/catch` e o `htmlspecialchars()` serão explicados nos Capítulos 10, 14 e 7. Por enquanto, essa página serve como um painel de controle do ambiente.

## 2.6 Subindo o ambiente

Abra o terminal na pasta `ambiente-nginx` e rode:

```bash
docker compose up -d --build
```

O `--build` constrói a imagem do PHP a partir do Dockerfile, e o `-d` (*detached*) libera o terminal enquanto os contêineres rodam em segundo plano. A primeira execução demora alguns minutos, porque o Docker baixa as imagens e compila as extensões. As próximas são quase instantâneas.

Confira se os três contêineres estão rodando:

```bash
docker compose ps
```

A coluna `STATUS` deve mostrar `Up` para os três, e `(healthy)` para o banco. Abra `http://localhost:8080` no navegador. O resultado esperado aparece na Figura 2.2.

![Figura 2.2 – A página de teste com o ambiente funcionando](../figuras/cap02/tela-ambiente-ok.png)

*Fonte: elaborada pelo autor (2026).*

Os números finais das versões e o horário vão variar. O importante é que nenhuma linha mostre erro.

Faça mais dois testes rápidos. Abra `http://localhost:8080/.env`: o Nginx deve responder com o erro 403 (acesso negado), provando que o arquivo de senhas está protegido. Depois, abra `http://localhost:8080/qualquer/caminho`: a página de teste aparece de novo, porque o Nginx entrega ao `index.php` tudo o que não for um arquivo existente.

### Executando comandos dentro dos contêineres

Com o ambiente no ar, você pode rodar comandos dentro de qualquer contêiner com `docker compose exec`. Por exemplo, para ver a versão do PHP:

```bash
docker compose exec php php -v
```

Para rodar os scripts do Capítulo 1 neste ambiente, copie a pasta `cap01` para dentro de `ambiente-nginx` e execute:

```bash
docker compose exec php php cap01/ola.php
```

E para abrir o terminal do PostgreSQL e fazer uma consulta:

```bash
docker compose exec db psql -U livro -d livro -c "SELECT version();"
```

Você vai usar muito o `psql` no Capítulo 9.

### Desligando o ambiente

```bash
docker compose down
```

Esse comando para e apaga os contêineres, mas mantém o volume com os dados do banco. Na próxima vez que você rodar `docker compose up -d`, os dados estarão lá.

> **Cuidado:** o comando `docker compose down -v` também apaga os volumes, ou seja, **todos os dados do banco**. Use-o apenas quando quiser começar do zero de propósito.

## 2.7 Comandos do dia a dia

| Comando | O que faz |
| --- | --- |
| `docker compose up -d` | Sobe o ambiente em segundo plano. |
| `docker compose up -d --build` | Sobe o ambiente reconstruindo as imagens. Use depois de alterar o Dockerfile ou o `php.ini`. |
| `docker compose ps` | Lista os contêineres e o estado de cada um. |
| `docker compose logs -f php` | Mostra os registros do serviço `php` em tempo real. Pressione `Ctrl+C` para sair. |
| `docker compose exec php bash` | Abre um terminal dentro do contêiner do PHP. Digite `exit` para sair. |
| `docker compose restart nginx` | Reinicia só o Nginx. Use depois de alterar o `default.conf`. |
| `docker compose down` | Para e apaga os contêineres, mantendo os dados. |
| `docker compose down -v` | Para e apaga os contêineres **e os dados do banco**. |

## 2.8 Variação: o mesmo ambiente com Apache

O Apache é o servidor web mais antigo ainda em uso e ainda é muito comum em hospedagens compartilhadas. Em vez de repassar o PHP para um processo separado, ele pode carregar o PHP dentro de si, como um módulo. A imagem oficial `php:8.6-apache` já vem montada assim, então o ambiente cai de três contêineres para dois.

Crie uma pasta `ambiente-apache` com a mesma estrutura, copiando o `.env`, o `.env.example`, o `.gitignore`, o `docker/php/php.ini` e o `public/index.php`. Só três arquivos mudam.

### O Dockerfile com Apache

```dockerfile
FROM php:8.6-apache

# Bibliotecas do sistema necessárias para as extensões do PHP
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev libonig-dev libicu-dev unzip \
    && rm -rf /var/lib/apt/lists/*

# Extensões do PHP: PostgreSQL via PDO, ZIP (usado pelo Composer),
# mbstring (textos com acentos) e intl (datas e números no formato brasileiro)
RUN docker-php-ext-install pdo_pgsql zip mbstring intl

# Aponta o Apache para a pasta public/ em vez da raiz do projeto
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Ativa o mod_rewrite, usado pelo .htaccess
RUN a2enmod rewrite

# Configurações de desenvolvimento
RUN cp "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
COPY php.ini "$PHP_INI_DIR/conf.d/livro.ini"

# Composer, copiado da imagem oficial
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
```

As diferenças em relação à versão com Nginx são duas:

- O Apache serve, por padrão, a pasta `/var/www/html`. Os dois comandos `sed` trocam esse caminho por `/var/www/html/public` nos arquivos de configuração do Apache. Essa é a técnica indicada na documentação da imagem oficial (DOCKER, 2026b).
- O `a2enmod rewrite` ativa o `mod_rewrite`, o módulo do Apache que reescreve URLs.

### O `.htaccess`

No Nginx, a regra "se o arquivo não existir, use o `index.php`" ficou no `default.conf`. No Apache, ela vai em um arquivo `.htaccess` dentro de `public`:

```apache
# Se o arquivo ou a pasta não existir, entrega a requisição para o index.php
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```

As duas condições (`RewriteCond`) verificam se o caminho pedido não é um arquivo (`!-f`) nem uma pasta (`!-d`). Se as duas forem verdadeiras, a regra entrega o pedido ao `index.php`. A opção `QSA` mantém os parâmetros da URL, e `L` encerra o processamento (APACHE SOFTWARE FOUNDATION, 2026).

### O `compose.yaml` com Apache

```yaml
services:
  app:
    build: ./docker/php
    ports:
      - "8080:80"
    volumes:
      - ./:/var/www/html
    env_file: .env
    depends_on:
      db:
        condition: service_healthy

  db:
    image: postgres:19-alpine
    ports:
      - "5432:5432"
    env_file: .env
    volumes:
      - dados-postgres:/var/lib/postgresql
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U $${POSTGRES_USER} -d $${POSTGRES_DB}"]
      interval: 5s
      timeout: 3s
      retries: 10

volumes:
  dados-postgres:
```

O serviço `nginx` sumiu, e o serviço `php` virou `app`, que é ao mesmo tempo servidor web e PHP. O banco não muda.

Para testar, **desligue antes o ambiente com Nginx** (os dois usam a porta 8080) e rode, dentro de `ambiente-apache`:

```bash
docker compose up -d --build
```

Em `http://localhost:8080`, a linha "Servidor web" agora mostra algo como `Apache/2.4.71 (Debian)`.

### Qual escolher?

A Figura 2.3 compara as duas variações lado a lado.

![Figura 2.3 – As variações do ambiente com Nginx e com Apache](../figuras/cap02/nginx-vs-apache.png)

*Fonte: elaborada pelo autor (2026).*

| | Nginx + PHP-FPM | Apache com PHP embutido |
| --- | --- | --- |
| Contêineres | 2 (servidor web e PHP) + banco | 1 (servidor web com PHP) + banco |
| Regras de URL | No arquivo de configuração do servidor | No `.htaccess`, dentro do projeto |
| Ponto forte | Desempenho e controle; padrão em servidores modernos e na nuvem | Simplicidade; comum em hospedagens compartilhadas |

O livro usa o ambiente com **Nginx** daqui em diante. Se você preferir o Apache, todos os exemplos funcionam igual: a única diferença é o nome do serviço do PHP nos comandos, `app` em vez de `php`, como em `docker compose exec app php -v`.

## 2.9 Problemas comuns

| Problema | Causa provável | Solução |
| --- | --- | --- |
| `Cannot connect to the Docker daemon` | O Docker não está rodando. | Abra o Docker Desktop, ou, no Linux, rode `sudo systemctl start docker`. |
| `port is already allocated` | Outro programa já usa a porta 8080 ou 5432. | Pare o outro programa ou troque a porta da esquerda no `compose.yaml`, por exemplo `"8081:80"`. |
| A página mostra `502 Bad Gateway` | O Nginx não conseguiu falar com o PHP-FPM. | Rode `docker compose ps` e `docker compose logs php` para ver se o contêiner do PHP subiu. |
| Mudei o `php.ini` e nada aconteceu | O arquivo é copiado para a imagem na hora do build. | Rode `docker compose up -d --build`. |
| `PostgreSQL: Erro ao conectar` | O banco ainda está subindo ou o `.env` está diferente. | Espere alguns segundos e confira se o `.env` tem os mesmos valores nos dois serviços. |
| Mudei a senha no `.env`, mas o banco não aceita | O banco é criado só na primeira subida. Depois disso, as variáveis são ignoradas. | Se os dados não importam, rode `docker compose down -v` e suba de novo. |
| No Linux, arquivos criados pelo contêiner pertencem ao `root` | O contêiner roda com outro usuário. | Rode `sudo chown -R $USER:$USER .` na pasta do projeto. |

## Resumo

- Uma **imagem** é a receita, e um **contêiner** é a imagem em execução. **Volumes** guardam dados fora dos contêineres.
- O ambiente do livro tem três serviços: Nginx (porta 8080), PHP-FPM 8.6 (porta 9000) e PostgreSQL 19 (porta 5432).
- O Dockerfile cria uma imagem do PHP com as extensões `pdo_pgsql`, `zip`, `mbstring` e `intl` e com o Composer.
- O `compose.yaml` descreve os serviços, e `docker compose up -d --build` sobe tudo de uma vez.
- Só a pasta `public` fica visível para o navegador. O `.env` guarda as senhas e não vai para o Git.
- A variação com Apache usa dois contêineres e leva as regras de URL para o `.htaccess`.

## Exercícios

1. Troque a porta do Nginx de 8080 para 8000 no `compose.yaml`, suba o ambiente de novo e acesse `http://localhost:8000`.
2. Crie o arquivo `public/info.php` com o conteúdo `<?php phpinfo();` e abra-o no navegador. Encontre na página a versão do PHP, o fuso horário configurado e a seção da extensão `pdo_pgsql`. Apague o arquivo depois: em produção, ele revela informações demais.
3. Rode `docker compose exec db psql -U livro -d livro` para abrir o terminal do PostgreSQL. Dentro dele, crie uma tabela com `CREATE TABLE teste (id serial PRIMARY KEY, nome text);`, insira uma linha e consulte com `SELECT * FROM teste;`. Saia com `\q`. Depois, rode `docker compose down`, suba o ambiente de novo e confirme que a tabela continua lá.
4. Acrescente ao `php.ini` a linha `max_execution_time = 60`, reconstrua o ambiente e confirme a mudança na página do exercício 2.
5. Desafio: acrescente ao `compose.yaml` um quarto serviço com o pgAdmin, uma interface web para o PostgreSQL, usando a imagem `dpage/pgadmin4`. Dica: ele precisa das variáveis `PGADMIN_DEFAULT_EMAIL` e `PGADMIN_DEFAULT_PASSWORD` e de uma porta livre, como `"5050:80"`. Dentro do pgAdmin, o endereço do banco é `db`.

As respostas estão na pasta `codigo/cap02/respostas` do repositório.

## Referências

APACHE SOFTWARE FOUNDATION. **Apache Module mod_rewrite**. Apache HTTP Server Version 2.4 Documentation. [*S. l.*], 2026. Disponível em: https://httpd.apache.org/docs/2.4/mod/mod_rewrite.html. Acesso em: 5 dez. 2026.

DOCKER. **What is Docker?** Docker Docs. [*S. l.*], 2026a. Disponível em: https://docs.docker.com/get-started/docker-overview/. Acesso em: 5 dez. 2026.

DOCKER. **php: Docker Official Image**. Docker Hub. [*S. l.*], 2026b. Disponível em: https://hub.docker.com/_/php. Acesso em: 5 dez. 2026.

DOCKER. **nginx: Docker Official Image**. Docker Hub. [*S. l.*], 2026c. Disponível em: https://hub.docker.com/_/nginx. Acesso em: 5 dez. 2026.

DOCKER. **postgres: Docker Official Image**. Docker Hub. [*S. l.*], 2026d. Disponível em: https://hub.docker.com/_/postgres. Acesso em: 5 dez. 2026.

DOCKER. **Get Docker**. Docker Docs. [*S. l.*], 2026e. Disponível em: https://docs.docker.com/get-started/get-docker/. Acesso em: 5 dez. 2026.

DOCKER. **WSL best practices**. Docker Docs. [*S. l.*], 2026f. Disponível em: https://docs.docker.com/desktop/features/wsl/best-practices/. Acesso em: 5 dez. 2026.

DOCKER. **Compose file reference**. Docker Docs. [*S. l.*], 2026g. Disponível em: https://docs.docker.com/reference/compose-file/. Acesso em: 5 dez. 2026.

NGINX. **Module ngx_http_fastcgi_module**. nginx documentation. [*S. l.*], 2026. Disponível em: https://nginx.org/en/docs/http/ngx_http_fastcgi_module.html. Acesso em: 5 dez. 2026.

PHP GROUP. **FastCGI Process Manager (FPM)**. Manual do PHP. [*S. l.*], 2026. Disponível em: https://www.php.net/manual/pt_BR/install.fpm.php. Acesso em: 5 dez. 2026.

POSTGRESQL GLOBAL DEVELOPMENT GROUP. **Versioning Policy**. [*S. l.*], 2026. Disponível em: https://www.postgresql.org/support/versioning/. Acesso em: 5 dez. 2026.
