-- Exercício 4: contador de visualizações

ALTER TABLE posts ADD COLUMN visualizacoes integer NOT NULL DEFAULT 0 CHECK (visualizacoes >= 0);

-- Cada vez que alguém abre um post, o blog soma 1
UPDATE posts SET visualizacoes = visualizacoes + 1 WHERE slug = 'novidades-do-php-86';

-- Simulando mais acessos
UPDATE posts SET visualizacoes = 120 WHERE slug = 'novidades-do-php-86';
UPDATE posts SET visualizacoes = 85  WHERE slug = 'docker-para-quem-esta-comecando';
UPDATE posts SET visualizacoes = 230 WHERE slug = 'arrays-em-php-guia-pratico';
UPDATE posts SET visualizacoes = 40  WHERE slug = 'por-que-escolhi-o-postgresql';

-- Os 3 posts mais lidos
SELECT titulo, visualizacoes
FROM posts
WHERE status = 'publicado'
ORDER BY visualizacoes DESC
LIMIT 3;

-- Desfaz a alteração, para não interferir nos próximos capítulos
ALTER TABLE posts DROP COLUMN visualizacoes;
