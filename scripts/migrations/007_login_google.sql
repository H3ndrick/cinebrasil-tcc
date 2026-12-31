-- ============================================================
-- 007 — Login com Google: guarda o identificador estável da conta Google ("sub") para entrar sem depender do e-mail.
-- Só cria coluna e índice (NULL para quem nunca usou o Google); nenhuma linha existente é alterada. Pode rodar mais de uma vez.
-- No phpMyAdmin: selecione o banco do site antes de rodar (o script não tem USE).
-- ============================================================
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS google_sub VARCHAR(64) NULL;
ALTER TABLE usuarios ADD UNIQUE INDEX IF NOT EXISTS uk_usuarios_google_sub (google_sub);
