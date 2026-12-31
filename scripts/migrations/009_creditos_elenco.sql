-- ============================================================
-- 009 — Direção e elenco dos filmes (JSON com pessoas do TMDb) e id_tmdb (id do filme no TMDb, preenchido no cadastro). Só cria colunas; nenhuma linha é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
ALTER TABLE filmes ADD COLUMN IF NOT EXISTS direcao TEXT NULL;
ALTER TABLE filmes ADD COLUMN IF NOT EXISTS elenco TEXT NULL;
ALTER TABLE filmes ADD COLUMN IF NOT EXISTS id_tmdb INT NULL;
ALTER TABLE filmes ADD INDEX IF NOT EXISTS idx_filmes_id_tmdb (id_tmdb);
