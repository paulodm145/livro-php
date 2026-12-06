-- Capítulo 9, projeto: o banco de dados do blog
-- Rode com: docker compose exec -T db psql -U livro -d livro < cap09/projeto/01-esquema.sql

DROP TABLE IF EXISTS comentarios, post_tag, tags, posts, categorias, usuarios;

-- Quem escreve no blog
CREATE TABLE usuarios (
    id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome       text        NOT NULL,
    email      text        NOT NULL UNIQUE,
    senha_hash text        NOT NULL,
    papel      text        NOT NULL DEFAULT 'autor' CHECK (papel IN ('admin', 'autor')),
    criado_em  timestamptz NOT NULL DEFAULT now()
);

-- Cada post pertence a uma categoria (ou a nenhuma)
CREATE TABLE categorias (
    id   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL,
    slug text NOT NULL UNIQUE
);

CREATE TABLE posts (
    id            bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    autor_id      bigint      NOT NULL REFERENCES usuarios (id) ON DELETE RESTRICT,
    categoria_id  bigint      REFERENCES categorias (id) ON DELETE SET NULL,
    titulo        text        NOT NULL,
    slug          text        NOT NULL UNIQUE,
    resumo        text,
    conteudo      text        NOT NULL,
    status        text        NOT NULL DEFAULT 'rascunho' CHECK (status IN ('rascunho', 'publicado')),
    publicado_em  timestamptz,
    criado_em     timestamptz NOT NULL DEFAULT now(),
    atualizado_em timestamptz NOT NULL DEFAULT now(),
    -- Um post publicado precisa ter data de publicação
    CHECK (status = 'rascunho' OR publicado_em IS NOT NULL)
);

-- Um post tem várias tags, e uma tag aparece em vários posts (N:N)
CREATE TABLE tags (
    id   bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome text NOT NULL UNIQUE,
    slug text NOT NULL UNIQUE
);

-- Tabela de ligação: cada linha diz "este post tem esta tag"
CREATE TABLE post_tag (
    post_id bigint NOT NULL REFERENCES posts (id) ON DELETE CASCADE,
    tag_id  bigint NOT NULL REFERENCES tags (id) ON DELETE CASCADE,
    PRIMARY KEY (post_id, tag_id)
);

CREATE TABLE comentarios (
    id        bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    post_id   bigint      NOT NULL REFERENCES posts (id) ON DELETE CASCADE,
    nome      text        NOT NULL,
    email     text        NOT NULL,
    conteudo  text        NOT NULL,
    aprovado  boolean     NOT NULL DEFAULT false,
    criado_em timestamptz NOT NULL DEFAULT now()
);

-- Índices para as consultas mais frequentes do blog
CREATE INDEX posts_publicados_idx ON posts (status, publicado_em DESC);
CREATE INDEX posts_categoria_idx ON posts (categoria_id);
CREATE INDEX post_tag_tag_idx ON post_tag (tag_id);
CREATE INDEX comentarios_post_idx ON comentarios (post_id);
