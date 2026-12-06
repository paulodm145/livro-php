-- Capítulo 9, exemplo 1: criando uma tabela
-- Rode com: docker compose exec -T db psql -U livro -d livro < cap09/exemplos/01-criar-tabela.sql

DROP TABLE IF EXISTS livros;

CREATE TABLE livros (
    id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    titulo         text        NOT NULL,
    autor          text        NOT NULL,
    isbn           varchar(17) UNIQUE,
    paginas        integer     CHECK (paginas > 0),
    preco_centavos integer     NOT NULL CHECK (preco_centavos >= 0),
    disponivel     boolean     NOT NULL DEFAULT true,
    publicado_em   date,
    criado_em      timestamptz NOT NULL DEFAULT now()
);

-- \d mostra a estrutura de uma tabela (comando do psql, não do SQL)
\d livros
