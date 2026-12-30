CREATE TABLE agendas (
 sorteio_id INTEGER PRIMARY KEY REFERENCES sorteios(id),
 inicio INTEGER NOT NULL,
 campos INTEGER NOT NULL,
 inativos TEXT NOT NULL,
 bloco INTEGER NOT NULL,
 descanso INTEGER NOT NULL,
 revisao INTEGER NOT NULL
);
CREATE TABLE partidas (
 id INTEGER PRIMARY KEY,
 sorteio_id INTEGER NOT NULL REFERENCES agendas(sorteio_id),
 grupo INTEGER NOT NULL,
 rodada INTEGER NOT NULL,
 a INTEGER NOT NULL,
 b INTEGER NOT NULL,
 campo INTEGER NOT NULL,
 horario INTEGER NOT NULL,
 ga INTEGER, gb INTEGER,
 CHECK(a<>b AND ((ga IS NULL AND gb IS NULL) OR (ga IS NOT NULL AND gb IS NOT NULL AND ga>=0 AND gb>=0))),
 FOREIGN KEY(sorteio_id,a) REFERENCES sorteio_itens(sorteio_id,inscricao_id),
 FOREIGN KEY(sorteio_id,b) REFERENCES sorteio_itens(sorteio_id,inscricao_id),
 UNIQUE(sorteio_id,a,b)
);
CREATE TABLE historico_resultados (
 id INTEGER PRIMARY KEY,
 partida_id INTEGER NOT NULL REFERENCES partidas(id),
 usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
 ga INTEGER NOT NULL, gb INTEGER NOT NULL,
 criado_em TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TRIGGER preservar_jogos BEFORE UPDATE OF estado ON sorteios
WHEN OLD.estado='publicado' AND NEW.estado<>'publicado'
 AND EXISTS(SELECT 1 FROM partidas WHERE sorteio_id=OLD.id AND ga IS NOT NULL)
BEGIN
 SELECT RAISE(ABORT,'placares_registrados');
END;