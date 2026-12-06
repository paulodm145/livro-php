-- Capítulo 9, projeto: dados de exemplo para o blog

INSERT INTO usuarios (nome, email, senha_hash, papel) VALUES
    ('Maria Silva', 'maria@exemplo.com', 'hash-gerado-no-capitulo-10', 'admin'),
    ('João Pereira', 'joao@exemplo.com', 'hash-gerado-no-capitulo-10', 'autor');

INSERT INTO categorias (nome, slug) VALUES
    ('PHP', 'php'),
    ('Banco de dados', 'banco-de-dados'),
    ('Docker', 'docker');

INSERT INTO posts (autor_id, categoria_id, titulo, slug, resumo, conteudo, status, publicado_em) VALUES
    (1, 1, 'Novidades do PHP 8.6', 'novidades-do-php-86',
        'Aplicação parcial, clamp() e outras novidades.', 'Conteúdo do post...',
        'publicado', '2026-11-20 09:00-03'),
    (1, 3, 'Docker para quem está começando', 'docker-para-quem-esta-comecando',
        'Contêineres, imagens e volumes sem mistério.', 'Conteúdo do post...',
        'publicado', '2026-11-25 10:30-03'),
    (2, 2, 'Por que escolhi o PostgreSQL', 'por-que-escolhi-o-postgresql',
        'Cinco motivos para usar o PostgreSQL em projetos PHP.', 'Conteúdo do post...',
        'publicado', '2026-12-01 08:15-03'),
    (2, 1, 'Arrays em PHP: guia prático', 'arrays-em-php-guia-pratico',
        'As funções de array que você vai usar todo dia.', 'Conteúdo do post...',
        'publicado', '2026-12-03 19:00-03'),
    (1, 2, 'Índices no PostgreSQL', 'indices-no-postgresql',
        'Quando criar e quando evitar.', 'Rascunho em andamento...',
        'rascunho', NULL);

INSERT INTO tags (nome, slug) VALUES
    ('php', 'php'), ('php 8.6', 'php-86'), ('docker', 'docker'),
    ('postgresql', 'postgresql'), ('sql', 'sql'), ('iniciantes', 'iniciantes');

-- Liga cada post às suas tags, buscando os ids pelos slugs
INSERT INTO post_tag (post_id, tag_id)
SELECT p.id, t.id
FROM (VALUES
    ('novidades-do-php-86', 'php'),
    ('novidades-do-php-86', 'php-86'),
    ('docker-para-quem-esta-comecando', 'docker'),
    ('docker-para-quem-esta-comecando', 'iniciantes'),
    ('por-que-escolhi-o-postgresql', 'postgresql'),
    ('por-que-escolhi-o-postgresql', 'sql'),
    ('arrays-em-php-guia-pratico', 'php'),
    ('arrays-em-php-guia-pratico', 'iniciantes'),
    ('indices-no-postgresql', 'postgresql')
) AS ligacao (post_slug, tag_slug)
JOIN posts p ON p.slug = ligacao.post_slug
JOIN tags t ON t.slug = ligacao.tag_slug;

INSERT INTO comentarios (post_id, nome, email, conteudo, aprovado, criado_em) VALUES
    (1, 'Ana Souza', 'ana@exemplo.com', 'A aplicação parcial ficou ótima!', true, '2026-11-20 12:00-03'),
    (1, 'Bruno Lima', 'bruno@exemplo.com', 'Já estou usando o clamp().', true, '2026-11-21 08:40-03'),
    (1, 'Spam', 'spam@exemplo.com', 'Compre agora!!!', false, '2026-11-21 09:00-03'),
    (2, 'Carla Mendes', 'carla@exemplo.com', 'Finalmente entendi volumes.', true, '2026-11-26 14:10-03'),
    (4, 'Diego Rocha', 'diego@exemplo.com', 'O array_find salvou meu dia.', true, '2026-12-04 07:55-03');
