-- ============================================================
-- 002 — Watchlist (filmes que o usuário quer assistir)
-- Só para bancos criados ANTES desta versão (o scripts/banco.sql já inclui). Rode uma vez.
-- ============================================================
USE cinema;

CREATE TABLE IF NOT EXISTS watchlist (
  id_usuario INT NOT NULL,
  id_filme INT NOT NULL,
  adicionado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario, id_filme),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (id_filme) REFERENCES filmes(id) ON DELETE CASCADE
);
