# Respostas dos exercícios do Capítulo 2

Todas as respostas partem da pasta `ambiente-nginx`.

## Exercício 1: trocar a porta

No `compose.yaml`, no serviço `nginx`, troque a porta da esquerda:

```yaml
    ports:
      - "8000:80"
```

Depois rode `docker compose up -d` e acesse `http://localhost:8000`.

## Exercício 2: phpinfo

Arquivo `public/info.php`:

```php
<?php

phpinfo();
```

Procure na página pelos títulos "PHP Version", "date.timezone" (seção `date`) e "pdo_pgsql". Apague o arquivo ao terminar.

## Exercício 3: dados que sobrevivem

```bash
docker compose exec db psql -U livro -d livro
```

```sql
CREATE TABLE teste (id serial PRIMARY KEY, nome text);
INSERT INTO teste (nome) VALUES ('Primeiro registro');
SELECT * FROM teste;
\q
```

```bash
docker compose down
docker compose up -d
docker compose exec db psql -U livro -d livro -c "SELECT * FROM teste;"
```

A linha continua lá, porque os dados ficam no volume `dados-postgres`, e o `down` sem `-v` não apaga volumes.

## Exercício 4: max_execution_time

Acrescente ao `docker/php/php.ini`:

```ini
max_execution_time = 60
```

Rode `docker compose up -d --build` e confira o valor na página do `phpinfo()`.

## Exercício 5: pgAdmin

Veja o arquivo `compose-com-pgadmin.yaml` nesta pasta. Copie-o para `ambiente-nginx/compose.yaml`, rode `docker compose up -d` e acesse `http://localhost:5050`. Entre com o e-mail e a senha definidos no arquivo. Para cadastrar o servidor, use o endereço `db`, a porta `5432`, o usuário `livro` e a senha do `.env`.
