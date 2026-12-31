-- ============================================================
-- 011 — Reter post do feed para análise (admin). Só cria a coluna; nenhuma linha é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
ALTER TABLE feed_posts ADD COLUMN IF NOT EXISTS retido_em DATETIME NULL;
