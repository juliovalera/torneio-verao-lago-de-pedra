ALTER TABLE agendas ADD COLUMN almoco INTEGER;
ALTER TABLE agendas ADD COLUMN retorno INTEGER;
ALTER TABLE agendas ADD COLUMN homologada INTEGER NOT NULL DEFAULT 0;
CREATE TABLE eliminatorias (
 sorteio_id INTEGER NOT NULL REFERENCES agendas(sorteio_id),
 grupo INTEGER NOT NULL CHECK(grupo BETWEEN 5 AND 12),
 a INTEGER NOT NULL, b INTEGER NOT NULL,
 horario INTEGER NOT NULL, campo INTEGER NOT NULL,
 ga INTEGER, gb INTEGER, pa INTEGER, pb INTEGER,
 PRIMARY KEY(sorteio_id,grupo),
 FOREIGN KEY(sorteio_id,a) REFERENCES sorteio_itens(sorteio_id,inscricao_id),
 FOREIGN KEY(sorteio_id,b) REFERENCES sorteio_itens(sorteio_id,inscricao_id),
 CHECK(a<>b)
);
CREATE TABLE historico_eliminatorias (
 id INTEGER PRIMARY KEY,
 sorteio_id INTEGER NOT NULL,
 grupo INTEGER NOT NULL,
 usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
 ga INTEGER NOT NULL, gb INTEGER NOT NULL, pa INTEGER, pb INTEGER,
 criado_em TEXT DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(sorteio_id,grupo) REFERENCES eliminatorias(sorteio_id,grupo)
);