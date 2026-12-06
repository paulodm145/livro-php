-- Exercício 5: tabela das mensagens do formulário de contato (Capítulo 8).
-- Copie para cap10/projeto/migracoes/005-criar-mensagens.sql e rode bin/migrar.php.
CREATE TABLE mensagens (
    id          bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nome        varchar(100) NOT NULL,
    email       varchar(150) NOT NULL,
    assunto     varchar(20)  NOT NULL,
    mensagem    text         NOT NULL,
    anexo       varchar(255),
    recebida_em timestamptz  NOT NULL DEFAULT now()
);
