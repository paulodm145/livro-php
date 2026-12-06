-- 002: marca os contatos favoritos, que aparecem primeiro na lista
ALTER TABLE contatos ADD COLUMN favorito boolean NOT NULL DEFAULT false;
