-- Capítulo 9, exemplo 4: funções de agregação e agrupamento

SELECT
    count(*)                                  AS total_de_livros,
    sum(paginas)                              AS total_de_paginas,
    round(avg(preco_centavos) / 100.0, 2)     AS preco_medio,
    (min(preco_centavos) / 100.0)::numeric(10, 2) AS mais_barato,
    (max(preco_centavos) / 100.0)::numeric(10, 2) AS mais_caro
FROM livros;

-- Um resultado por autor
SELECT autor, count(*) AS livros, sum(paginas) AS paginas
FROM livros
GROUP BY autor
ORDER BY livros DESC, autor;

-- HAVING filtra os grupos (WHERE filtra as linhas antes de agrupar)
SELECT autor, count(*) AS livros
FROM livros
GROUP BY autor
HAVING count(*) > 1;

-- Funções de texto e de data
SELECT
    upper(titulo)                         AS titulo,
    length(titulo)                        AS letras,
    extract(YEAR FROM publicado_em)       AS ano,
    to_char(criado_em, 'DD/MM/YYYY')      AS cadastrado_em
FROM livros
ORDER BY ano
LIMIT 3;
