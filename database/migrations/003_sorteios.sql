CREATE UNIQUE INDEX inscricao_evento ON inscricoes(competicao_id,id);
CREATE TABLE ranking_anterior (
 competicao_id INTEGER NOT NULL,
 inscricao_id INTEGER NOT NULL,
 posicao INTEGER NOT NULL CHECK(posicao > 0),
 PRIMARY KEY(competicao_id,inscricao_id),
 UNIQUE(competicao_id,posicao),
 FOREIGN KEY(competicao_id,inscricao_id) REFERENCES inscricoes(competicao_id,id)
);
CREATE TABLE sorteios (
 id INTEGER PRIMARY KEY,
 competicao_id INTEGER NOT NULL REFERENCES competicoes(id),
 usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
 metodo TEXT NOT NULL,
 estado TEXT NOT NULL CHECK(estado IN ('previa','publicado','arquivo')),
 criado_em TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE(competicao_id,id)
);
CREATE UNIQUE INDEX sorteio_atual ON sorteios(competicao_id,estado) WHERE estado <> 'arquivo';
CREATE TABLE sorteio_itens (
 competicao_id INTEGER NOT NULL,
 sorteio_id INTEGER NOT NULL,
 grupo INTEGER NOT NULL CHECK(grupo BETWEEN 1 AND 4),
 pote INTEGER NOT NULL CHECK(pote BETWEEN 1 AND 5),
 inscricao_id INTEGER NOT NULL,
 posicao INTEGER,
 PRIMARY KEY(sorteio_id,grupo,pote),
 UNIQUE(sorteio_id,inscricao_id),
 FOREIGN KEY(competicao_id,sorteio_id) REFERENCES sorteios(competicao_id,id),
 FOREIGN KEY(competicao_id,inscricao_id) REFERENCES inscricoes(competicao_id,id)
);
CREATE TRIGGER altera_elenco AFTER UPDATE OF estado ON inscricoes
WHEN OLD.estado='confirmada' AND NEW.estado<>'confirmada'
BEGIN
 UPDATE sorteios SET estado='arquivo' WHERE competicao_id=OLD.competicao_id AND estado<>'arquivo';
 DELETE FROM ranking_anterior WHERE inscricao_id=OLD.id;
END;
CREATE TRIGGER altera_vagas AFTER UPDATE OF limite ON competicoes
WHEN OLD.limite<>NEW.limite
BEGIN
 UPDATE sorteios SET estado='arquivo' WHERE competicao_id=OLD.id AND estado<>'arquivo';
END;