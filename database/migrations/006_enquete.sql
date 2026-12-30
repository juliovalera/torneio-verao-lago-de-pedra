CREATE TABLE enquetes (
    competicao_id INTEGER PRIMARY KEY REFERENCES competicoes(id),
    estado TEXT NOT NULL CHECK(estado IN ('aberta','encerrada','publicada')),
    restaurante INTEGER NOT NULL DEFAULT 0 CHECK(restaurante>=0),
    churrasco INTEGER NOT NULL DEFAULT 0 CHECK(churrasco>=0)
);
CREATE TABLE convites (
    competicao_id INTEGER NOT NULL REFERENCES enquetes(competicao_id),
    inscricao_id INTEGER NOT NULL,
    codigo_hash TEXT UNIQUE,
    utilizado INTEGER NOT NULL DEFAULT 0 CHECK(utilizado IN (0,1)),
    PRIMARY KEY(competicao_id,inscricao_id),
    FOREIGN KEY(competicao_id,inscricao_id) REFERENCES inscricoes(competicao_id,id),
    CHECK((utilizado=0 AND codigo_hash IS NOT NULL) OR (utilizado=1 AND codigo_hash IS NULL))
);
CREATE INDEX auditoria_evento ON auditoria(competicao_id,id);