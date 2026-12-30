CREATE TABLE competicoes (
 id INTEGER PRIMARY KEY,
 nome TEXT NOT NULL UNIQUE COLLATE NOCASE,
 limite INTEGER NOT NULL CHECK(limite IN (16,20)),
 prazo TEXT NOT NULL,
 destaque INTEGER NOT NULL DEFAULT 0 CHECK(destaque IN (0,1))
);
CREATE UNIQUE INDEX destaque_unico ON competicoes(destaque) WHERE destaque=1;
INSERT INTO competicoes(nome,limite,prazo,destaque)
VALUES ('Torneio de Verão do Lago de Pedra',16,'2026-12-31T23:59',1);

CREATE TABLE inscricoes (
 id INTEGER PRIMARY KEY AUTOINCREMENT,
 competicao_id INTEGER NOT NULL REFERENCES competicoes(id),
 nome TEXT NOT NULL,
 apelido TEXT NOT NULL,
 whatsapp TEXT NOT NULL,
 cidade TEXT NOT NULL,
 estado TEXT NOT NULL CHECK(estado IN ('pendente','confirmada','revisao','cancelada')),
 criada_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX contatos ON inscricoes(competicao_id,whatsapp);
ALTER TABLE auditoria ADD COLUMN competicao_id INTEGER REFERENCES competicoes(id);
ALTER TABLE auditoria ADD COLUMN inscricao_id INTEGER REFERENCES inscricoes(id);