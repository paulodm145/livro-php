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
