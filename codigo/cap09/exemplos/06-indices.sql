-- Capítulo 9, exemplo 6: índices

DROP TABLE IF EXISTS acessos;

CREATE TABLE acessos (
    id         bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pagina     text        NOT NULL,
    acessou_em timestamptz NOT NULL
);

-- generate_series() cria 500 mil linhas de teste.
-- random(inicio, fim) com datas é novidade do PostgreSQL 19.
INSERT INTO acessos (pagina, acessou_em)
SELECT
    '/posts/post-' || (n % 1000),
    random('2026-01-01'::timestamptz, '2026-12-31'::timestamptz)
FROM generate_series(1, 500000) AS n;

ANALYZE acessos;

-- Sem índice, o banco lê a tabela inteira (Seq Scan)
EXPLAIN (ANALYZE, COSTS OFF, BUFFERS OFF) SELECT count(*) FROM acessos WHERE pagina = '/posts/post-42';

CREATE INDEX acessos_pagina_idx ON acessos (pagina);

-- Com índice, ele vai direto às linhas certas (Index Only Scan ou Bitmap Index Scan)
EXPLAIN (ANALYZE, COSTS OFF, BUFFERS OFF) SELECT count(*) FROM acessos WHERE pagina = '/posts/post-42';

DROP TABLE acessos;
