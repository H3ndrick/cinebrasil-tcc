-- ============================================================
-- 010 — Favoritos (coração) em filmes e artistas, com opção de mostrar a aba para outras pessoas (privado por padrão).
-- Só cria tabelas e uma coluna; nenhuma linha existente é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
CREATE TABLE IF NOT EXISTS favoritos_filmes (
    id_usuario INT NOT NULL,
    id_filme INT NOT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_filme),
    CONSTRAINT FK_FAVFILME_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
    CONSTRAINT FK_FAVFILME_FILME FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE CASCADE
);

-- artista é do TMDb: guarda nome e foto do momento em que foi favoritado
CREATE TABLE IF NOT EXISTS favoritos_pessoas (
    id_usuario INT NOT NULL,
    id_pessoa INT NOT NULL,
    nome VARCHAR(255) NOT NULL,
    foto VARCHAR(255) NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario, id_pessoa),
    CONSTRAINT FK_FAVPESSOA_USUARIO FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE
);

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS favoritos_publicos TINYINT(1) NOT NULL DEFAULT 0;
