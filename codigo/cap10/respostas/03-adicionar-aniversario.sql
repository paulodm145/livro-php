-- Exercício 3: copie para cap10/projeto/migracoes/004-adicionar-aniversario.sql
-- e rode bin/migrar.php de novo: só esta migração será aplicada.
ALTER TABLE contatos ADD COLUMN aniversario date;

UPDATE contatos SET aniversario = '1990-12-10' WHERE email = 'ana@exemplo.com';
UPDATE contatos SET aniversario = '1985-12-25' WHERE email = 'bruno@exemplo.com';
UPDATE contatos SET aniversario = '1993-03-02' WHERE email = 'carla@exemplo.com';
